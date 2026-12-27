<main class="alone">
<div class="in"><?php require __DIR__ . '/site-top.php' ?></div>
<div class="problem">
  <p class="mono muted"><?= $status ?></p>
  <h1><?= e($message) ?></h1>
  <p><a href="<?= e(app_url('/')) ?>">See all downloads</a></p>
</div>
<?php require __DIR__ . '/site-foot.php' ?>
</main>
