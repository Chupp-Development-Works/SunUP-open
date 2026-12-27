<?php $csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">' ?>
<h1>Projects</h1>
<?php if ($projects): ?>
<div class="scroll"><table>
  <thead><tr><th>Name</th><th>Newest live</th><th class="num">Downloads</th><th class="num">Active installs</th></tr></thead>
  <tbody>
<?php foreach ($projects as $p): ?>
  <tr>
    <td><a href="/admin/projects/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a><?= $p['listed'] ? '' : ' <span class="tag">Unlisted</span>' ?></td>
    <td class="mono"><?= $p['latest'] ? e($p['latest']['version']) : '-' ?></td>
    <td class="num"><?= number_format((int) $p['downloads']) ?></td>
    <td class="num"><?= number_format((int) $p['installs']) ?></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php else: ?><p class="muted">Add your first project to get a download page and an update API.</p><?php endif ?>
<h2>Add a project</h2>
<form method="post" action="/admin/projects/new" class="row"><?= $csrf ?>
  <label>Name <input name="name" required maxlength="80"></label>
  <label>Address <input name="slug" required placeholder="my-app" maxlength="64"></label>
  <button class="button">Add project</button>
</form>
