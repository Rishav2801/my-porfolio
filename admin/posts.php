<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();

$query = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$where = ['1=1'];
$params = [];
if ($query !== '') {
    $where[] = '(title LIKE :query OR category LIKE :query OR tags LIKE :query)';
    $params['query'] = '%' . $query . '%';
}
if (in_array($status, ['draft', 'published'], true)) {
    $where[] = 'status = :status';
    $params['status'] = $status;
}
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE ' . implode(' AND ', $where));
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pageCount = max(1, (int)ceil($total / $perPage));
$page = min($page, $pageCount);
$sql = "SELECT p.*, COUNT(c.id) AS comment_count FROM posts p LEFT JOIN comments c ON c.post_id=p.id WHERE " . implode(' AND ', array_map(static fn($item) => str_replace(['title','category','tags','status'], ['p.title','p.category','p.tags','p.status'], $item), $where)) . " GROUP BY p.id ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

$pageTitle = 'Blog Posts'; $activePage = 'posts';
require __DIR__ . '/_header.php';
?>
<div class="admin-filterbar">
  <form method="get"><input type="search" name="q" value="<?= e($query) ?>" placeholder="Search title, category or tags"><select name="status"><option value="">All statuses</option><option value="published" <?= $status==='published'?'selected':'' ?>>Published</option><option value="draft" <?= $status==='draft'?'selected':'' ?>>Draft</option></select><button class="admin-btn-secondary" type="submit">Filter</button></form>
  <span style="color:#667b93;font-size:9px"><?= $total ?> total posts</span>
</div>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Post</th><th>Category</th><th>Status</th><th>Comments</th><th>Updated</th><th>Actions</th></tr></thead><tbody>
<?php if (!$posts): ?><tr><td colspan="6"><div class="empty-admin">No posts match this orbit.</div></td></tr><?php endif; ?>
<?php foreach ($posts as $post): ?><tr><td><strong><?= e($post['title']) ?></strong><small>/<?= e($post['slug']) ?></small></td><td><?= e($post['category']) ?></td><td><span class="status-pill status-<?= e($post['status']) ?>"><?= e($post['status']) ?></span></td><td><?= (int)$post['comment_count'] ?></td><td><?= format_date($post['updated_at'], 'd M Y · h:i A') ?></td><td><div class="row-actions"><a href="post-form.php?id=<?= (int)$post['id'] ?>">Edit</a><?php if ($post['status']==='published'): ?><a href="../post.php?slug=<?= urlencode($post['slug']) ?>" target="_blank" rel="noopener">View</a><?php endif; ?><form method="post" action="post-delete.php" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"><button class="danger" data-confirm="Delete this blog post and all its comments?" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($pageCount > 1): ?><nav class="admin-pagination"><?php for ($i=1;$i<=$pageCount;$i++): $paramsLink=array_filter(['page'=>$i,'q'=>$query,'status'=>$status],static fn($v)=>$v!==''); ?><a class="<?= $i===$page?'active':'' ?>" href="posts.php?<?= http_build_query($paramsLink) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
