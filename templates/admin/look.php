<?php
$v = $values;
$variables = Look::variables(Look::problem($v) ? Look::saved() : $v);
$design = fn (array $l) => json_encode(array_diff_key($l, ['colors' => 0]) + array_merge(...array_map(fn (string $mode, array $set) => array_combine(array_map(fn (string $key) => "{$mode}_$key", array_keys($set)), $set), array_keys($l['colors']), $l['colors'])), JSON_THROW_ON_ERROR);
$slider = function (string $name, string $label) use ($v): string {
    [$min, $max, $step] = Look::SIZES[$name];
    return "<label class=\"slider\"><span>$label <output>{$v[$name]}</output></span><input type=\"range\" name=\"$name\" min=\"$min\" max=\"$max\" step=\"$step\" value=\"{$v[$name]}\"></label>";
};
$logo = $v['logo'] ? Look::logoUrl($v) : '';
$check = fn (string $name, bool $on, string $label) => "<label class=\"check\"><input type=\"checkbox\" name=\"$name\" value=\"1\"" . ($on ? ' checked' : '') . "> $label</label>";
$parts = [
    '.lead' => 'The top area', '.site-top' => 'The logo and links in it', '.hero' => 'The name, description and button', '.button' => 'The buttons', '.version' => 'The version and date',
    '.rest' => 'Everything below the top area', '.box' => 'Each part below it', '.files' => 'The list of files', '.changes' => 'The list of changes', '.projects' => 'The projects on the front page', '.foot' => 'The footer',
];
?>
<div class="look">
<form method="post" action="/manage/look" enctype="multipart/form-data" id="look"><?= $csrf ?>
<div><h1>Look</h1><p class="soft">Visitors see your changes after you save.</p></div>
<div class="modules">
  <section class="card pad wide" id="ready" hidden><h2>Start from a ready-made look</h2>
    <div class="picks">
<?php foreach (Look::looks() as $l): ?>
      <button type="button" data-set="<?= e($design($l['design'])) ?>" aria-pressed="false"><?= Look::thumbnail($l['design']) ?><?= $l['name'] ?></button>
<?php endforeach ?>
    </div>
    <p class="hint">It fills in the layout, colors, fonts and shape. Change any of them after.</p>
  </section>
  <fieldset class="card pad wide"><legend>Layout</legend>
    <div class="picks">
<?php foreach (Look::LAYOUTS as $id => $name): $plain = ['bg' => '#ffffff', 'card' => '#f1f3f7', 'top' => '#dbe1ea', 'ink' => '#3a4659', 'accent' => '#3a4659']; ?>
      <label><input type="radio" name="layout" value="<?= $id ?>"<?= $id === $v['layout'] ? ' checked' : '' ?>><?= Look::thumbnail(['layout' => $id, 'colors' => ['light' => $plain], 'scheme' => '', 'radius' => 10]) ?><?= $name ?></label>
<?php endforeach ?>
    </div>
  </fieldset>
  <fieldset class="card pad wide"><legend>Colors</legend>
    <div class="swatches" hidden>
<?php foreach (Look::PALETTES as $id => [$name]): $c = Look::palette($id); ?>
      <button type="button" data-set="<?= e($design(['colors' => $c])) ?>" aria-pressed="false"><svg viewBox="0 0 48 30" aria-hidden="true"><rect width="48" height="30" fill="<?= $c['light']['bg'] ?>"/><rect width="48" height="18" fill="<?= $c['light']['top'] ?>"/><rect x="7" y="11" width="22" height="12" rx="3" fill="<?= $c['light']['accent'] ?>"/></svg><?= $name ?></button>
<?php endforeach ?>
    </div>
    <div class="line"><b>Your colors</b><div class="switch" role="group" aria-label="Which colors to change" data-modes hidden><button type="button" data-mode="light" aria-pressed="true">Light</button><button type="button" data-mode="dark" aria-pressed="false">Dark</button></div></div>
<?php foreach ($v['colors'] as $mode => $set): ?>
    <div class="colors" data-colors="<?= $mode ?>" role="group" aria-label="<?= ucfirst($mode) ?> colors">
<?php foreach (Look::COLORS as $key => $name): ?>
      <div class="color"><input type="color" name="<?= "{$mode}_$key" ?>" value="<?= e($set[$key]) ?>" aria-label="<?= "$name, $mode" ?>"><span><?= $name ?></span><input class="mono" data-hex value="<?= e($set[$key]) ?>" maxlength="7" spellcheck="false" autocomplete="off" aria-label="<?= "$name, $mode, as a code" ?>" hidden></div>
<?php endforeach ?>
    </div>
<?php endforeach ?>
    <p class="bad" id="hard-to-read" role="status" hidden></p>
    <label>Light or dark <select name="scheme"><?php foreach (Look::SCHEMES as $id => $name): ?><option value="<?= $id ?>"<?= $id === $v['scheme'] ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?></select></label>
  </fieldset>
<?php foreach (['heading' => 'Heading font', 'text' => 'Text font'] as $field => $title): ?>
  <fieldset class="card pad"><legend><?= $title ?></legend>
    <div class="fonts">
<?php foreach (Look::FONTS as $id => [$name]): ?>
      <label class="font-<?= $id ?>"><input type="radio" name="<?= $field ?>" value="<?= $id ?>"<?= $id === $v[$field] ? ' checked' : '' ?>><span><?= $name ?></span></label>
<?php endforeach ?>
    </div>
  </fieldset>
<?php endforeach ?>
  <fieldset class="card pad wide"><legend>Shape</legend>
    <div class="modules"><?= $slider('radius', 'Round corners') . $slider('width', 'Page width') . $slider('size', 'Text size') ?></div>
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
    <p class="hint">PNG, JPEG, WebP or SVG, up to 200 KB. It's also the icon in the browser tab, and in this manager.</p>
    <?= $logo === '' ? '' : $check('remove_logo', false, 'Remove my logo and use the SunUP icon') ?>
  </fieldset>
  <fieldset class="card pad"><legend>Footer and visitors</legend>
    <label>Footer text <textarea name="footer" rows="2" maxlength="300" placeholder="<?= e($v['name']) ?>"><?= e($v['footer']) ?></textarea></label>
    <?= $check('manage_link', $v['manage_link'], 'Show a Manage link') ?>
    <?= $check('visitor_themes', $v['visitor_themes'], 'Let visitors pick another look, or light or dark, for themselves') ?>
  </fieldset>
  <details class="card fold wide"<?= $v['css'] !== '' ? ' open' : '' ?>>
    <summary>Custom CSS</summary>
    <div class="pad">
      <label>Added last, so it can change anything <textarea name="css" class="mono" rows="12" maxlength="20000" spellcheck="false" placeholder=":root {&#10;  --radius: 0;&#10;}"><?= e($v['css']) ?></textarea></label>
      <div class="halves">
        <div class="panel"><table class="tight"><thead><tr><th>Variable</th><th>What it sets</th></tr></thead><tbody>
<?php foreach (Look::VARIABLES as $name => $about): ?>
          <tr><td><button type="button" class="insert" data-insert=":root {&#10;  <?= $name ?>: <?= e($variables[$name]) ?>;&#10;}"><?= $name ?></button></td><td><?= $about ?></td></tr>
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
</div>
<div class="save"><button class="primary">Save changes</button><a class="button" href="/manage/look">Undo changes</a></div>
</form>
<section class="live" id="live" aria-label="Preview">
  <header>
    <label class="sr" for="live-page">Page</label>
    <select id="live-page"><?php foreach ($pages as $slug => $name): ?><option value="<?= e((string) $slug) ?>"><?= e($name) ?></option><?php endforeach ?></select>
    <div class="switch" role="group" aria-label="Light or dark" data-modes><button type="button" data-mode="light" aria-pressed="true">Light</button><button type="button" data-mode="dark" aria-pressed="false">Dark</button></div>
    <div class="switch" role="group" aria-label="Screen size"><button type="button" data-width="1280" aria-pressed="true">Desktop</button><button type="button" data-width="390" aria-pressed="false">Phone</button></div>
  </header>
  <div class="stage"><iframe title="Preview of your page" sandbox="allow-same-origin"></iframe></div>
</section>
</div>
<script type="module" src="/assets/look.js?v=<?= SUNUP_VERSION ?>"></script>
