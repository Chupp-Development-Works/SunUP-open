<?php $base = '/manage/projects/' . $project['slug']; ?>
<div class="top">
  <div><h1><?= e($project['name']) ?></h1><p class="soft"><?= $project['tagline'] !== '' ? e($project['tagline']) : 'Add a tagline in its settings.' ?></p></div>
  <div class="actions"><button type="button" data-copy="<?= e(app_url('/' . $project['slug'])) ?>">Copy link</button><a class="button out" href="/<?= e($project['slug']) ?>" target="_blank">Open its page</a><button type="button" class="primary" data-compose="<?= e($project['slug']) ?>">New release</button></div>
</div>
<nav class="tabs" aria-label="<?= e($project['name']) ?>">
<?php foreach (['' => 'Releases', 'installs' => 'Installs', 'connect' => 'Connect', 'settings' => 'Settings'] as $key => $label): ?>
  <a href="<?= $base . ($key === '' ? '' : "/$key") ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
</nav>
