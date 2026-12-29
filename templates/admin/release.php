<?php
$base = "/manage/projects/{$project['slug']}/releases/" . rawurlencode($release['version']);
$status = $release['status'];
?>
<div class="top">
  <div>
    <a class="back" href="/manage/projects/<?= e($project['slug']) ?>"><?= e($project['name']) ?></a>
    <h1><?= e($release['version']) ?></h1>
    <p><?= Admin::state($release) ?> <span class="soft"><?= match ($status) { 'draft' => 'Nobody else can see it yet.', 'yanked' => e($release['yank_message']), default => $release['rollout'] < 100 ? 'The rest stay on the version before it.' : 'Everyone can get it.' } ?></span></p>
  </div>
<?php if ($status === 'draft'): ?>
  <button class="primary" form="details" name="publish" value="1">Publish</button>
<?php elseif ($status === 'live'): ?>
  <button type="button" class="danger" data-open="pull">Pull version</button>
<?php else: ?>
  <form method="post" action="<?= e($base) ?>/restore"><?= $csrf ?><button>Restore version</button></form>
<?php endif ?>
</div>

<div class="with-side">
<div class="stack">
<div class="card">
  <header><h2>Files</h2></header>
<?php if ($release['assets']): ?>
  <div class="panel"><table>
    <thead><tr><th>File</th><th>Platform</th><th class="num">Size</th><th>Signed</th><th class="num">Downloads</th><?= $status === 'draft' ? '<th></th>' : '' ?></tr></thead>
    <tbody>
<?php foreach ($release['assets'] as $a): ?>
    <tr>
      <td><?= e($a['filename']) ?></td>
<?php if ($a['signature'] !== '' || $project['public_key'] !== ''): /* The signature covers the platform. */ ?>
      <td><?= e(Platform::OS[$a['os']]) ?><?= $a['arch'] === 'any' ? '' : ' <span class="soft">' . e(Platform::ARCH[$a['arch']]) . '</span>' ?></td>
<?php else: ?>
      <td><form method="post" action="<?= e($base) ?>/asset-platform" class="platform" data-saves><?= $csrf ?><input type="hidden" name="filename" value="<?= e($a['filename']) ?>"><select name="os" aria-label="Platform of <?= e($a['filename']) ?>"><?php foreach (Platform::OS as $k => $v): ?><option value="<?= $k ?>"<?= $k === $a['os'] ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select><select name="arch" aria-label="Processor of <?= e($a['filename']) ?>"><?php foreach (Platform::ARCH as $k => $v): ?><option value="<?= $k ?>"<?= $k === $a['arch'] ? ' selected' : '' ?>><?= $k === 'any' ? 'Any processor' : e($v) ?></option><?php endforeach ?></select><noscript><button>Save</button></noscript></form></td>
<?php endif ?>
      <td class="num"><?= human_size((int) $a['size']) ?></td>
      <td><?= implode(', ', array_filter([$a['signature'] ? 'Yes' : '', $a['tauri_signature'] ? 'Tauri' : '', $a['sparkle_signature'] ? 'Sparkle' : ''])) ?: '<span class="soft">No</span>' ?></td>
      <td class="num"><?= number_format((int) $a['downloads']) ?></td>
      <?php if ($status === 'draft'): ?><td><form method="post" action="<?= e($base) ?>/asset-delete"><?= $csrf ?><input type="hidden" name="filename" value="<?= e($a['filename']) ?>"><button class="danger">Remove</button></form></td><?php endif ?>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
<?php endif ?>
<?php if ($project['public_key'] !== ''): ?>
  <p class="pad soft">This project only takes signed files. Upload them from a terminal, which signs them on your own computer.</p>
<?php elseif ($status !== 'yanked'): ?>
  <form class="pad" data-upload="release" data-url="/api/v1/projects/<?= e($project['slug']) ?>/releases/<?= e(rawurlencode($release['version'])) ?>/assets">
    <?php require __DIR__ . '/drop.php' ?>
  </form>
<?php endif ?>
</div>

<form method="post" action="<?= e($base) ?>" class="card pad" id="details"><?= $csrf ?>
  <h2><label for="notes">Release notes</label></h2>
  <label class="bare"><textarea id="notes" name="notes" rows="8"><?= e($release['notes']) ?></textarea><span class="hint">You can use Markdown headings, lists, bold, links and code.</span></label>
  <div class="actions"><button><?= $status === 'draft' ? 'Save draft' : 'Save' ?></button></div>
</form>
</div>
<div class="stack">
<div class="card pad">
  <h2>Who gets it</h2>
  <label>Channel <select name="channel" form="details"><?php foreach (Releases::CHANNELS as $c): ?><option value="<?= $c ?>"<?= $c === $release['channel'] ? ' selected' : '' ?>><?= ucfirst($c) ?></option><?php endforeach ?></select></label>
  <label>Rollout, percent of installs <input type="number" name="rollout" form="details" min="0" max="100" required value="<?= (int) $release['rollout'] ?>"><span class="hint">Below 100, only apps that send an install ID can get it, and it stays off the public page.</span></label>
  <div class="actions"><button form="details"><?= $status === 'draft' ? 'Save draft' : 'Save' ?></button></div>
</div>
<div class="card pad">
  <h2>Delete this release</h2>
  <p class="soft">Removes its files for good.<?= $status === 'live' ? ' To stop a bad version, pull it instead.' : '' ?></p>
  <div><button type="button" class="danger" data-open="delete-release">Delete release</button></div>
</div>
</div>
</div>
<dialog id="delete-release" aria-labelledby="delete-release-title">
  <form method="post" action="<?= e($base) ?>/delete"><?= $csrf ?>
    <h2 id="delete-release-title">Delete <?= e($release['version']) ?>?</h2>
    <p>This deletes its files and can't be undone.<?= $status === 'live' ? ' To warn people who already have it, pull it instead.' : '' ?></p>
    <label>Type <?= e($release['version']) ?> to confirm <input name="confirm" required autocomplete="off"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Delete release</button></div>
  </form>
</dialog>
<?php if ($status === 'live'): ?>
<dialog id="pull" aria-labelledby="pull-title">
  <form method="post" action="<?= e($base) ?>/pull"><?= $csrf ?>
    <h2 id="pull-title">Pull <?= e($release['version']) ?>?</h2>
    <p>Its downloads stop, and apps running it are told to move to the best version left, even an older one. You can restore it later.</p>
    <label>Message for users <input name="message" maxlength="500" placeholder="Crashes on startup"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Pull version</button></div>
  </form>
</dialog>
<?php endif ?>
