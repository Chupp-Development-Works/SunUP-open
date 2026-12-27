<?php $base = '/manage/projects/' . $project['slug']; ?>
<div class="top">
  <div>
    <a class="back" href="/manage/projects">Projects</a>
    <h1><?= e($project['name']) ?></h1>
    <p><a href="/<?= e($project['slug']) ?>">Open its page</a></p>
  </div>
  <button type="button" class="primary" data-open="new-release">New release</button>
</div>
<nav class="tabs" aria-label="<?= e($project['name']) ?>">
<?php foreach (['' => 'Releases', 'installs' => 'Installs', 'connect' => 'Connect', 'settings' => 'Settings'] as $key => $label): ?>
  <a href="<?= $base . ($key === '' ? '' : "/$key") ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
</nav>
<dialog id="new-release" aria-labelledby="new-release-title">
  <form method="post" action="<?= $base ?>/releases/new"><?= $csrf ?>
    <h2 id="new-release-title">New release</h2>
    <label>Version <input name="version" required placeholder="1.0.0"></label>
    <label>Channel <select name="channel"><?php foreach (Releases::CHANNELS as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach ?></select></label>
    <p class="soft">It starts as a draft. You add files and notes next.</p>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Create draft</button></div>
  </form>
</dialog>
