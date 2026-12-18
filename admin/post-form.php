<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();
$id = max(0, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
$post = [
    'id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '<p>Start writing your new transmission here…</p>',
    'featured_image' => null, 'category' => 'AI & Data', 'tags' => '', 'seo_title' => '', 'meta_description' => '',
    'status' => 'draft', 'published_at' => date('Y-m-d\TH:i'),
];
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM posts WHERE id=:id LIMIT 1');
    $stmt->execute(['id'=>$id]);
    $found = $stmt->fetch();
    if (!$found) { flash('error','Post not found.'); redirect('admin/posts.php'); }
    $post = $found;
    $post['published_at'] = $post['published_at'] ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : date('Y-m-d\TH:i');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = array_merge($post, [
        'title' => trim((string)($_POST['title'] ?? '')),
        'excerpt' => trim((string)($_POST['excerpt'] ?? '')),
        'content' => sanitize_post_html((string)($_POST['content'] ?? '')),
        'category' => trim((string)($_POST['category'] ?? 'Insights')),
        'tags' => trim((string)($_POST['tags'] ?? '')),
        'seo_title' => trim((string)($_POST['seo_title'] ?? '')),
        'meta_description' => trim((string)($_POST['meta_description'] ?? '')),
        'status' => in_array($_POST['status'] ?? '', ['draft','published'], true) ? $_POST['status'] : 'draft',
        'published_at' => trim((string)($_POST['published_at'] ?? '')),
    ]);
    if (mb_strlen($post['title']) < 4) $error = 'The title must contain at least 4 characters.';
    elseif (mb_strlen(strip_tags($post['content'])) < 20) $error = 'Write at least 20 characters of blog content.';
    else {
        try {
            $post['featured_image'] = upload_blog_image($_FILES['featured_image'] ?? [], $post['featured_image'] ?: null);
            $slug = unique_slug($pdo, $post['title'], $id ?: null);
            $publishedAt = $post['status'] === 'published' ? (date('Y-m-d H:i:s', strtotime($post['published_at'] ?: 'now'))) : null;
            $excerpt = $post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text($post['content'], 220);
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE posts SET title=:title,slug=:slug,excerpt=:excerpt,content=:content,featured_image=:featured_image,category=:category,tags=:tags,seo_title=:seo_title,meta_description=:meta_description,status=:status,published_at=:published_at WHERE id=:id');
                $stmt->execute(['title'=>$post['title'],'slug'=>$slug,'excerpt'=>$excerpt,'content'=>$post['content'],'featured_image'=>$post['featured_image'],'category'=>$post['category'],'tags'=>$post['tags'],'seo_title'=>$post['seo_title'],'meta_description'=>$post['meta_description'],'status'=>$post['status'],'published_at'=>$publishedAt,'id'=>$id]);
                flash('success','Blog transmission updated successfully.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO posts (title,slug,excerpt,content,featured_image,category,tags,seo_title,meta_description,status,published_at) VALUES (:title,:slug,:excerpt,:content,:featured_image,:category,:tags,:seo_title,:meta_description,:status,:published_at)');
                $stmt->execute(['title'=>$post['title'],'slug'=>$slug,'excerpt'=>$excerpt,'content'=>$post['content'],'featured_image'=>$post['featured_image'],'category'=>$post['category'],'tags'=>$post['tags'],'seo_title'=>$post['seo_title'],'meta_description'=>$post['meta_description'],'status'=>$post['status'],'published_at'=>$publishedAt]);
                flash('success','New blog transmission created successfully.');
            }
            redirect('admin/posts.php');
        } catch (Throwable $exception) { $error = $exception->getMessage(); }
    }
}
$pageTitle = $id > 0 ? 'Edit Blog Post' : 'Create Blog Post'; $activePage = $id > 0 ? 'posts' : 'new-post';
require __DIR__ . '/_header.php';
?>
<?php if ($error): ?><div class="admin-flash error"><?= e($error) ?></div><?php endif; ?>
<section class="admin-form-card"><form method="post" enctype="multipart/form-data" class="admin-form">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid"><label>Post title<input type="text" name="title" required maxlength="220" value="<?= e($post['title']) ?>"></label><label>Category<input type="text" name="category" required maxlength="100" value="<?= e($post['category']) ?>" placeholder="AI & Data"></label></div>
  <label>Short description / excerpt<textarea name="excerpt" rows="3" maxlength="500" placeholder="A compact summary shown on the blog card."><?= e($post['excerpt']) ?></textarea><small class="field-note">Leave empty to create it automatically from the content.</small></label>
  <label>Blog content</label>
  <div><div class="editor-toolbar"><button type="button" data-editor-command="bold">B</button><button type="button" data-editor-command="italic">I</button><button type="button" data-editor-command="formatBlock" data-editor-value="h2">H2</button><button type="button" data-editor-command="formatBlock" data-editor-value="h3">H3</button><button type="button" data-editor-command="insertUnorderedList">List</button><button type="button" data-editor-command="formatBlock" data-editor-value="blockquote">Quote</button><button type="button" data-editor-command="createLink">Link</button><button type="button" data-editor-command="removeFormat">Clear</button></div><div class="rich-editor" contenteditable="true" data-rich-editor><?= $post['content'] ?></div><textarea name="content" data-editor-hidden hidden><?= e($post['content']) ?></textarea></div>
  <div class="form-grid"><label>Tags<input type="text" name="tags" maxlength="500" value="<?= e($post['tags']) ?>" placeholder="Python, AI, Analytics"><small class="field-note">Separate tags with commas.</small></label><label>Featured image<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" data-image-input><small class="field-note">JPG, PNG or WEBP. Maximum 4 MB.</small></label></div>
  <?php if ($post['featured_image']): ?><div class="image-preview" data-image-preview><img src="../<?= e($post['featured_image']) ?>" alt="Current featured image"><small>Uploading a new image replaces this one.</small></div><?php else: ?><div class="image-preview" data-image-preview style="display:none"><img src="" alt="Featured image preview"></div><?php endif; ?>
  <div class="form-grid"><label>SEO title<input type="text" name="seo_title" maxlength="220" value="<?= e($post['seo_title']) ?>" placeholder="Optional search title"></label><label>Meta description<input type="text" name="meta_description" maxlength="300" value="<?= e($post['meta_description']) ?>" placeholder="Optional search description"></label></div>
  <div class="form-grid"><label>Status<select name="status"><option value="draft" <?= $post['status']==='draft'?'selected':'' ?>>Draft</option><option value="published" <?= $post['status']==='published'?'selected':'' ?>>Published</option></select></label><label>Publish date & time<input type="datetime-local" name="published_at" value="<?= e($post['published_at']) ?>"></label></div>
  <div class="form-actions"><a class="admin-btn-secondary" href="posts.php">Cancel</a><button class="admin-btn" type="submit"><?= $id > 0 ? 'Update Transmission' : 'Save Transmission' ?></button></div>
</form></section>
<?php require __DIR__ . '/_footer.php'; ?>
