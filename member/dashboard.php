<?php
require_once __DIR__ . '/../includes/auth.php';
require_member();

$stmt = $pdo->prepare("
    SELECT md.id as member_due_id, md.status, d.title, d.description, d.amount, d.due_date, d.term
    FROM member_dues md
    JOIN dues d ON md.due_id = d.id
    WHERE md.user_id = ?
    ORDER BY d.due_date ASC
");
$stmt->execute([current_user_id()]);
$dues = $stmt->fetchAll();

$page_title = 'My Dues';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h1>My Dues</h1>
  <?php if (empty($dues)): ?>
    <p class="muted">No dues have been assigned to you yet.</p>
  <?php else: ?>
  <table>
    <tr><th>Title</th><th>Amount</th><th>Due Date</th><th>Status</th><th></th></tr>
    <?php foreach ($dues as $d): ?>
    <tr>
      <td><?php echo htmlspecialchars($d['title']); ?><br><span class="muted"><?php echo htmlspecialchars($d['description']); ?></span></td>
      <td>₱<?php echo number_format($d['amount'], 2); ?></td>
      <td><?php echo $d['due_date'] ? htmlspecialchars($d['due_date']) : '—'; ?></td>
      <td><span class="badge badge-<?php echo $d['status']; ?>"><?php echo ucfirst($d['status']); ?></span></td>
      <td>
        <?php if (in_array($d['status'], ['unpaid','rejected'])): ?>
          <a class="btn btn-sm" href="pay.php?member_due_id=<?php echo $d['member_due_id']; ?>">Pay Now</a>
        <?php elseif ($d['status'] === 'pending'): ?>
          <span class="muted">Awaiting verification</span>
        <?php else: ?>
          <span class="muted">✓ Paid</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
