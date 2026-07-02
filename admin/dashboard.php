<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$stmt = $pdo->query("
    SELECT p.*, u.name as member_name, u.id_number, d.title
    FROM payments p
    JOIN member_dues md ON p.member_due_id = md.id
    JOIN users u ON md.user_id = u.id
    JOIN dues d ON md.due_id = d.id
    WHERE p.status = 'pending'
    ORDER BY p.submitted_at ASC
");
$pending = $stmt->fetchAll();

$page_title = 'Pending Payments';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h1>Pending Payments for Verification</h1>
  <?php if (isset($_GET['done'])): ?><div class="alert alert-success">Payment updated successfully.</div><?php endif; ?>
  <?php if (empty($pending)): ?>
    <p class="muted">No pending payments right now. 🎉</p>
  <?php else: ?>
  <table>
    <tr><th>Member</th><th>Due</th><th>Amount</th><th>Method</th><th>Reference</th><th>Proof</th><th>Submitted</th><th>Action</th></tr>
    <?php foreach ($pending as $p): ?>
    <tr>
      <td><?php echo htmlspecialchars($p['member_name']); ?><br><span class="muted"><?php echo htmlspecialchars($p['id_number']); ?></span></td>
      <td><?php echo htmlspecialchars($p['title']); ?></td>
      <td>₱<?php echo number_format($p['amount_paid'], 2); ?></td>
      <td><?php echo strtoupper($p['method']); ?></td>
      <td><?php echo htmlspecialchars($p['reference_number']); ?></td>
      <td><?php if ($p['proof_image']): ?><a href="../<?php echo htmlspecialchars($p['proof_image']); ?>" target="_blank">View</a><?php endif; ?></td>
      <td><?php echo htmlspecialchars($p['submitted_at']); ?></td>
      <td>
        <form method="post" action="verify.php" class="inline">
          <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
          <input type="hidden" name="action" value="approve">
          <button class="btn btn-sm btn-success" type="submit" onclick="return confirm('Confirm this payment was received?');">Approve</button>
        </form>
        <form method="post" action="verify.php" class="inline">
          <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
          <input type="hidden" name="action" value="reject">
          <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('Reject this payment?');">Reject</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
