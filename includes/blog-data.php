<?php

declare(strict_types=1);

function published_posts(PDO $pdo, int $limit = 6, int $offset = 0, string $query = '', string $category = ''): array
{
    $where = ["p.status = 'published'", 'p.published_at IS NOT NULL', 'p.published_at <= NOW()'];
    $params = [];

    if ($query !== '') {
        $where[] = '(p.title LIKE :query OR p.excerpt LIKE :query OR p.content LIKE :query OR p.tags LIKE :query)';
        $params['query'] = '%' . $query . '%';
    }
    if ($category !== '') {
        $where[] = 'p.category = :category';
        $params['category'] = $category;
    }

    $sql = "SELECT p.*, COUNT(c.id) AS comment_count
            FROM posts p
            LEFT JOIN comments c ON c.post_id = p.id AND c.status = 'approved'
            WHERE " . implode(' AND ', $where) . "
            GROUP BY p.id
            ORDER BY p.published_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function count_published_posts(PDO $pdo, string $query = '', string $category = ''): int
{
    $where = ["status = 'published'", 'published_at IS NOT NULL', 'published_at <= NOW()'];
    $params = [];
    if ($query !== '') {
        $where[] = '(title LIKE :query OR excerpt LIKE :query OR content LIKE :query OR tags LIKE :query)';
        $params['query'] = '%' . $query . '%';
    }
    if ($category !== '') {
        $where[] = 'category = :category';
        $params['category'] = $category;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE ' . implode(' AND ', $where));
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function published_categories(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT category, COUNT(*) AS total FROM posts WHERE status = 'published' AND category <> '' GROUP BY category ORDER BY category");
    return $stmt->fetchAll();
}

function published_post_by_slug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare("SELECT p.*, COUNT(c.id) AS comment_count
                           FROM posts p
                           LEFT JOIN comments c ON c.post_id = p.id AND c.status = 'approved'
                           WHERE p.slug = :slug AND p.status = 'published' AND p.published_at <= NOW()
                           GROUP BY p.id LIMIT 1");
    $stmt->execute(['slug' => $slug]);
    $post = $stmt->fetch();
    return $post ?: null;
}

function approved_comments(PDO $pdo, int $postId): array
{
    $stmt = $pdo->prepare("SELECT id, name, comment, created_at FROM comments WHERE post_id = :post_id AND status = 'approved' ORDER BY created_at DESC");
    $stmt->execute(['post_id' => $postId]);
    return $stmt->fetchAll();
}
