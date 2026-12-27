<?php $mark = Look::logoUrl($look); $brand = Look::brand($look); if ($mark !== '' || $brand !== 'SunUP'): ?>
  <div class="mark-row"><?php if ($mark !== ''): ?><img src="<?= e($mark) ?>" alt=""><?php endif ?><strong><?= e($brand) ?></strong></div>
<?php else: ?>
  <picture><source srcset="/assets/logo-dark.svg" media="(prefers-color-scheme: dark)"><img src="/assets/logo.svg" alt="SunUP" width="200"></picture>
<?php endif ?>
