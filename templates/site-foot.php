<footer class="foot">
<?php if ($look['footer'] !== ''): ?>  <p><?= nl2br(e($look['footer'])) ?></p>
<?php endif ?>
  <div class="foot-links">
<?php if ($look['visitor_themes']): ?>
    <details class="settings">
      <summary>Settings</summary>
      <form method="post" action="/_settings">
        <input type="hidden" name="back" value="<?= e((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) ?>">
        <fieldset><legend>Theme</legend><div class="themes">
<?php foreach (array_keys(Look::THEMES) as $theme): ?>
          <label><input type="radio" name="theme" value="<?= $theme ?>"<?= $theme === $look['theme'] ? ' checked' : '' ?>><?= Look::thumbnail($theme) ?><span><?= $theme ?></span></label>
<?php endforeach ?>
        </div></fieldset>
        <fieldset><legend>Light or dark</legend><div class="modes">
<?php foreach (['' => "The theme's own", 'light' => 'Light', 'dark' => 'Dark'] as $mode => $label): ?>
          <label><input type="radio" name="mode" value="<?= $mode ?>"<?= $mode === $look['mode'] ? ' checked' : '' ?>> <?= $label ?></label>
<?php endforeach ?>
        </div></fieldset>
        <button>Save for this browser</button>
      </form>
    </details>
<?php endif ?>
<?php if ($look['manage_link']): ?>    <a href="/manage">Manage</a>
<?php endif ?>
    <a href="https://github.com/Chupp-Development-Works/SunUP-open">Powered by SunUP</a>
  </div>
</footer>
