<?php
$v = $values;
$logo = $v['logo'] ? Look::logoUrl($v) : '';
$check = fn (string $name, bool $on, string $label) => "<label class=\"check\"><input type=\"checkbox\" name=\"$name\" value=\"1\"" . ($on ? ' checked' : '') . "> $label</label>";
$parts = [
    '.lead' => 'The top part', '.site-top' => 'The logo and links above it', '.hero' => 'The name, description and button', '.button' => 'The download button', '.number' => 'The version number',
    '.rest' => 'Everything below the top part', '.box' => 'Each part below it', '.files' => 'The list of files', '.changes' => 'The list of changes', '.projects' => 'The projects on the front page', '.foot' => 'The footer',
];
?>
<div class="look">
<div class="look-form">
<div class="top">
  <div><h1>Look</h1><p class="soft">Visitors see your changes after you save.</p></div>
  <button type="button" id="live-toggle" aria-controls="live" aria-expanded="false" hidden>Live view</button>
</div>
<form method="post" action="/manage/look" enctype="multipart/form-data" id="look" class="modules"><?= $csrf ?>
  <fieldset class="card pad wide"><legend>Theme</legend>
    <div class="themes">
<?php foreach (Look::THEMES as $theme => $about): ?>
      <label><input type="radio" name="theme" value="<?= $theme ?>"<?= $theme === $v['theme'] ? ' checked' : '' ?>><?= Look::thumbnail($theme) ?><strong><?= ucfirst($theme) ?></strong><span class="hint"><?= $about ?></span></label>
<?php endforeach ?>
    </div>
    <?= $check('visitor_themes', $v['visitor_themes'], 'Let visitors pick another theme, or light or dark, for themselves') ?>
  </fieldset>
  <fieldset class="card pad"><legend>Name</legend>
    <label>Name <input name="name" value="<?= e($v['name']) ?>" required maxlength="80"></label>
    <label>Description <textarea name="description" rows="3" maxlength="300"><?= e($v['description']) ?></textarea><span class="hint">Shown under the name on the front page, and in search results.</span></label>
    <label>Your website <input name="home" type="url" value="<?= e($v['home']) ?>" placeholder="https://example.com"><span class="hint">Linked at the top of every page.</span></label>
  </fieldset>
  <fieldset class="card pad"><legend>Logo</legend>
    <div class="drop">
      <div class="tiles"<?= $logo === '' ? ' hidden' : '' ?>><span><img<?= $logo === '' ? '' : ' src="' . e($logo) . '"' ?> alt="Your logo on white"></span><span><img<?= $logo === '' ? '' : ' src="' . e($logo) . '"' ?> alt="Your logo on black"></span></div>
      <strong id="logo-name" role="status"><?= $logo === '' ? 'Drop your logo here, or click to choose' : 'Drop a new logo here, or click to choose' ?></strong>
      <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" aria-label="Choose a logo">
    </div>
    <p class="hint">PNG, JPEG, WebP or SVG, up to 200 KB. It's also the icon in the browser tab.</p>
    <?= $logo === '' ? '' : $check('remove_logo', false, 'Remove my logo and use the SunUP icon') ?>
  </fieldset>
  <fieldset class="card pad"><legend>Color</legend>
    <?= $check('use_accent', $v['accent'] !== '', 'Use my own color for buttons and bands') ?>
    <label>Color <input type="color" name="accent" value="<?= e($v['accent'] ?: '#e5304c') ?>"><span class="hint">A project can have a color of its own, under its Settings.</span></label>
  </fieldset>
  <fieldset class="card pad"><legend>Footer</legend>
    <label>Text <textarea name="footer" rows="2" maxlength="300"><?= e($v['footer']) ?></textarea></label>
    <?= $check('manage_link', $v['manage_link'], 'Show a Manage link') ?>
  </fieldset>
  <details class="card fold wide"<?= $v['css'] !== '' ? ' open' : '' ?>>
    <summary>Custom CSS</summary>
    <div class="pad">
      <label>Added after the theme, so it can change anything <textarea name="css" class="mono" rows="12" maxlength="20000" spellcheck="false" placeholder=":root {&#10;  --radius: 0;&#10;}"><?= e($v['css']) ?></textarea></label>
      <div class="halves">
        <div class="panel"><table class="tight"><thead><tr><th>Variable</th><th>What it sets</th></tr></thead><tbody>
<?php foreach (Look::VARIABLES as $name => $about): ?>
          <tr><td><button type="button" class="insert" data-insert=":root {&#10;  <?= $name ?>: <?= e(Look::values($v['theme'])[$name]) ?>;&#10;}"><?= $name ?></button></td><td><?= $about ?></td></tr>
<?php endforeach ?>
        </tbody></table></div>
        <div class="panel"><table class="tight"><thead><tr><th>Class</th><th>What it is</th></tr></thead><tbody>
<?php foreach ($parts as $name => $about): ?>
          <tr><td><button type="button" class="insert" data-insert="<?= $name ?> {&#10;  &#10;}"><?= $name ?></button></td><td><?= $about ?></td></tr>
<?php endforeach ?>
        </tbody></table></div>
      </div>
      <p class="hint">Click a name to add it. Pictures can come from your own Files buckets.</p>
    </div>
  </details>
  <div class="save wide"><button class="primary">Save changes</button><span id="look-problem" class="bad" role="status"></span></div>
</form>
</div>
<section id="live" class="live" aria-label="Live view" hidden>
  <header>
    <label class="sr" for="live-page">Page</label>
    <select id="live-page"><?php foreach ($pages as $slug => $name): ?><option value="<?= e((string) $slug) ?>"><?= e($name) ?></option><?php endforeach ?></select>
    <div class="switch" role="group" aria-label="Screen size"><button type="button" data-width="1280" aria-pressed="true">Desktop</button><button type="button" data-width="390" aria-pressed="false">Phone</button></div>
    <button type="button" id="live-close" class="plain-button">Close</button>
  </header>
  <div class="stage"><iframe title="Live view" sandbox="allow-same-origin"></iframe></div>
</section>
</div>
<script src="/assets/look.js?v=<?= SUNUP_VERSION ?>" defer></script>
