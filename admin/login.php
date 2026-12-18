<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (admin_logged_in()) {
    redirect('admin/index.php');
}

$error = flash('error') ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    try {
        $stmt = db()->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = (string)$admin['name'];
            $_SESSION['admin_email'] = (string)$admin['email'];
            redirect('admin/index.php');
        }
        $error = 'The email or password is incorrect.';
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#020306">
  <title>Admin Login · Rishav Portfolio Universe</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-page">
<canvas class="admin-space" data-admin-space></canvas><div class="admin-nebula"></div>
<main class="login-shell"><section class="login-card">
  <div class="login-orbit">R</div><p>Secure command layer</p><h1>Admin Universe</h1><p>Manage blog transmissions and community comments.</p>
  <?php if ($error): ?><div class="admin-flash error" style="margin-top:18px"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="login-form">
    <?= csrf_field() ?>
    <label>Admin email<input type="email" name="email" required autocomplete="email" value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="admin-btn" type="submit">Authenticate</button>
  </form>
  <div class="login-links"><a href="../index.php">← Portfolio</a><a href="../install.php">Installation</a></div>
</section></main>
<script src="assets/admin.js"></script>
</body>
</html>
