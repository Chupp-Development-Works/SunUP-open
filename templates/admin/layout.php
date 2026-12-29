<?php
$bare = empty($admin);
$mark = Look::logoUrl($look) ?: '/assets/icon.svg?v=' . SUNUP_VERSION;
$csrfField = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> - <?= e(Look::brand($look)) ?></title>
<?php require dirname(__DIR__) . '/icons.php' ?>
<link rel="stylesheet" href="/assets/manage.css?v=<?= SUNUP_VERSION ?>">
</head>
<?php if ($bare): ?>
<body class="plain">
<?= $content ?>
</body>
<?php else: ?>
<body>
<aside>
  <a class="brand" href="/manage"><img src="<?= e($mark) ?>" alt=""> <?= e(Look::brand($look)) ?></a>
  <button type="button" class="new-release" data-compose><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 13.500V3.500m0 0L6 7.500m4-4 4 4M3.500 13v2A1.500 1.500 0 0 0 5 16.500h10a1.500 1.500 0 0 0 1.500-1.500v-2"/></svg>New release</button>
  <nav aria-label="Manager">
<?php
$icons = [
    'overview' => '<path d="M3 3h5.500v5.500H3zM11.500 3H17v5.500h-5.500zM3 11.500h5.500V17H3zM11.500 11.500H17V17h-5.500z"/>',
    'buckets' => '<path d="M2.500 5.500A1.500 1.500 0 0 1 4 4h3.500l2 2.250H16a1.500 1.500 0 0 1 1.500 1.500V14.500A1.500 1.500 0 0 1 16 16H4a1.500 1.500 0 0 1-1.500-1.500z"/>',
    'look' => '<path d="M10 2.500a7.500 7.500 0 1 0 0 15c1.300 0 1.900-.9 1.600-1.900-.4-1.300.4-2.300 1.700-2.300h1.700c1.500 0 2.500-1.100 2.500-2.800 0-4.400-3.400-8-7.500-8z"/><path d="M6.500 9.500h.01M9 6h.01M13 6.700h.01"/>',
    'tokens' => '<circle cx="6.500" cy="13.500" r="3.500"/><path d="M9 11l7.500-7.500M13 7l2.500 2.500"/>',
];
foreach (['overview' => ['/manage', 'Home'], 'buckets' => ['/manage/buckets', 'Files'], 'look' => ['/manage/look', 'Look'], 'tokens' => ['/manage/tokens', 'API tokens']] as $key => [$href, $label]): ?>
    <a href="<?= $href ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 20 20" aria-hidden="true"><?= $icons[$key] ?></svg><span><?= $label ?></span><?= isset($counts[$key]) && $counts[$key] > 0 ? '<small>' . number_format($counts[$key]) . '</small>' : '' ?></a>
<?php endforeach ?>
  </nav>
<?php if ($composer): ?>
  <nav class="my-projects" aria-label="Projects">
    <h2>Projects</h2>
<?php foreach ($composer as $c): $newest = array_values(array_filter($c['releases'], fn (array $r) => $r[1] === 'live'))[0][0] ?? ''; ?>
    <a href="/manage/projects/<?= e($c['slug']) ?>"<?= ($project['slug'] ?? '') === $c['slug'] ? ' aria-current="page"' : '' ?>><span><?= e($c['name']) ?></span><small><?= e($newest) ?></small></a>
<?php endforeach ?>
  </nav>
<?php endif ?>
  <div class="side-end">
    <a class="update" href="/manage/update"<?= $newer ? '' : ' hidden' ?>>Update to <span><?= e($newer) ?></span></a>
<?php require __DIR__ . '/account.php' ?>
  </div>
</aside>
<main data-csrf="<?= e(Auth::csrf()) ?>">
<?= $content ?>
</main>
<?php require __DIR__ . '/account-windows.php'; require __DIR__ . '/composer.php' ?>
<div class="toasts" role="status">
<?php foreach ($toasts as [$kind, $html]) { require __DIR__ . '/toast.php'; } ?>
</div>
<script src="/assets/admin.js?v=<?= SUNUP_VERSION ?>"></script>
<script type="module" src="/assets/composer.js?v=<?= SUNUP_VERSION ?>"></script>
</body>
<?php endif ?>
</html>
