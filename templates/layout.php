<?php
$siteAccent = Look::accent($look, $project ?? null);
$logo = Look::logoUrl($look);
// A mode someone picked beats the theme's own. The custom CSS comes last, so it can change anything.
$css = ($look['mode'] !== '' ? ":root{color-scheme:{$look['mode']}}" : '')
    . ($siteAccent !== '' ? ":root{--accent:$siteAccent;--on-accent:" . on_accent($siteAccent) . '}' : '')
    . $look['css'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title !== '' ? "$title - " : '') . $look['name']) ?></title>
<?php if ($description = ($project['tagline'] ?? '') ?: $look['description']): ?><meta name="description" content="<?= e($description) ?>">
<?php endif ?>
<?php if ($logo !== ''): ?>
<link rel="icon" href="<?= e($logo) ?>">
<?php else: ?>
<link rel="icon" href="/assets/favicon.png" sizes="32x32">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<?php endif ?>
<link rel="stylesheet" href="/assets/style.css?v=<?= SUNUP_VERSION ?>">
<link rel="stylesheet" href="/assets/theme-<?= e($look['theme']) ?>.css?v=<?= SUNUP_VERSION ?>">
<?php if ($css !== ''): ?><style nonce="<?= $nonce ?>"><?= $css ?></style>
<?php endif ?>
</head>
<body class="<?= e($template) ?>-page theme-<?= e($look['theme']) ?>">
<?= $content ?>
</body>
</html>
