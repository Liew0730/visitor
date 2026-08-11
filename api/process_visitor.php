<?php
// api/process_visitor.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$input  = json_decode(file_get_contents('php://input'), true);
$token  = $input['token'] ?? '';
$action = $input['action'] ?? '';
$gid    = current_user()['id'];
$pdo    = db();

if (!$token || !$action) { echo json_encode(['ok'=>false,'message'=>'Missing data.']); exit; }

$stmt = $pdo->prepare('SELECT * FROM visitors WHERE qr_token=? LIMIT 1');
$stmt->execute([$token]);
$v = $stmt->fetch();
if (!$v) { echo json_encode(['ok'=>false,'message'=>'Visitor not found.']); exit; }

$now = date('Y-m-d H:i:s');

if ($action === 'approve_checkin') {
    if ($v['status'] !== 'pending') { echo json_encode(['ok'=>false,'message'=>'Cannot check in: status is '.$v['status']]); exit; }
    $pdo->prepare('UPDATE visitors SET status="checked_in", checkin_at=?, approved_by=? WHERE id=?')
        ->execute([$now, $gid, $v['id']]);
    $pdo->prepare('INSERT INTO visit_logs (visitor_id,guard_id,action) VALUES (?,?,?)')
        ->execute([$v['id'],$gid,'checkin']);
    echo json_encode(['ok'=>true,'message'=>'✅ Check-in approved for '.$v['visitor_name'].'. Welcome!']);

} elseif ($action === 'approve_checkout') {
    if ($v['status'] !== 'checked_in') { echo json_encode(['ok'=>false,'message'=>'Visitor is not checked in.']); exit; }
    $pdo->prepare('UPDATE visitors SET status="checked_out", checkout_at=? WHERE id=?')
        ->execute([$now, $v['id']]);
    $pdo->prepare('INSERT INTO visit_logs (visitor_id,guard_id,action) VALUES (?,?,?)')
        ->execute([$v['id'],$gid,'checkout']);
    echo json_encode(['ok'=>true,'message'=>'✅ Check-out recorded for '.$v['visitor_name'].'. Goodbye!']);

} elseif ($action === 'deny') {
    $pdo->prepare('INSERT INTO visit_logs (visitor_id,guard_id,action,notes) VALUES (?,?,?,?)')
        ->execute([$v['id'],$gid,'denied','Denied by guard at gate']);
    echo json_encode(['ok'=>false,'message'=>'Visitor denied entry.']);

} else {
    echo json_encode(['ok'=>false,'message'=>'Unknown action.']);
}
