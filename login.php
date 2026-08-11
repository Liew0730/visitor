<?php
// login.php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    $role = current_user()['role'];
    redirect(APP_URL . "/$role/dashboard.php");
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (login($email, $password)) {
        $role = current_user()['role'];
        redirect(APP_URL . "/$role/dashboard.php");
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login – <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">
      <i class="fa fa-shield-halved"></i><br>
      <span><?= APP_NAME ?></span>
      <div style="font-size:.9rem;color:#6b7280;font-weight:400;margin-top:.25rem;">Gated Community Visitor Management</div>
    </div>
    <?php if ($error): ?>
      <div class="alert alert-err"><i class="fa fa-exclamation-circle"></i> <?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="on">
      <div class="form-group">
        <label for="email"><i class="fa fa-envelope"></i> Email Address</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="you@example.com" required autofocus
               value="<?= h($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password"><i class="fa fa-lock"></i> Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-primary w-100 btn-lg mt-2">
        <i class="fa fa-right-to-bracket"></i> Sign In
      </button>
    </form>
    <div class="text-muted text-sm mt-2" style="text-align:center">
      Default Admin: admin@gated.local / Admin@1234<br>
      Default Guard: guard@gated.local / Guard@1234
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
