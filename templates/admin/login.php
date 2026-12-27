<section class="narrow">
  <picture><source srcset="/assets/logo-dark.svg" media="(prefers-color-scheme: dark)"><img class="logo" src="/assets/logo.svg" alt="SunUP" width="230"></picture>
  <h1>Sign in</h1>
  <?php if ($error !== ''): ?><p class="flash error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/admin/login" class="stack">
    <label>Password <input type="password" name="password" required autofocus autocomplete="current-password"></label>
    <button class="button">Sign in</button>
  </form>
</section>
