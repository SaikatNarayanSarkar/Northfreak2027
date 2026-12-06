<?php
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(SITE_URL . '/packages.php');
}
if (!csrf_check($_POST['csrf'] ?? '')) {
    die('Invalid form token.');
}

$package_id  = !empty($_POST['package_id']) ? (int)$_POST['package_id'] : null;
$name        = trim($_POST['name'] ?? '');
$email       = trim($_POST['email'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$check_in    = !empty($_POST['check_in'])  ? $_POST['check_in']  : null;
$check_out   = !empty($_POST['check_out']) ? $_POST['check_out'] : null;
$guests      = max(1, (int)($_POST['guests'] ?? 1));
$roomsInput = trim($_POST['rooms_needed'] ?? '');
$rooms_needed = $roomsInput === ''
    ? 1
    : filter_var($roomsInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]);
$plan        = $_POST['plan'] ?? null;
$message     = trim($_POST['message'] ?? '');

if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone) {
    die('Please provide a valid name, email and phone.');
}
if ($rooms_needed === false) {
    die('Rooms needed must be a whole number between 1 and 6.');
}
if (($check_in === null) !== ($check_out === null)) {
    die('Enter both stay dates, or leave both blank.');
}
if ($check_in && $check_out) {
    $isValidDate = static function (string $value): bool {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false && $date->format('Y-m-d') === $value
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    };
    if (!$isValidDate($check_in) || !$isValidDate($check_out) || $check_out <= $check_in) {
        die('Enter valid stay dates, with check-out after check-in.');
    }
    $availableRooms = min(6, count_available_rooms($pdo, $check_in, $check_out));
    if ($rooms_needed > $availableRooms) {
        die("Rooms needed cannot exceed the $availableRooms available room(s) for these dates.");
    }
}
if ($plan !== null && !in_array($plan, ['stay','meals','stay_meals'], true)) {
    $plan = null;
}

$stmt = $pdo->prepare("INSERT INTO enquiries
    (package_id, name, email, phone, check_in, check_out, guests, rooms_needed, plan, message, status)
    VALUES (?,?,?,?,?,?,?,?,?,?, 'pending')");
$stmt->execute([$package_id, $name, $email, $phone, $check_in, $check_out, $guests, $rooms_needed, $plan, $message]);

// Redirect back to package page with success flag
if ($package_id) {
    $slug = $pdo->prepare("SELECT slug FROM packages WHERE id=?");
    $slug->execute([$package_id]);
    $s = $slug->fetchColumn();
    if ($s) {
        redirect(SITE_URL . '/package-detail.php?slug=' . urlencode($s) . '&sent=1');
    }
}
redirect(SITE_URL . '/packages.php?sent=1');
