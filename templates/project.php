<main>
<div class="lead"><div class="in">
<?php require __DIR__ . '/site-top.php' ?>
<section class="hero">
  <div>
    <h1><?= e($project['name']) ?></h1>
    <?php if ($project['tagline'] !== ''): ?><p class="lede"><?= e($project['tagline']) ?></p><?php endif ?>
    <div class="get">
<?php if ($primary): ?>
    <a class="button big" href="<?= e(Releases::assetUrl($project['slug'], $latest['version'], $primary['filename'])) ?>">Download for <?= e(Platform::OS[$os]) ?></a>
<?php elseif ($latest): ?>
    <a class="button big" href="#files">Choose a file</a>
<?php else: ?>
    <p class="muted">No release on this channel yet.</p>
<?php endif ?>
<?php if ($latest): ?>
    <p class="version"><span class="number">Version <?= e($latest['version']) ?><?= $latest['channel'] === 'stable' ? '' : ' <span class="tag">' . ucfirst($latest['channel']) . '</span>' ?></span> <span class="muted">Released <?= human_date($latest['published_at']) ?><?= $primary ? ', ' . human_size((int) $primary['size']) : '' ?></span></p>
<?php endif ?>
    </div>
    <?php if ($project['homepage'] !== ''): ?><p class="website"><a class="out" href="<?= e($project['homepage']) ?>">Project website</a></p><?php endif ?>
  </div>
</section>
</div></div>
<div class="below">
<div class="rest">
<?php if (count($channels) > 1 || !in_array($channel, $channels ?: ['stable'], true)): ?>
<nav class="channels" aria-label="Release channel">
<?php foreach (Releases::CHANNELS as $c): if ($c !== $channel && !in_array($c, $channels, true)) continue; ?>
  <a href="?channel=<?= $c ?>"<?= $c === $channel ? ' aria-current="page"' : '' ?>><?= ucfirst($c) ?></a>
<?php endforeach ?>
</nav>
<?php endif ?>

<?php if ($latest): ?>
<section id="files" class="box files">
  <h2>All files</h2>
  <table>
    <thead><tr><th>Platform</th><th>File</th><th class="num">Size</th><th><span class="sr">Download</span></th></tr></thead>
    <tbody>
<?php foreach ($latest['assets'] as $a): ?>
    <tr>
      <td><strong><?= e(Platform::OS[$a['os']]) ?></strong><?= $a['arch'] !== 'any' ? ' <span class="muted">' . e(Platform::ARCH[$a['arch']]) . '</span>' : '' ?></td>
      <td><span class="wrap"><?= e($a['filename']) ?></span><input class="hash" readonly aria-label="SHA-256 of <?= e($a['filename']) ?>" value="<?= e($a['sha256']) ?>"></td>
      <td class="num"><?= human_size((int) $a['size']) ?></td>
      <td><a class="button plain" href="<?= e(Releases::assetUrl($project['slug'], $latest['version'], $a['filename'])) ?>" aria-label="Download <?= e($a['filename']) ?>">Download</a></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table>
</section>
<?php endif ?>

<?php if ($releases): ?>
<section class="box changes">
  <h2>Changes</h2>
<?php foreach ($releases as $i => $r): ?>
  <article class="release" id="v<?= e($r['version']) ?>">
    <header>
      <h3><?= e($r['version']) ?></h3>
      <span class="muted small"><?= human_date($r['published_at']) ?></span>
      <?php if ($r['channel'] !== 'stable'): ?><span class="tag"><?= e(ucfirst($r['channel'])) ?></span><?php endif ?>
      <?php if ($r['status'] === 'yanked'): ?><span class="tag bad">Pulled</span><?php endif ?>
    </header>
    <div class="notes">
<?php if ($r['status'] === 'yanked'): ?>
      <p><?= e($r['yank_message'] ?: 'This version was pulled and can no longer be downloaded.') ?></p>
<?php else: ?>
      <?= $r['notes'] !== '' ? Markdown::render($r['notes']) : '<p class="muted">No notes for this release.</p>' ?>
<?php if ($r !== $latest): ?>
      <details><summary>Files</summary><ul><?php foreach ($r['assets'] as $a): ?><li><a href="<?= e(Releases::assetUrl($project['slug'], $r['version'], $a['filename'])) ?>"><?= e($a['filename']) ?></a> <span class="muted"><?= human_size((int) $a['size']) ?></span></li><?php endforeach ?></ul></details>
<?php endif ?>
<?php endif ?>
    </div>
  </article>
<?php endforeach ?>
</section>
<?php endif ?>

<?php if ($project['public_key'] !== ''): ?>
<section class="box key">
  <h2>Signing key</h2>
  <p class="muted">Files are signed with this Ed25519 key.</p>
  <p><code class="wrap"><?= e($project['public_key']) ?></code></p>
</section>
<?php endif ?>
</div>
<?php require __DIR__ . '/site-foot.php' ?>
</div>
</main>
