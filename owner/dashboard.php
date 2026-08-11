<?php
// owner/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');

$pdo  = db();
$user = current_user();
$oid  = $user['id'];

$total    = $pdo->prepare('SELECT COUNT(*) FROM visitors WHERE owner_id=?'); $total->execute([$oid]);
$total    = $total->fetchColumn();
$pending  = $pdo->prepare('SELECT COUNT(*) FROM visitors WHERE owner_id=? AND status="pending"'); $pending->execute([$oid]); $pending=$pending->fetchColumn();
$inside   = $pdo->prepare('SELECT COUNT(*) FROM visitors WHERE owner_id=? AND status="checked_in"'); $inside->execute([$oid]); $inside=$inside->fetchColumn();
$done     = $pdo->prepare('SELECT COUNT(*) FROM visitors WHERE owner_id=? AND status="checked_out"'); $done->execute([$oid]); $done=$done->fetchColumn();

// Personal QR
$oqr = $pdo->prepare('SELECT * FROM owner_qr_tokens WHERE owner_id=?');
$oqr->execute([$oid]);
$oqr = $oqr->fetch();
if (!$oqr) {
    $tok = generate_token(24);
    $pdo->prepare('INSERT INTO owner_qr_tokens (owner_id,token) VALUES (?,?)')->execute([$oid,$tok]);
    $oqr = ['token'=>$tok];
}

$recent = $pdo->prepare("
    SELECT * FROM visitors WHERE owner_id=? ORDER BY created_at DESC LIMIT 8
");
$recent->execute([$oid]);
$recent = $recent->fetchAll();

$page_title = 'Owner Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<script>const APP_URL = '<?= APP_URL ?>';</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>

<h1 class="page-title"><i class="fa fa-gauge"></i> Welcome, <?= h($user['name']) ?>
  <span class="text-muted text-sm">– Unit <?= h($user['house_number'] ?? '?') ?></span>
</h1>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-icon blue"><i class="fa fa-calendar-plus"></i></div><div><div class="stat-value"><?=$total?></div><div class="stat-label">Total Visitors</div></div></div>
  <div class="stat-card"><div class="stat-icon yellow"><i class="fa fa-hourglass-half"></i></div><div><div class="stat-value"><?=$pending?></div><div class="stat-label">Pending</div></div></div>
  <div class="stat-card"><div class="stat-icon red"><i class="fa fa-door-open"></i></div><div><div class="stat-value"><?=$inside?></div><div class="stat-label">Inside Premises</div></div></div>
  <div class="stat-card"><div class="stat-icon green"><i class="fa fa-check-circle"></i></div><div><div class="stat-value"><?=$done?></div><div class="stat-label">Checked Out</div></div></div>
</div>

<div class="d-flex gap-2 mt-2" style="flex-wrap:wrap">
  <a href="<?= APP_URL ?>/owner/visitors.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add Visitor</a>
  <button class="btn btn-secondary" onclick="showOwnerQR()"><i class="fa fa-qrcode"></i> My Personal QR</button>
  <a href="<?= APP_URL ?>/history/index.php" class="btn btn-secondary"><i class="fa fa-clock-rotate-left"></i> History</a>
</div>

<div class="card mt-3">
  <div class="card-title"><i class="fa fa-list"></i> Recent Visitors</div>
  <div class="table-wrap"><table>
    <thead><tr><th>Visitor</th><th>Phone</th><th>Car Plate</th><th>Planned Visit</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>QR</th></tr></thead>
    <tbody>
    <?php foreach($recent as $r):
      $now = new DateTime();
      $planned_out = new DateTime($r['planned_checkout']);
      $overstay = ($r['status']==='checked_in' && $now > $planned_out);
      $badgeClass = $overstay ? 'badge-overstay' : match($r['status']){
        'checked_in'=>'badge-checkedin','checked_out'=>'badge-checkedout','expired'=>'badge-expired',default=>'badge-pending'
      };
    ?>
    <tr>
      <td><?=h($r['visitor_name'])?></td>
      <td><?=h($r['visitor_phone'])?></td>
      <td><?=h($r['car_plate']??'–')?></td>
      <td class="text-sm"><?=h($r['planned_checkin'])?><br>to <?=h($r['planned_checkout'])?></td>
      <td><span class="badge <?=$badgeClass?>"><?=$overstay?'Overstay':h($r['status'])?></span></td>
      <td class="text-sm"><?=$r['checkin_at']?h($r['checkin_at']):'–'?></td>
      <td class="text-sm"><?=$r['checkout_at']?h($r['checkout_at']):'–'?></td>
      <td>
        <?php if($r['status']==='pending'): ?>
        <button class="btn btn-sm btn-primary"
          onclick="openQRModal('<?=h($r['qr_token'])?>','<?=h($r['visitor_name'])?>')">
          <i class="fa fa-qrcode"></i> QR
        </button>
        <?php else: ?>
        <span class="text-muted text-sm">–</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; if(!$recent): ?>
    <tr><td colspan="8" style="text-align:center;color:var(--muted)">No visitors yet. <a href="<?=APP_URL?>/owner/visitors.php">Add one.</a></td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<!-- QR Modal (visitor) -->
<div class="modal-overlay" id="qr-modal">
  <div class="modal">
    <button class="modal-close" onclick="closeQRModal()">&times;</button>
    <h3><i class="fa fa-qrcode"></i> Visitor QR Code</h3>
    <canvas id="qr-canvas"></canvas>
    <div id="qr-label" class="qr-info"></div>
    <div class="qr-info"><i class="fa fa-clock"></i> Valid for <?= QR_VALID_MINUTES ?> minutes from creation</div>
    <div class="mt-2 d-flex gap-1" style="justify-content:center">
      <button class="btn btn-primary btn-sm" onclick="downloadQR('visitor-qr')"><i class="fa fa-download"></i> Download</button>
      <button class="btn btn-secondary btn-sm" onclick="closeQRModal()">Close</button>
    </div>
  </div>
</div>

<!-- Owner QR Modal -->
<div class="modal-overlay" id="owner-qr-modal">
  <div class="modal">
    <button class="modal-close" onclick="document.getElementById('owner-qr-modal').classList.remove('open')">&times;</button>
    <h3><i class="fa fa-house"></i> My Personal Access QR</h3>
    <canvas id="owner-qr-canvas"></canvas>
    <div class="qr-info">Unit <?= h($user['house_number']??'') ?> – <?= h($user['name']) ?></div>
    <div class="qr-info">Show this to the guard for your own entry/exit.</div>
    <div class="mt-2 d-flex gap-1" style="justify-content:center">
      <button class="btn btn-primary btn-sm" onclick="downloadOwnerQR()"><i class="fa fa-download"></i> Download</button>
      <button class="btn btn-secondary btn-sm" onclick="document.getElementById('owner-qr-modal').classList.remove('open')">Close</button>
    </div>
  </div>
</div>

<script>
function showOwnerQR() {
  const modal = document.getElementById('owner-qr-modal');
  modal.classList.add('open');
  const canvas = document.getElementById('owner-qr-canvas');
  const payload = JSON.stringify({type:'owner',token:'<?= h($oqr['token']) ?>',name:'<?= h($user['name']) ?>',house:'<?= h($user['house_number']??'') ?>'});
  QRCode.toCanvas(canvas, payload, {width:260,margin:2}, err=>{ if(err) console.error(err); });
}
function downloadOwnerQR(){
  const canvas=document.getElementById('owner-qr-canvas');
  const a=document.createElement('a'); a.download='owner-qr.png'; a.href=canvas.toDataURL(); a.click();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
