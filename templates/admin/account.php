<?php /* Your account at the bottom left. account-windows.php has what it opens. */ ?>
    <details class="me">
      <summary><span class="face"><?php /* Cloudflare's logo is theirs. See the readme. */ ?><?= $cloudflare ? '<img class="cf" src="/assets/cloudflare-cloud.png" alt="">' : '<img src="' . e($mark) . '" alt="">' ?></span><span class="who-am-i"><?= $cloudflare ? e($who) : 'Account' ?></span></summary>
      <div class="menu">
        <p>Signed in with <?= $cloudflare ? 'Cloudflare' : 'the password' ?></p>
<?php if ($cloudflare): ?>        <p class="full"><?= e($who) ?></p>
<?php endif ?>
        <button type="button" data-open="activity">Activity</button>
        <a class="out" href="/" target="_blank">Open download page</a>
        <button type="button" data-open="sign-in-settings">Sign-in settings</button>
        <form method="post" action="/manage/update"><?= $csrfField ?><button>Check for updates</button></form>
        <form method="post" action="/manage/logout"><?= $csrfField ?><button>Sign out</button></form>
        <p class="version">Version <?= e(SUNUP_VERSION) ?></p>
      </div>
    </details>
