<?php
// api/guard_visitors_partial.php
// Included directly OR fetched via guard_visitors.php AJAX
if (!defined('APP_URL')) {
    require_once __DIR__ . '/../includes/auth.php';
}
$pdo = db();
$now = new DateTime();

$rows = $pdo->query("
    SELECT v.*, u.name AS owner_name, u.house_number
    FROM visitors v
    JOIN users u ON u.id = v.owner_id
    WHERE DATE(v.planned_checkin) >= CURDATE() - INTERVAL 3 DAY
    ORDER BY v.planned_checkin DESC
    LIMIT 60
")->fetchAll();
?>
<div class="table-wrap"><table>
  <thead><tr><th>●</th><th>Visitor</th><th>Phone</th><th>Car Plate</th><th>Owner / Unit</th><th>Planned In</th><th>Planned Out</th><th>Check-In</th><th>Check-Out</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
    $status = $r['status'];
    $planned_out = new DateTime($r['planned_checkout']);
    $overstay = ($status === 'checked_in' && $now > $planned_out);
    if ($overstay) { $dot = 'dot-red'; $label = 'Overstay'; $rowClass = 'visitor-row-red'; }
    elseif ($status === 'checked_in')  { $dot = 'dot-yellow'; $label = 'Inside'; $rowClass = 'visitor-row-yellow'; }
    elseif ($status === 'checked_out') { $dot = 'dot-green';  $label = 'Out';    $rowClass = 'visitor-row-green'; }
    else { $dot = ''; $label = ucfirst($status); $rowClass = ''; }
  ?>
  <tr class="<?= $rowClass ?>">
    <td><span class="dot <?= $dot ?>"></span></td>
    <td><?= h($r['visitor_name']) ?></td>
    <td><?= h($r['visitor_phone']) ?></td>
    <td><?= h($r['car_plate'] ?? '–') ?></td>
    <td><?= h($r['owner_name']) ?> – <?= h($r['house_number']) ?></td>
    <td class="text-sm"><?= h($r['planned_checkin']) ?></td>
    <td class="text-sm"><?= h($r['planned_checkout']) ?></td>
    <td class="text-sm"><?= $r['checkin_at']  ? h($r['checkin_at'])  : '–' ?></td>
    <td class="text-sm"><?= $r['checkout_at'] ? h($r['checkout_at']) : '–' ?></td>
    <td><span class="badge <?= $overstay?'badge-overstay':match($status){'checked_in'=>'badge-checkedin','checked_out'=>'badge-checkedout','expired'=>'badge-expired',default=>'badge-pending'} ?>"><?= h($label) ?></span></td>
  </tr>
  <?php endforeach; if (!$rows): ?>
  <tr><td colspan="10" style="text-align:center;color:var(--muted)">No visitor records found.</td></tr>
  <?php endif; ?>
  </tbody>
</table></div>
