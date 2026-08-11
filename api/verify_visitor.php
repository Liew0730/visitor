<?php
// api/verify_visitor.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['token'] ?? '';
$mode  = $input['mode'] ?? 'checkin';

if (!$token) { echo json_encode(['ok'=>false,'message'=>'No token provided.']); exit; }

$pdo  = db();
$stmt = $pdo->prepare("
    SELECT v.*, u.name AS owner_name, u.house_number
    FROM visitors v
    JOIN users u ON u.id = v.owner_id
    WHERE v.qr_token = ? LIMIT 1
");
$stmt->execute([$token]);
$v = $stmt->fetch();

if (!$v) { echo json_encode(['ok'=>false,'message'=>'QR code not found in system.']); exit; }

// Check QR expiry (only matters before first check-in)
if ($v['status'] === 'pending') {
    $exp = new DateTime($v['qr_expires_at']);
    if (new DateTime() > $exp) {
        $pdo->prepare('UPDATE visitors SET status="expired" WHERE id=?')->execute([$v['id']]);
        echo json_encode(['ok'=>false,'message'=>'QR code has expired (valid for '.QR_VALID_MINUTES.' minutes only).']); exit;
    }
}

if ($mode === 'checkin') {
    if ($v['status'] === 'checked_in')  { echo json_encode(['ok'=>false,'message'=>'Visitor already checked in.']); exit; }
    if ($v['status'] === 'checked_out') { echo json_encode(['ok'=>false,'message'=>'Visitor already checked out. QR cannot be reused.']); exit; }
    if ($v['status'] === 'expired')     { echo json_encode(['ok'=>false,'message'=>'QR code is expired.']); exit; }
} elseif ($mode === 'checkout') {
    if ($v['status'] === 'pending')     { echo json_encode(['ok'=>false,'message'=>'Visitor has not checked in yet.']); exit; }
    if ($v['status'] === 'checked_out') { echo json_encode(['ok'=>false,'message'=>'Visitor has already checked out.']); exit; }
    if ($v['status'] === 'expired')     { echo json_encode(['ok'=>false,'message'=>'QR code is expired.']); exit; }
}

echo json_encode(['ok'=>true,'visitor'=>$v]);
