<?php
require_once __DIR__ . '/includes/config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $id_number = trim($_POST['id_number']);
    $password = $_POST['password'];

    if (!$name || !$id_number || !$password) {
        $error = 'Please fill in all required fields.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
        $stmt->execute([$id_number]);
        if ($stmt->fetch()) {
            $error = 'An account with that PRC ID No. already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, id_number, password, role, status) VALUES (?, ?, ?, 'member', 'pending')");
            $stmt->execute([$name, $id_number, $hash]);

            // Auto-enroll new member into all existing dues as 'unpaid'
            // (their account still needs admin approval before they can log in)
            $new_id = $pdo->lastInsertId();
            $dues = $pdo->query("SELECT id FROM dues")->fetchAll();
            $ins = $pdo->prepare("INSERT IGNORE INTO member_dues (user_id, due_id, status) VALUES (?, ?, 'unpaid')");
            foreach ($dues as $d) {
                $ins->execute([$new_id, $d['id']]);
            }

            header('Location: ' . BASE_URL . '/login.php?registered=1');
            exit;
        }
    }
}

$page_title = 'Register';
include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:420px;margin:60px auto;border-top:4px solid;border-image:linear-gradient(120deg,#1d3557,#3a5a9c) 1;">
  <div style="text-align:center;margin-bottom:6px;font-size:32px;">🏛️</div>
  <h1>Create Member Account</h1>
  <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post">
    <div class="field"><label>Full Name</label><input name="name" required></div>
    <div class="field"><label>PRC ID No.</label><input name="id_number" required placeholder="e.g. 0123456"></div>
    <div class="field"><label>Password</label><input type="password" name="password" required></div>
    <button class="btn" type="submit" style="width:100%;">Register</button>
  </form>
  <p class="muted" style="margin-top:14px;">Your account will need to be approved by an admin before you can log in.</p>
  <p class="muted" style="margin-top:6px;">Already have an account? <a href="<?php echo BASE_URL; ?>/login.php">Login here</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
