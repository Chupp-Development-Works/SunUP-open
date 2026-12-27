<div class="top">
  <div><h1>API tokens</h1><p class="soft">Let your terminal or build pipeline publish for you. Give each one its own token, so you can cut off one without touching the rest.</p></div>
  <button type="button" class="primary" data-open="add-token">Create token</button>
</div>
<?php if ($newToken): ?><div class="card pad" role="status"><p>Copy this now. It won't be shown again.</p><code class="secret"><?= e($newToken) ?></code></div><?php endif ?>
<div class="with-side">
<div class="card panel">
<?php if ($tokens): ?>
<table>
  <thead><tr><th>Token</th><th>Can change</th><th>Last used</th><th>Added</th><th></th></tr></thead>
  <tbody><?php foreach ($tokens as $t): ?><tr>
    <td><?= e($t['name']) ?></td><td><?= $t['project'] ? e($t['project']) : 'Everything' ?></td><td><?= $t['last_used_at'] ? human_date($t['last_used_at']) : '<span class="soft">Never</span>' ?></td><td><?= human_date($t['created_at']) ?></td>
    <td><form method="post" action="/manage/tokens/delete" data-confirm="Revoke <?= e($t['name']) ?>? Whatever uses it stops working right away."><?= $csrf ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="danger">Revoke</button></form></td>
  </tr><?php endforeach ?></tbody>
</table>
<?php else: ?><p class="empty">No tokens yet.</p><?php endif ?>
</div>
<?php $heading = 'Publish from a terminal'; $command = 'php sunup.php publish ' . ($firstProject ?: 'my-app') . ' 1.0.0 my-app-1.0.0-setup.exe'; require __DIR__ . '/terminal.php' ?>
</div>
<dialog id="add-token" aria-labelledby="add-token-title">
  <form method="post" action="/manage/tokens/new"><?= $csrf ?>
    <h2 id="add-token-title">Create a token</h2>
    <label>Name <input name="name" required placeholder="GitHub Actions" maxlength="80"></label>
    <label>Can change <select name="project_id"><option value="">Everything</option><?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>">Only <?= e($p['name']) ?></option><?php endforeach ?></select></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Create token</button></div>
  </form>
</dialog>
