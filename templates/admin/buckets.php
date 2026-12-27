<h1>Files</h1>
<p class="muted">Buckets hold plain files at permanent addresses, for images, fonts, scripts or anything else.</p>
<?php if ($buckets): ?>
<div class="scroll"><table>
  <thead><tr><th>Bucket</th><th class="num">Files</th><th class="num">Size</th></tr></thead>
  <tbody><?php foreach ($buckets as $b): ?><tr><td><a href="/admin/buckets/<?= e($b['name']) ?>"><?= e($b['name']) ?></a></td><td class="num"><?= number_format((int) $b['files']) ?></td><td class="num"><?= human_size((int) $b['size']) ?></td></tr><?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<form method="post" action="/admin/buckets/new" class="row"><input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
  <label>Name <input name="name" required placeholder="images" maxlength="64"></label>
  <button class="button">Add bucket</button>
</form>
