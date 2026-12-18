<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();
$status = trim((string)($_GET['status'] ?? ''));
$query = trim((string)($_GET['q'] ?? ''));
$where = ['1=1']; $params=[];
if (in_array($status,['pending','approved','rejected'],true)) { $where[]='c.status=:status'; $params['status']=$status; }
if ($query !== '') { $where[]='(c.name LIKE :q OR c.email LIKE :q OR c.comment LIKE :q OR p.title LIKE :q)'; $params['q']='%'.$query.'%'; }
$stmt = $pdo->prepare('SELECT c.*,p.title AS post_title,p.slug AS post_slug FROM comments c JOIN posts p ON p.id=c.post_id WHERE '.implode(' AND ',$where).' ORDER BY c.created_at DESC LIMIT 200');
$stmt->execute($params); $comments=$stmt->fetchAll();
$counts = ['pending'=>(int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetchColumn(),'approved'=>(int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status='approved'")->fetchColumn(),'rejected'=>(int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status='rejected'")->fetchColumn()];
$pageTitle='Comments'; $activePage='comments'; require __DIR__ . '/_header.php';
?>
<section class="admin-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:18px"><article class="admin-stat" style="--stat:#ffb454"><small>Pending review</small><strong><?= $counts['pending'] ?></strong><span>Waiting for moderation</span></article><article class="admin-stat" style="--stat:#46e5b0"><small>Approved</small><strong><?= $counts['approved'] ?></strong><span>Visible to visitors</span></article><article class="admin-stat" style="--stat:#ff6d86"><small>Rejected</small><strong><?= $counts['rejected'] ?></strong><span>Hidden from public orbit</span></article></section>
<div class="admin-filterbar"><form method="get"><input type="search" name="q" value="<?= e($query) ?>" placeholder="Search comment, person or post"><select name="status"><option value="">All statuses</option><option value="pending" <?= $status==='pending'?'selected':'' ?>>Pending</option><option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option><option value="rejected" <?= $status==='rejected'?'selected':'' ?>>Rejected</option></select><button class="admin-btn-secondary" type="submit">Filter</button></form></div>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Visitor</th><th>Post</th><th>Opinion</th><th>Status</th><th>Received</th><th>Moderation</th></tr></thead><tbody>
<?php if (!$comments): ?><tr><td colspan="6"><div class="empty-admin">No comments found in this orbit.</div></td></tr><?php endif; ?>
<?php foreach ($comments as $comment): ?><tr><td><strong><?= e($comment['name']) ?></strong><span class="comment-email"><?= e($comment['email']) ?></span></td><td><a href="../post.php?slug=<?= urlencode($comment['post_slug']) ?>#comments" target="_blank" rel="noopener"><?= e($comment['post_title']) ?></a></td><td class="comment-text"><?= nl2br(e($comment['comment'])) ?></td><td><span class="status-pill <?= comment_status_class($comment['status']) ?>"><?= e($comment['status']) ?></span></td><td><?= format_date($comment['created_at'],'d M Y · h:i A') ?></td><td><div class="row-actions"><?php if ($comment['status']!=='approved'): ?><form method="post" action="comment-action.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$comment['id'] ?>"><input type="hidden" name="action" value="approve"><button type="submit">Approve</button></form><?php endif; ?><?php if ($comment['status']!=='rejected'): ?><form method="post" action="comment-action.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$comment['id'] ?>"><input type="hidden" name="action" value="reject"><button type="submit">Reject</button></form><?php endif; ?><form method="post" action="comment-action.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$comment['id'] ?>"><input type="hidden" name="action" value="delete"><button class="danger" data-confirm="Permanently delete this comment?" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/_footer.php'; ?>
