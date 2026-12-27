<?php $base = '/manage/buckets/' . $bucket['name']; ?>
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
      <td><a href="<?= e(Buckets::url($bucket['name'], $f['path'])) ?>"><?= e($f['path']) ?></a></td>
      <td class="num"><?= human_size((int) $f['size']) ?></td>
      <td><?= human_date($f['updated_at']) ?></td>
      <td><form method="post" action="<?= $base ?>/file-delete" data-confirm="Delete <?= e($f['path']) ?>? Websites that use it will stop showing it."><?= $csrf ?><input type="hidden" name="path" value="<?= e($f['path']) ?>"><button class="danger">Delete</button></form></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
<?php else: ?><p class="empty">No files yet.</p><?php endif ?>
  <form class="pad" data-upload="bucket" data-url="/api/v1/buckets/<?= e($bucket['name']) ?>/files">
    <div class="fields two">
      <label>Add files <input type="file" multiple required></label>
      <label>Folder <input name="folder" placeholder="Optional"></label>
      <button>Upload</button>
    </div>
    <p class="upload-status" role="status"></p>
  </form>
</div>
<div class="stack">
<div class="card pad">
  <h2>Its address</h2>
  <code class="secret"><?= e(Buckets::url($bucket['name'], '')) ?></code>
  <p class="hint">Each file is at this address, followed by its folder and name.</p>
</div>
<form method="post" action="<?= $base ?>" class="card pad"><?= $csrf ?>
  <h2>Caching</h2>
  <label>Seconds browsers may keep a file <input type="number" name="max_age" min="0" max="31536000" required value="<?= (int) $bucket['max_age'] ?>"><span class="hint">A replaced file can look old for this long.</span></label>
  <div class="actions"><button>Save</button></div>
</form>
<div class="card pad">
  <h2>Delete this bucket</h2>
  <p class="soft">Removes every file in it for good.</p>
  <div><button type="button" class="danger" data-open="delete-bucket">Delete bucket</button></div>
</div>
</div>
</div>
<dialog id="delete-bucket" aria-labelledby="delete-bucket-title">
  <form method="post" action="<?= $base ?>/delete"><?= $csrf ?>
    <h2 id="delete-bucket-title">Delete <?= e($bucket['name']) ?>?</h2>
    <p>This deletes every file in it and can't be undone.</p>
    <label>Type <?= e($bucket['name']) ?> to confirm <input name="confirm" required autocomplete="off"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Delete bucket</button></div>
  </form>
</dialog>
