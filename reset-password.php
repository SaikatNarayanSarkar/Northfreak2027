<?php
require_once __DIR__ . '/includes/db.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Referrer-Policy: no-referrer');

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (string)($_POST['token'] ?? '')
    : (string)($_GET['token'] ?? '');
$error = '';
$validToken = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Session expired — please try again.';
    } elseif (!$validToken) {
        $error = 'This reset link is invalid or has expired. Request a new one.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirmation = (string)($_POST['password_confirmation'] ?? '');

        if (strlen($password) < 12) {
            $error = 'Choose a password with at least 12 characters.';
        } elseif (!hash_equals($password, $confirmation)) {
            $error = 'The passwords do not match.';
        } else {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, user_id, expires_at FROM password_resets WHERE token_hash = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $reset = $stmt->fetch();

            $timezone = new DateTimeZone(date_default_timezone_get());
            $now = new DateTimeImmutable('now', $timezone);
            $expiresAt = $reset
                ? new DateTimeImmutable($reset['expires_at'], $timezone)
                : null;

            if (!$reset || $expiresAt <= $now) {
                if ($reset) {
                    $pdo->prepare('DELETE FROM password_resets WHERE id = ?')->execute([(int)$reset['id']]);
                }
                $pdo->commit();
                $error = 'This reset link is invalid or has expired. Request a new one.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $update->execute([$passwordHash, (int)$reset['user_id']]);
                if ($update->rowCount() !== 1) {
                    $pdo->rollBack();
                    $error = 'The admin account could not be updated. Request a new reset link.';
                } else {
                    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')
                        ->execute([(int)$reset['user_id']]);
                    $pdo->commit();
                    redirect(SITE_URL . '/admin/login.php?reset=1');
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $validToken) {
    $stmt = $pdo->prepare('SELECT expires_at FROM password_resets WHERE token_hash = ? LIMIT 1');
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();
    $timezone = new DateTimeZone(date_default_timezone_get());
    if (!$reset || new DateTimeImmutable($reset['expires_at'], $timezone) <= new DateTimeImmutable('now', $timezone)) {
        $validToken = false;
    }
}

if (!$validToken && !$error) {
    $error = 'This reset link is invalid or has expired. Request a new one.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="referrer" content="no-referrer">
<title>Choose a new password — <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
</head>
<body class="font-sans min-h-screen bg-mist flex items-center justify-center p-6">
  <main class="w-full max-w-md bg-white rounded-2xl border border-earth-100 p-8">
    <div class="text-xs uppercase tracking-[0.3em] text-earth-500">Admin access</div>
    <h1 class="font-serif text-3xl text-forest-900 mt-2">Choose a new password</h1>

    <?php if ($error): ?>
      <div role="alert" class="mt-6 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700"><?= e($error) ?></div>
      <a href="<?= SITE_URL ?>/request-password-reset.php" class="mt-6 inline-flex text-sm text-forest-700 hover:underline">Request a new link</a>
    <?php elseif ($validToken): ?>
      <p class="text-sm text-ink/60 mt-3">Choose a password with at least 12 characters.</p>
      <form method="post" class="mt-6 space-y-5">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div>
          <label for="password" class="field-label">New password</label>
          <input required minlength="12" maxlength="255" autocomplete="new-password" type="password" id="password" name="password" class="field">
        </div>
        <div>
          <label for="password_confirmation" class="field-label">Confirm new password</label>
          <input required minlength="12" maxlength="255" autocomplete="new-password" type="password" id="password_confirmation" name="password_confirmation" class="field">
        </div>
        <button type="submit" class="btn-primary w-full">Update password</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
