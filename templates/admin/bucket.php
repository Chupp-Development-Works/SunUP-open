<?php
$base = '/manage/buckets/' . $bucket['name'];
$private = (bool) $bucket['private'];
$shown = array_slice($files, 0, 500);
$crumbs = $folder === '' ? [] : explode('/', $folder);
$in = fn (string $path) => "$base?folder=" . rawurlencode($path);
?>
<div class="top">
  <div>
    <div class="crumbs"><a href="/manage/buckets">Files</a><?php if ($crumbs || $search !== ''): ?> <span>/</span> <a href="<?= $base ?>"><?= e($bucket['name']) ?></a><?php endif ?><?php foreach (array_slice($crumbs, 0, -1) as $i => $c): ?> <span>/</span> <a href="<?= e($in(implode('/', array_slice($crumbs, 0, $i + 1)))) ?>"><?= e($c) ?></a><?php endforeach ?></div>
    <h1><?= e($search !== '' ? "Files with \"$search\"" : ($crumbs ? end($crumbs) : $bucket['name'])) ?></h1>
  </div>
  <form class="search" role="search"><input type="search" name="search" value="<?= e($search) ?>" placeholder="Search <?= e($bucket['name']) ?>" aria-label="Search <?= e($bucket['name']) ?>"></form>
</div>
<div class="with-side">
<div class="card">
<?php if ($folders || $files): ?>
  <form method="post" action="<?= $base ?>/files" id="files"><?= $csrf ?>
  <div class="panel"><table class="file-list">
    <thead><tr><th class="pick"><input type="checkbox" id="pick-all" aria-label="Pick every file here"<?= $files ? '' : ' disabled' ?>></th><th>Name</th><th class="num">Size</th><th>Updated</th><th></th></tr></thead>
    <tbody>
<?php foreach ($folders as $d): ?>
    <tr>
      <td class="pick"></td>
      <td><a class="file" href="<?= e($in($d['path'])) ?>"><span class="thumb"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.500A1.500 1.500 0 0 1 4.500 5H9l2 2.500h8.500A1.500 1.500 0 0 1 21 9v8.500a1.500 1.500 0 0 1-1.500 1.500h-15A1.500 1.500 0 0 1 3 17.500z"/></svg></span><span><?= e($d['name']) ?></span></a></td>
      <td class="num"><?= human_size($d['size']) ?></td>
      <td class="soft"><?= number_format($d['files']) ?> <?= $d['files'] === 1 ? 'file' : 'files' ?></td>
      <td></td>
    </tr>
<?php endforeach ?>
<?php foreach ($shown as $f):
    $url = $private ? Links::forManager($bucket, $f['path']) : Buckets::url($bucket['name'], $f['path']);
    // Bigger pictures would make the list slow to open.
    $isSmallPicture = str_starts_with($f['mime'], 'image/') && $f['size'] <= 2_000_000;
?>
    <tr>
      <td class="pick"><input type="checkbox" name="paths[]" value="<?= e($f['path']) ?>" aria-label="Pick <?= e($f['path']) ?>"></td>
      <td><a class="file" href="<?= e($private ? "$base/open?path=" . rawurlencode($f['path']) : $url) ?>" target="_blank" data-preview="<?= e(strstr($f['mime'], '/', true)) ?>" data-path="<?= e($f['path']) ?>" data-about="<?= human_size((int) $f['size']) ?>, updated <?= human_date($f['updated_at']) ?>"><span class="thumb"><?php if ($isSmallPicture): ?><img src="<?= e($url) ?>" alt="" loading="lazy"><?php else: ?><?= e(strtoupper(substr(pathinfo($f['path'], PATHINFO_EXTENSION), 0, 4)) ?: 'FILE') ?><?php endif ?></span><span><?= e($search !== '' ? $f['path'] : basename($f['path'])) ?></span></a></td>
      <td class="num"><?= human_size((int) $f['size']) ?></td>
      <td><?= human_date($f['updated_at']) ?></td>
      <td class="row-actions"><button type="button" <?= $private ? 'data-link="' . e($f['path']) . '"' : 'data-copy="' . e($url) . '"' ?>>Copy link</button></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
<?php if (count($files) > count($shown)): ?>  <p class="pad soft">Showing the first <?= count($shown) ?> of <?= number_format(count($files)) ?> files. Search to find the rest.</p>
<?php endif ?>
  <div class="picked-bar"><strong id="picked-count">Picked files</strong><button type="button" data-open="move-files">Move</button><button name="do" value="delete" class="danger">Delete</button></div>
  </form>
<?php else: ?><p class="empty"><?= $search !== '' ? 'No files with that in their name.' : ($folder !== '' ? 'This folder is empty.' : 'No files yet.') ?></p><?php endif ?>
  <form class="pad" data-upload="bucket" data-url="/api/v1/buckets/<?= e($bucket['name']) ?>/files">
    <?php require __DIR__ . '/drop.php' ?>
    <div class="fields two">
      <label>Folder <input name="folder" value="<?= e($folder) ?>" placeholder="Optional" list="folders"></label>
      <button class="primary">Upload</button>
    </div>
  </form>
</div>
<div class="stack">
<form method="post" action="<?= $base ?>" class="card pad"><?= $csrf ?>
  <?php require __DIR__ . '/who-can-open.php' ?>
<?php if (!$private): ?>  <p class="hint only-private">Copies that Cloudflare or a browser already has can still open for a few hours.</p>
<?php endif ?>
  <label class="only-public">Seconds browsers may keep a file <input type="number" name="max_age" min="0" max="31536000" required value="<?= (int) $bucket['max_age'] ?>"><span class="hint">A replaced file can look old for this long.</span></label>
  <div class="actions"><button>Save</button></div>
</form>
<div class="card pad">
  <h2>Its address</h2>
  <code class="secret"><?= e(Buckets::url($bucket['name'], '')) ?></code>
  <p class="hint"><?= $private ? 'Use <strong>Copy link</strong> next to a file. The address alone won\'t open it. To stop links from working, turn off their label on the <a href="/manage/buckets">Files</a> tab.' : 'Each file is at this address, followed by its folder and name.' ?></p>
</div>
<div class="card pad">
  <h2>Delete this bucket</h2>
  <p class="soft">Removes every file in it for good.</p>
  <div><button type="button" class="danger" data-open="delete-bucket">Delete bucket</button></div>
</div>
</div>
</div>
<datalist id="folders"><?php foreach ($allFolders as $d): ?><option value="<?= e($d) ?>"><?php endforeach ?></datalist>
<dialog id="move-files" aria-labelledby="move-files-title">
  <div class="window">
    <h2 id="move-files-title">Move files</h2>
    <label>Folder <input name="to" form="files" value="<?= e($folder) ?>" list="folders" placeholder="No folder"><span class="hint">A new name makes a new folder. Links to the old addresses stop working.</span></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button name="do" value="move" form="files" class="primary">Move</button></div>
  </div>
</dialog>
<dialog id="preview" aria-labelledby="preview-title">
  <div class="window">
    <div class="line"><h2 id="preview-title" class="wrap"></h2><button type="button" data-close>Close</button></div>
    <div class="preview-stage"></div>
    <div class="line wraps"><p class="soft" id="preview-about"></p><a class="out" id="preview-open" target="_blank">Open it by itself</a></div>
    <details><summary>Rename or move</summary>
      <form method="post" action="<?= $base ?>/rename"><?= $csrf ?>
        <input type="hidden" name="path">
        <label>Folder and name <input name="to" required maxlength="400"><span class="hint">Links to the old address stop working.</span></label>
        <div class="actions"><button class="primary">Save</button></div>
      </form>
    </details>
  </div>
</dialog>
<?php if ($private): ?>
<dialog id="make-link" aria-labelledby="make-link-title">
  <form method="post" action="<?= $base ?>/link"><?= $csrf ?>
    <h2 id="make-link-title">Copy a link</h2>
    <p class="soft wrap" id="link-file"></p>
    <input type="hidden" name="path">
    <label>What is it for? <select name="label"><?php foreach ($labels as $l): ?><option><?= e($l) ?></option><?php endforeach ?><option value="">New label</option></select><span class="hint">Only you see this. You can turn off all the links for a label at once.</span></label>
    <label hidden>New label <input name="new_label" maxlength="40" placeholder="Discord"></label>
    <label>Stops working <select name="days"><?php foreach (Links::DAYS as $days => $name): ?><option value="<?= $days ?>"><?= $name ?></option><?php endforeach ?></select></label>
    <label hidden>Your link <input name="made" readonly></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Copy link</button></div>
  </form>
</dialog>
<?php endif ?>
<dialog id="delete-bucket" aria-labelledby="delete-bucket-title">
  <form method="post" action="<?= $base ?>/delete"><?= $csrf ?>
    <h2 id="delete-bucket-title">Delete <?= e($bucket['name']) ?>?</h2>
    <p>This deletes every file in it and can't be undone.</p>
    <label>Type <?= e($bucket['name']) ?> to confirm <input name="confirm" required autocomplete="off"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Delete bucket</button></div>
  </form>
</dialog>
