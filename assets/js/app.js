/* assets/js/app.js */

// Auto-dismiss alerts after 5 s
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => { el.style.transition = 'opacity .5s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 500); }, 5000);
});

// QR modal helpers
function openQRModal(token, label) {
  const overlay = document.getElementById('qr-modal');
  if (!overlay) return;
  overlay.classList.add('open');
  const canvas = document.getElementById('qr-canvas');
  if (canvas && window.QRCode) {
    canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
    QRCode.toCanvas(canvas, token, { width: 260, margin: 2 }, function(err){
      if (err) console.error(err);
    });
  }
  const lbl = document.getElementById('qr-label');
  if (lbl) lbl.textContent = label || '';
}

function closeQRModal() {
  const overlay = document.getElementById('qr-modal');
  if (overlay) overlay.classList.remove('open');
}

// Download QR as PNG
function downloadQR(filename) {
  const canvas = document.getElementById('qr-canvas');
  if (!canvas) return;
  const link = document.createElement('a');
  link.download = (filename || 'qr') + '.png';
  link.href = canvas.toDataURL('image/png');
  link.click();
}

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// Live chat polling (used on chat page)
let chatLastId = 0;
function pollChat(receiverId) {
  fetch(`${APP_URL}/chat/fetch.php?after=${chatLastId}&with=${receiverId}`)
    .then(r => r.json())
    .then(data => {
      if (!data.messages) return;
      const box = document.getElementById('chat-messages');
      data.messages.forEach(m => {
        const div = document.createElement('div');
        div.className = 'msg-bubble ' + (m.is_mine ? 'mine' : 'theirs');
        div.innerHTML = `${escHtml(m.message)}<div class="msg-meta">${escHtml(m.sent_at)}</div>`;
        box.appendChild(div);
        chatLastId = Math.max(chatLastId, parseInt(m.id));
      });
      if (data.messages.length) box.scrollTop = box.scrollHeight;
    }).catch(() => {});
}

function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Guard live table refresh
function pollGuardTable() {
  const tbl = document.getElementById('guard-live-table');
  if (!tbl) return;
  fetch(`${APP_URL}/api/guard_visitors.php`)
    .then(r => r.text())
    .then(html => { tbl.innerHTML = html; });
}

// Declare APP_URL as JS var (injected inline where needed)
