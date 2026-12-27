<section class="narrow">
  <h1>Sign in</h1>
  <?php if ($error !== ''): ?><p class="flash error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/admin/login" class="stack">
    <label>Password <input type="password" name="password" required autofocus autocomplete="current-password"></label>
    <button class="button">Sign in</button>
  </form>
</section>
