<?php
// admin/guards.php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $pass  = $_POST['password'] ?? '';
        if (!$name || !$email || !$pass) { flash('err','Name, email and password required.'); }
        else {
            $c = $pdo->prepare('SELECT id FROM users WHERE email=?'); $c->execute([$email]);
            if ($c->fetch()) { flash('err','Email already in use.'); }
            else {
                $pdo->prepare('INSERT INTO users (name,email,password,role,phone) VALUES (?,?,?,?,?)')
                    ->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT),'guard',$phone]);
                flash('ok',"Guard '$name' created.");
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id']??0);
        $pdo->prepare('DELETE FROM users WHERE id=? AND role="guard"')->execute([$id]);
        flash('ok','Guard deleted.');
    }
    redirect(APP_URL.'/admin/guards.php');
}

$guards = $pdo->query("SELECT * FROM users WHERE role='guard' ORDER BY created_at DESC")->fetchAll();
$page_title='Manage Guards';
include __DIR__.'/../includes/header.php';
?>
<h1 class="page-title"><i class="fa fa-shield"></i> Manage Guards</h1>
<div class="card">
  <div class="card-title"><i class="fa fa-user-plus"></i> Add New Guard</div>
  <form method="post">
    <input type="hidden" name="action" value="create">
    <div class="form-row">
      <div class="form-group"><label>Full Name *</label><input type="text" name="name" class="form-control" required></div>
      <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="form-group"><label>Password *</label><input type="password" name="password" class="form-control" required></div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Create Guard</button>
  </form>
</div>
<div class="card">
  <div class="card-title">Guards (<?= count($guards) ?>)</div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($guards as $i=>$g): ?>
    <tr>
      <td><?=$i+1?></td><td><?=h($g['name'])?></td><td><?=h($g['email'])?></td>
      <td><?=h($g['phone']??'–')?></td><td class="text-sm"><?=h($g['created_at'])?></td>
      <td>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?=$g['id']?>">
          <button class="btn btn-sm btn-danger" data-confirm="Delete guard '<?=h($g['name'])?>'?"><i class="fa fa-trash"></i> Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
