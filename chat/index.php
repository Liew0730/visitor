<?php
// chat/index.php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo  = db();
$user = current_user();
$uid  = $user['id'];
$role = $user['role'];

// Contacts: guards and owners can chat with each other; admin sees all
$contacts = $pdo->query("
    SELECT id, name, role FROM users
    WHERE id != $uid AND is_active = 1 AND role IN ('guard','owner','admin')
    ORDER BY role, name
")->fetchAll();

$with = (int)($_GET['with'] ?? ($contacts[0]['id'] ?? 0));

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg  = trim($_POST['message'] ?? '');
    $recv = (int)($_POST['receiver_id'] ?? 0);
    if ($msg && $recv) {
        $pdo->prepare('INSERT INTO chat_messages (sender_id,receiver_id,message) VALUES (?,?,?)')
            ->execute([$uid, $recv, $msg]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}

// Load messages
$msgs = [];
if ($with) {
    $msgs = $pdo->prepare("
        SELECT m.*, u.name AS sender_name
        FROM chat_messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?)
           OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.sent_at ASC LIMIT 100
    ");
    $msgs->execute([$uid, $with, $with, $uid]);
    $msgs = $msgs->fetchAll();
    // Mark as read
    $pdo->prepare('UPDATE chat_messages SET is_read=1 WHERE receiver_id=? AND sender_id=?')
        ->execute([$uid, $with]);
}

$page_title = 'Chat';
include __DIR__ . '/../includes/header.php';
?>
<script>
const APP_URL = '<?= APP_URL ?>';
const CURRENT_UID = <?= $uid ?>;
const CHAT_WITH = <?= $with ?>;
let lastMsgId = <?= $msgs ? max(array_column($msgs,'id')) : 0 ?>;
</script>

<h1 class="page-title"><i class="fa fa-comments"></i> Chat</h1>

<div class="chat-layout">
  <!-- Sidebar: contact list -->
  <div class="chat-sidebar">
    <div style="padding:.75rem 1rem;font-weight:700;border-bottom:1px solid var(--border);font-size:.9rem">Contacts</div>
    <?php foreach ($contacts as $c):
      $unread = $pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE sender_id=? AND receiver_id=? AND is_read=0');
      $unread->execute([$c['id'], $uid]);
      $unread = $unread->fetchColumn();
    ?>
    <a href="?with=<?= $c['id'] ?>"
       class="chat-contact <?= $with == $c['id'] ? 'active' : '' ?>">
      <span class="badge-role badge-role-<?= $c['role'] ?>"><?= strtoupper($c['role'][0]) ?></span>
      <?= h($c['name']) ?>
      <?php if ($unread): ?>
        <span class="badge badge-pending" style="margin-left:auto"><?= $unread ?></span>
      <?php endif; ?>
    </a>
    <?php endforeach; if (!$contacts): ?>
    <div style="padding:1rem;color:var(--muted);font-size:.9rem">No contacts available.</div>
    <?php endif; ?>
  </div>

  <!-- Chat window -->
  <div class="chat-main">
    <?php
    $contact = null;
    foreach ($contacts as $c) if ($c['id'] == $with) { $contact = $c; break; }
    ?>
    <div class="chat-header">
      <?php if ($contact): ?>
        <i class="fa fa-circle-user"></i> <?= h($contact['name']) ?>
        <span class="badge-role badge-role-<?= $contact['role'] ?>"><?= $contact['role'] ?></span>
      <?php else: ?>
        Select a contact
      <?php endif; ?>
    </div>

    <div class="chat-messages" id="chat-messages">
      <?php foreach ($msgs as $m): ?>
      <div class="msg-bubble <?= $m['sender_id'] == $uid ? 'mine' : 'theirs' ?>">
        <?= h($m['message']) ?>
        <div class="msg-meta"><?= h($m['sent_at']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($contact): ?>
    <div class="chat-input-area">
      <input type="text" id="chat-input" placeholder="Type a message…" autocomplete="off">
      <button class="btn btn-primary" onclick="sendMsg()"><i class="fa fa-paper-plane"></i></button>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
const chatBox = document.getElementById('chat-messages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

function sendMsg() {
  const input = document.getElementById('chat-input');
  const msg = input.value.trim();
  if (!msg || !CHAT_WITH) return;
  input.value = '';
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `message=${encodeURIComponent(msg)}&receiver_id=${CHAT_WITH}`
  }).then(() => pollNewMessages());
}

document.getElementById('chat-input')?.addEventListener('keydown', e => {
  if (e.key === 'Enter') sendMsg();
});

function pollNewMessages() {
  if (!CHAT_WITH) return;
  fetch(`${APP_URL}/chat/fetch.php?after=${lastMsgId}&with=${CHAT_WITH}`)
    .then(r => r.json())
    .then(data => {
      (data.messages || []).forEach(m => {
        const div = document.createElement('div');
        div.className = 'msg-bubble ' + (parseInt(m.sender_id) === CURRENT_UID ? 'mine' : 'theirs');
        div.innerHTML = escHtml(m.message) + `<div class="msg-meta">${escHtml(m.sent_at)}</div>`;
        chatBox.appendChild(div);
        lastMsgId = Math.max(lastMsgId, parseInt(m.id));
      });
      if (data.messages?.length) chatBox.scrollTop = chatBox.scrollHeight;
    });
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

setInterval(pollNewMessages, 4000);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
