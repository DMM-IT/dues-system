<?php
require_once __DIR__ . '/../includes/auth.php';
require_member();

$member_due_id = (int)($_GET['member_due_id'] ?? $_POST['member_due_id'] ?? 0);

// Verify this due belongs to the logged-in member
$stmt = $pdo->prepare("
    SELECT md.*, d.title, d.amount
    FROM member_dues md JOIN dues d ON md.due_id = d.id
    WHERE md.id = ? AND md.user_id = ?
");
$stmt->execute([$member_due_id, current_user_id()]);
$due = $stmt->fetch();

if (!$due) {
    die('Invalid due item.');
}

// Load any uploaded QR codes so the member can scan the right one
$qrcodes = $pdo->query("SELECT * FROM qr_codes")->fetchAll();
$qr_by_method = [];
foreach ($qrcodes as $q) { $qr_by_method[$q['method']] = $q['image_path']; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'];
    $reference_number = trim($_POST['reference_number']);
    $amount_paid = $due['amount'];

    $proof_path = null;
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','pdf'];
        if (!in_array(strtolower($ext), $allowed)) {
            $error = 'Only JPG, PNG, or PDF files are allowed for proof of payment.';
        } else {
            $filename = 'proof_' . $member_due_id . '_' . time() . '.' . $ext;
            $dest = __DIR__ . '/../uploads/' . $filename;
            move_uploaded_file($_FILES['proof']['tmp_name'], $dest);
            $proof_path = 'uploads/' . $filename;
        }
    } else {
        $error = 'Please upload proof of payment (screenshot or receipt).';
    }

    if (!$error) {
        $stmt = $pdo->prepare("INSERT INTO payments (member_due_id, amount_paid, method, reference_number, proof_image, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$member_due_id, $amount_paid, $method, $reference_number, $proof_path]);

        $stmt = $pdo->prepare("UPDATE member_dues SET status = 'pending' WHERE id = ?");
        $stmt->execute([$member_due_id]);

        header('Location: dashboard.php?submitted=1');
        exit;
    }
}

$page_title = 'Submit Payment';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:480px;margin:0 auto;">
  <h1>Pay: <?php echo htmlspecialchars($due['title']); ?></h1>
  <p>Amount due: <strong>₱<?php echo number_format($due['amount'], 2); ?></strong></p>
  <p class="muted">Select a payment method below. If a QR code is available, scan it to pay, then enter your reference number and upload proof of payment. An admin will verify it manually.</p>
  <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="member_due_id" value="<?php echo $member_due_id; ?>">
    <div class="field">
      <label>Payment Method</label>
      <select name="method" id="methodSelect" required onchange="updateQR()">
        <option value="gcash">GCash</option>
        <option value="maya">Maya</option>
        <option value="card">Visa / Mastercard</option>
        <option value="bank">Online Banking</option>
      </select>
    </div>

    <div id="qrBox" style="text-align:center;margin-bottom:16px;display:none;">
      <p class="muted" style="margin-bottom:6px;">Scan to pay:</p>
      <img id="qrImage" src="" alt="Payment QR Code" style="max-width:220px;border:1px solid #e5e7eb;border-radius:8px;">
    </div>
    <div id="cardNotice" class="alert" style="background:#e7f1ff;color:#1d3557;display:none;">
      Pay using your card via the org's payment terms, then enter the transaction reference below.
    </div>
    <div id="noQrNotice" class="alert" style="background:#fff3cd;color:#8a6500;display:none;">
      No QR code has been uploaded yet for this method. Please coordinate payment details with the admin directly.
    </div>

    <div class="field">
      <label>Reference / Transaction Number</label>
      <input name="reference_number" required>
    </div>
    <div class="field">
      <label>Proof of Payment (screenshot or receipt)</label>
      <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
    </div>
    <button class="btn" type="submit" style="width:100%;">Submit Payment</button>
  </form>
</div>

<script>
const qrImages = {
  gcash: <?php echo isset($qr_by_method['gcash']) ? json_encode('../' . $qr_by_method['gcash']) : 'null'; ?>,
  maya: <?php echo isset($qr_by_method['maya']) ? json_encode('../' . $qr_by_method['maya']) : 'null'; ?>,
  bank: <?php echo isset($qr_by_method['bank']) ? json_encode('../' . $qr_by_method['bank']) : 'null'; ?>
};

function updateQR() {
  const method = document.getElementById('methodSelect').value;
  const qrBox = document.getElementById('qrBox');
  const qrImage = document.getElementById('qrImage');
  const cardNotice = document.getElementById('cardNotice');
  const noQrNotice = document.getElementById('noQrNotice');

  qrBox.style.display = 'none';
  cardNotice.style.display = 'none';
  noQrNotice.style.display = 'none';

  if (method === 'card') {
    cardNotice.style.display = 'block';
  } else if (qrImages[method]) {
    qrImage.src = qrImages[method];
    qrBox.style.display = 'block';
  } else {
    noQrNotice.style.display = 'block';
  }
}
updateQR();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
