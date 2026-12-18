<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();

$stats = [
    'published' => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status='published'")->fetchColumn(),
    'drafts' => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status='draft'")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetchColumn(),
    'comments' => (int)$pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(),
];
$recentPosts = $pdo->query("SELECT id,title,slug,status,published_at,created_at FROM posts ORDER BY created_at DESC LIMIT 6")->fetchAll();
$recentComments = $pdo->query("SELECT c.id,c.name,c.comment,c.status,c.created_at,p.title AS post_title FROM comments c JOIN posts p ON p.id=c.post_id ORDER BY c.created_at DESC LIMIT 6")->fetchAll();
$pageTitle = 'Dashboard'; $activePage = 'dashboard';
require __DIR__ . '/_header.php';
?>
<section class="admin-grid">
  <article class="admin-stat" style="--stat:#72ddff"><small>Published transmissions</small><strong><?= $stats['published'] ?></strong><span>Visible in the public Blog Universe</span></article>
  <article class="admin-stat" style="--stat:#b96cff"><small>Draft coordinates</small><strong><?= $stats['drafts'] ?></strong><span>Articles waiting to be published</span></article>
  <article class="admin-stat" style="--stat:#ffb454"><small>Pending comments</small><strong><?= $stats['pending'] ?></strong><span>Opinions waiting for moderation</span></article>
  <article class="admin-stat" style="--stat:#46e5b0"><small>Total community signals</small><strong><?= $stats['comments'] ?></strong><span>All comments received so far</span></article>
</section>
<section class="admin-panels">
  <article class="admin-card"><div class="card-head"><h2>Recent blog transmissions</h2><a href="posts.php">Manage all →</a></div><div class="signal-list">
    <?php if (!$recentPosts): ?><div class="empty-admin">No blog posts yet.</div><?php endif; ?>
    <?php foreach ($recentPosts as $index => $post): ?><a class="signal-item" href="post-form.php?id=<?= (int)$post['id'] ?>"><span class="signal-number"><?= str_pad((string)($index+1),2,'0',STR_PAD_LEFT) ?></span><span><b><?= e($post['title']) ?></b><small><?= e(ucfirst($post['status'])) ?> · <?= format_date($post['published_at'] ?: $post['created_at']) ?></small></span><time>EDIT</time></a><?php endforeach; ?>
  </div></article>
  <article class="admin-card"><div class="card-head"><h2>Quick launch controls</h2></div><div class="quick-actions"><a class="quick-action" href="post-form.php"><i>＋</i><b>Write a blog</b><small>Create a new transmission</small></a><a class="quick-action" href="comments.php?status=pending"><i>◎</i><b>Moderate</b><small>Review pending comments</small></a><a class="quick-action" href="../blog.php" target="_blank" rel="noopener"><i>↗</i><b>Public Blog</b><small>Open visitor view</small></a><a class="quick-action" href="../index.php" target="_blank" rel="noopener"><i>R</i><b>Portfolio</b><small>Open main universe</small></a></div></article>
</section>
<section class="admin-card" style="margin-top:18px"><div class="card-head"><h2>Latest community signals</h2><a href="comments.php">Open moderation →</a></div><div class="signal-list">
  <?php if (!$recentComments): ?><div class="empty-admin">No comments have arrived yet.</div><?php endif; ?>
  <?php foreach ($recentComments as $index => $comment): ?><a class="signal-item" href="comments.php"><span class="signal-number"><?= str_pad((string)($index+1),2,'0',STR_PAD_LEFT) ?></span><span><b><?= e($comment['name']) ?> · <?= e($comment['post_title']) ?></b><small><?= e(excerpt_text($comment['comment'],90)) ?></small></span><span class="status-pill <?= comment_status_class($comment['status']) ?>"><?= e($comment['status']) ?></span></a><?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/_footer.php'; ?>
