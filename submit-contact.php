<?php
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/contact.php');
if (!csrf_check($_POST['csrf'] ?? '')) die('Invalid form token.');

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');

if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$message) {
    die('Please provide valid name, email and message.');
}

// Store contact messages as generic enquiries (no package_id, no dates)
$stmt = $pdo->prepare("INSERT INTO enquiries (package_id, name, email, phone, guests, message, status)
                       VALUES (NULL, ?, ?, ?, 1, ?, 'pending')");
$stmt->execute([$name, $email, $phone ?: '-', $message]);

redirect(SITE_URL . '/contact.php?sent=1');
