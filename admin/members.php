<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $user_id = (int)$_POST['user_id'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'member'");
    $stmt->execute([$user_id]);
    header('Location: members.php?deleted=1');
    exit;
}

$members = $pdo->query("
    SELECT u.id, u.name, u.id_number, u.status,
        SUM(CASE WHEN md.status = 'paid' THEN 1 ELSE 0 END) as paid_count,
        SUM(CASE WHEN md.status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_count,
        SUM(CASE WHEN md.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        COUNT(md.id) as total_dues
    FROM users u
    LEFT JOIN member_dues md ON md.user_id = u.id
    WHERE u.role = 'member'
    GROUP BY u.id
    ORDER BY u.name ASC
")->fetchAll();

$page_title = 'Members';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h1>Members Overview</h1>
  <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Member account deleted.</div><?php endif; ?>
  <table>
    <tr><th>Name</th><th>PRC ID No.</th><th>Paid</th><th>Pending</th><th>Unpaid</th><th>Overall Status</th><th>Actions</th></tr>
    <?php foreach ($members as $m): ?>
    <tr>
      <td>
        <?php echo htmlspecialchars($m['name']); ?>
        <?php if ($m['status'] === 'pending'): ?> <span class="badge badge-pending">Awaiting Approval</span><?php endif; ?>
        <?php if ($m['status'] === 'rejected'): ?> <span class="badge badge-rejected">Rejected</span><?php endif; ?>
      </td>
      <td><?php echo htmlspecialchars($m['id_number']); ?></td>
      <td><?php echo $m['paid_count']; ?> / <?php echo $m['total_dues']; ?></td>
      <td><?php echo $m['pending_count']; ?></td>
      <td><?php echo $m['unpaid_count']; ?></td>
      <td>
        <?php if ($m['total_dues'] > 0 && $m['paid_count'] == $m['total_dues']): ?>
          <span class="badge badge-paid">Fully Paid</span>
        <?php elseif ($m['unpaid_count'] > 0 || $m['pending_count'] > 0): ?>
          <span class="badge badge-unpaid">Has Dues</span>
        <?php else: ?>
          <span class="muted">—</span>
        <?php endif; ?>
      </td>
      <td>
        <a class="btn btn-sm" href="account_manager.php?search=<?php echo urlencode($m['id_number']); ?>">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete <?php echo htmlspecialchars(addslashes($m['name'])); ?>? This cannot be undone.');">
          <input type="hidden" name="user_id" value="<?php echo $m['id']; ?>">
          <input type="hidden" name="action" value="delete">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
