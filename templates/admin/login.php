<main class="sign-in card pad">
  <picture><source srcset="/assets/logo-dark.svg" media="(prefers-color-scheme: dark)"><img src="/assets/logo.svg" alt="SunUP" width="200"></picture>
  <h1>Sign in</h1>
  <?php if ($error !== ''): ?><p class="bad" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/manage/login">
    <label>Password <input type="password" name="password" required autofocus autocomplete="current-password"></label>
<?php if ($visitor): ?>
    <label class="check"><input type="checkbox" name="only_cloudflare" value="1" checked> From now on, only ask Cloudflare</label>
    <p class="hint">Cloudflare already knows you as <?= e($visitor['email']) ?>. With this ticked, this is the last time you need the password.</p>
<?php endif ?>
    <button class="primary">Sign in</button>
  </form>
</main>
