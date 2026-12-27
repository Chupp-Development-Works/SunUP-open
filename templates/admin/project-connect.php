<?php require __DIR__ . '/project-head.php' ?>
<div class="card pad">
  <h2>Download button for your website</h2>
  <p class="soft">Picks the visitor's platform, and shows the last few changes. Paste it where you want the button.</p>
  <code class="secret">&lt;script src="<?= e(app_url('/widget.js')) ?>" data-project="<?= e($project['slug']) ?>" data-changelog="3" async&gt;&lt;/script&gt;</code>
</div>
<div class="card pad">
  <h2>Update checks for your app</h2>
  <dl class="urls">
<?php foreach (['Any app' => "/api/v1/projects/{$project['slug']}/latest?current=1.0.0&os=linux&arch=x64", 'electron-updater, with the generic provider' => "/feeds/{$project['slug']}/electron/", 'Tauri 2' => "/feeds/{$project['slug']}/tauri/{{target}}/{{arch}}/{{current_version}}", 'Sparkle' => "/feeds/{$project['slug']}/appcast.xml"] as $label => $path): ?>
    <div><dt><?= $label ?></dt><dd><code class="secret"><?= e(app_url($path)) ?></code></dd></div>
<?php endforeach ?>
  </dl>
</div>
