<?php
require_once __DIR__ . '/../includes/auth.php';

// ============================================================
// POST — edit guest / booking fields
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $check_in = trim($_POST['check_in'] ?? '');
    $check_out = trim($_POST['check_out'] ?? '');
    $guests = filter_var($_POST['guests'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $rooms_needed = filter_var($_POST['rooms_needed'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $plan = trim($_POST['plan'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $characterLength = static function (string $value): int {
        $length = preg_match_all('/./us', $value);
        return $length === false ? PHP_INT_MAX : $length;
    };

    $err = null;
    if (!$id) $err = 'Missing enquiry.';
    elseif ($name === '' || $characterLength($name) > 120) $err = 'Enter a valid name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $characterLength($email) > 160) $err = 'Enter a valid email address.';
    elseif ($phone === '' || $characterLength($phone) > 30) $err = 'Enter a valid phone number.';
    elseif ($guests === false || $rooms_needed === false) $err = 'Guest and room counts must be positive whole numbers.';
    elseif ($rooms_needed > 6) $err = 'Rooms needed cannot be greater than 6.';
    elseif (($check_in === '') !== ($check_out === '')) $err = 'Enter both stay dates, or leave both blank.';
    elseif ($plan !== '' && !in_array($plan, ['stay', 'meals', 'stay_meals'], true)) $err = 'Choose a valid plan.';

    if (!$err && $check_in !== '') {
        $isValidDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $errors = DateTimeImmutable::getLastErrors();
            return $date !== false && $date->format('Y-m-d') === $value
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
        };
        if (!$isValidDate($check_in) || !$isValidDate($check_out) || $check_out <= $check_in) {
            $err = 'Enter valid stay dates, with check-out after check-in.';
        }
    }

    if (!$err) {
        $exists = $pdo->prepare("SELECT status, package_id, check_in, check_out FROM enquiries WHERE id=?");
        $exists->execute([$id]);
        $enquiryState = $exists->fetch();
        if (!$enquiryState) $err = 'Enquiry not found.';
        elseif (
            $check_in !== ''
            && $enquiryState['status'] === 'confirmed'
            && ($check_in !== $enquiryState['check_in'] || $check_out !== $enquiryState['check_out'])
        ) {
            $isRishopHomestay = empty($enquiryState['package_id']);
            if ($isRishopHomestay) {
                foreach (get_room_ids_for_enquiry($pdo, $id) as $roomId) {
                    if (!is_room_available($pdo, (int)$roomId, $check_in, $check_out, $id)) {
                        $err = 'The current room allocation is not available for those dates.';
                        break;
                    }
                }
            }
        }
    }

    if ($err) redirect(SITE_URL . '/admin/confirm-booking.php?id=' . $id . '&err=' . urlencode($err));

    $pdo->prepare("UPDATE enquiries
                   SET name=?, email=?, phone=?, check_in=?, check_out=?,
                       guests=?, rooms_needed=?, plan=?, message=?
                   WHERE id=?")
        ->execute([
            $name,
            $email,
            $phone,
            $check_in !== '' ? $check_in : null,
            $check_out !== '' ? $check_out : null,
            $guests,
            $rooms_needed,
            $plan !== '' ? $plan : null,
            $message !== '' ? $message : null,
            $id,
        ]);

    redirect(SITE_URL . '/admin/confirm-booking.php?id=' . $id . '&updated=1');
}

// ============================================================
// POST — quick cancel / revert
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['cancel','revert'], true)) {
    if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'];
    $new    = $action === 'cancel' ? 'cancelled' : 'pending';
    if ($new === 'pending') {
        // Free up rooms when reverting
        $pdo->prepare("DELETE FROM booking_rooms WHERE enquiry_id=?")->execute([$id]);
    }
    $pdo->prepare("UPDATE enquiries SET status=? WHERE id=?")->execute([$new, $id]);
    redirect(SITE_URL . '/admin/enquiries.php');
}

// ============================================================
// POST — full confirm with multi-room allocation
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm') {
    if (!csrf_check($_POST['csrf'] ?? '')) { http_response_code(403); die('Invalid form token.'); }

    $id        = (int)($_POST['id'] ?? 0);
    $check_in  = $_POST['check_in']  ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $room_ids  = $_POST['room_ids']  ?? [];
    $requestedRooms = filter_var($_POST['rooms_needed'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]);
    $packageStmt = $pdo->prepare("SELECT package_id FROM enquiries WHERE id=?");
    $packageStmt->execute([$id]);
    $packageId = $packageStmt->fetchColumn();
    $isRishopHomestay = $packageId === false || $packageId === null || $packageId === '';
    if (!is_array($room_ids)) $room_ids = [];
    $room_ids = array_values(array_unique(array_map('intval', $room_ids)));
    $room_ids = array_filter($room_ids, fn($x) => $x > 0);

    $err = null;
    if (!$id)                                                 $err = 'Missing enquiry.';
    elseif (!$check_in || !$check_out)                        $err = 'Please set both check-in and check-out dates.';
    elseif (strtotime($check_out) <= strtotime($check_in))    $err = 'Check-out must be after check-in.';
    elseif ($isRishopHomestay && $requestedRooms === false)  $err = 'Rooms needed must be between 1 and 6 before allocating rooms.';
    elseif ($isRishopHomestay && count($room_ids) !== $requestedRooms) $err = 'Mismatch Rooms needed and Allocate Rooms count.';
    else {
        if ($isRishopHomestay) {
            $availableRoomCount = 0;
            $activeRoomIds = $pdo->query("SELECT id FROM rooms WHERE is_active=1")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($activeRoomIds as $roomId) {
                if (is_room_available($pdo, (int)$roomId, $check_in, $check_out, $id)) {
                    $availableRoomCount++;
                }
            }
            $maxAllocatableRooms = min(6, $requestedRooms, $availableRoomCount);
            if (count($room_ids) > $maxAllocatableRooms) {
                $err = 'You can allocate no more rooms than are currently available and requested.';
            }

            foreach ($room_ids as $rid) {
                if ($err) break;
                if (!is_room_available($pdo, (int)$rid, $check_in, $check_out, $id)) {
                    $stmt = $pdo->prepare("SELECT room_number FROM rooms WHERE id=?");
                    $stmt->execute([$rid]);
                    $rn = $stmt->fetchColumn() ?: ('#' . $rid);
                    $err = "Room $rn is no longer available for those dates.";
                    break;
                }
            }
        }
    }

    if ($err) {
        $qs = http_build_query([
            'id'        => $id,
            'check_in'  => $check_in,
            'check_out' => $check_out,
            'err'       => $err,
        ]);
        redirect(SITE_URL . '/admin/confirm-booking.php?' . $qs);
    }

    // Ensure a booking_code exists (generate on first confirm)
    $stmt = $pdo->prepare("SELECT booking_code FROM enquiries WHERE id=?");
    $stmt->execute([$id]);
    $existingCode = $stmt->fetchColumn();
    if (!$existingCode) {
        $code = generate_booking_code($pdo);
        $pdo->prepare("UPDATE enquiries SET booking_code=? WHERE id=?")->execute([$code, $id]);
    }

    // Update dates + status
    if ($isRishopHomestay) {
        $pdo->prepare("UPDATE enquiries
                       SET status='confirmed', check_in=?, check_out=?, rooms_needed=?
                       WHERE id=?")
            ->execute([$check_in, $check_out, $requestedRooms, $id]);
    } else {
        $pdo->prepare("UPDATE enquiries
                       SET status='confirmed', check_in=?, check_out=?
                       WHERE id=?")
            ->execute([$check_in, $check_out, $id]);
    }

    // Replace room assignments atomically
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM booking_rooms WHERE enquiry_id=?")->execute([$id]);
        $ins = $pdo->prepare("INSERT INTO booking_rooms (enquiry_id, room_id) VALUES (?, ?)");
        foreach ($room_ids as $rid) $ins->execute([$id, (int)$rid]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        redirect(SITE_URL . '/admin/confirm-booking.php?id=' . $id . '&err=' . urlencode('Failed to assign rooms: ' . $e->getMessage()));
    }

    redirect(SITE_URL . '/admin/enquiries.php?confirmed=1');
}

// ============================================================
// GET — render the confirmation UI
// ============================================================
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/admin/enquiries.php');

$stmt = $pdo->prepare("SELECT e.*, p.title AS package_title, p.slug AS package_slug
                       FROM enquiries e
                       LEFT JOIN packages p ON p.id = e.package_id
                       WHERE e.id = ?");
$stmt->execute([$id]);
$enq = $stmt->fetch();
if (!$enq) redirect(SITE_URL . '/admin/enquiries.php');

$today     = date('Y-m-d');
$tomorrow  = date('Y-m-d', strtotime('+1 day'));
$check_in  = $_GET['check_in']  ?? $enq['check_in']  ?? $today;
$check_out = $_GET['check_out'] ?? $enq['check_out'] ?? $tomorrow;
$err       = $_GET['err'] ?? null;
$isRishopHomestay = empty($enq['package_id']);

$rooms          = $pdo->query("SELECT * FROM rooms WHERE is_active=1 ORDER BY room_number")->fetchAll();
$assignedRoomIds = get_room_ids_for_enquiry($pdo, $id);

// Determine availability + blocker per room
$roomStatus = [];
foreach ($rooms as $r) {
    $available = is_room_available($pdo, (int)$r['id'], $check_in, $check_out, $id);
    $blocker = null;
    if (!$available) {
        $bs = $pdo->prepare("SELECT e.name, e.check_in, e.check_out, e.booking_code
                             FROM booking_rooms br
                             JOIN enquiries e ON e.id = br.enquiry_id
                             WHERE e.status='confirmed' AND br.room_id=? AND e.id<>?
                               AND e.check_in < ? AND e.check_out > ?
                             ORDER BY e.check_in LIMIT 1");
        $bs->execute([(int)$r['id'], $id, $check_out, $check_in]);
        $blocker = $bs->fetch() ?: null;
    }
    $roomStatus[$r['id']] = ['available' => $available, 'blocker' => $blocker];
}

$page_title = 'Confirm Booking';
include __DIR__ . '/../includes/admin_header.php';

$nights       = max(1, (int)round((strtotime($check_out) - strtotime($check_in)) / 86400));
$rooms_needed = min(6, max(1, (int)$enq['rooms_needed']));
$rooms_input_max = 6;
?>

<div class="mb-6">
  <a href="<?= SITE_URL ?>/admin/enquiries.php" class="text-sm text-earth-500 hover:text-forest-700 inline-flex items-center gap-2">
    <i class="fa-solid fa-arrow-left text-xs"></i> Back to enquiries
  </a>
</div>

<?php if ($err): ?>
  <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
    <i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($err) ?>
  </div>
<?php endif; ?>
<?php if (!empty($_GET['updated'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity">
    <i class="fa-solid fa-circle-check mr-2"></i>Booking details updated successfully.
  </div>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-8">

  <!-- LEFT: guest & booking dates & rooms -->
  <div class="lg:col-span-2 space-y-6">

    <!-- Guest info -->
    <div class="bg-mist border border-earth-100 rounded-2xl p-6">
      <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="action" value="update">
        <div class="flex items-center justify-between mb-4">
          <div>
            <div class="text-xs uppercase tracking-widest text-earth-500">Guest</div>
            <h3 class="font-serif text-xl text-forest-900 mt-1">Booking Details</h3>
          </div>
          <?php if (!empty($enq['booking_code'])): ?>
            <div class="text-right">
              <div class="text-[10px] uppercase tracking-widest text-earth-500">Booking ID</div>
              <div class="font-mono text-gold-600 text-sm mt-1"><?= e($enq['booking_code']) ?></div>
            </div>
          <?php endif; ?>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label class="field-label" for="edit-name">Name *</label>
            <input id="edit-name" required maxlength="120" type="text" name="name" value="<?= e($enq['name']) ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-email">Email *</label>
            <input id="edit-email" required maxlength="160" type="email" name="email" value="<?= e($enq['email']) ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-phone">Phone *</label>
            <input id="edit-phone" required maxlength="30" type="tel" name="phone" value="<?= e($enq['phone']) ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-guests">Guests *</label>
            <input id="edit-guests" required min="1" type="number" name="guests" value="<?= (int)$enq['guests'] ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-check-in">Check-in</label>
            <input id="edit-check-in" type="date" name="check_in" value="<?= e($enq['check_in'] ?? '') ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-check-out">Check-out</label>
            <input id="edit-check-out" type="date" name="check_out" value="<?= e($enq['check_out'] ?? '') ?>" class="field">
          </div>
          <div>
            <label class="field-label" for="edit-rooms">Rooms needed *</label>
            <input id="edit-rooms" required min="1" max="<?= $rooms_input_max ?>" type="number" name="rooms_needed" value="<?= $rooms_needed ?>" class="field">
            <p class="mt-1 text-xs text-earth-500">Maximum request is 6. Room availability is checked when allocating rooms and confirming the booking.</p>
          </div>
          <div>
            <label class="field-label" for="edit-plan">Plan</label>
            <select id="edit-plan" name="plan" class="field">
              <option value="">Only Stay</option>
              <option value="stay" <?= $enq['plan'] === 'stay' ? 'selected' : '' ?>>Stay with Breakfast</option>
              <option value="meals" <?= $enq['plan'] === 'meals' ? 'selected' : '' ?>>Stay with Evening Snacks - Dinner - Breakfast</option>
              <option value="stay_meals" <?= $enq['plan'] === 'stay_meals' ? 'selected' : '' ?>>Stay with Lunch - Evening Snacks - Dinner - Breakfast</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="field-label" for="edit-message">Notes / Message</label>
            <textarea id="edit-message" name="message" rows="4" class="field"><?= e($enq['message'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="mt-5 flex justify-end">
          <button type="submit" class="btn-primary text-sm"><i class="fa-solid fa-floppy-disk"></i> Save Details</button>
        </div>
      </form>
    </div>

    <!-- Dates -->
    <form method="get" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="bg-mist border border-earth-100 rounded-2xl p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-serif text-lg text-forest-900">Booking Dates</h3>
        <span class="text-xs text-earth-500"><?= $nights ?> night<?= $nights===1?'':'s' ?></span>
      </div>
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="field-label">Check-in *</label>
          <input required type="date" name="check_in" value="<?= e($check_in) ?>" class="field">
        </div>
        <div>
          <label class="field-label">Check-out *</label>
          <input required type="date" name="check_out" value="<?= e($check_out) ?>" class="field">
        </div>
      </div>
      <button type="submit" class="mt-4 inline-flex items-center gap-2 text-sm px-4 py-2 rounded-full border border-forest-900 text-forest-900 hover:bg-forest-900 hover:text-mist transition">
        <i class="fa-solid fa-arrows-rotate text-xs"></i> Re-check availability
      </button>
    </form>

    <?php if ($isRishopHomestay): ?>
    <!-- Rooms — MULTI-SELECT -->
    <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="bg-mist border border-earth-100 rounded-2xl p-6" id="confirm-form">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="action" value="confirm">
      <input type="hidden" name="rooms_needed" class="confirm-rooms-needed" value="<?= $rooms_needed ?>">
      <input type="hidden" name="check_in" value="<?= e($check_in) ?>">
      <input type="hidden" name="check_out" value="<?= e($check_out) ?>">

      <div class="flex items-center justify-between mb-1">
        <h3 class="font-serif text-lg text-forest-900">Allocate Rooms</h3>
        <div class="text-xs text-earth-500">Guest requested <span class="font-medium text-forest-900"><?= $rooms_needed ?></span> room<?= $rooms_needed===1?'':'s' ?> · <span id="room-count"><?= count($assignedRoomIds) ?> / <?= $rooms_needed ?></span> selected</div>
      </div>
      <p class="text-xs text-earth-500 mb-5">
        <span class="font-medium text-forest-900"><?= date('D, M j', strtotime($check_in)) ?></span>
        → <span class="font-medium text-forest-900"><?= date('D, M j', strtotime($check_out)) ?></span>.
        Select up to <?= $rooms_needed ?> available room<?= $rooms_needed === 1 ? '' : 's' ?>.
      </p>

      <?php if (empty($rooms)): ?>
        <div class="text-sm text-earth-500 text-center py-10">
          No active rooms. <a href="<?= SITE_URL ?>/admin/rooms.php" class="text-forest-700 hover:underline">Add rooms →</a>
        </div>
      <?php else: ?>
        <div class="grid sm:grid-cols-2 gap-3">
          <?php foreach ($rooms as $r):
            $s = $roomStatus[$r['id']];
            $available = $s['available'];
            $isChecked = in_array((int)$r['id'], $assignedRoomIds, true);
          ?>
            <label class="relative flex gap-3 p-4 rounded-xl border transition <?= $available ? 'border-earth-100 hover:border-forest-500 cursor-pointer bg-mist' : 'border-earth-100 opacity-60 bg-earth-100/20 cursor-not-allowed' ?>">
              <input type="checkbox" name="room_ids[]" value="<?= (int)$r['id'] ?>"
                     class="room-checkbox mt-1 accent-forest-700 shrink-0 w-4 h-4"
                     data-available="<?= $available ? '1' : '0' ?>"
                     <?= $available ? '' : 'disabled' ?> <?= $isChecked ? 'checked' : '' ?>>
              <div class="flex-1">
                <div class="flex items-center justify-between">
                  <div class="font-medium text-forest-900"><?= e($r['room_number']) ?> · <?= e($r['name']) ?></div>
                  <?php if ($available): ?>
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-forest-100 text-forest-700 uppercase tracking-widest">Available</span>
                  <?php else: ?>
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-red-50 text-red-700 uppercase tracking-widest">Booked</span>
                  <?php endif; ?>
                </div>
                <div class="text-xs text-earth-500 mt-1"><i class="fa-solid fa-users text-[10px] mr-1"></i>Sleeps <?= (int)$r['capacity'] ?></div>
                <?php if (!$available && $s['blocker']): ?>
                  <div class="text-[11px] text-red-700 mt-1.5">
                    <?php if (!empty($s['blocker']['booking_code'])): ?>
                      <span class="font-mono"><?= e($s['blocker']['booking_code']) ?></span> ·
                    <?php endif; ?>
                    <?= e($s['blocker']['name']) ?> · <?= date('M j', strtotime($s['blocker']['check_in'])) ?>–<?= date('M j', strtotime($s['blocker']['check_out'])) ?>
                  </div>
                <?php endif; ?>
              </div>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
          <p id="confirm-rooms-warning" role="alert" aria-live="polite" hidden class="w-full text-sm text-red-700">
            Mismatch Rooms needed and Allocate Rooms count. Select the requested number of rooms before confirming.
          </p>
          <button type="submit" class="btn-primary text-sm"><i class="fa-solid fa-circle-check"></i> Confirm Booking</button>
          <a href="<?= SITE_URL ?>/admin/enquiries.php" class="px-5 py-3 rounded-full border border-earth-100 text-sm text-earth-700 hover:bg-earth-100/40">Cancel</a>
        </div>
      <?php endif; ?>
    </form>
    <?php else: ?>
    <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="bg-mist border border-earth-100 rounded-2xl p-6">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="action" value="confirm">
      <input type="hidden" name="check_in" value="<?= e($check_in) ?>">
      <input type="hidden" name="check_out" value="<?= e($check_out) ?>">
      <div class="flex flex-wrap gap-3 justify-end">
        <button type="submit" class="btn-primary text-sm"><i class="fa-solid fa-circle-check"></i> Confirm Booking</button>
        <a href="<?= SITE_URL ?>/admin/enquiries.php" class="px-5 py-3 rounded-full border border-earth-100 text-sm text-earth-700 hover:bg-earth-100/40">Cancel</a>
      </div>
    </form>
    <?php endif; ?>
  </div>

  <!-- RIGHT: summary -->
  <div>
    <div id="booking-summary-card" class="bg-forest-900 text-mist rounded-2xl p-6 sticky top-24">
      <div class="text-gold-400 text-[10px] tracking-[0.3em] uppercase">Booking Summary</div>
      <div class="font-serif text-2xl mt-2">
        <?= !empty($enq['booking_code']) ? '<span class="font-mono text-gold-400">' . e($enq['booking_code']) . '</span>' : '#' . (int)$enq['id'] ?>
      </div>
      <div class="text-sm text-mist/70 mt-1"><?= e($enq['name']) ?></div>
      <div class="mt-5 pt-5 border-t border-mist/10 space-y-3 text-sm">
        <div class="flex justify-between"><span class="text-mist/60">Check-in</span><span><?= date('M j, Y', strtotime($check_in)) ?></span></div>
        <div class="flex justify-between"><span class="text-mist/60">Check-out</span><span><?= date('M j, Y', strtotime($check_out)) ?></span></div>
        <div class="flex justify-between"><span class="text-mist/60">Nights</span><span><?= $nights ?></span></div>
        <div class="flex justify-between"><span class="text-mist/60">Guests</span><span><?= (int)$enq['guests'] ?></span></div>
        <div class="flex justify-between"><span class="text-mist/60">Rooms wanted</span><span><?= $rooms_needed ?></span></div>
        <div class="flex justify-between"><span class="text-mist/60">Plan</span><span class="text-gold-400"><?= e(plan_label($enq['plan'])) ?></span></div>
        <?php if (!empty($assignedRoomIds)):
          $curRooms = get_rooms_for_enquiry($pdo, $id); ?>
          <div class="pt-3 border-t border-mist/10">
            <div class="text-mist/60 mb-2">Current rooms</div>
            <?php foreach ($curRooms as $cr): ?>
              <div class="text-gold-400 text-xs">· <?= e($cr['room_number']) ?> — <?= e($cr['name']) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if (!empty($enq['message'])): ?>
        <div class="mt-5">
          <div class="text-[10px] uppercase tracking-widest text-mist/60 mb-1">Notes / Message</div>
          <div class="text-sm text-mist/80 leading-relaxed"><?= nl2br(e($enq['message'])) ?></div>
        </div>
      <?php endif; ?>
      <p class="text-[11px] text-mist/50 mt-4 leading-relaxed">
        Every selected room is held for the entire <?= $nights ?>-night range. No other booking can be confirmed for those rooms during these dates.
      </p>
    </div>
  </div>
</div>

<script>
  const boxes = document.querySelectorAll('.room-checkbox');
  const counter = document.getElementById('room-count');
  const roomsNeededInput = document.getElementById('edit-rooms');
  const confirmForm = document.getElementById('confirm-form');
  const confirmRoomsInput = document.querySelector('.confirm-rooms-needed');
  const confirmRoomsWarning = document.getElementById('confirm-rooms-warning');
  const requestedCount = () => Number(roomsNeededInput ? roomsNeededInput.value : <?= (int)$rooms_needed ?>);
  function updateCount(){
    let selected = 0;
    boxes.forEach(b => { if (b.checked) selected++; });
    const requested = requestedCount();
    const selectionLimit = Number.isInteger(requested) && requested >= 1 && requested <= 6
      ? requested
      : 6;
    boxes.forEach(b => {
      b.disabled = b.dataset.available !== '1' || (!b.checked && selected >= selectionLimit);
    });
    if (counter) counter.textContent = selected + ' / ' + requested;
  }
  boxes.forEach(b => b.addEventListener('change', updateCount));
  updateCount();

  if (confirmForm && roomsNeededInput && confirmRoomsInput && confirmRoomsWarning) {
    const roomCountsMatch = () => {
      const requested = requestedCount();
      return Number.isInteger(requested)
        && requested >= 1
        && requested <= 6
        && document.querySelectorAll('.room-checkbox:checked').length === requested;
    };

    confirmForm.addEventListener('submit', event => {
      if (!roomCountsMatch()) {
        event.preventDefault();
        confirmRoomsWarning.hidden = false;
        return;
      }
      confirmRoomsInput.value = String(requestedCount());
      confirmRoomsWarning.hidden = true;
    });

    const hideWarningWhenMatched = () => {
      updateCount();
      if (roomCountsMatch()) confirmRoomsWarning.hidden = true;
    };
    roomsNeededInput.addEventListener('input', hideWarningWhenMatched);
    boxes.forEach(box => box.addEventListener('change', hideWarningWhenMatched));
  }
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
