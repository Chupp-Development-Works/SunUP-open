<div class="top">
  <div><h1>Projects</h1><p class="soft">Each project gets its own download page and update address.</p></div>
  <button type="button" class="primary" data-open="add-project">Add project</button>
</div>
<div class="card panel">
<?php if ($projects): ?>
<table>
  <thead><tr><th>Project</th><th>Newest version</th><th class="num">Downloads</th><th class="num">Active installs</th></tr></thead>
  <tbody>
<?php foreach ($projects as $p): ?>
  <tr>
    <td><a href="/admin/projects/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a><?= $p['listed'] ? '' : ' <span class="soft">(not on the front page)</span>' ?></td>
    <td><?= $p['latest'] ? '<span class="mono">' . e($p['latest']['version']) . '</span>' : '<span class="soft">Nothing yet</span>' ?></td>
    <td class="num"><?= number_format((int) $p['downloads']) ?></td>
    <td class="num"><?= number_format((int) $p['installs']) ?></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">No projects yet.</p><?php endif ?>
</div>
<dialog id="add-project" aria-labelledby="add-project-title">
  <form method="post" action="/admin/projects/new"><?= $csrf ?>
    <h2 id="add-project-title">Add a project</h2>
    <label>Name <input name="name" required maxlength="80" placeholder="My App"></label>
    <label>Address <input name="slug" required maxlength="64" placeholder="my-app"><span class="hint">Its page will be at <?= e(app_url('/')) ?>my-app. This can't be changed later.</span></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Add project</button></div>
  </form>
</dialog>
