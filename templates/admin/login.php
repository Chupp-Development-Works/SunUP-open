<main class="sign-in card pad">
  <picture><source srcset="/assets/logo-dark.svg" media="(prefers-color-scheme: dark)"><img src="/assets/logo.svg" alt="SunUP" width="200"></picture>
  <h1>Sign in</h1>
  <?php if ($error !== ''): ?><p class="bad" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/admin/login">
    <label>Password <input type="password" name="password" required autofocus autocomplete="current-password"></label>
    <button class="primary">Sign in</button>
  </form>
</main>
