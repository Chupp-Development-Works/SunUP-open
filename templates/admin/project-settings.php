<?php require __DIR__ . '/project-head.php' ?>
<form method="post" action="<?= $base ?>/settings" class="modules pairs"><?= $csrf ?>
  <fieldset class="card pad"><legend>About</legend>
    <label>Name <input name="name" value="<?= e($project['name']) ?>" required maxlength="80"></label>
    <label>Tagline <input name="tagline" value="<?= e($project['tagline']) ?>" maxlength="200"></label>
    <label>Website <input name="homepage" type="url" value="<?= e($project['homepage']) ?>" placeholder="https://example.com"></label>
  </fieldset>
  <fieldset class="card pad"><legend>Its page</legend>
    <label class="check"><input type="checkbox" name="listed" value="1"<?= $project['listed'] ? ' checked' : '' ?>> Show on the front page</label>
    <label class="check"><input type="checkbox" name="own_accent" value="1"<?= $project['accent'] !== '' ? ' checked' : '' ?>> Use its own color</label>
    <label>Color <input name="accent" type="color" data-turns-on="own_accent" value="<?= e(Look::buttonColor($project)) ?>"><span class="hint">Otherwise it gets the color from the <a href="/manage/look">Look</a> tab.</span></label>
  </fieldset>
  <fieldset class="card pad"><legend>Copy releases from GitHub</legend>
    <label>Repository <input name="github_repo" value="<?= e($project['github_repo']) ?>" placeholder="your-name/your-app"><span class="hint">New releases are copied here by themselves. Pre-releases go to Beta.</span></label>
<?php if ($project['github_repo'] !== ''): ?>
    <p class="soft">Checked every <?= max(1, (int) env('SYNC_MINUTES', '10')) ?> minutes. <?= $project['last_sync_at'] ? 'Last time was <time datetime="' . e($project['last_sync_at']) . '">' . e(gmdate('M j, H:i', (int) strtotime($project['last_sync_at']))) . ' UTC</time>: ' . e($project['last_sync_result']) . '.' : 'It hasn\'t been checked yet.' ?></p>
    <div><button form="sync">Check GitHub now</button></div>
<?php endif ?>
  </fieldset>
  <fieldset class="card pad"><legend>Signing</legend>
    <label>Public signing key <input name="public_key" class="mono" value="<?= e($project['public_key']) ?>"><span class="hint">With a key, SunUP refuses files that aren't signed. Leave it empty to allow them.</span></label>
  </fieldset>
  <div class="save wide"><button class="primary">Save settings</button><button type="button" class="danger" data-open="delete-project">Delete project</button></div>
</form>
<form method="post" action="<?= $base ?>/sync" id="sync"><?= $csrf ?></form>
<dialog id="delete-project" aria-labelledby="delete-project-title">
  <form method="post" action="<?= $base ?>/delete"><?= $csrf ?>
    <h2 id="delete-project-title">Delete <?= e($project['name']) ?>?</h2>
    <p>This deletes every release and file in it. It can't be undone, and apps that check for updates here will stop getting them.</p>
    <label>Type <?= e($project['slug']) ?> to confirm <input name="confirm" required autocomplete="off"></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="danger">Delete project</button></div>
  </form>
</dialog>
