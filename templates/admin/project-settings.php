<?php require __DIR__ . '/project-head.php' ?>
<form method="post" action="<?= $base ?>/settings" class="card pad narrow"><?= $csrf ?>
  <label>Name <input name="name" value="<?= e($project['name']) ?>" required maxlength="80"></label>
  <label>Tagline <input name="tagline" value="<?= e($project['tagline']) ?>" maxlength="200"></label>
  <label>Website <input name="homepage" type="url" value="<?= e($project['homepage']) ?>" placeholder="https://example.com"></label>
  <label>Accent color <input name="accent" type="color" value="<?= e($project['accent']) ?>"></label>
  <label>Public signing key <input name="public_key" class="mono" value="<?= e($project['public_key']) ?>"><span class="hint">With a key, SunUP refuses files that aren't signed. Leave it empty to allow them.</span></label>
  <label>Mirror from GitHub <input name="github_repo" value="<?= e($project['github_repo']) ?>" placeholder="your-name/your-app"><span class="hint">Copies new releases here by itself. Pre-releases go to Beta.</span></label>
  <label class="check"><input type="checkbox" name="listed" value="1"<?= $project['listed'] ? ' checked' : '' ?>> Show on the front page</label>
  <div class="actions"><button class="primary">Save settings</button></div>
</form>
<?php if ($project['github_repo'] !== ''): ?>
<form method="post" action="<?= $base ?>/sync" class="card pad narrow"><?= $csrf ?>
  <h2>GitHub sync</h2>
  <p class="soft"><?= $project['last_sync_at'] ? 'Last sync ' . e(gmdate('M j, H:i', (int) strtotime($project['last_sync_at']))) . ' UTC: ' . e($project['last_sync_result']) : 'Not synced yet.' ?></p>
  <div class="actions start"><button>Sync from GitHub now</button></div>
</form>
<?php endif ?>
<div class="narrow"><button type="button" class="danger" data-open="delete-project">Delete project</button></div>
<dialog id="delete-project" aria-labelledby="delete-project-title">
  <form method="post" action="<?= $base ?>/delete"><?= $csrf ?>
    <h2 id="delete-project-title">Delete <?= e($project['name']) ?>?</h2>
    <p>This deletes every release and file in it. It can't be undone, and apps that check for updates here will stop getting them.</p>
    <label>Type <?= e($project['slug']) ?> to confirm <input name="confirm" required autocomplete="off"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Delete project</button></div>
  </form>
</dialog>
