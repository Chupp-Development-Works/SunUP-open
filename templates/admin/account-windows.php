<?php
$ways = Auth::ways();
$trusted = CloudflareAccess::trusted();
// Behind Access already? Then this visit says which team and application to trust.
$found = !$trusted && $visitor ? ['team' => CloudflareAccess::team($visitor['iss']), 'aud' => $visitor['aud']] : null;
$fill = $trusted ? ['team' => CloudflareAccess::team($trusted['iss']), 'aud' => $trusted['aud']] : ($found ?? ['team' => '', 'aud' => '']);
?>
<dialog id="activity" aria-labelledby="activity-title">
  <div class="window">
    <div class="line"><h2 id="activity-title">Activity</h2><button type="button" data-close>Close</button></div>
<?php $entries = $activity; require __DIR__ . '/activity.php' ?>
  </div>
</dialog>
<dialog id="sign-in-settings" class="roomy" aria-labelledby="sign-in-title">
  <form method="post" action="/manage/sign-in"><?= $csrfField ?>
    <h2 id="sign-in-title">Sign-in settings</h2>
    <fieldset class="way">
      <label class="check"><input type="checkbox" name="cloudflare" value="1"<?= $ways['cloudflare'] ? ' checked' : '' ?>><span class="face"><img class="cf" src="/assets/cloudflare-cloud.png" alt=""></span><strong>Cloudflare</strong></label>
      <div class="set">
        <p><?= $found ? 'This manager is behind Cloudflare Access, so these are filled in for you.' : 'For a manager that\'s behind Cloudflare Access. Open it there first, and these are filled in for you.' ?></p>
        <label>Team name <input name="team" value="<?= e($fill['team']) ?>" autocomplete="off" spellcheck="false" maxlength="100"></label>
        <label>Application AUD tag <input name="aud" value="<?= e($fill['aud']) ?>" autocomplete="off" spellcheck="false" maxlength="128"></label>
      </div>
    </fieldset>
    <fieldset class="way">
      <label class="check"><input type="checkbox" name="password" value="1"<?= $ways['password'] ? ' checked' : '' ?>><span class="face"><img src="<?= e($mark) ?>" alt=""></span><strong>Password</strong></label>
      <div class="set">
<?php if ($ways['password']): ?>
        <p>The password from when you installed SunUP. To change it, change <code>ADMIN_PASSWORD</code> in the settings file.</p>
<?php else: ?>
        <label>SunUP's password <input type="password" name="current" autocomplete="current-password"><span class="hint">Enter it once, so you know you can get in with it. It's <code>ADMIN_PASSWORD</code> in the settings file.</span></label>
<?php endif ?>
      </div>
    </fieldset>
    <p class="hint">A change here signs out everyone else.</p>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Save</button></div>
  </form>
</dialog>
