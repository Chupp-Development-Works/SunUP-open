<?php
// The front page has the name as its heading, so only the logo goes above it there.
$isFront = $template === 'home';
$logo = Look::logoUrl($look);
if (!$isFront || $logo !== '' || $look['home'] !== ''): ?>
<header class="site-top">
<?php if (!$isFront || $logo !== ''): ?>
  <a class="brand" href="/"><?php if ($logo !== ''): ?><img src="<?= e($logo) ?>" alt="<?= $isFront ? e($look['name']) : '' ?>"><?php endif ?><?php if (!$isFront): ?><span><?= e($look['name']) ?></span><?php endif ?></a>
<?php endif ?>
<?php if ($look['home'] !== ''): ?>
  <a class="home-link out" href="<?= e($look['home']) ?>"><?= e(preg_replace('/^www\./', '', url_authority($look['home']))) ?></a>
<?php endif ?>
</header>
<?php endif ?>
