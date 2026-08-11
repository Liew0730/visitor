<?php
// guard/dashboard.php
require_once __DIR__ . '/../includes/auth.php';
require_role('guard');

$pdo  = db();
$user = current_user();
$gid  = $user['id'];

$page_title = 'Guard Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<script>const APP_URL='<?=APP_URL?>';</script>

<h1 class="page-title"><i class="fa fa-shield-halved"></i> Guard Dashboard – <?=h($user['name'])?></h1>

<!-- Legend -->
<div class="d-flex gap-2 align-center" style="margin-bottom:1rem;flex-wrap:wrap">
  <span><span class="dot dot-green"></span> Checked Out</span>
  <span><span class="dot dot-yellow"></span> Inside Premises</span>
  <span><span class="dot dot-red"></span> Overstay</span>
</div>

<!-- Scan mode tabs -->
<div class="card">
  <div class="card-title"><i class="fa fa-qrcode"></i> Scan / Verify Visitor QR</div>
  <div class="d-flex gap-2 mb-0" style="margin-bottom:1rem">
    <button id="tab-checkin"  class="btn btn-success"  onclick="setMode('checkin')"><i class="fa fa-door-open"></i> Check-In Scan</button>
    <button id="tab-checkout" class="btn btn-secondary" onclick="setMode('checkout')"><i class="fa fa-door-closed"></i> Check-Out Scan</button>
    <button id="tab-manual"   class="btn btn-secondary" onclick="setMode('manual')"><i class="fa fa-keyboard"></i> Manual Input</button>
  </div>
  <div id="mode-label" style="font-weight:700;margin-bottom:.75rem;color:var(--success)">MODE: CHECK-IN</div>

  <!-- Camera scanner -->
  <div id="scanner-section">
    <div id="reader"></div>
    <button id="btn-start-scan" class="btn btn-primary mt-2" onclick="startScan()"><i class="fa fa-camera"></i> Start Camera</button>
    <button id="btn-stop-scan"  class="btn btn-secondary mt-2" onclick="stopScan()" style="display:none"><i class="fa fa-stop"></i> Stop Camera</button>
  </div>

  <!-- Manual input -->
  <div id="manual-section" style="display:none">
    <div class="form-group mt-2">
      <label>Paste QR Payload (JSON string)</label>
      <textarea id="manual-payload" class="form-control" rows="4" placeholder='{"type":"visitor","token":"...","visitor_name":"...",...}'></textarea>
    </div>
    <button class="btn btn-primary" onclick="submitManual()"><i class="fa fa-paper-plane"></i> Submit</button>
  </div>

  <div id="scan-result-area" class="mt-2"></div>
</div>

<!-- Visitor info confirm modal -->
<div class="modal-overlay" id="confirm-modal">
  <div class="modal" style="max-width:500px;text-align:left">
    <button class="modal-close" onclick="closeConfirmModal()">&times;</button>
    <h3 id="confirm-title">Visitor Details</h3>
    <div id="visitor-info-table" class="mt-2"></div>
    <div class="d-flex gap-2 mt-2" id="confirm-actions"></div>
  </div>
</div>

<!-- Live visitors table -->
<div class="card">
  <div class="card-title d-flex justify-between align-center">
    <span><i class="fa fa-list"></i> Today's Activity</span>
    <span class="text-sm text-muted" id="last-refresh"></span>
  </div>
  <div id="guard-live-table">
    <?php include __DIR__ . '/../api/guard_visitors_partial.php'; ?>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js" crossorigin="anonymous"></script>
<script>
let currentMode = 'checkin';
let html5QrCode = null;
let pendingPayload = null;

function setMode(m) {
  currentMode = m;
  document.getElementById('mode-label').textContent = 'MODE: ' + m.toUpperCase().replace('CHECKIN','CHECK-IN').replace('CHECKOUT','CHECK-OUT');
  document.getElementById('mode-label').style.color = m==='checkin'?'var(--success)':m==='checkout'?'var(--primary)':'var(--warning)';
  ['checkin','checkout','manual'].forEach(t => {
    document.getElementById('tab-'+t).className = 'btn ' + (t===m ? (t==='checkin'?'btn-success':t==='checkout'?'btn-primary':'btn-warning') : 'btn-secondary');
  });
  document.getElementById('scanner-section').style.display = m==='manual' ? 'none' : 'block';
  document.getElementById('manual-section').style.display  = m==='manual' ? 'block' : 'none';
  if (html5QrCode) stopScan();
}

function startScan() {
  document.getElementById('btn-start-scan').style.display = 'none';
  document.getElementById('btn-stop-scan').style.display  = 'inline-flex';
  html5QrCode = new Html5Qrcode('reader');
  html5QrCode.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: { width: 250, height: 250 } },
    qrCodeMessage => { stopScan(); handlePayload(qrCodeMessage); },
    err => {}
  ).catch(err => {
    showResult('err','Camera error: ' + err);
    document.getElementById('btn-start-scan').style.display = 'inline-flex';
    document.getElementById('btn-stop-scan').style.display  = 'none';
  });
}

function stopScan() {
  if (html5QrCode) {
    html5QrCode.stop().catch(()=>{});
    html5QrCode = null;
  }
  document.getElementById('btn-start-scan').style.display = 'inline-flex';
  document.getElementById('btn-stop-scan').style.display  = 'none';
}

function submitManual() {
  const raw = document.getElementById('manual-payload').value.trim();
  if (!raw) return;
  handlePayload(raw);
}

function handlePayload(raw) {
  let data;
  try { data = JSON.parse(raw); } catch(e) {
    showResult('err','Invalid QR payload – not valid JSON.'); return;
  }
  pendingPayload = raw;

  if (data.type === 'owner') {
    // Owner personal QR
    fetch(`${APP_URL}/api/verify_owner.php`, {
      method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({token: data.token})
    }).then(r=>r.json()).then(res => {
      if (!res.ok) { showResult('err', res.message); return; }
      const o = res.owner;
      showConfirmModal(
        'Owner Access',
        [['Name', o.name],['Unit', o.house_number],['Phone', o.phone||'–']],
        () => approveOwner(data.token, o.id),
        null
      );
    });
    return;
  }

  if (data.type !== 'visitor' || !data.token) {
    showResult('err','Unrecognised QR type.'); return;
  }

  fetch(`${APP_URL}/api/verify_visitor.php`, {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({token: data.token, mode: currentMode})
  }).then(r=>r.json()).then(res => {
    if (!res.ok) { showResult('err', res.message); return; }
    const v = res.visitor;
    const rows = [
      ['Visitor Name', v.visitor_name],
      ['Phone',        v.visitor_phone],
      ['Car Plate',    v.car_plate||'–'],
      ['Purpose',      v.purpose||'–'],
      ['Owner / Unit', v.owner_name + ' – Unit ' + v.house_number],
      ['Planned In',   v.planned_checkin],
      ['Planned Out',  v.planned_checkout],
    ];
    const action = currentMode === 'checkin' ? 'approve_checkin' : 'approve_checkout';
    showConfirmModal(
      currentMode==='checkin' ? 'Confirm Check-In' : 'Confirm Check-Out',
      rows,
      () => approveVisitor(data.token, action),
      () => denyVisitor(data.token)
    );
  });
}

function showConfirmModal(title, rows, onApprove, onDeny) {
  document.getElementById('confirm-title').textContent = title;
  let html = '<table style="width:100%;font-size:.92rem">';
  rows.forEach(([k,v]) => {
    html += `<tr><td style="font-weight:700;padding:.3rem .5rem;white-space:nowrap">${k}</td><td style="padding:.3rem .5rem">${v||'–'}</td></tr>`;
  });
  html += '</table>';
  document.getElementById('visitor-info-table').innerHTML = html;
  const acts = document.getElementById('confirm-actions');
  acts.innerHTML = '';
  const approveBtn = document.createElement('button');
  approveBtn.className = 'btn btn-success';
  approveBtn.innerHTML = '<i class="fa fa-check"></i> Approve';
  approveBtn.onclick = () => { closeConfirmModal(); onApprove(); };
  acts.appendChild(approveBtn);
  if (onDeny) {
    const denyBtn = document.createElement('button');
    denyBtn.className = 'btn btn-danger';
    denyBtn.innerHTML = '<i class="fa fa-times"></i> Deny';
    denyBtn.onclick = () => { closeConfirmModal(); onDeny(); };
    acts.appendChild(denyBtn);
  }
  const cancelBtn = document.createElement('button');
  cancelBtn.className = 'btn btn-secondary';
  cancelBtn.innerHTML = 'Cancel';
  cancelBtn.onclick = closeConfirmModal;
  acts.appendChild(cancelBtn);
  document.getElementById('confirm-modal').classList.add('open');
}

function closeConfirmModal() {
  document.getElementById('confirm-modal').classList.remove('open');
}

function approveVisitor(token, action) {
  fetch(`${APP_URL}/api/process_visitor.php`, {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({token, action})
  }).then(r=>r.json()).then(res => {
    showResult(res.ok?'ok':'err', res.message);
    refreshTable();
  });
}

function denyVisitor(token) {
  fetch(`${APP_URL}/api/process_visitor.php`, {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({token, action:'deny'})
  }).then(r=>r.json()).then(res => {
    showResult('err','Visitor DENIED. ' + res.message);
    refreshTable();
  });
}

function approveOwner(token, ownerId) {
  fetch(`${APP_URL}/api/process_owner.php`, {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({token})
  }).then(r=>r.json()).then(res => {
    showResult(res.ok?'ok':'err', res.message);
    refreshTable();
  });
}

function showResult(type, msg) {
  const area = document.getElementById('scan-result-area');
  area.innerHTML = `<div class="scan-result ${type}"><i class="fa fa-${type==='ok'?'check-circle':'exclamation-circle'}"></i> ${msg}</div>`;
  setTimeout(() => { area.innerHTML = ''; }, 8000);
}

function refreshTable() {
  fetch(`${APP_URL}/api/guard_visitors.php`)
    .then(r=>r.text())
    .then(html => {
      document.getElementById('guard-live-table').innerHTML = html;
      document.getElementById('last-refresh').textContent = 'Refreshed: ' + new Date().toLocaleTimeString();
    });
}

// Auto-refresh every 30 s
setInterval(refreshTable, 30000);
document.getElementById('last-refresh').textContent = 'Refreshed: ' + new Date().toLocaleTimeString();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
