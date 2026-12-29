<?php
$own = $project['accent'] ?? '';
// The custom CSS comes last, so it can change anything.
$css = ($own !== '' ? ":root{--accent:$own;--on-accent:" . on_accent($own) . '}' : '') . $look['css'];
?>
<!doctype html>
<html lang="en" data-mode="<?= e($look['mode']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title !== '' ? "$title - " : '') . $look['name']) ?></title>
<?php if ($description = ($project['tagline'] ?? '') ?: $look['description']): ?><meta name="description" content="<?= e($description) ?>">
<?php endif ?>
<?php require __DIR__ . '/icons.php' ?>
<link rel="stylesheet" href="/assets/style.css?v=<?= SUNUP_VERSION ?>">
<link rel="stylesheet" id="layout" href="/assets/layout-<?= e($look['layout']) ?>.css?v=<?= SUNUP_VERSION ?>">
<style id="look" nonce="<?= $nonce ?>"><?= Look::css($look) ?></style>
<?php if ($css !== ''): ?><style nonce="<?= $nonce ?>"><?= $css ?></style>
<?php endif ?>
</head>
<body class="<?= e($template) ?>-page layout-<?= e($look['layout']) ?>">
<?= $content ?>
</body>
</html>
