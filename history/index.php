<?php
// history/index.php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo  = db();
$user = current_user();
$role = $user['role'];

// Filters
$name      = trim($_GET['name']      ?? '');
$owner_f   = trim($_GET['owner']     ?? '');
$plate_f   = trim($_GET['plate']     ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to   = trim($_GET['date_to']   ?? '');

$where = ['1=1'];
$params = [];

if ($name)      { $where[] = 'v.visitor_name LIKE ?';   $params[] = "%$name%"; }
if ($owner_f)   { $where[] = 'u.name LIKE ?';            $params[] = "%$owner_f%"; }
if ($plate_f)   { $where[] = 'v.car_plate LIKE ?';       $params[] = "%$plate_f%"; }
if ($date_from) { $where[] = 'DATE(v.planned_checkin) >= ?'; $params[] = $date_from; }
if ($date_to)   { $where[] = 'DATE(v.planned_checkin) <= ?'; $params[] = $date_to; }

// Owners only see their own
if ($role === 'owner') { $where[] = 'v.owner_id = ?'; $params[] = $user['id']; }

$whereSQL = implode(' AND ', $where);

$visits = $pdo->prepare("
    SELECT v.*, u.name AS owner_name, u.house_number,
           g.name AS guard_name
    FROM visitors v
    JOIN users u ON u.id = v.owner_id
    LEFT JOIN users g ON g.id = v.approved_by
    WHERE $whereSQL
    ORDER BY v.created_at DESC
    LIMIT 200
");
$visits->execute($params);
$visits = $visits->fetchAll();

// Owner access logs
$oal_where = ['1=1'];
$oal_params = [];
if ($date_from) { $oal_where[] = 'DATE(al.logged_at) >= ?'; $oal_params[] = $date_from; }
if ($date_to)   { $oal_where[] = 'DATE(al.logged_at) <= ?'; $oal_params[] = $date_to; }
if ($role === 'owner') { $oal_where[] = 'al.owner_id = ?'; $oal_params[] = $user['id']; }
$oalSQL = implode(' AND ', $oal_where);
$oal = $pdo->prepare("
    SELECT al.*, u.name AS owner_name, u.house_number, g.name AS guard_name
    FROM owner_access_logs al
    JOIN users u ON u.id = al.owner_id
    LEFT JOIN users g ON g.id = al.guard_id
    WHERE $oalSQL
    ORDER BY al.logged_at DESC LIMIT 100
");
$oal->execute($oal_params);
$oal = $oal->fetchAll();

$page_title = 'Visit History';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title"><i class="fa fa-clock-rotate-left"></i> Visit History</h1>

<div class="card">
  <div class="card-title"><i class="fa fa-filter"></i> Filter</div>
  <form method="get" class="form-row">
    <div class="form-group"><label>Visitor Name</label><input type="text" name="name" value="<?=h($name)?>" class="form-control" placeholder="Name..."></div>
    <?php if ($role !== 'owner'): ?>
    <div class="form-group"><label>Owner Name</label><input type="text" name="owner" value="<?=h($owner_f)?>" class="form-control" placeholder="Owner..."></div>
    <?php endif; ?>
    <div class="form-group"><label>Car Plate</label><input type="text" name="plate" value="<?=h($plate_f)?>" class="form-control" placeholder="Plate..."></div>
    <div class="form-group"><label>From Date</label><input type="date" name="date_from" value="<?=h($date_from)?>" class="form-control"></div>
    <div class="form-group"><label>To Date</label><input type="date" name="date_to" value="<?=h($date_to)?>" class="form-control"></div>
    <div class="form-group" style="align-self:flex-end">
      <button class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
      <a href="<?=APP_URL?>/history/index.php" class="btn btn-secondary">Clear</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-title"><i class="fa fa-person-walking-arrow-right"></i> Visitor Log (<?=count($visits)?> records)</div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Visitor</th><th>Phone</th><th>Car Plate</th><th>Owner / Unit</th><th>Planned In</th><th>Planned Out</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>Guard</th></tr></thead>
    <tbody>
    <?php foreach($visits as $i=>$r):
      $badgeClass = match($r['status']){
        'checked_in'=>'badge-checkedin','checked_out'=>'badge-checkedout','expired'=>'badge-expired',default=>'badge-pending'
      };
    ?>
    <tr>
      <td><?=$i+1?></td>
      <td><?=h($r['visitor_name'])?></td>
      <td><?=h($r['visitor_phone'])?></td>
      <td><?=h($r['car_plate']??'–')?></td>
      <td><?=h($r['owner_name'])?> – <?=h($r['house_number'])?></td>
      <td class="text-sm"><?=h($r['planned_checkin'])?></td>
      <td class="text-sm"><?=h($r['planned_checkout'])?></td>
      <td><span class="badge <?=$badgeClass?>"><?=h($r['status'])?></span></td>
      <td class="text-sm"><?=$r['checkin_at']?h($r['checkin_at']):'–'?></td>
      <td class="text-sm"><?=$r['checkout_at']?h($r['checkout_at']):'–'?></td>
      <td class="text-sm"><?=h($r['guard_name']??'–')?></td>
    </tr>
    <?php endforeach; if(!$visits): ?>
    <tr><td colspan="11" style="text-align:center;color:var(--muted)">No records found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<?php if ($role !== 'owner' || true): ?>
<div class="card">
  <div class="card-title"><i class="fa fa-house"></i> Owner Access Log (<?=count($oal)?> records)</div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Owner Name</th><th>Unit</th><th>Action</th><th>Guard</th><th>Time</th></tr></thead>
    <tbody>
    <?php foreach($oal as $i=>$r): ?>
    <tr>
      <td><?=$i+1?></td>
      <td><?=h($r['owner_name'])?></td>
      <td><?=h($r['house_number'])?></td>
      <td><span class="badge <?=$r['action']==='entry'?'badge-checkedin':'badge-checkedout?'"><?=h($r['action'])?></span></td>
      <td><?=h($r['guard_name']??'–')?></td>
      <td class="text-sm"><?=h($r['logged_at'])?></td>
    </tr>
    <?php endforeach; if(!$oal): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--muted)">No owner access logs.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php include __DIR__.'/../includes/footer.php'; ?>
