<div class="top">
  <div><h1>Projects</h1><p class="soft">Each project gets its own download page and update address.</p></div>
  <button type="button" class="primary" data-open="add-project">Add project</button>
</div>
<?php if ($projects): ?>
<div class="modules">
<?php foreach ($projects as $p): $url = '/manage/projects/' . $p['slug']; $recent = array_sum($p['days']); ?>
  <article class="card project">
    <div class="line">
      <div><h2><a href="<?= e($url) ?>"><?= e($p['name']) ?></a></h2><?php if ($p['tagline'] !== ''): ?><p class="soft"><?= e($p['tagline']) ?></p><?php endif ?></div>
      <?= $p['latest'] ? '<span class="newest mono">' . e($p['latest']['version']) . '</span>' : '<span class="soft">Nothing released</span>' ?>
    </div>
    <dl class="numbers">
      <div><dt>Downloads</dt><dd><?= number_format((int) $p['downloads']) ?></dd></div>
      <div><dt>Last <?= count($p['days']) ?> days</dt><dd><?= number_format($recent) ?></dd></div>
      <div><dt>Active installs</dt><dd><?= number_format((int) $p['installs']) ?></dd></div>
    </dl>
    <?= Admin::smallChart($p['days']) ?>
    <div class="links"><a class="out" href="/<?= e($p['slug']) ?>" target="_blank">Open its page</a><a href="<?= e($url) ?>/connect">Connect</a><a href="<?= e($url) ?>/settings">Settings</a><?= $p['listed'] ? '' : '<span class="soft">Not on the front page</span>' ?></div>
  </article>
<?php endforeach ?>
</div>
<?php else: ?>
<div class="card"><div class="empty"><p>No projects yet. Add one for each app you want people to download.</p></div></div>
<?php endif ?>
<?php require __DIR__ . '/add-project.php' ?>
