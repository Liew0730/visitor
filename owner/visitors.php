<?php
// owner/visitors.php
require_once __DIR__ . '/../includes/auth.php';
require_role('owner');

$pdo  = db();
$user = current_user();
$oid  = $user['id'];

// Create visitor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $vname    = trim($_POST['visitor_name'] ?? '');
    $vphone   = trim($_POST['visitor_phone'] ?? '');
    $vplate   = trim($_POST['car_plate'] ?? '');
    $purpose  = trim($_POST['purpose'] ?? '');
    $p_in     = trim($_POST['planned_checkin'] ?? '');
    $p_out    = trim($_POST['planned_checkout'] ?? '');

    if (!$vname || !$vphone || !$p_in || !$p_out) {
        flash('err', 'Visitor name, phone, planned check-in and check-out are required.');
    } elseif ($p_out <= $p_in) {
        flash('err', 'Planned check-out must be after check-in.');
    } else {
        $token     = generate_token(32);
        $qr_exp    = (new DateTime())->modify('+' . QR_VALID_MINUTES . ' minutes')->format('Y-m-d H:i:s');

        $payload = json_encode([
            'type'         => 'visitor',
            'token'        => $token,
            'owner_name'   => $user['name'],
            'house'        => $user['house_number'],
            'visitor_name' => $vname,
            'phone'        => $vphone,
            'car_plate'    => $vplate,
            'purpose'      => $purpose,
            'plan_in'      => $p_in,
            'plan_out'     => $p_out,
            'qr_expires'   => $qr_exp,
        ]);

        $stmt = $pdo->prepare('INSERT INTO visitors
            (owner_id,visitor_name,visitor_phone,car_plate,purpose,planned_checkin,planned_checkout,qr_token,qr_expires_at)
            VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$oid,$vname,$vphone,$vplate,$purpose,$p_in,$p_out,$payload,$qr_exp]);
        $new_id = $pdo->lastInsertId();
        flash('ok', "Visitor '$vname' created. Click QR to get the code.");
    }
    redirect(APP_URL . '/owner/visitors.php');
}

// Delete visitor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM visitors WHERE id=? AND owner_id=?')->execute([$id, $oid]);
    flash('ok', 'Visitor deleted.');
    redirect(APP_URL . '/owner/visitors.php');
}

$search = trim($_GET['s'] ?? '');
$sq     = $search ? '%' . $search . '%' : '%';
$visitors = $pdo->prepare("
    SELECT * FROM visitors WHERE owner_id=?
    AND (visitor_name LIKE ? OR visitor_phone LIKE ? OR car_plate LIKE ?)
    ORDER BY created_at DESC
");
$visitors->execute([$oid, $sq, $sq, $sq]);
$visitors = $visitors->fetchAll();

$page_title = 'My Visitors';
include __DIR__ . '/../includes/header.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
<script>const APP_URL='<?=APP_URL?>';</script>

<h1 class="page-title"><i class="fa fa-person-walking-arrow-right"></i> My Visitors</h1>

<div class="card">
  <div class="card-title"><i class="fa fa-plus"></i> Register New Visitor</div>
  <form method="post">
    <input type="hidden" name="action" value="create">
    <div class="form-row">
      <div class="form-group">
        <label>Visitor Name *</label>
        <input type="text" name="visitor_name" class="form-control" required placeholder="Full name">
      </div>
      <div class="form-group">
        <label>Visitor Phone *</label>
        <input type="text" name="visitor_phone" class="form-control" required placeholder="01X-XXXXXXX">
      </div>
      <div class="form-group">
        <label>Car Plate (optional)</label>
        <input type="text" name="car_plate" class="form-control" placeholder="WXX 1234">
      </div>
      <div class="form-group">
        <label>Purpose of Visit</label>
        <input type="text" name="purpose" class="form-control" placeholder="Delivery / Guest / etc.">
      </div>
      <div class="form-group">
        <label>Planned Check-In *</label>
        <input type="datetime-local" name="planned_checkin" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Planned Check-Out *</label>
        <input type="datetime-local" name="planned_checkout" class="form-control" required>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-user-plus"></i> Register &amp; Get QR</button>
  </form>
</div>

<div class="card">
  <div class="card-title d-flex justify-between align-center">
    <span><i class="fa fa-list"></i> Visitor Records (<?= count($visitors) ?>)</span>
    <form method="get" class="d-flex gap-1">
      <input type="text" name="s" value="<?= h($search) ?>" class="form-control" style="width:200px" placeholder="Search…">
      <button class="btn btn-secondary btn-sm"><i class="fa fa-search"></i></button>
    </form>
  </div>
  <div class="table-wrap"><table>
    <thead>
      <tr><th>Name</th><th>Phone</th><th>Car Plate</th><th>Purpose</th><th>Planned In/Out</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>QR</th><th>Del</th></tr>
    </thead>
    <tbody>
    <?php foreach($visitors as $r):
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
      <td><?=h($r['purpose']??'–')?></td>
      <td class="text-sm"><?=h($r['planned_checkin'])?><br>→ <?=h($r['planned_checkout'])?></td>
      <td><span class="badge <?=$badgeClass?>"><?=$overstay?'Overstay':h($r['status'])?></span></td>
      <td class="text-sm"><?=$r['checkin_at']?h($r['checkin_at']):'–'?></td>
      <td class="text-sm"><?=$r['checkout_at']?h($r['checkout_at']):'–'?></td>
      <td>
        <?php if(in_array($r['status'],['pending','checked_in'])): ?>
        <button class="btn btn-sm btn-primary"
          data-token='<?=htmlspecialchars($r['qr_token'],ENT_QUOTES)?>'
          data-name="<?=h($r['visitor_name'])?>"
          onclick="openVisitorQR(this)">
          <i class="fa fa-qrcode"></i> QR
        </button>
        <?php else: ?>–<?php endif; ?>
      </td>
      <td>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?=$r['id']?>">
          <button class="btn btn-sm btn-danger"
                  data-confirm="Delete visitor '<?=h($r['visitor_name'])?>'?">
            <i class="fa fa-trash"></i>
          </button>
        </form>
      </td>
    </tr>
    <?php endforeach; if(!$visitors): ?>
    <tr><td colspan="10" style="text-align:center;color:var(--muted)">No visitors found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<!-- QR Modal -->
<div class="modal-overlay" id="qr-modal">
  <div class="modal">
    <button class="modal-close" onclick="closeQRModal()">&times;</button>
    <h3><i class="fa fa-qrcode"></i> Visitor QR Code</h3>
    <p class="text-muted text-sm" style="margin-bottom:.5rem">
      Unit: <strong><?=h($user['house_number']??'')?></strong> – <?=h($user['name'])?>
    </p>
    <canvas id="qr-canvas"></canvas>
    <div id="qr-label" class="qr-info"></div>
    <div class="qr-info"><i class="fa fa-clock"></i> QR valid for <?=QR_VALID_MINUTES?> minutes from creation time.</div>
    <div class="mt-2 d-flex gap-1" style="justify-content:center">
      <button class="btn btn-primary btn-sm" onclick="downloadQR('visitor-qr')"><i class="fa fa-download"></i> Download</button>
      <button class="btn btn-secondary btn-sm" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
      <button class="btn btn-secondary btn-sm" onclick="closeQRModal()">Close</button>
    </div>
  </div>
</div>

<script>
function openVisitorQR(btn) {
  const token = btn.getAttribute('data-token');
  const name  = btn.getAttribute('data-name');
  openQRModal(token, 'Visitor: ' + name);
}
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
