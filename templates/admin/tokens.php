<?php $csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">' ?>
<h1>API tokens</h1>
<p class="muted">For the CLI and build pipelines.</p>
<?php if ($newToken): ?><div class="flash ok"><p>Copy this now. It won't be shown again.</p><code class="wrap"><?= e($newToken) ?></code></div><?php endif ?>
<?php if ($tokens): ?>
<div class="scroll"><table>
  <thead><tr><th>Name</th><th>Can change</th><th>Last used</th><th></th></tr></thead>
  <tbody><?php foreach ($tokens as $t): ?><tr>
    <td><?= e($t['name']) ?></td><td><?= $t['project'] ? e($t['project']) . ' only' : 'Everything' ?></td><td><?= $t['last_used_at'] ? human_date($t['last_used_at']) : 'Never' ?></td>
    <td><form method="post" action="/admin/tokens/delete"><?= $csrf ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="link">Revoke</button></form></td>
  </tr><?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<form method="post" action="/admin/tokens/new" class="row"><?= $csrf ?>
  <label>Name <input name="name" required placeholder="GitHub Actions" maxlength="80"></label>
  <label>Can change <select name="project_id"><option value="">Everything</option><?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> only</option><?php endforeach ?></select></label>
  <button class="button">Create token</button>
</form>
