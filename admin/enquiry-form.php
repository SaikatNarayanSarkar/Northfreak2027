<?php
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Add New Guest';
$packages = $pdo->query("SELECT id, title FROM packages ORDER BY title")->fetchAll();
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'package_id' => '',
    'check_in' => '',
    'check_out' => '',
    'guests' => '1',
    'rooms_needed' => '1',
    'plan' => '',
    'message' => '',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid form token.');
    }

    foreach ($form as $key => $default) {
        $value = $_POST[$key] ?? $default;
        $form[$key] = is_string($value) ? trim($value) : $default;
    }

    $name = $form['name'];
    $email = $form['email'];
    $phone = $form['phone'];
    $packageId = null;
    $isRishopHomestay = $form['package_id'] === '';
    $guests = filter_var($form['guests'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $roomsNeeded = filter_var($form['rooms_needed'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $characterLength = static function (string $value): int {
        $length = preg_match_all('/./us', $value);
        return $length === false ? PHP_INT_MAX : $length;
    };

    if ($name === '' || $characterLength($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $characterLength($email) > 160 || $phone === '' || $characterLength($phone) > 30) {
        $error = 'Enter a valid name, email address, and phone number.';
    } elseif ($guests === false || $roomsNeeded === false) {
        $error = 'Guest and room counts must be positive whole numbers.';
    } elseif ($roomsNeeded > ($isRishopHomestay ? 6 : 49)) {
        $error = $isRishopHomestay
            ? 'Rooms needed cannot be greater than 6.'
            : 'Rooms needed must be less than 50.';
    } elseif (($form['check_in'] === '') !== ($form['check_out'] === '')) {
        $error = 'Enter both stay dates, or leave both blank.';
    } elseif ($form['plan'] !== '' && !in_array($form['plan'], ['stay', 'meals', 'stay_meals'], true)) {
        $error = 'Choose a valid plan.';
    }

    if ($error === '' && ($form['check_in'] !== '' || $form['check_out'] !== '')) {
        $isValidDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $dateErrors = DateTimeImmutable::getLastErrors();
            return $date !== false
                && $date->format('Y-m-d') === $value
                && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));
        };
        if (!$isValidDate($form['check_in']) || !$isValidDate($form['check_out']) || $form['check_out'] <= $form['check_in']) {
            $error = 'Enter valid stay dates, with check-out after check-in.';
        }
    }

    if ($error === '' && $isRishopHomestay && $form['check_in'] !== '') {
        $availableRooms = min(6, count_available_rooms($pdo, $form['check_in'], $form['check_out']));
        if ($roomsNeeded > $availableRooms) {
            $error = "Rooms needed cannot exceed the $availableRooms available room(s) for these dates.";
        }
    }

    if ($error === '' && $form['package_id'] !== '') {
        $packageId = filter_var($form['package_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($packageId === false) {
            $error = 'Choose a valid package.';
        } else {
            $packageCheck = $pdo->prepare("SELECT id FROM packages WHERE id = ?");
            $packageCheck->execute([$packageId]);
            if (!$packageCheck->fetchColumn()) {
                $error = 'The selected package no longer exists.';
            }
        }
    }

    if ($error === '') {
        $stmt = $pdo->prepare("INSERT INTO enquiries
            (package_id, name, email, phone, check_in, check_out, guests, rooms_needed, plan, message, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([
            $packageId,
            $name,
            $email,
            $phone,
            $form['check_in'] !== '' ? $form['check_in'] : null,
            $form['check_out'] !== '' ? $form['check_out'] : null,
            $guests,
            $roomsNeeded,
            $form['plan'] !== '' ? $form['plan'] : null,
            $form['message'] !== '' ? $form['message'] : null,
        ]);
        redirect(SITE_URL . '/admin/enquiries.php?created=1');
    }
}

include __DIR__ . '/../includes/admin_header.php';
?>

<div class="mb-6">
  <a href="<?= SITE_URL ?>/admin/enquiries.php" class="text-sm text-earth-500 hover:text-forest-700 inline-flex items-center gap-2">
    <i class="fa-solid fa-arrow-left text-xs"></i> Back to enquiries
  </a>
</div>

<form method="post" class="max-w-3xl bg-mist border border-earth-100 rounded-2xl p-6">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <h2 class="font-serif text-xl text-forest-900 mb-5">Guest details</h2>

  <?php if ($error !== ''): ?>
    <div class="mb-5 p-4 rounded-xl bg-red-100 text-red-700 text-sm"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="grid sm:grid-cols-2 gap-4">
    <div>
      <label class="field-label" for="guest-name">Name *</label>
      <input id="guest-name" required maxlength="120" type="text" name="name" value="<?= e($form['name']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-email">Email *</label>
      <input id="guest-email" required maxlength="160" type="email" name="email" value="<?= e($form['email']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-phone">Phone *</label>
      <input id="guest-phone" required maxlength="30" type="tel" name="phone" value="<?= e($form['phone']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-package">Package</label>
      <select id="guest-package" name="package_id" class="field">
        <option value="">Rishop Homestay</option>
        <?php foreach ($packages as $package): ?>
          <option value="<?= (int)$package['id'] ?>" <?= $form['package_id'] === (string)$package['id'] ? 'selected' : '' ?>><?= e($package['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="field-label" for="guest-check-in">Check-in</label>
      <input id="guest-check-in" type="date" name="check_in" value="<?= e($form['check_in']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-check-out">Check-out</label>
      <input id="guest-check-out" type="date" name="check_out" value="<?= e($form['check_out']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-count">Guests</label>
      <input id="guest-count" required min="1" type="number" name="guests" value="<?= e($form['guests']) ?>" class="field">
    </div>
    <div>
      <label class="field-label" for="guest-rooms">Rooms needed</label>
      <input id="guest-rooms" required min="1" max="<?= $form['package_id'] === '' ? 6 : 49 ?>" type="number" name="rooms_needed" value="<?= e($form['rooms_needed']) ?>" class="field">
    </div>
    <div class="sm:col-span-2">
      <label class="field-label" for="guest-plan">Plan</label>
      <select id="guest-plan" name="plan" class="field">
        <option value="">Only Stay</option>
        <?php foreach (['stay' => 'Stay with Breakfast', 'meals' => 'Stay with Evening Snacks - Dinner - Breakfast', 'stay_meals' => 'Stay with Lunch - Evening Snacks - Dinner - Breakfast'] as $planValue => $planLabel): ?>
          <option value="<?= e($planValue) ?>" <?= $form['plan'] === $planValue ? 'selected' : '' ?>><?= e($planLabel) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="sm:col-span-2">
      <label class="field-label" for="guest-message">Notes</label>
      <textarea id="guest-message" name="message" rows="4" class="field"><?= e($form['message']) ?></textarea>
    </div>
  </div>

  <div class="mt-6 flex justify-end gap-3">
    <a href="<?= SITE_URL ?>/admin/enquiries.php" class="px-5 py-3 rounded-full border border-earth-100 text-sm text-earth-700 hover:bg-earth-100/40">Cancel</a>
    <button type="submit" class="btn-primary"><i class="fa-solid fa-user-plus"></i> Add Guest</button>
  </div>
</form>

<script>
  const guestPackage = document.getElementById('guest-package');
  const guestRooms = document.getElementById('guest-rooms');
  guestPackage.addEventListener('change', () => {
    guestRooms.max = guestPackage.value === '' ? '6' : '49';
  });
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
