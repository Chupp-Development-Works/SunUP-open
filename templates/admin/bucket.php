<?php $csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">'; $base = '/admin/buckets/' . $bucket['name']; ?>
<p><a href="/admin/buckets">Files</a></p>
<h1><?= e($bucket['name']) ?></h1>
<form class="row" data-upload="bucket" data-url="/api/v1/buckets/<?= e($bucket['name']) ?>/files">
  <label>Add files <input type="file" multiple required></label>
  <label>Folder <input name="folder" placeholder="Optional"></label>
  <button class="button">Upload</button>
  <p class="upload-status" role="status"></p>
</form>
<?php if ($files): ?>
<div class="scroll"><table>
  <thead><tr><th>Path</th><th class="num">Size</th><th>Updated</th><th></th></tr></thead>
  <tbody>
<?php foreach ($files as $f): ?>
  <tr>
    <td><a href="<?= e(Buckets::url($bucket['name'], $f['path'])) ?>"><?= e($f['path']) ?></a></td>
    <td class="num"><?= human_size((int) $f['size']) ?></td>
    <td><?= human_date($f['updated_at']) ?></td>
    <td><form method="post" action="<?= $base ?>/file-delete"><?= $csrf ?><input type="hidden" name="path" value="<?= e($f['path']) ?>"><button class="link">Delete</button></form></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php else: ?><p class="muted">No files yet.</p><?php endif ?>
<h2>Caching</h2>
<form method="post" action="<?= $base ?>" class="row"><?= $csrf ?>
  <label>Seconds browsers and CDNs may keep a file <input type="number" name="max_age" min="0" max="31536000" required value="<?= (int) $bucket['max_age'] ?>"></label>
  <button class="button quiet">Save cache time</button>
</form>
<p class="muted small">A replaced file can look old for this long. Use a short time, or put a version in the path.</p>
<details class="danger"><summary>Delete this bucket</summary>
  <form method="post" action="<?= $base ?>/delete" class="row"><?= $csrf ?>
    <label>Type <?= e($bucket['name']) ?> to delete it with every file <input name="confirm" required autocomplete="off"></label>
    <button class="button bad">Delete bucket</button>
  </form>
</details>
