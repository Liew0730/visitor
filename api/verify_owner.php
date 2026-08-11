<?php
// api/verify_owner.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['token'] ?? '';
$pdo   = db();

$stmt = $pdo->prepare('SELECT oq.*, u.name, u.house_number, u.phone FROM owner_qr_tokens oq JOIN users u ON u.id=oq.owner_id WHERE oq.token=? LIMIT 1');
$stmt->execute([$token]);
$row = $stmt->fetch();

if (!$row) { echo json_encode(['ok'=>false,'message'=>'Owner QR not recognised.']); exit; }
echo json_encode(['ok'=>true,'owner'=>$row]);
