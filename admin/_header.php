<?php
/** @var string $pageTitle */
/** @var string $activePage */
$admin = current_admin();
$successMessage = flash('success');
$errorMessage = flash('error');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#020306">
  <title><?= e($pageTitle) ?> · Admin Universe</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<canvas class="admin-space" data-admin-space></canvas><div class="admin-nebula"></div>
<button class="mobile-menu" data-mobile-menu aria-label="Open admin navigation">☰</button>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <a class="admin-brand" href="index.php"><span class="admin-logo">R</span><span><b>ADMIN UNIVERSE</b><small>Portfolio command center</small></span></a>
    <div class="admin-profile"><b><?= e($admin['name'] ?? 'Admin') ?></b><small><?= e($admin['email'] ?? '') ?></small><span>System authenticated</span></div>
    <nav class="admin-nav">
      <a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php"><i>◉</i>Dashboard</a>
      <a class="<?= $activePage === 'posts' ? 'active' : '' ?>" href="posts.php"><i>✦</i>Blog Posts</a>
      <a class="<?= $activePage === 'new-post' ? 'active' : '' ?>" href="post-form.php"><i>＋</i>Create Post</a>
      <a class="<?= $activePage === 'comments' ? 'active' : '' ?>" href="comments.php"><i>◎</i>Comments</a>
      <a href="../blog.php" target="_blank" rel="noopener"><i>↗</i>View Blog</a>
    </nav>
    <div class="admin-sidebar-footer"><a href="../index.php">Return to Portfolio</a><a href="logout.php">Sign out</a></div>
  </aside>
  <main class="admin-main">
    <header class="admin-topbar">
      <div><p>Rishav Portfolio Universe · Secure command layer</p><h1><?= e($pageTitle) ?></h1></div>
      <div class="admin-top-actions"><a class="admin-btn-secondary" href="../blog.php" target="_blank" rel="noopener">View Public Blog</a><a class="admin-btn" href="post-form.php">New Transmission</a></div>
    </header>
    <?php if ($successMessage): ?><div class="admin-flash success"><?= e($successMessage) ?></div><?php endif; ?>
    <?php if ($errorMessage): ?><div class="admin-flash error"><?= e($errorMessage) ?></div><?php endif; ?>
