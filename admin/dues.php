<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$error = '';
$editing = null;

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $amount = (float)$_POST['amount'];
    $due_date = $_POST['due_date'] ?: null;
    $term = trim($_POST['term']);

    $stmt = $pdo->prepare("INSERT INTO dues (title, description, amount, due_date, term) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$title, $description, $amount, $due_date, $term]);
    $due_id = $pdo->lastInsertId();

    // Only assign to approved members
    $members = $pdo->query("SELECT id FROM users WHERE role = 'member' AND status = 'approved'")->fetchAll();
    $ins = $pdo->prepare("INSERT IGNORE INTO member_dues (user_id, due_id, status) VALUES (?, ?, 'unpaid')");
    foreach ($members as $m) {
        $ins->execute([$m['id'], $due_id]);
    }

    header('Location: dues.php?created=1');
    exit;
}

// Handle edit/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $due_id = (int)$_POST['due_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $amount = (float)$_POST['amount'];
    $due_date = $_POST['due_date'] ?: null;
    $term = trim($_POST['term']);

    $stmt = $pdo->prepare("UPDATE dues SET title=?, description=?, amount=?, due_date=?, term=? WHERE id=?");
    $stmt->execute([$title, $description, $amount, $due_date, $term, $due_id]);

    // Update amount on all unpaid member_dues linked to this due
    $stmt = $pdo->prepare("UPDATE member_dues SET status=status WHERE due_id=?");
    $stmt->execute([$due_id]);

    header('Location: dues.php?updated=1');
    exit;
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $due_id = (int)$_POST['due_id'];
    // member_dues and payments cascade via FK
    $pdo->prepare("DELETE FROM dues WHERE id=?")->execute([$due_id]);
    header('Location: dues.php?deleted=1');
    exit;
}

// Handle assign specific due to specific member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign') {
    $due_id = (int)$_POST['due_id'];
    $user_id = (int)$_POST['user_id'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO member_dues (user_id, due_id, status) VALUES (?, ?, 'unpaid')");
    $stmt->execute([$user_id, $due_id]);
    header('Location: dues.php?assigned=1');
    exit;
}

// Load due for editing if ?edit= in URL
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM dues WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

$dues = $pdo->query("SELECT * FROM dues ORDER BY created_at DESC")->fetchAll();
$members = $pdo->query("SELECT id, name, id_number FROM users WHERE role = 'member' AND status = 'approved' ORDER BY name ASC")->fetchAll();

$page_title = 'Manage Dues';
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['created'])): ?><div class="alert alert-success">Due created and assigned to all approved members.</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Due updated.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Due deleted.</div><?php endif; ?>
<?php if (isset($_GET['assigned'])): ?><div class="alert alert-success">Due assigned to member.</div><?php endif; ?>

<div class="grid-2">
  <!-- Create / Edit Form -->
  <div class="card">
    <?php if ($editing): ?>
      <h1>Edit Due</h1>
      <form method="post">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="due_id" value="<?php echo $editing['id']; ?>">
        <div class="field"><label>Title</label><input name="title" required value="<?php echo htmlspecialchars($editing['title']); ?>"></div>
        <div class="field"><label>Description</label><input name="description" value="<?php echo htmlspecialchars($editing['description']); ?>"></div>
        <div class="field"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required value="<?php echo $editing['amount']; ?>"></div>
        <div class="field"><label>Due Date</label><input type="date" name="due_date" value="<?php echo htmlspecialchars($editing['due_date'] ?? ''); ?>"></div>
        <div class="field"><label>Term</label><input name="term" value="<?php echo htmlspecialchars($editing['term']); ?>"></div>
        <button class="btn" type="submit" style="width:100%;margin-bottom:8px;">Save Changes</button>
        <a href="dues.php" class="btn" style="width:100%;background:#6b7280;display:block;text-align:center;">Cancel</a>
      </form>
    <?php else: ?>
      <h1>Create New Due</h1>
      <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="field"><label>Title</label><input name="title" required placeholder="e.g. Annual Membership Fee"></div>
        <div class="field"><label>Description</label><input name="description"></div>
        <div class="field"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
        <div class="field"><label>Due Date</label><input type="date" name="due_date"></div>
        <div class="field"><label>Term</label><input name="term" placeholder="e.g. 2026-2027"></div>
        <button class="btn" type="submit" style="width:100%;">Create & Assign to All Approved Members</button>
      </form>
    <?php endif; ?>
  </div>

  <!-- Assign specific due to specific member -->
  <div class="card">
    <h2>Assign Past Due to Member</h2>
    <p class="muted">Use this to assign a specific due to one member who wasn't enrolled in it originally.</p>
    <?php if (empty($dues)): ?>
      <p class="muted">No dues created yet.</p>
    <?php elseif (empty($members)): ?>
      <p class="muted">No approved members yet.</p>
    <?php else: ?>
    <form method="post">
      <input type="hidden" name="action" value="assign">
      <div class="field">
        <label>Select Due</label>
        <select name="due_id" required>
          <option value="">Choose a due...</option>
          <?php foreach ($dues as $d): ?>
            <option value="<?php echo $d['id']; ?>">
              <?php echo htmlspecialchars($d['title']); ?> — ₱<?php echo number_format($d['amount'], 2); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Select Member</label>
        <select name="user_id" required>
          <option value="">Choose a member...</option>
          <?php foreach ($members as $m): ?>
            <option value="<?php echo $m['id']; ?>">
              <?php echo htmlspecialchars($m['name']); ?> (<?php echo htmlspecialchars($m['id_number']); ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn" type="submit" style="width:100%;">Assign Due</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- Existing Dues Table -->
<div class="card">
  <h2>Existing Dues</h2>
  <?php if (empty($dues)): ?>
    <p class="muted">No dues yet.</p>
  <?php else: ?>
  <table>
    <tr><th>Title</th><th>Description</th><th>Amount</th><th>Due Date</th><th>Term</th><th>Actions</th></tr>
    <?php foreach ($dues as $d): ?>
    <tr>
      <td><?php echo htmlspecialchars($d['title']); ?></td>
      <td><?php echo htmlspecialchars($d['description'] ?? '—'); ?></td>
      <td>₱<?php echo number_format($d['amount'], 2); ?></td>
      <td><?php echo htmlspecialchars($d['due_date'] ?? '—'); ?></td>
      <td><?php echo htmlspecialchars($d['term'] ?? '—'); ?></td>
      <td>
        <a class="btn btn-sm" href="dues.php?edit=<?php echo $d['id']; ?>">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete this due? All related payment records will also be removed.');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="due_id" value="<?php echo $d['id']; ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
