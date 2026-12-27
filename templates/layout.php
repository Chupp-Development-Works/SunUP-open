<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title !== '' ? "$title - " : '') . e(env('SITE_NAME', 'Downloads')) ?></title>
<link rel="icon" href="/assets/favicon.png" sizes="32x32">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="stylesheet" href="/assets/style.css?v=<?= SUNUP_VERSION ?>">
<style nonce="<?= $nonce ?>">:root{--accent:<?= e($accent) ?>;--on-accent:<?= on_accent($accent) ?>}</style>
</head>
<body>
<header class="top">
  <a class="brand" href="/"><?= e(env('SITE_NAME', 'Downloads')) ?></a>
<?php if (!empty($admin)): ?>
  <nav aria-label="Admin">
    <a href="/admin">Projects</a>
    <a href="/admin/buckets">Files</a>
    <a href="/admin/tokens">API tokens</a>
    <form method="post" action="/admin/logout"><input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>"><button class="link">Sign out</button></form>
  </nav>
<?php endif ?>
</header>
<main<?= !empty($admin) ? ' class="admin" data-csrf="' . e(Auth::csrf()) . '"' : '' ?>>
<?php if (!empty($flash)): ?><p class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p><?php endif ?>
<?= $content ?>
</main>
<?php if (!empty($admin)): ?><script src="/assets/admin.js?v=<?= SUNUP_VERSION ?>"></script><?php endif ?>
</body>
</html>
