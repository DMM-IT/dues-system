<?php
$page_title = $page_title ?? 'Dues System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title); ?></title>
<style>
  * { box-sizing: border-box; }
  body {
    font-family: -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: linear-gradient(160deg, #eef2f9 0%, #e6ecf7 40%, #f3f0fa 100%);
    background-attachment: fixed;
    margin:0; color:#1a1a2e; min-height:100vh;
  }
  nav {
    background: linear-gradient(120deg, #1d3557 0%, #2a4a7f 55%, #3a5a9c 100%);
    color:#fff; padding:16px 28px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;
    box-shadow: 0 4px 18px rgba(29,53,87,0.25);
    position: sticky; top: 0; z-index: 100;
  }
  nav a { color:#fff; text-decoration:none; margin-right:18px; font-size:14px; opacity:0.92; transition: opacity 0.15s; }
  nav a:hover { opacity:1; text-decoration:underline; }
  .nav-brand { font-weight:700; font-size:16px; letter-spacing:0.2px; display:flex; align-items:center; gap:10px; }
  .nav-brand img { height:34px; width:34px; object-fit:contain; border-radius:4px; background:#fff; padding:2px; }
  .container { max-width:1000px; margin:28px auto; padding:0 16px; }
  .card {
    background: linear-gradient(160deg, #ffffff 0%, #fbfbff 100%);
    border-radius:14px; padding:24px 28px; margin-bottom:22px;
    box-shadow: 0 2px 10px rgba(29,53,87,0.06), 0 1px 2px rgba(29,53,87,0.04);
    border: 1px solid rgba(29,53,87,0.06);
  }
  h1 { font-size:23px; margin-top:0; color:#1d3557; font-weight:700; }
  h2 { font-size:18px; color:#26314a; }
  table { width:100%; border-collapse:collapse; margin-top:10px; }
  th, td { text-align:left; padding:12px 10px; border-bottom:1px solid #edf0f5; font-size:14px; }
  th {
    background: linear-gradient(180deg, #f4f6fb 0%, #eef1f8 100%);
    font-weight:600; color:#3a4a6b; text-transform:uppercase; font-size:11.5px; letter-spacing:0.4px;
  }
  tr:hover td { background: rgba(58,90,156,0.03); }
  .badge { padding:4px 12px; border-radius:14px; font-size:12px; font-weight:700; letter-spacing:0.2px; }
  .badge-unpaid { background: linear-gradient(120deg, #ffe2e0, #ffd1ce); color:#b3261e; }
  .badge-pending { background: linear-gradient(120deg, #fff3cd, #ffe9a8); color:#8a6500; }
  .badge-paid { background: linear-gradient(120deg, #d4f4dd, #bdeccb); color:#1e7e34; }
  .badge-rejected { background: linear-gradient(120deg, #e6e7ea, #dcdde2); color:#41464b; }
  .btn {
    display:inline-block;
    background: linear-gradient(120deg, #1d3557 0%, #3a5a9c 100%);
    color:#fff; border:none; padding:10px 20px; border-radius:8px; font-size:14px; font-weight:600;
    cursor:pointer; text-decoration:none; transition: transform 0.1s, box-shadow 0.15s;
    box-shadow: 0 2px 8px rgba(29,53,87,0.25);
  }
  .btn:hover { box-shadow: 0 4px 14px rgba(29,53,87,0.35); transform: translateY(-1px); }
  .btn-sm { padding:6px 14px; font-size:13px; }
  .btn-danger { background: linear-gradient(120deg, #b3261e 0%, #d9483f 100%); box-shadow: 0 2px 8px rgba(179,38,30,0.25); }
  .btn-danger:hover { box-shadow: 0 4px 14px rgba(179,38,30,0.35); }
  .btn-success { background: linear-gradient(120deg, #1e7e34 0%, #2fa84f 100%); box-shadow: 0 2px 8px rgba(30,126,52,0.25); }
  .btn-success:hover { box-shadow: 0 4px 14px rgba(30,126,52,0.35); }
  form.inline { display:inline; }
  input, select, textarea {
    padding:10px 12px; border:1px solid #d8dde6; border-radius:8px; width:100%; font-size:14px; margin-top:4px;
    background:#fcfcfe; transition: border-color 0.15s, box-shadow 0.15s;
  }
  input:focus, select:focus, textarea:focus {
    outline:none; border-color:#3a5a9c; box-shadow: 0 0 0 3px rgba(58,90,156,0.12);
  }
  label { font-size:13px; font-weight:700; color:#3a4a6b; }
  .field { margin-bottom:16px; }
  .alert { padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:14px; font-weight:500; }
  .alert-error { background: linear-gradient(120deg, #ffe2e0, #ffd6d3); color:#b3261e; }
  .alert-success { background: linear-gradient(120deg, #d4f4dd, #c2efce); color:#1e7e34; }
  .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
  @media (max-width: 600px) { .grid-2 { grid-template-columns:1fr; } }
  .muted { color:#6b7280; font-size:13px; }
</style>
</head>
<body>
<nav>
  <div class="nav-brand">
    <?php
      $logo_path = function_exists('get_site_logo') ? get_site_logo($pdo) : null;
      if ($logo_path):
    ?>
      <img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars($logo_path); ?>" alt="UAP MC Logo">
    <?php endif; ?>
    UAP Mindoro Chapter Payment System
  </div>
  <div>
    <?php if (isset($_SESSION['user_id'])): ?>
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">Payments</a>
        <a href="<?php echo BASE_URL; ?>/admin/approvals.php">Approvals</a>
        <a href="<?php echo BASE_URL; ?>/admin/members.php">Members</a>
        <a href="<?php echo BASE_URL; ?>/admin/account_manager.php">Edit Accounts</a>
        <a href="<?php echo BASE_URL; ?>/admin/dues.php">Dues</a>
        <a href="<?php echo BASE_URL; ?>/admin/qr_codes.php">QR Codes</a>
        <a href="<?php echo BASE_URL; ?>/admin/reports.php">Reports</a>
        <a href="<?php echo BASE_URL; ?>/admin/settings.php">Settings</a>
      <?php else: ?>
        <a href="<?php echo BASE_URL; ?>/member/dashboard.php">My Dues</a>
        <a href="<?php echo BASE_URL; ?>/member/history.php">Payment History</a>
      <?php endif; ?>
      <a href="<?php echo BASE_URL; ?>/logout.php">Logout (<?php echo htmlspecialchars($_SESSION['name']); ?>)</a>
    <?php else: ?>
      <a href="<?php echo BASE_URL; ?>/login.php">Login</a>
      <a href="<?php echo BASE_URL; ?>/register.php">Register</a>
    <?php endif; ?>
  </div>
</nav>
<div class="container">
