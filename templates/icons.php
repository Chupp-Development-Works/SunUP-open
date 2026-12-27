<?php if (($icon = Look::logoUrl($look)) !== ''): ?>
<link rel="icon" href="<?= e($icon) ?>">
<link rel="apple-touch-icon" href="<?= e($icon) ?>">
<?php else: ?>
<link rel="icon" href="/assets/favicon.png" sizes="32x32">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<?php endif ?>
