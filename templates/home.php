<main>
<div class="lead"><div class="in">
<?php require __DIR__ . '/site-top.php' ?>
<section class="hero"><div>
  <h1><?= e($look['name']) ?></h1>
  <?php if ($look['description'] !== ''): ?><p class="lede"><?= nl2br(e($look['description'])) ?></p><?php endif ?>
</div></section>
</div></div>
<div class="below">
<div class="rest">
<?php if ($projects): ?>
<ul class="projects">
<?php foreach ($projects as $p): ?>
  <li><a href="/<?= e($p['slug']) ?>">
    <span><strong><?= e($p['name']) ?></strong><?php if ($p['tagline'] !== ''): ?><span class="muted"><?= e($p['tagline']) ?></span><?php endif ?></span>
    <?= $p['latest'] ? '<span class="number">' . ($p['latest']['channel'] === 'stable' ? '' : '<span class="tag">' . ucfirst($p['latest']['channel']) . '</span> ') . e($p['latest']['version']) . '</span>' : '<span class="muted">Not released</span>' ?>
  </a></li>
<?php endforeach ?>
</ul>
<?php else: ?>
<p class="muted nothing">Nothing has been published here yet.</p>
<?php endif ?>
</div>
<?php require __DIR__ . '/site-foot.php' ?>
</div>
</main>
