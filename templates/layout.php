<?php
$siteAccent = Look::accent($look, $project ?? null);
// The custom CSS comes last, so it can change anything.
$css = ($siteAccent !== '' ? ":root{--accent:$siteAccent;--on-accent:" . on_accent($siteAccent) . '}' : '')
    . $look['css'];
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
<link rel="stylesheet" id="theme" href="/assets/theme-<?= e($look['theme']) ?>.css?v=<?= SUNUP_VERSION ?>">
<?php if ($css !== ''): ?><style nonce="<?= $nonce ?>"><?= $css ?></style>
<?php endif ?>
</head>
<body class="<?= e($template) ?>-page theme-<?= e($look['theme']) ?>">
<?= $content ?>
</body>
</html>
