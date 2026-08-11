<?php
// admin/owners.php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();

// Create owner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $name   = trim($_POST['name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    $house  = trim($_POST['house_number'] ?? '');
    $pass   = $_POST['password'] ?? '';

    if (!$name || !$email || !$pass || !$house) {
        flash('err', 'Name, email, house number and password are required.');
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            flash('err', 'Email already in use.');
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, house_number) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$name, $email, $hash, 'owner', $phone, $house]);
            flash('ok', "Owner '$name' created.");
        }
    }
    redirect(APP_URL . '/admin/owners.php');
}

// Delete owner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM users WHERE id = ? AND role = ?')->execute([$id, 'owner']);
    flash('ok', 'Owner deleted.');
    redirect(APP_URL . '/admin/owners.php');
}

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $id  = (int)($_POST['id'] ?? 0);
    $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = "owner"')->execute([$id]);
    redirect(APP_URL . '/admin/owners.php');
}

$owners = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM visitors v WHERE v.owner_id = u.id) AS visitor_count
    FROM users u WHERE u.role='owner' ORDER BY u.created_at DESC
")->fetchAll();

$page_title = 'Manage Owners';
include __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title"><i class="fa fa-users"></i> Manage Owners</h1>

<div class="card">
  <div class="card-title"><i class="fa fa-user-plus"></i> Add New Owner</div>
  <form method="post">
    <input type="hidden" name="action" value="create">
    <div class="form-row">
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="Ahmad bin Ali">
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" class="form-control" required placeholder="owner@email.com">
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone" class="form-control" placeholder="01X-XXXXXXX">
      </div>
      <div class="form-group">
        <label>House / Unit Number *</label>
        <input type="text" name="house_number" class="form-control" required placeholder="A-12-3">
      </div>
      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" class="form-control" required placeholder="Min 8 chars">
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Create Owner</button>
  </form>
</div>

<div class="card">
  <div class="card-title"><i class="fa fa-list"></i> Owner Accounts (<?= count($owners) ?>)</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Unit</th><th>Visitors</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($owners as $i => $o): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= h($o['name']) ?></td>
        <td><?= h($o['email']) ?></td>
        <td><?= h($o['phone'] ?? '–') ?></td>
        <td><?= h($o['house_number'] ?? '–') ?></td>
        <td><span class="badge badge-pending"><?= $o['visitor_count'] ?></span></td>
        <td>
          <?php if ($o['is_active']): ?>
            <span class="badge badge-checkedout">Active</span>
          <?php else: ?>
            <span class="badge badge-expired">Inactive</span>
          <?php endif; ?>
        </td>
        <td class="text-sm"><?= h($o['created_at']) ?></td>
        <td class="d-flex gap-1">
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $o['id'] ?>">
            <button type="submit" class="btn btn-sm btn-warning">
              <?= $o['is_active'] ? 'Disable' : 'Enable' ?>
            </button>
          </form>
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $o['id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger"
                    data-confirm="Delete owner '<?= h($o['name']) ?>'? All their visitor records will also be deleted.">
              <i class="fa fa-trash"></i>
            </button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$owners): ?><tr><td colspan="9" style="text-align:center;color:var(--muted)">No owners yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
