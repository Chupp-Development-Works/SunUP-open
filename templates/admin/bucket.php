<?php $base = '/manage/buckets/' . $bucket['name']; $private = (bool) $bucket['private']; ?>
<div class="top">
  <div><a class="back" href="/manage/buckets">Files</a><h1><?= e($bucket['name']) ?></h1></div>
</div>
<div class="with-side">
<div class="card">
<?php if ($files): ?>
  <div class="panel"><table>
    <thead><tr><th>File</th><th class="num">Size</th><th>Updated</th><th></th></tr></thead>
    <tbody>
<?php foreach ($files as $f): ?>
    <tr>
      <td><a href="<?= e($private ? "$base/open?path=" . rawurlencode($f['path']) : Buckets::url($bucket['name'], $f['path'])) ?>" target="_blank"><?= e($f['path']) ?></a></td>
      <td class="num"><?= human_size((int) $f['size']) ?></td>
      <td><?= human_date($f['updated_at']) ?></td>
      <td class="row-actions"><button type="button" <?= $private ? 'data-link="' . e($f['path']) . '"' : 'data-copy="' . e(Buckets::url($bucket['name'], $f['path'])) . '"' ?>>Copy link</button><form method="post" action="<?= $base ?>/file-delete" data-confirm="Delete <?= e($f['path']) ?>? Websites that use it will stop showing it."><?= $csrf ?><input type="hidden" name="path" value="<?= e($f['path']) ?>"><button class="danger">Delete</button></form></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
<?php else: ?><p class="empty">No files yet.</p><?php endif ?>
  <form class="pad" data-upload="bucket" data-url="/api/v1/buckets/<?= e($bucket['name']) ?>/files">
    <?php require __DIR__ . '/drop.php' ?>
    <div class="fields two">
      <label>Folder <input name="folder" placeholder="Optional"></label>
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
