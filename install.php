<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$lockFile = __DIR__ . '/includes/install.lock';
$installed = is_file($lockFile);
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $seed = !empty($_POST['seed_demo']);

    if (mb_strlen($name) < 2) {
        $error = 'Enter your name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid admin email.';
    } elseif (strlen($password) < 10) {
        $error = 'Use an admin password with at least 10 characters.';
    } else {
        try {
            $pdo = db();
            $sql = file_get_contents(__DIR__ . '/database.sql');
            if ($sql === false) {
                throw new RuntimeException('database.sql could not be read.');
            }
            foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }

            $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (:name, :email, :password_hash) ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash)');
            $stmt->execute([
                'name' => $name,
                'email' => mb_strtolower($email),
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            if ($seed) {
                $count = (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
                if ($count === 0) {
                    $demoPosts = [
                        [
                            'How I Am Building an AI Data Analytics Agent',
                            'how-i-am-building-an-ai-data-analytics-agent',
                            'A practical look at turning uploaded datasets into natural-language answers, charts and decision-ready reports.',
                            '<p>Data analysis becomes far more useful when people can ask questions in plain language. My AI Data Analytics Agent is designed to accept structured datasets, understand their columns and answer questions with grounded calculations.</p><h2>The core workflow</h2><p>The agent validates the uploaded data, creates a compact schema summary, chooses the right analysis operation and generates charts or written insights. The long-term direction includes forecasting, PDF reports and secure tool-based workflows.</p><blockquote>The goal is not to replace analysis. It is to make reliable analysis faster and more accessible.</blockquote>',
                            'AI & Data',
                            'AI, Data Analytics, Python, LLM, Agent',
                        ],
                        [
                            'Why Portfolio Projects Should Explain Decisions',
                            'why-portfolio-projects-should-explain-decisions',
                            'A good case study shows the problem, trade-offs and measurable result—not only screenshots and source code.',
                            '<p>A portfolio project is stronger when it explains why the project exists, who it helps and how the technical decisions support the outcome.</p><h2>A useful project story</h2><ul><li>Define the real problem.</li><li>Explain your role and constraints.</li><li>Show the architecture and key decisions.</li><li>Share what you learned and what you would improve.</li></ul><p>This approach helps recruiters and collaborators understand how you think, not only what tools you used.</p>',
                            'Career',
                            'Portfolio, Projects, Career, Case Study',
                        ],
                    ];
                    $insert = $pdo->prepare("INSERT INTO posts (title, slug, excerpt, content, category, tags, status, published_at, seo_title, meta_description) VALUES (:title,:slug,:excerpt,:content,:category,:tags,'published',NOW(),:seo_title,:meta_description)");
                    foreach ($demoPosts as $post) {
                        $insert->execute([
                            'title' => $post[0],
                            'slug' => $post[1],
                            'excerpt' => $post[2],
                            'content' => $post[3],
                            'category' => $post[4],
                            'tags' => $post[5],
                            'seo_title' => $post[0] . ' | Rishav Portfolio Universe',
                            'meta_description' => $post[2],
                        ]);
                    }
                }
            }

            file_put_contents($lockFile, date(DATE_ATOM));
            $installed = true;
            $success = true;
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Install · Rishav Portfolio Universe</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="blog.css">
</head>
<body class="installer-page">
<canvas class="space-canvas" data-space-canvas></canvas>
<main class="installer-shell">
  <section class="install-card universe-panel">
    <div class="install-orbit"><span>R</span></div>
    <p class="kicker">One-time universe setup</p>
    <h1><?= $installed ? 'Installation complete' : 'Launch the Blog CMS' ?></h1>
    <?php if ($success): ?><div class="notice success">Database tables and your admin account were created successfully.</div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

    <?php if ($installed): ?>
      <p class="install-copy">The setup is locked. For security, delete <code>install.php</code> from your hosting after confirming that the admin panel works.</p>
      <div class="install-actions"><a class="primary-space-btn" href="admin/login.php">Open Admin Universe</a><a class="ghost-space-btn" href="blog.php">View Blog</a></div>
    <?php else: ?>
      <ol class="setup-steps"><li>Edit <code>includes/config.php</code> with your Hostinger MySQL details.</li><li>Complete this form to create the first admin account.</li><li>Delete <code>install.php</code> after installation.</li></ol>
      <form method="post" class="space-form">
        <?= csrf_field() ?>
        <label>Your name<input type="text" name="name" required value="Rishav Mishra" autocomplete="name"></label>
        <label>Admin email<input type="email" name="email" required value="rishavmishra2005@gmail.com" autocomplete="email"></label>
        <label>Admin password<input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="At least 10 characters"></label>
        <label class="check-row"><input type="checkbox" name="seed_demo" value="1" checked><span>Add two editable demo blog posts</span></label>
        <button type="submit" class="primary-space-btn">Create database tables & admin</button>
      </form>
    <?php endif; ?>
  </section>
</main>
<script src="space-shell.js"></script>
</body>
</html>
