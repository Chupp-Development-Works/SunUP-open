<?php if (($icon = Look::logoUrl($look)) !== ''): ?>
<link rel="icon" href="<?= e($icon) ?>">
<link rel="apple-touch-icon" href="<?= e($icon) ?>">
<?php else: ?>
<link rel="icon" href="/assets/favicon.png?v=<?= SUNUP_VERSION ?>" sizes="32x32">
<link rel="icon" href="/assets/favicon.svg?v=<?= SUNUP_VERSION ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=<?= SUNUP_VERSION ?>">
<?php endif ?>
