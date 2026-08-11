<?php
// includes/header.php
// Usage: include with $page_title set.
$user = current_user();
$role = $user['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title ?? APP_NAME) ?> – <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="role-<?= h($role) ?>">
<nav class="topbar">
  <div class="topbar-brand"><i class="fa fa-shield-halved"></i> <?= APP_NAME ?></div>
  <?php if ($user): ?>
  <div class="topbar-links">
    <?php if ($role === 'admin'): ?>
      <a href="<?= APP_URL ?>/admin/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/admin/owners.php"><i class="fa fa-users"></i> Owners</a>
      <a href="<?= APP_URL ?>/history/index.php"><i class="fa fa-clock-rotate-left"></i> History</a>
    <?php elseif ($role === 'owner'): ?>
      <a href="<?= APP_URL ?>/owner/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/owner/visitors.php"><i class="fa fa-person-walking-arrow-right"></i> Visitors</a>
      <a href="<?= APP_URL ?>/history/index.php"><i class="fa fa-clock-rotate-left"></i> History</a>
    <?php elseif ($role === 'guard'): ?>
      <a href="<?= APP_URL ?>/guard/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/history/index.php"><i class="fa fa-clock-rotate-left"></i> History</a>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/chat/index.php"><i class="fa fa-comments"></i> Chat</a>
    <a href="<?= APP_URL ?>/logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> Logout</a>
    <span class="topbar-user"><i class="fa fa-circle-user"></i> <?= h($user['name']) ?></span>
  </div>
  <?php endif; ?>
</nav>
<main class="container">
<?php
$flash_ok  = get_flash('ok');
$flash_err = get_flash('err');
if ($flash_ok)  echo '<div class="alert alert-ok"><i class="fa fa-check-circle"></i> ' . h($flash_ok) . '</div>';
if ($flash_err) echo '<div class="alert alert-err"><i class="fa fa-exclamation-circle"></i> ' . h($flash_err) . '</div>';
?>
