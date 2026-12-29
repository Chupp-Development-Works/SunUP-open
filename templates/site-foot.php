<?php $canSwitch = $look['visitor_themes'] && !on_files_host(); ?>
<footer class="foot">
  <p><?= $look['footer'] !== '' ? nl2br(e($look['footer'])) : e($look['name']) ?></p>
  <div class="foot-links">
    <a class="out" href="https://github.com/Chupp-Development-Works/SunUP-open">Powered by SunUP</a>
<?php if ($canSwitch): ?>
    <button type="button" class="open-settings" popovertarget="settings"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4.500h5M11 4.500h3M2 11.500h3M9 11.500h5"/><circle cx="9" cy="4.500" r="2"/><circle cx="7" cy="11.500" r="2"/></svg><span>Settings</span></button>
<?php endif ?>
<?php if ($look['manage_link']): ?>    <a href="<?= e(app_url('/manage')) ?>">Manage</a>
<?php endif ?>
  </div>
</footer>
<?php if ($canSwitch): ?>
<form method="post" action="/_settings" class="settings" id="settings" popover role="dialog" aria-labelledby="settings-title">
  <input type="hidden" name="back" value="<?= e((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) ?>">
  <div class="settings-top"><h2 id="settings-title">Settings</h2><button type="button" popovertarget="settings" popovertargetaction="hide" autofocus>Done</button></div>
  <fieldset><legend>Colors</legend><div class="modes">
<?php foreach (['' => 'Automatic', 'light' => 'Light', 'dark' => 'Dark'] as $mode => $label): ?>
    <label><input type="radio" name="mode" value="<?= $mode ?>"<?= $mode === $look['mode'] ? ' checked' : '' ?>><span><?= $label ?></span></label>
<?php endforeach ?>
  </div></fieldset>
  <fieldset><legend>Look</legend><div class="themes">
<?php foreach (['' => ['name' => 'Default', 'design' => ($look['picked'] === '' ? $look : Look::saved())]] + Look::looks() as $id => $l): ?>
    <label><input type="radio" name="theme" value="<?= $id ?>" data-layout="<?= e($l['design']['layout']) ?>" data-css="<?= e(Look::css($l['design'])) ?>"<?= $id === $look['picked'] ? ' checked' : '' ?>><?= Look::thumbnail($l['design']) ?><span><?= $l['name'] ?></span></label>
<?php endforeach ?>
  </div></fieldset>
  <p class="small muted">Only changes what you see, in this browser.</p>
  <noscript><button>Save</button></noscript>
</form>
<script src="/assets/settings.js?v=<?= SUNUP_VERSION ?>" defer></script>
<?php endif ?>
