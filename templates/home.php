<h1 class="page-title">Software</h1>
<?php if (!$projects): ?><p class="muted">Nothing has been published here yet.</p><?php endif ?>
<ul class="projects">
<?php foreach ($projects as $p): ?>
  <li><a href="/<?= e($p['slug']) ?>">
    <span><strong><?= e($p['name']) ?></strong><span class="muted"><?= e($p['tagline']) ?></span></span>
    <span class="mono"><?= $p['latest'] ? e($p['latest']['version']) : 'Not released' ?></span>
  </a></li>
<?php endforeach ?>
</ul>
