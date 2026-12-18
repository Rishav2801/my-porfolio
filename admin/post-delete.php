<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/posts.php');
verify_csrf();
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT featured_image FROM posts WHERE id=:id');
    $stmt->execute(['id'=>$id]);
    $image = $stmt->fetchColumn();
    $delete = $pdo->prepare('DELETE FROM posts WHERE id=:id');
    $delete->execute(['id'=>$id]);
    if ($image && str_starts_with((string)$image, 'uploads/blogs/')) {
        $file = dirname(__DIR__) . '/' . $image;
        if (is_file($file)) @unlink($file);
    }
    flash('success','Blog post and its comments were deleted.');
} catch (Throwable $exception) { flash('error',$exception->getMessage()); }
redirect('admin/posts.php');
