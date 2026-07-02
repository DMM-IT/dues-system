<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$payment_id = (int)$_POST['payment_id'];
$action = $_POST['action'];

$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: dashboard.php');
    exit;
}

if ($action === 'approve') {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("UPDATE payments SET status = 'verified', verified_at = NOW(), verified_by = ? WHERE id = ?");
    $stmt->execute([current_user_id(), $payment_id]);

    $stmt = $pdo->prepare("UPDATE member_dues SET status = 'paid' WHERE id = ?");
    $stmt->execute([$payment['member_due_id']]);

    // Generate sequential receipt number: ORG-YYYY-00001
    $year = date('Y');
    $count = $pdo->query("SELECT COUNT(*) FROM receipts WHERE receipt_number LIKE 'ORG-$year-%'")->fetchColumn();
    $receipt_number = sprintf('ORG-%s-%05d', $year, $count + 1);

    $stmt = $pdo->prepare("INSERT INTO receipts (payment_id, receipt_number) VALUES (?, ?)");
    $stmt->execute([$payment_id, $receipt_number]);

    $pdo->commit();
} elseif ($action === 'reject') {
    $stmt = $pdo->prepare("UPDATE payments SET status = 'rejected', verified_at = NOW(), verified_by = ? WHERE id = ?");
    $stmt->execute([current_user_id(), $payment_id]);

    $stmt = $pdo->prepare("UPDATE member_dues SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$payment['member_due_id']]);
}

header('Location: dashboard.php?done=1');
exit;
