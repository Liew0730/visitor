<?php
// api/process_owner.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['token'] ?? '';
$gid   = current_user()['id'];
$pdo   = db();

$stmt = $pdo->prepare('SELECT * FROM owner_qr_tokens WHERE token=? LIMIT 1');
$stmt->execute([$token]);
$oqr = $stmt->fetch();
if (!$oqr) { echo json_encode(['ok'=>false,'message'=>'Token not found.']); exit; }

// Determine if entry or exit (toggle based on last log)
$last = $pdo->prepare('SELECT action FROM owner_access_logs WHERE owner_id=? ORDER BY logged_at DESC LIMIT 1');
$last->execute([$oqr['owner_id']]);
$last = $last->fetchColumn();

$action = (!$last || $last === 'exit') ? 'entry' : 'exit';
$pdo->prepare('INSERT INTO owner_access_logs (owner_id,guard_id,action) VALUES (?,?,?)')->execute([$oqr['owner_id'],$gid,$action]);

$owner = $pdo->prepare('SELECT name,house_number FROM users WHERE id=?');
$owner->execute([$oqr['owner_id']]);
$owner = $owner->fetch();

$verb = $action === 'entry' ? 'entered' : 'exited';
echo json_encode(['ok'=>true,'message'=>"✅ Owner {$owner['name']} (Unit {$owner['house_number']}) $verb the premises."]);
