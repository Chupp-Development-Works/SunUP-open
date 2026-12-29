<?php
require __DIR__ . '/project-head.php';
$row = fn (string $text) => '<div class="copy-row"><code class="secret">' . e($text) . '</code><button type="button" data-copy="' . e($text) . '">Copy</button></div>';
$slug = $project['slug'];
$links = [];
foreach ($latest['assets'] ?? [] as $a) {
    if ($a['os'] !== 'any') {
        $exact = isset(['any' => 1, 'universal' => 1][$a['arch']]) ? '' : "-{$a['arch']}";
        $links[$a['os'] . $exact] = Platform::OS[$a['os']] . ($exact === '' ? '' : ' ' . Platform::ARCH[$a['arch']]);
    }
}
$links = $links ?: ['windows' => 'Windows'];
[$os, $arch] = explode('-', array_key_first($links)) + [1 => 'x64'];
?>
<?php if (!$latest): ?><p class="soft">These start working once you publish a release.</p>
<?php endif ?>
<div class="halves">
<div class="stack">
<div class="card pad">
  <h2>Download button for your website</h2>
  <p class="soft">Paste it where you want the button. It picks each visitor's platform, and shows the last few changes.</p>
  <?= $row('<script src="' . app_url('/widget.js') . '" data-project="' . $slug . '" data-changelog="3" async></script>') ?>
<?php if ($latest): ?>
  <p class="soft">It looks like this:</p>
  <div class="try-it"><script src="/widget.js?v=<?= SUNUP_VERSION ?>" data-project="<?= e($slug) ?>" data-changelog="3" async></script></div>
<?php endif ?>
</div>
</div>
<div class="stack">
<div class="card pad">
  <h2>Links to share</h2>
  <dl class="urls">
    <div><dt>Its page</dt><dd><?= $row(app_url("/$slug")) ?></dd></div>
<?php foreach ($links as $platform => $name): ?>
    <div><dt>Always the newest for <?= e($name) ?></dt><dd><?= $row(files_url("/dl/$slug/latest/$platform")) ?></dd></div>
<?php endforeach ?>
  </dl>
</div>
<div class="card pad">
  <h2>Update checks for your app</h2>
  <dl class="urls">
    <div><dt>Any app</dt><dd><?= $row(app_url("/api/v1/projects/$slug/latest?current=" . rawurlencode($latest['version'] ?? '1.0.0') . "&os=$os&arch=$arch")) ?><p class="hint">Change <code>current</code> to the version the app is running. The answer's <code>action</code> is <code>none</code>, <code>update</code> or <code>rollback</code>.</p></dd></div>
<?php foreach (['electron-updater, with the generic provider' => "/feeds/$slug/electron/", 'Tauri 2' => "/feeds/$slug/tauri/{{target}}/{{arch}}/{{current_version}}", 'Sparkle' => "/feeds/$slug/appcast.xml"] as $label => $path): ?>
    <div><dt><?= $label ?></dt><dd><?= $row(app_url($path)) ?></dd></div>
<?php endforeach ?>
  </dl>
</div>
</div>
</div>
