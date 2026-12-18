<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/blog-data.php';

/*
|--------------------------------------------------------------------------
| Request filters
|--------------------------------------------------------------------------
*/

$query = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

$pageInput = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($pageInput !== false && $pageInput !== null)
    ? max(1, $pageInput)
    : 1;

$perPage = 6;
$posts = [];
$categories = [];
$total = 0;
$pageCount = 1;
$dbError = '';

/*
|--------------------------------------------------------------------------
| Helper: generate public post URL
|--------------------------------------------------------------------------
*/

function public_post_url(array $post): string
{
    $slug = trim((string) ($post['slug'] ?? ''));

    if ($slug !== '') {
        return 'post.php?slug=' . rawurlencode($slug);
    }

    return 'post.php?id=' . (int) ($post['id'] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Helper: featured image path
|--------------------------------------------------------------------------
*/

function public_featured_image(array $post): string
{
    $image = trim((string) ($post['featured_image'] ?? ''));

    if ($image === '') {
        return '';
    }

    $image = str_replace('\\', '/', $image);

    /*
    | Keep remote image URLs unchanged.
    */
    if (preg_match('~^https?://~i', $image)) {
        return $image;
    }

    /*
    | Remove accidental leading slash.
    */
    $image = ltrim($image, '/');

    /*
    | If database contains only a filename,
    | use the blog uploads directory.
    */
    if (!str_contains($image, '/')) {
        return 'uploads/blogs/' . $image;
    }

    return $image;
}

/*
|--------------------------------------------------------------------------
| Fetch posts
|--------------------------------------------------------------------------
*/

try {
    $pdo = db();

    $total = count_published_posts(
        $pdo,
        $query,
        $category
    );

    $pageCount = max(
        1,
        (int) ceil($total / $perPage)
    );

    $page = min($page, $pageCount);

    $offset = ($page - 1) * $perPage;

    $posts = published_posts(
        $pdo,
        $perPage,
        $offset,
        $query,
        $category
    );

    $categories = published_categories($pdo);
} catch (Throwable $exception) {
    error_log(
        'Blog listing error: '
        . $exception->getMessage()
    );

    $posts = [];
    $categories = [];
    $total = 0;
    $pageCount = 1;

    $dbError = 'The Blog Universe is temporarily unavailable. Please try again shortly.';
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="theme-color"
        content="#020306"
    >

    <meta
        name="description"
        content="Ideas, experiments and practical notes from Rishav Mishra across data analytics, AI/ML and full-stack development."
    >

    <title>
        Blog Universe | Rishav Portfolio Universe
    </title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="blog.css"
    >
</head>

<body class="blog-list-page">

<canvas
    class="space-canvas"
    data-space-canvas
></canvas>

<div class="space-noise"></div>

<header class="space-header">

    <a
        class="space-brand"
        href="index.php"
    >
        <span class="brand-planet">R</span>

        <span>
            <b>RISHAV</b>
            <small>PORTFOLIO UNIVERSE</small>
        </span>
    </a>

    <nav>
        <a href="index.php">
            Home Universe
        </a>

        <a
            class="active"
            href="blog.php"
        >
            Blog
        </a>

        <a href="index.php?world=5">
            Contact
        </a>
    </nav>

    <a
        class="header-cta"
        href="index.php"
    >
        Return to Universe
        <span>→</span>
    </a>

</header>

<main class="blog-shell">

    <section class="blog-hero">

        <div class="hero-copy">

            <p class="kicker">
                <span></span>
                Blog transmission online
            </p>

            <h1>
                Rishav’s<br>
                <em>Knowledge</em><br>
                Universe
            </h1>

            <p>
                Practical notes, experiments and case-study thinking
                across data analytics, artificial intelligence,
                machine learning and product development.
            </p>

            <form
                class="blog-search"
                method="get"
                action="blog.php"
                role="search"
            >

                <label>
                    <span aria-hidden="true">⌕</span>

                    <input
                        type="search"
                        name="q"
                        value="<?= e($query) ?>"
                        placeholder="Search the knowledge universe"
                        maxlength="150"
                    >
                </label>

                <?php if ($category !== ''): ?>

                    <input
                        type="hidden"
                        name="category"
                        value="<?= e($category) ?>"
                    >

                <?php endif; ?>

                <button type="submit">
                    Search
                </button>

            </form>

            <div class="category-orbits">

                <a
                    class="<?= $category === '' ? 'active' : '' ?>"
                    href="blog.php"
                >
                    All Signals
                </a>

                <?php foreach ($categories as $item): ?>

                    <?php
                    $itemCategory = trim(
                        (string) ($item['category'] ?? '')
                    );

                    if ($itemCategory === '') {
                        continue;
                    }

                    $itemTotal = (int) ($item['total'] ?? 0);
                    ?>

                    <a
                        class="<?= $category === $itemCategory ? 'active' : '' ?>"
                        href="blog.php?category=<?= rawurlencode($itemCategory) ?>"
                    >
                        <?= e($itemCategory) ?>

                        <small>
                            <?= $itemTotal ?>
                        </small>
                    </a>

                <?php endforeach; ?>

            </div>

        </div>

        <div class="blog-planet-stage">

            <div class="hero-orbit orbit-one"></div>
            <div class="hero-orbit orbit-two"></div>
            <div class="hero-orbit orbit-three"></div>

            <div class="knowledge-planet">
                <span></span>
            </div>

            <div class="planet-label">
                <b>BLOG PLANET</b>

                <small>
                    <?= $total ?>
                    published transmission<?= $total === 1 ? '' : 's' ?>
                </small>
            </div>

            <?php foreach (
                array_slice($posts, 0, 3)
                as $index => $orbitPost
            ): ?>

                <?php
                $orbitPostUrl = public_post_url($orbitPost);
                $orbitTitle = trim(
                    (string) ($orbitPost['title'] ?? 'Untitled transmission')
                );
                $orbitCategory = trim(
                    (string) ($orbitPost['category'] ?? 'General')
                );
                ?>

                <a
                    class="orbit-post orbit-post-<?= $index + 1 ?>"
                    href="<?= e($orbitPostUrl) ?>"
                >
                    <span>
                        <?= str_pad(
                            (string) ($index + 1),
                            2,
                            '0',
                            STR_PAD_LEFT
                        ) ?>
                    </span>

                    <div>
                        <b><?= e($orbitTitle) ?></b>
                        <small><?= e($orbitCategory) ?></small>
                    </div>
                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <section
        class="blog-archive"
        id="archive"
    >

        <div class="section-heading-row">

            <div>
                <p class="kicker">
                    <span></span>
                    Archive coordinates
                </p>

                <h2>
                    <?php if ($query !== ''): ?>

                        Search results

                    <?php elseif ($category !== ''): ?>

                        <?= e($category) ?>

                    <?php else: ?>

                        Latest transmissions

                    <?php endif; ?>
                </h2>
            </div>

            <p>
                <?= $total ?>
                article<?= $total === 1 ? '' : 's' ?>
                found
            </p>

        </div>

        <?php if ($dbError !== ''): ?>

            <div class="empty-universe error-state">

                <div class="empty-planet"></div>

                <h3>Connection interrupted</h3>

                <p><?= e($dbError) ?></p>

                <a href="blog.php">
                    Retry connection
                </a>

            </div>

        <?php elseif (!$posts): ?>

            <div class="empty-universe">

                <div class="empty-planet"></div>

                <h3>No transmissions found</h3>

                <p>
                    Publish a blog from the Admin Universe
                    or try a different search.
                </p>

                <?php if (
                    $query !== ''
                    || $category !== ''
                ): ?>

                    <a href="blog.php">
                        Clear filters
                    </a>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="post-grid">

                <?php foreach (
                    $posts
                    as $index => $post
                ): ?>

                    <?php
                    $postUrl = public_post_url($post);
                    $featuredImage = public_featured_image($post);

                    $postTitle = trim(
                        (string) ($post['title'] ?? 'Untitled transmission')
                    );

                    $postCategory = trim(
                        (string) ($post['category'] ?? 'General')
                    );

                    $postExcerpt = trim(
                        (string) ($post['excerpt'] ?? '')
                    );

                    $postContent = (string) ($post['content'] ?? '');

                    if ($postExcerpt === '') {
                        $postExcerpt = excerpt_text(
                            $postContent,
                            180
                        );
                    }

                    $publishedDate = trim(
                        (string) ($post['published_at'] ?? '')
                    );

                    if ($publishedDate === '') {
                        $publishedDate = trim(
                            (string) ($post['created_at'] ?? '')
                        );
                    }

                    $commentCount = (int) (
                        $post['comment_count']
                        ?? 0
                    );
                    ?>

                    <article
                        class="post-card"
                        style="--delay: <?= $index * 70 ?>ms"
                    >

                        <a
                            class="post-visual"
                            href="<?= e($postUrl) ?>"
                            aria-label="Read <?= e($postTitle) ?>"
                        >

                            <?php if ($featuredImage !== ''): ?>

                                <img
                                    src="<?= e($featuredImage) ?>"
                                    alt="<?= e($postTitle) ?>"
                                    loading="lazy"
                                    onerror="
                                        this.style.display='none';
                                        this.nextElementSibling.style.display='block';
                                    "
                                >

                                <span
                                    class="fallback-planet"
                                    style="display:none"
                                ></span>

                            <?php else: ?>

                                <span class="fallback-planet"></span>

                            <?php endif; ?>

                            <i>
                                <?= e($postCategory) ?>
                            </i>

                        </a>

                        <div class="post-card-body">

                            <div class="post-meta">

                                <span>
                                    <?= $publishedDate !== ''
                                        ? e(format_date($publishedDate))
                                        : 'Date unavailable'
                                    ?>
                                </span>

                                <span>
                                    <?= $commentCount ?>
                                    comment<?= $commentCount === 1 ? '' : 's' ?>
                                </span>

                            </div>

                            <h3>
                                <a href="<?= e($postUrl) ?>">
                                    <?= e($postTitle) ?>
                                </a>
                            </h3>

                            <p>
                                <?= e($postExcerpt) ?>
                            </p>

                            <a
                                class="read-link"
                                href="<?= e($postUrl) ?>"
                            >
                                Read transmission
                                <span>→</span>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <?php if ($pageCount > 1): ?>

                <nav
                    class="pagination"
                    aria-label="Blog pagination"
                >

                    <?php for (
                        $i = 1;
                        $i <= $pageCount;
                        $i++
                    ): ?>

                        <?php
                        $params = [
                            'page' => $i,
                        ];

                        if ($query !== '') {
                            $params['q'] = $query;
                        }

                        if ($category !== '') {
                            $params['category'] = $category;
                        }
                        ?>

                        <a
                            class="<?= $i === $page ? 'active' : '' ?>"
                            href="blog.php?<?= e(http_build_query($params)) ?>"
                            aria-current="<?= $i === $page ? 'page' : 'false' ?>"
                        >
                            <?= $i ?>
                        </a>

                    <?php endfor; ?>

                </nav>

            <?php endif; ?>

        <?php endif; ?>

    </section>

</main>

<footer class="space-footer">

    <span>
        © <?= date('Y') ?> Rishav Mishra
    </span>

    <span>
        Data · AI · Product · Code
    </span>

    <a href="admin/login.php">
        Admin Universe
    </a>

</footer>

<script src="space-shell.js"></script>

</body>
</html>