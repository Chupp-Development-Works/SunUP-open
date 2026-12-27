<div class="top">
  <div><h1>Files</h1><p class="soft">Images, fonts and other files that aren't releases, at addresses that don't change.</p></div>
  <button type="button" class="primary" data-open="add-bucket">Add bucket</button>
</div>
<div class="with-side">
<div class="stack">
<div class="card panel">
<?php if ($buckets): ?>
<table>
  <thead><tr><th>Bucket</th><th>Who can open it</th><th class="num">Files</th><th class="num">Size</th></tr></thead>
  <tbody><?php foreach ($buckets as $b): ?><tr><td><a href="/manage/buckets/<?= e($b['name']) ?>"><?= e($b['name']) ?></a></td><td><?= $b['private'] ? 'People with a link' : 'Anyone' ?></td><td class="num"><?= number_format((int) $b['files']) ?></td><td class="num"><?= human_size((int) $b['size']) ?></td></tr><?php endforeach ?></tbody>
</table>
<?php else: ?><p class="empty">No buckets yet. A bucket is a folder with its own address.</p><?php endif ?>
</div>
<?php if ($keys): ?>
<div class="card">
  <header><h2>Links to private files</h2></header>
  <div class="panel"><table>
    <thead><tr><th>Label</th><th>First used</th><th>Last opened</th><th></th></tr></thead>
    <tbody>
<?php foreach ($keys as $k): ?>
    <tr>
      <td><?= e($k['label']) ?></td>
      <td><?= human_date($k['created_at']) ?></td>
      <td><?= $k['last_used_at'] ? human_date($k['last_used_at']) : 'Never' ?></td>
      <td class="row-actions"><form method="post" action="/manage/links" data-confirm="Turn off <?= e($k['label']) ?>? Every link you made for it stops working for good. You can still make new ones for it."><?= $csrf ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="danger">Turn off</button></form></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
</div>
<?php endif ?>
</div>
<?php $heading = 'Upload from a terminal'; $command = 'php sunup.php upload ' . ($buckets[0]['name'] ?? 'images') . ' logo.png'; require __DIR__ . '/terminal.php' ?>
</div>
<dialog id="add-bucket" aria-labelledby="add-bucket-title">
  <form method="post" action="/manage/buckets/new"><?= $csrf ?>
    <h2 id="add-bucket-title">Add a bucket</h2>
    <label>Name <input name="name" required placeholder="images" maxlength="64"><span class="hint">Use a-z, 0-9 and dashes. It becomes part of each file's address.</span></label>
    <?php $private = false; require __DIR__ . '/who-can-open.php' ?>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Add bucket</button></div>
  </form>
</dialog>
