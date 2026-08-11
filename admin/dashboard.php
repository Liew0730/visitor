<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$owner_count    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn();
$guard_count    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='guard'")->fetchColumn();
$visitor_count  = $pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
$active_inside  = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status='checked_in'")->fetchColumn();

$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title"><i class="fa fa-gauge"></i> Admin Dashboard</h1>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fa fa-users"></i></div>
    <div><div class="stat-value"><?= $owner_count ?></div><div class="stat-label">Owners Registered</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon yellow"><i class="fa fa-shield"></i></div>
    <div><div class="stat-value"><?= $guard_count ?></div><div class="stat-label">Guards</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fa fa-person-walking-arrow-right"></i></div>
    <div><div class="stat-value"><?= $visitor_count ?></div><div class="stat-label">Total Visitors Created</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="fa fa-door-open"></i></div>
    <div><div class="stat-value"><?= $active_inside ?></div><div class="stat-label">Currently Inside</div></div>
  </div>
</div>

<div class="d-flex gap-2">
  <a href="<?= APP_URL ?>/admin/owners.php" class="btn btn-primary"><i class="fa fa-users"></i> Manage Owners</a>
  <a href="<?= APP_URL ?>/admin/guards.php" class="btn btn-warning"><i class="fa fa-shield"></i> Manage Guards</a>
  <a href="<?= APP_URL ?>/history/index.php" class="btn btn-secondary"><i class="fa fa-clock-rotate-left"></i> Full History</a>
</div>

<div class="card mt-3">
  <div class="card-title"><i class="fa fa-clock-rotate-left"></i> Recent Visits (last 10)</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Visitor</th><th>Owner / Unit</th><th>Status</th><th>Check-In</th><th>Check-Out</th></tr></thead>
      <tbody>
      <?php
      $rows = $pdo->query("
        SELECT v.*, u.name AS owner_name, u.house_number
        FROM visitors v
        JOIN users u ON u.id = v.owner_id
        ORDER BY v.created_at DESC LIMIT 10
      ")->fetchAll();
      foreach ($rows as $r):
        $status = $r['status'];
        $badgeClass = match($status) {
          'checked_in'  => 'badge-checkedin',
          'checked_out' => 'badge-checkedout',
          'expired'     => 'badge-expired',
          default       => 'badge-pending',
        };
      ?>
      <tr>
        <td><?= h($r['visitor_name']) ?><br><span class="text-muted text-sm"><?= h($r['visitor_phone']) ?></span></td>
        <td><?= h($r['owner_name']) ?> – Unit <?= h($r['house_number']) ?></td>
        <td><span class="badge <?= $badgeClass ?>"><?= h($status) ?></span></td>
        <td><?= $r['checkin_at'] ? h($r['checkin_at']) : '–' ?></td>
        <td><?= $r['checkout_at'] ? h($r['checkout_at']) : '–' ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
