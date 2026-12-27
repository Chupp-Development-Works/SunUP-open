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
</header>
<main>
<?= $content ?>
</main>
</body>
</html>
