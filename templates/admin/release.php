<?php
$csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">';
$base = "/admin/projects/{$project['slug']}/releases/" . rawurlencode($release['version']);
$draft = $release['status'] === 'draft';
?>
<p><a href="/admin/projects/<?= e($project['slug']) ?>"><?= e($project['name']) ?></a></p>
<h1 class="mono"><?= e($release['version']) ?></h1>
<p><?= match ($release['status']) { 'draft' => 'Draft. Nobody can see or download it yet.', 'yanked' => '<span class="tag bad">Pulled</span> ' . e($release['yank_message']), default => $release['rollout'] < 100 ? "Live, rolling out to {$release['rollout']}% of installs." : 'Live for everyone.' } ?></p>

<h2>Files</h2>
<?php if ($release['assets']): ?>
<div class="scroll"><table>
  <thead><tr><th>File</th><th>Platform</th><th class="num">Size</th><th>Signed</th><th class="num">Downloads</th><?= $draft ? '<th></th>' : '' ?></tr></thead>
  <tbody>
<?php foreach ($release['assets'] as $a): ?>
  <tr>
    <td><?= e($a['filename']) ?></td>
    <td><?= e(Platform::OS[$a['os']]) ?> <span class="muted"><?= e(Platform::ARCH[$a['arch']]) ?></span></td>
    <td class="num"><?= human_size((int) $a['size']) ?></td>
    <td><?= implode(', ', array_filter([$a['signature'] ? 'Yes' : '', $a['tauri_signature'] ? 'Tauri' : '', $a['sparkle_signature'] ? 'Sparkle' : ''])) ?: 'No' ?></td>
    <td class="num"><?= number_format((int) $a['downloads']) ?></td>
    <?php if ($draft): ?><td><form method="post" action="<?= e($base) ?>/asset-delete"><?= $csrf ?><input type="hidden" name="filename" value="<?= e($a['filename']) ?>"><button class="link">Remove</button></form></td><?php endif ?>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?php if ($project['public_key'] !== ''): ?>
<p class="muted">This project only takes signed files. Upload them with the CLI, which signs on your own machine.</p>
<?php elseif ($release['status'] !== 'yanked'): ?>
<form class="row" data-upload="release" data-url="/api/v1/projects/<?= e($project['slug']) ?>/releases/<?= e(rawurlencode($release['version'])) ?>/assets">
  <label>Add files <input type="file" multiple required></label>
  <label>Platform <select name="os"><option value="">From file name</option><?php foreach (Platform::OS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach ?></select></label>
  <label>Architecture <select name="arch"><option value="">From file name</option><?php foreach (Platform::ARCH as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach ?></select></label>
  <button class="button quiet">Upload</button>
  <p class="upload-status" role="status"></p>
</form>
<?php endif ?>

<h2>Details</h2>
<form method="post" action="<?= e($base) ?>" class="stack"><?= $csrf ?>
  <label>Release notes <textarea name="notes" rows="10"><?= e($release['notes']) ?></textarea><span class="hint">Markdown: headings, lists, bold, links and code.</span></label>
  <label>Channel <select name="channel"><?php foreach (Releases::CHANNELS as $c): ?><option value="<?= $c ?>"<?= $c === $release['channel'] ? ' selected' : '' ?>><?= ucfirst($c) ?></option><?php endforeach ?></select></label>
  <label>Rollout, percent of installs <input type="number" name="rollout" min="0" max="100" required value="<?= (int) $release['rollout'] ?>"><span class="hint">Below 100, only clients that send an install id can get it, and it stays off the public page.</span></label>
  <div class="row">
    <button class="button<?= $draft ? ' quiet' : '' ?>"><?= $draft ? 'Save draft' : 'Save release' ?></button>
    <?php if ($draft): ?><button class="button" name="publish" value="1">Publish</button><?php endif ?>
  </div>
</form>

<?php if ($release['status'] === 'live'): ?>
<h2>Pull this version</h2>
<p class="muted">Turns off its downloads and tells clients running it to move to the best remaining version, even an older one.</p>
<form method="post" action="<?= e($base) ?>/pull" class="row"><?= $csrf ?>
  <label>Message for users <input name="message" maxlength="500" placeholder="Crashes on startup"></label>
  <button class="button bad">Pull version</button>
</form>
<?php elseif ($release['status'] === 'yanked'): ?>
<form method="post" action="<?= e($base) ?>/restore"><?= $csrf ?><button class="button quiet">Restore version</button></form>
<?php endif ?>

<details class="danger"><summary>Delete this release</summary>
  <form method="post" action="<?= e($base) ?>/delete" class="row"><?= $csrf ?>
    <label>Type <?= e($release['version']) ?> to delete it and its files <input name="confirm" required autocomplete="off"></label>
    <button class="button bad">Delete release</button>
  </form>
</details>
