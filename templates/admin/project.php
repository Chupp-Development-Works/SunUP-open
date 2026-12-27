<?php
$csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">';
$base = '/admin/projects/' . $project['slug'];
$total = array_sum(array_column($byVersion, 'n'));
?>
<h1><?= e($project['name']) ?></h1>
<p><a href="/<?= e($project['slug']) ?>">Public page</a></p>

<h2>Releases</h2>
<?php if ($releases): ?>
<div class="scroll"><table>
  <thead><tr><th>Version</th><th>Channel</th><th>Status</th><th class="num">Files</th><th class="num">Downloads</th><th>Published</th></tr></thead>
  <tbody>
<?php foreach ($releases as $r): ?>
  <tr>
    <td class="mono"><a href="<?= $base ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['version']) ?></a></td>
    <td><?= ucfirst($r['channel']) ?></td>
    <td><?= match ($r['status']) { 'draft' => 'Draft', 'yanked' => '<span class="tag bad">Pulled</span>', default => $r['rollout'] < 100 ? "Rolling out, {$r['rollout']}%" : 'Live' } ?></td>
    <td class="num"><?= count($r['assets']) ?></td>
    <td class="num"><?= number_format(array_sum(array_column($r['assets'], 'downloads'))) ?></td>
    <td><?= human_date($r['published_at']) ?></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<form method="post" action="<?= $base ?>/releases/new" class="row"><?= $csrf ?>
  <label>Version <input name="version" required placeholder="1.0.0"></label>
  <label>Channel <select name="channel"><?php foreach (Releases::CHANNELS as $c): ?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach ?></select></label>
  <button class="button">New release</button>
</form>

<h2>Active installs</h2>
<?php if ($total): ?>
<p class="muted"><?= number_format($total) ?> in the last <?= Fleet::ACTIVE_DAYS ?> days, from clients that send an install id.</p>
<div class="fleet">
  <?php foreach (['By version' => $byVersion, 'By platform' => $byOs] as $label => $rows): ?>
  <div><h3><?= $label ?></h3>
    <?php foreach ($rows as $row): $name = $label === 'By version' ? $row['label'] : (Platform::OS[$row['label']] ?? 'Not sent'); ?>
    <div class="bar"><span class="mono"><?= e($name) ?></span><progress max="<?= $total ?>" value="<?= $row['n'] ?>" aria-label="<?= e($name) ?>"></progress><span class="num"><?= number_format((int) $row['n']) ?> <span class="muted"><?= round($row['n'] * 100 / $total) ?>%</span></span></div>
    <?php endforeach ?>
  </div>
  <?php endforeach ?>
</div>
<?php else: ?><p class="muted">None yet. Add <code>id=&lt;random UUID&gt;</code> to your update checks to count installs.</p><?php endif ?>

<h2>Put it on your site</h2>
<p class="muted">A download button that picks the visitor's platform, plus the last few changes.</p>
<textarea class="mono" rows="2" readonly aria-label="Embed code">&lt;script src="<?= e(app_url('/widget.js')) ?>" data-project="<?= e($project['slug']) ?>" data-changelog="3" async&gt;&lt;/script&gt;</textarea>

<h2>Update addresses</h2>
<dl class="urls">
  <dt>JSON</dt><dd><code><?= e(app_url("/api/v1/projects/{$project['slug']}/latest?current=1.0.0&os=linux&arch=x64")) ?></code></dd>
  <dt>electron-updater</dt><dd><code><?= e(app_url("/feeds/{$project['slug']}/electron/")) ?></code></dd>
  <dt>Tauri</dt><dd><code><?= e(app_url("/feeds/{$project['slug']}/tauri/{{target}}/{{arch}}/{{current_version}}")) ?></code></dd>
  <dt>Sparkle</dt><dd><code><?= e(app_url("/feeds/{$project['slug']}/appcast.xml")) ?></code></dd>
</dl>

<h2>Settings</h2>
<form method="post" action="<?= $base ?>" class="stack"><?= $csrf ?>
  <label>Name <input name="name" value="<?= e($project['name']) ?>" required maxlength="80"></label>
  <label>Tagline <input name="tagline" value="<?= e($project['tagline']) ?>" maxlength="200"></label>
  <label>Website <input name="homepage" type="url" value="<?= e($project['homepage']) ?>"></label>
  <label>Accent color <input name="accent" type="color" value="<?= e($project['accent']) ?>"></label>
  <label>Public signing key <input name="public_key" class="mono" value="<?= e($project['public_key']) ?>"><span class="hint">Once set, uploads must be signed. Leave empty to allow unsigned files.</span></label>
  <label>Mirror from GitHub <input name="github_repo" value="<?= e($project['github_repo']) ?>" placeholder="owner/repository"><span class="hint">New GitHub releases are copied here automatically. Pre-releases go to Beta.</span></label>
  <label class="check"><input type="checkbox" name="listed" value="1"<?= $project['listed'] ? ' checked' : '' ?>> Show on the front page</label>
  <button class="button">Save settings</button>
</form>
<?php if ($project['github_repo'] !== ''): ?>
<form method="post" action="<?= $base ?>/sync" class="row"><?= $csrf ?>
  <button class="button quiet">Sync from GitHub now</button>
  <span class="muted small"><?= $project['last_sync_at'] ? 'Last sync ' . e($project['last_sync_at']) . ': ' . e($project['last_sync_result']) : 'Not synced yet.' ?></span>
</form>
<?php endif ?>

<details class="danger"><summary>Delete this project</summary>
  <form method="post" action="<?= $base ?>/delete" class="row"><?= $csrf ?>
    <label>Type <?= e($project['slug']) ?> to delete it with every release and file <input name="confirm" required autocomplete="off"></label>
    <button class="button bad">Delete project</button>
  </form>
</details>
