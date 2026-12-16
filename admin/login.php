<?php
require_once __DIR__ . '/../includes/db.php';
// echo password_hash('N0rthfreak@2025', PASSWORD_DEFAULT); //$2y$10$7VfK3z4wnqpY1zEgXYCQy./4GC.1mx2U69qyV37KNSCSCgUNDI9Yq
// If already logged in, redirect to dashboard
if (!empty($_SESSION['admin_id'])) {
    redirect(SITE_URL . '/admin/index.php');
}

$error = '';
$answerHash = '$2y$10$rNhD2GXjbCvoZfdBaV9vrOhaXi37D2gtZUIugOYbtBZrkNPV31H/u';
$pendingAdminId = $_SESSION['admin_login_pending_id'] ?? null;
$pendingAt = $_SESSION['admin_login_pending_at'] ?? null;
$challengeActive = is_int($pendingAdminId)
    && $pendingAdminId > 0
    && is_int($pendingAt)
    && $pendingAt <= time()
    && time() - $pendingAt <= 300;

if (!$challengeActive) {
    unset($_SESSION['admin_login_pending_id'], $_SESSION['admin_login_pending_at']);
    if ($pendingAdminId !== null) {
        $error = 'Your sign-in attempt expired. Please enter your credentials again.';
    }
}

if (isset($_GET['restart'])) {
    unset($_SESSION['admin_login_pending_id'], $_SESSION['admin_login_pending_at']);
    redirect(SITE_URL . '/admin/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Session expired — please try again.';
    } else {
        $step = $_POST['step'] ?? '';
        if ($step === 'credentials') {
            unset($_SESSION['admin_login_pending_id'], $_SESSION['admin_login_pending_at']);
            $challengeActive = false;

            $u = trim($_POST['username'] ?? '');
            $p = $_POST['password'] ?? '';
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
            $stmt->execute([$u]);
            $row = $stmt->fetch();

            if ($row && password_verify($p, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_login_pending_id'] = (int)$row['id'];
                $_SESSION['admin_login_pending_at'] = time();
                $challengeActive = true;
                $error = '';
            } else {
                $error = 'Invalid username or password.';
            }
        } elseif ($step === 'answer' && $challengeActive) {
            $answer = strtolower(trim($_POST['animal'] ?? ''));
            if (password_verify($answer, $answerHash)) {
                $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id = ? LIMIT 1');
                $stmt->execute([$pendingAdminId]);
                $row = $stmt->fetch();

                if ($row) {
                    session_regenerate_id(true);
                    unset($_SESSION['admin_login_pending_id'], $_SESSION['admin_login_pending_at']);
                    $_SESSION['admin_id'] = (int)$row['id'];
                    $_SESSION['admin_username'] = $row['username'];
                    redirect(SITE_URL . '/admin/index.php');
                }

                unset($_SESSION['admin_login_pending_id'], $_SESSION['admin_login_pending_at']);
                $challengeActive = false;
                $error = 'Your admin account could not be found. Please sign in again.';
            } else {
                $error = 'That answer is incorrect. Please try again.';
            }
        } else {
            $error = 'Your sign-in attempt expired. Please enter your credentials again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<script>
tailwind.config = { theme: { extend: {
  colors: { forest:{500:'#4a7856',700:'#2d5a3d',900:'#1f3a2b'}, gold:{400:'#d9b872',500:'#c9a961'}, mist:'#faf7f2', ink:'#2a2a26', earth:{100:'#f0ebe0',500:'#8a6a3b'} },
  fontFamily: { serif:['"Playfair Display"','serif'], sans:['Inter','sans-serif'] }
}}}
</script>
</head>
<body class="font-sans min-h-screen flex items-stretch">

<!-- Left: brand pane -->
<div class="hidden lg:flex flex-1 relative overflow-hidden">
  <img src="https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?w=1600&q=85" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0 bg-gradient-to-br from-forest-900/80 via-forest-900/70 to-forest-700/60"></div>
  <div class="relative z-10 p-12 flex flex-col justify-between w-full text-mist">
    <div class="flex items-center gap-3">
      <span class="w-11 h-11 rounded-full bg-mist/10 text-gold-500 flex items-center justify-center border border-gold-500/30"><img src="<?= SITE_URL ?>/assets/pics/northfreak-round-logo.png" alt="NorthFreak round logo" class="w-full h-full rounded-full object-contain"></span>
      <span class="font-serif text-xl">NorthFreak</span>
    </div>
    <div>
      <div class="text-gold-400 text-xs tracking-[0.4em] uppercase">Admin Console</div>
      <h1 class="font-serif text-5xl mt-4 leading-tight">Welcome back,<br>host.</h1>
      <p class="mt-5 max-w-md text-mist/70 leading-relaxed">
        Manage bookings, respond to travellers, and keep the journal fresh — all from one place.
      </p>
    </div>
    <div class="text-xs text-mist/50">© <?= date('Y') ?> NorthFreak — Gangtok, West Bengal</div>
  </div>
</div>

<!-- Right: login form -->
<div class="flex-1 bg-mist flex items-center justify-center p-6 sm:p-12">
  <div class="w-full max-w-md">
    <div class="lg:hidden flex items-center gap-3 mb-10">
      <span class="w-11 h-11 rounded-full bg-forest-900 text-gold-500 flex items-center justify-center"><img src="<?= SITE_URL ?>/assets/pics/northfreak-round-logo.png" alt="NorthFreak round logo" class="w-full h-full rounded-full object-contain"></span>
      <span class="font-serif text-xl text-forest-900">NorthFreak</span>
    </div>

    <div class="text-xs uppercase tracking-[0.3em] text-earth-500">Sign in</div>
    <h2 class="font-serif text-3xl sm:text-4xl text-forest-900 mt-2">Admin access</h2>
    <p class="text-sm text-ink/60 mt-2"><?= $challengeActive ? 'Confirm your security answer to continue.' : 'Enter your credentials to continue.' ?></p>

    <?php if ($error): ?>
      <div class="mt-6 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
        <i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-8 space-y-5">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <?php if ($challengeActive): ?>
        <input type="hidden" name="step" value="answer">
        <div>
          <label for="animal" class="field-label">What is your favourite animal?</label>
          <input required autofocus id="animal" type="text" name="animal" class="field" autocomplete="off" autocapitalize="none" spellcheck="false">
        </div>
        <button type="submit" class="btn-primary w-full">
          Enter <i class="fa-solid fa-arrow-right"></i>
        </button>
      <?php else: ?>
        <input type="hidden" name="step" value="credentials">
        <div>
          <label class="field-label">Username</label>
          <input required autofocus type="text" name="username" class="field" placeholder="admin" autocomplete="username">
        </div>
        <div>
          <label for="password" class="field-label">Password</label>
          <div class="relative">
            <input required id="password" type="password" name="password" class="field pr-12" placeholder="••••••••" autocomplete="current-password">
            <button type="button" id="toggle-password" class="absolute right-3 top-1/2 -translate-y-1/2 text-earth-500 hover:text-forest-700" aria-label="Show password" aria-controls="password" aria-pressed="false">
              <i class="fa-solid fa-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn-primary w-full">
          Sign in <i class="fa-solid fa-arrow-right"></i>
        </button>
      <?php endif; ?>
    </form>

    <?php if ($challengeActive): ?>
      <a href="<?= SITE_URL ?>/admin/login.php?restart=1" class="mt-4 inline-flex text-sm text-earth-500 hover:text-forest-700">Use different credentials</a>
    <?php endif; ?>

    <?php if (!$challengeActive): ?>
    <script>
      const passwordInput = document.getElementById('password');
      const togglePassword = document.getElementById('toggle-password');
      const passwordIcon = togglePassword.querySelector('i');

      togglePassword.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        togglePassword.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        togglePassword.setAttribute('aria-pressed', String(!isVisible));
        passwordIcon.classList.toggle('fa-eye', isVisible);
        passwordIcon.classList.toggle('fa-eye-slash', !isVisible);
      });
    </script>
    <?php endif; ?>

    <a href="<?= SITE_URL ?>/index.php" class="mt-8 inline-flex items-center gap-2 text-sm text-earth-500 hover:text-forest-700">
      <i class="fa-solid fa-arrow-left text-xs"></i> Back to website
    </a>
  </div>
</div>

</body>
</html>
