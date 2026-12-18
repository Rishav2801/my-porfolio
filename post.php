<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/blog-data.php';

/*
|--------------------------------------------------------------------------
| Read and validate URL parameters
|--------------------------------------------------------------------------
| Supported URLs:
| post.php?slug=your-blog-slug
| post.php?id=1
*/

$slug = trim(rawurldecode((string) ($_GET['slug'] ?? '')));
$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$post = null;
$comments = [];
$dbError = '';
$commentState = trim((string) ($_GET['comment'] ?? ''));

try {
    $pdo = db();

    /*
    |--------------------------------------------------------------------------
    | Find published post
    |--------------------------------------------------------------------------
    */

    if ($slug !== '') {
        $stmt = $pdo->prepare(
            "SELECT *
             FROM posts
             WHERE slug = :slug
               AND LOWER(TRIM(status)) = 'published'
               AND (
                    published_at IS NULL
                    OR published_at = '0000-00-00 00:00:00'
                    OR published_at <= NOW()
               )
             LIMIT 1"
        );

        $stmt->execute([
            ':slug' => $slug,
        ]);

        $post = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } elseif ($postId !== false && $postId !== null) {
        $stmt = $pdo->prepare(
            "SELECT *
             FROM posts
             WHERE id = :id
               AND LOWER(TRIM(status)) = 'published'
               AND (
                    published_at IS NULL
                    OR published_at = '0000-00-00 00:00:00'
                    OR published_at <= NOW()
               )
             LIMIT 1"
        );

        $stmt->execute([
            ':id' => $postId,
        ]);

        $post = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if ($post) {
        $comments = approved_comments($pdo, (int) $post['id']);
    }
} catch (Throwable $exception) {
    error_log('Post page error: ' . $exception->getMessage());
    $dbError = 'The blog database is temporarily unavailable. Please try again shortly.';
}

if (!$post && $dbError === '') {
    http_response_code(404);
}

/*
|--------------------------------------------------------------------------
| Page metadata
|--------------------------------------------------------------------------
*/

if ($post) {
    $postTitle = trim((string) ($post['title'] ?? ''));
    $seoTitle = trim((string) ($post['seo_title'] ?? ''));
    $metaDescription = trim((string) ($post['meta_description'] ?? ''));
    $excerpt = trim((string) ($post['excerpt'] ?? ''));
    $content = (string) ($post['content'] ?? '');

    $title = $seoTitle !== ''
        ? $seoTitle
        : $postTitle . ' | Rishav Portfolio Universe';

    $description = $metaDescription !== ''
        ? $metaDescription
        : ($excerpt !== '' ? $excerpt : excerpt_text($content, 220));
} else {
    $title = 'Transmission Not Found | Rishav Portfolio Universe';
    $description = 'The requested blog transmission could not be found.';
}

/*
|--------------------------------------------------------------------------
| Featured image helper
|--------------------------------------------------------------------------
*/

$featuredImage = '';

if ($post && !empty($post['featured_image'])) {
    $featuredImage = trim((string) $post['featured_image']);

    // Prevent accidental absolute filesystem paths from being printed.
    $featuredImage = str_replace('\\', '/', $featuredImage);
    $featuredImage = ltrim($featuredImage, '/');

    // If database only stores filename, use uploads/blogs folder.
    if (
        $featuredImage !== ''
        && !str_contains($featuredImage, '/')
        && !preg_match('~^https?://~i', $featuredImage)
    ) {
        $featuredImage = 'uploads/blogs/' . $featuredImage;
    }
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#020306">
    <meta name="description" content="<?= e($description) ?>">

    <title><?= e($title) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="blog.css">
</head>

<body class="post-page">

<canvas class="space-canvas" data-space-canvas></canvas>
<div class="space-noise"></div>

<header class="space-header">
    <a class="space-brand" href="index.php">
        <span class="brand-planet">R</span>

        <span>
            <b>RISHAV</b>
            <small>PORTFOLIO UNIVERSE</small>
        </span>
    </a>

    <nav>
        <a href="index.php">Home Universe</a>
        <a class="active" href="blog.php">Blog</a>

        <?php if ($post): ?>
            <a href="#comments">Comments</a>
        <?php endif; ?>
    </nav>

    <a class="header-cta" href="blog.php">
        Back to Blog <span>←</span>
    </a>
</header>

<main class="post-shell">

<?php if ($dbError !== ''): ?>

    <div class="empty-universe error-state">
        <div class="empty-planet"></div>

        <h1>Connection interrupted</h1>

        <p><?= e($dbError) ?></p>

        <a href="blog.php">Return to Blog Universe</a>
    </div>

<?php elseif (!$post): ?>

    <div class="empty-universe">
        <div class="empty-planet"></div>

        <h1>Transmission not found</h1>

        <p>
            This article may have moved, remained a draft,
            has a future publication date, or left the public orbit.
        </p>

        <a href="blog.php">Return to Blog Universe</a>
    </div>

<?php else: ?>

    <?php
    $postContent = (string) ($post['content'] ?? '');
    $plainContent = trim(strip_tags($postContent));
    $wordCount = str_word_count($plainContent);
    $readingTime = max(1, (int) ceil($wordCount / 220));

    $postExcerpt = trim((string) ($post['excerpt'] ?? ''));

    if ($postExcerpt === '') {
        $postExcerpt = excerpt_text($postContent, 260);
    }

    $publishedDate = !empty($post['published_at'])
        ? (string) $post['published_at']
        : (string) ($post['created_at'] ?? '');
    ?>

    <article class="article-universe">

        <header class="article-hero">

            <div class="article-heading">

                <p class="kicker">
                    <span></span>
                    <?= e((string) ($post['category'] ?? 'General')) ?> transmission
                </p>

                <h1><?= e((string) $post['title']) ?></h1>

                <p class="article-excerpt">
                    <?= e($postExcerpt) ?>
                </p>

                <div class="article-meta">
                    <span>
                        <?= $publishedDate !== ''
                            ? e(format_date($publishedDate, 'd F Y'))
                            : 'Publication date unavailable'
                        ?>
                    </span>

                    <span><?= $readingTime ?> min read</span>

                    <span>
                        <?= count($comments) ?>
                        comment<?= count($comments) === 1 ? '' : 's' ?>
                    </span>
                </div>
            </div>

            <div class="article-planet-wrap">
                <div class="article-orbit"></div>

                <?php if ($featuredImage !== ''): ?>

                    <img
                        class="article-cover"
                        src="<?= e($featuredImage) ?>"
                        alt="<?= e((string) $post['title']) ?>"
                        loading="eager"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                    >

                    <div class="article-cover fallback-cover" style="display:none"></div>

                <?php else: ?>

                    <div class="article-cover fallback-cover"></div>

                <?php endif; ?>

                <span class="article-coordinate">
                    BLOG /
                    <?= str_pad(
                        (string) $post['id'],
                        3,
                        '0',
                        STR_PAD_LEFT
                    ) ?>
                </span>
            </div>

        </header>

        <div class="article-layout">

            <aside class="article-author universe-panel">

                <img
                    src="assets/rishav-profile.png"
                    alt="Rishav Mishra"
                >

                <div>
                    <b>Rishav Mishra</b>

                    <small>
                        Data Analyst · AI/ML Engineer · Full-Stack Developer
                    </small>
                </div>

                <p>
                    Building intelligent products, meaningful data experiences
                    and scalable web applications.
                </p>

                <a href="index.php?world=5">
                    Connect with Rishav →
                </a>
            </aside>

            <div class="article-content universe-panel">
                <?= $postContent ?>
            </div>

        </div>

    </article>

    <section class="comments-universe" id="comments">

        <div class="comments-heading">

            <div>
                <p class="kicker">
                    <span></span>
                    Community signals
                </p>

                <h2>Opinions & Comments</h2>
            </div>

            <span>
                <?= count($comments) ?>
                approved response<?= count($comments) === 1 ? '' : 's' ?>
            </span>
        </div>

        <?php if ($commentState === 'received'): ?>

            <div class="notice success">
                Your comment reached the Admin Universe and will appear after approval.
            </div>

        <?php elseif ($commentState === 'error'): ?>

            <div class="notice error">
                <?= e(
                    (string) (
                        $_SESSION['comment_error']
                        ?? 'Please check the comment form and try again.'
                    )
                ) ?>
            </div>

            <?php unset($_SESSION['comment_error']); ?>

        <?php endif; ?>

        <div class="comments-layout">

            <div class="comment-list">

                <?php if (!$comments): ?>

                    <div class="no-comments universe-panel">
                        <div class="comment-moon"></div>

                        <h3>Be the first signal</h3>

                        <p>
                            Share a useful thought, question or opinion
                            about this article.
                        </p>
                    </div>

                <?php endif; ?>

                <?php foreach ($comments as $comment): ?>

                    <?php
                    $commentName = trim((string) ($comment['name'] ?? 'Visitor'));
                    $initial = function_exists('mb_substr')
                        ? mb_strtoupper(mb_substr($commentName, 0, 1))
                        : strtoupper(substr($commentName, 0, 1));
                    ?>

                    <article class="comment-card universe-panel">

                        <div class="comment-avatar">
                            <?= e($initial) ?>
                        </div>

                        <div>
                            <header>
                                <b><?= e($commentName) ?></b>

                                <time>
                                    <?= e(
                                        format_date(
                                            (string) $comment['created_at'],
                                            'd M Y · h:i A'
                                        )
                                    ) ?>
                                </time>
                            </header>

                            <p>
                                <?= nl2br(e((string) $comment['comment'])) ?>
                            </p>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <form
                class="comment-form universe-panel"
                method="post"
                action="comment-submit.php"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="post_id"
                    value="<?= (int) $post['id'] ?>"
                >

                <input
                    type="hidden"
                    name="slug"
                    value="<?= e((string) $post['slug']) ?>"
                >

                <div class="honeypot" aria-hidden="true">
                    <label>
                        Website

                        <input
                            type="text"
                            name="website"
                            tabindex="-1"
                            autocomplete="off"
                        >
                    </label>
                </div>

                <p class="kicker">
                    <span></span>
                    Send your opinion
                </p>

                <h3>Join the conversation</h3>

                <label>
                    Your name

                    <input
                        type="text"
                        name="name"
                        required
                        minlength="2"
                        maxlength="100"
                        autocomplete="name"
                    >
                </label>

                <label>
                    Your email

                    <input
                        type="email"
                        name="email"
                        required
                        maxlength="190"
                        autocomplete="email"
                    >

                    <small>
                        Your email is visible only to the admin.
                    </small>
                </label>

                <label>
                    Your comment

                    <textarea
                        name="comment"
                        required
                        minlength="5"
                        maxlength="1500"
                        rows="7"
                        placeholder="Share your opinion, question or feedback…"
                    ></textarea>
                </label>

                <button type="submit" class="primary-space-btn">
                    Transmit comment <span>→</span>
                </button>

                <p class="moderation-note">
                    Comments are reviewed before they enter the public orbit.
                </p>

            </form>

        </div>

    </section>

<?php endif; ?>

</main>

<footer class="space-footer">
    <span>© <?= date('Y') ?> Rishav Mishra</span>

    <a href="blog.php">Blog Universe</a>

    <a href="admin/login.php">Admin Universe</a>
</footer>

<script src="space-shell.js"></script>

</body>
</html>