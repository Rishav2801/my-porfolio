<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_url(string $path = ''): string
{
    $base = rtrim(SITE_URL, '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $root = preg_replace('#/(admin/)?[^/]+$#', '', $scriptName) ?: '';
        if (str_contains($root, '/admin')) {
            $root = preg_replace('#/admin$#', '', $root) ?: '';
        }
        $base = $scheme . '://' . $host . rtrim($root, '/');
    }

    return $base . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . site_url($path));
    }
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = (string)($_POST['csrf_token'] ?? '');
    $stored = (string)($_SESSION['csrf_token'] ?? '');
    if ($stored === '' || !hash_equals($stored, $provided)) {
        http_response_code(419);
        exit('Your session token expired. Go back, refresh the page and try again.');
    }
}

function slugify(string $value): string
{
    $value = trim(mb_strtolower($value, 'UTF-8'));
    if (function_exists('transliterator_transliterate')) {
        $value = transliterator_transliterate('Any-Latin; Latin-ASCII;', $value) ?: $value;
    }
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?? '';
    $value = trim($value, '-');
    return $value !== '' ? $value : 'post-' . date('YmdHis');
}

function unique_slug(PDO $pdo, string $title, ?int $ignoreId = null): string
{
    $base = slugify($title);
    $slug = $base;
    $counter = 2;

    while (true) {
        $sql = 'SELECT id FROM posts WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $counter++;
    }
}

function excerpt_text(string $html, int $limit = 180): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '';
    }
    try {
        return (new DateTime($date))->format($format);
    } catch (Throwable) {
        return $date;
    }
}

function sanitize_post_html(string $html): string
{
    $allowedTags = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'blockquote', 'a', 'code', 'pre', 'hr'];
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="content-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('content-root');
    if (!$root) {
        return strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><ul><ol><li><blockquote><a><code><pre><hr>');
    }

    $walker = function (DOMNode $node) use (&$walker, $allowedTags): void {
        for ($child = $node->firstChild; $child !== null;) {
            $next = $child->nextSibling;
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowedTags, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                } else {
                    $allowedAttributes = $tag === 'a' ? ['href', 'target', 'rel'] : [];
                    $remove = [];
                    foreach ($child->attributes as $attribute) {
                        if (!in_array(strtolower($attribute->name), $allowedAttributes, true)) {
                            $remove[] = $attribute->name;
                        }
                    }
                    foreach ($remove as $attributeName) {
                        $child->removeAttribute($attributeName);
                    }
                    if ($tag === 'a') {
                        $href = trim($child->getAttribute('href'));
                        if (!preg_match('#^(https?://|mailto:|/)#i', $href)) {
                            $child->removeAttribute('href');
                        } else {
                            $child->setAttribute('rel', 'noopener noreferrer');
                            if (preg_match('#^https?://#i', $href)) {
                                $child->setAttribute('target', '_blank');
                            }
                        }
                    }
                    $walker($child);
                }
            }
            $child = $next;
        }
    };
    $walker($root);

    $result = '';
    foreach ($root->childNodes as $child) {
        $result .= $dom->saveHTML($child);
    }
    return trim($result);
}

function upload_blog_image(array $file, ?string $existing = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The featured image upload failed.');
    }
    if (($file['size'] ?? 0) > MAX_BLOG_IMAGE_SIZE) {
        throw new RuntimeException('The featured image must be smaller than 4 MB.');
    }

    $tmp = (string)$file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
    }

    $uploadDir = dirname(__DIR__) . '/uploads/blogs';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    $filename = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
        throw new RuntimeException('The featured image could not be saved.');
    }

    if ($existing && str_starts_with($existing, 'uploads/blogs/')) {
        $old = dirname(__DIR__) . '/' . $existing;
        if (is_file($old)) {
            @unlink($old);
        }
    }

    return 'uploads/blogs/' . $filename;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        flash('error', 'Please sign in to continue.');
        redirect('admin/login.php');
    }
}

function current_admin(): ?array
{
    if (!admin_logged_in()) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['admin_id'],
        'name' => (string)($_SESSION['admin_name'] ?? 'Admin'),
        'email' => (string)($_SESSION['admin_email'] ?? ''),
    ];
}

function comment_status_class(string $status): string
{
    return match ($status) {
        'approved' => 'status-approved',
        'rejected' => 'status-rejected',
        default => 'status-pending',
    };
}
