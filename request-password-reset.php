<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/password_reset.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Session expired — please try again.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([ADMIN_RESET_EMAIL]);
        $admin = $stmt->fetch();

        if ($admin) {
            $now = new DateTimeImmutable('now');
            $nowString = $now->format('Y-m-d H:i:s');

            $pdo->beginTransaction();
            $active = $pdo->prepare('SELECT id FROM password_resets WHERE user_id = ? AND expires_at > ? LIMIT 1 FOR UPDATE');
            $active->execute([(int)$admin['id'], $nowString]);

            if (!$active->fetch()) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expiresAt = $now->modify('+10 minutes')->format('Y-m-d H:i:s');

                $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([(int)$admin['id']]);
                $insert = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
                $insert->execute([(int)$admin['id'], $tokenHash, $expiresAt]);
                $pdo->commit();

                $resetUrl = SITE_URL . '/reset-password.php?token=' . rawurlencode($token);
                $subject = 'NorthFreak admin password reset';
                $body = "A password reset was requested for your NorthFreak admin account.\n\n"
                    . "Use this link within 10 minutes to choose a new password:\n"
                    . $resetUrl . "\n\n"
                    . "If you did not request this, you can ignore this email.";
                $headers = "From: NorthFreak <" . ADMIN_RESET_EMAIL . ">\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n";

                $mailWarning = null;
                set_error_handler(static function (int $severity, string $message) use (&$mailWarning): bool {
                    if ($severity !== E_WARNING) {
                        return false;
                    }
                    $mailWarning = $message;
                    return true;
                }, E_WARNING);
                try {
                    $mailSent = mail(ADMIN_RESET_RECIPIENT, $subject, $body, $headers);

if ($mailSent) {
    error_log('Password reset email sent successfully');
} else {
    error_log('Password reset email failed');
}
                } finally {
                    restore_error_handler();
                }

                if (!$mailSent) {
                    $pdo->prepare('DELETE FROM password_resets WHERE token_hash = ?')->execute([$tokenHash]);
                    error_log('NorthFreak password reset email could not be sent: ' . ($mailWarning ?? 'mail() returned false.'));
                    $error = 'We could not send the reset email right now. Please try again later.';
                }
            } else {
                $pdo->commit();
            }

            if (!$error) {
                $message = 'If the admin account is available, a password reset link has been sent to ' . ADMIN_RESET_RECIPIENT . '.';
            }
        } else {
            $message = 'If the admin account is available, a password reset link has been sent to ' . ADMIN_RESET_RECIPIENT . '.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="referrer" content="no-referrer">
<title>Reset password — <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
</head>
<body class="font-sans min-h-screen bg-mist flex items-center justify-center p-6">
  <main class="w-full max-w-md bg-white rounded-2xl border border-earth-100 p-8">
    <div class="text-xs uppercase tracking-[0.3em] text-earth-500">Admin access</div>
    <h1 class="font-serif text-3xl text-forest-900 mt-2">Reset password</h1>
    <p class="text-sm text-ink/60 mt-3">We’ll send a one-time reset link to <?= e(ADMIN_RESET_RECIPIENT) ?>. The link expires in 10 minutes.</p>

    <?php if ($error): ?>
      <div role="alert" class="mt-6 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($message): ?>
      <div role="status" class="mt-6 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-700"><?= e($message) ?></div>
    <?php else: ?>
      <form method="post" class="mt-6">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn-primary w-full">Send reset link</button>
      </form>
    <?php endif; ?>

    <a href="<?= SITE_URL ?>/admin/login.php" class="mt-6 inline-flex text-sm text-earth-500 hover:text-forest-700">Back to sign in</a>
  </main>
</body>
</html>
