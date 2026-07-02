<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$payments = $pdo->query("
    SELECT u.name as member_name, u.id_number, d.title as due_title, p.amount_paid,
           p.method, p.reference_number, p.status, p.submitted_at, p.verified_at, r.receipt_number
    FROM payments p
    JOIN member_dues md ON p.member_due_id = md.id
    JOIN users u ON md.user_id = u.id
    JOIN dues d ON md.due_id = d.id
    LEFT JOIN receipts r ON r.payment_id = p.id
    ORDER BY p.submitted_at DESC
")->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="dues_report_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Member Name', 'Student ID', 'Due', 'Amount', 'Method', 'Reference #', 'Status', 'Receipt #', 'Submitted', 'Verified']);

foreach ($payments as $p) {
    fputcsv($out, [
        $p['member_name'], $p['id_number'], $p['due_title'], $p['amount_paid'],
        strtoupper($p['method']), $p['reference_number'], ucfirst($p['status']),
        $p['receipt_number'] ?? '', $p['submitted_at'], $p['verified_at'] ?? ''
    ]);
}
fclose($out);
exit;
