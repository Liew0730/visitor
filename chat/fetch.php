<?php
// chat/fetch.php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

$pdo   = db();
$uid   = current_user()['id'];
$with  = (int)($_GET['with']  ?? 0);
$after = (int)($_GET['after'] ?? 0);

if (!$with) { echo json_encode(['messages'=>[]]); exit; }

$stmt = $pdo->prepare("
    SELECT m.id, m.sender_id, m.message, m.sent_at, u.name AS sender_name
    FROM chat_messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.id > ?
      AND ((m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?))
    ORDER BY m.sent_at ASC LIMIT 50
");
$stmt->execute([$after, $uid, $with, $with, $uid]);
$msgs = $stmt->fetchAll();

// Mark received messages as read
$pdo->prepare('UPDATE chat_messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0')
    ->execute([$with, $uid]);

echo json_encode(['messages' => $msgs]);
