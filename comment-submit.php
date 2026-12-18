<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('blog.php');
}

verify_csrf();

$postId = (int)($_POST['post_id'] ?? 0);
$slug = trim((string)($_POST['slug'] ?? ''));
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$comment = trim((string)($_POST['comment'] ?? ''));
$honeypot = trim((string)($_POST['website'] ?? ''));
$returnPath = 'post.php?slug=' . urlencode($slug);

$lastComment = (int)($_SESSION['last_comment_time'] ?? 0);
$error = '';
if ($honeypot !== '') {
    redirect($returnPath . '&comment=received#comments');
}
if (time() - $lastComment < 20) {
    $error = 'Please wait a few seconds before sending another comment.';
} elseif ($postId < 1 || $slug === '') {
    $error = 'The article could not be identified.';
} elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $error = 'Enter a name between 2 and 100 characters.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Enter a valid email address.';
} elseif (mb_strlen($comment) < 5 || mb_strlen($comment) > 1500) {
    $error = 'Your comment must contain between 5 and 1500 characters.';
}

if ($error !== '') {
    $_SESSION['comment_error'] = $error;
    redirect($returnPath . '&comment=error#comments');
}

try {
    $pdo = db();
    $check = $pdo->prepare("SELECT id FROM posts WHERE id = :id AND slug = :slug AND status = 'published' LIMIT 1");
    $check->execute(['id' => $postId, 'slug' => $slug]);
    if (!$check->fetch()) {
        throw new RuntimeException('The article is not available for comments.');
    }

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $stmt = $pdo->prepare("INSERT INTO comments (post_id, name, email, comment, status, ip_hash, user_agent) VALUES (:post_id,:name,:email,:comment,'pending',:ip_hash,:user_agent)");
    $stmt->execute([
        'post_id' => $postId,
        'name' => $name,
        'email' => mb_strtolower($email),
        'comment' => $comment,
        'ip_hash' => $ip !== '' ? hash('sha256', $ip . SITE_NAME) : null,
        'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);
    $_SESSION['last_comment_time'] = time();
    if (defined('COMMENT_EMAIL_NOTIFICATIONS') && COMMENT_EMAIL_NOTIFICATIONS && function_exists('mail')) {
        $subject = '[Portfolio Comment] New opinion on ' . mb_substr($slug, 0, 100);
        $message = "New comment received in Rishav Portfolio Universe\n\nName: {$name}\nEmail: {$email}\nPost: {$slug}\n\n{$comment}\n\nOpen the Admin Universe to approve or reject it.";
        $headers = "Reply-To: {$email}\r\nContent-Type: text/plain; charset=UTF-8";
        @mail(SITE_EMAIL, $subject, $message, $headers);
    }
    redirect($returnPath . '&comment=received#comments');
} catch (Throwable $exception) {
    $_SESSION['comment_error'] = $exception->getMessage();
    redirect($returnPath . '&comment=error#comments');
}
