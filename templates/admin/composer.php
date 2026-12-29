<?php /* Publishing a release, from any page. composer.js runs it. */ $current = $project['slug'] ?? ''; ?>
<dialog id="composer" aria-labelledby="composer-title" data-projects="<?= e(json_encode($composer, JSON_THROW_ON_ERROR)) ?>" data-project="<?= e($current) ?>">
  <form novalidate>
    <div class="line"><h2 id="composer-title">New release</h2><button type="button" id="composer-close">Cancel</button></div>
    <?php require __DIR__ . '/drop.php' ?>
    <ul class="up-files"></ul>
    <div class="composer-fields">
      <label>Project <select name="project"><?php foreach ($composer as $c): ?><option value="<?= e($c['slug']) ?>"<?= $c['slug'] === $current ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?><option value="">New project</option></select></label>
      <label hidden>Name of the new project <input name="name" maxlength="80" placeholder="My App"></label>
      <label>Version <input name="version" maxlength="80" placeholder="1.0.0" autocomplete="off" spellcheck="false"></label>
    </div>
    <div class="bumps" hidden></div>
    <label>What's new <textarea name="notes" rows="4" placeholder="- Opens files twice as fast&#10;- Fixes a crash on startup"></textarea></label>
    <details><summary>Who gets it: <span id="who-gets">everyone</span></summary>
      <div class="composer-fields">
        <label>Channel <select name="channel"><option value="stable">Stable, for everyone</option><option value="beta">Beta, for people who chose beta</option><option value="nightly">Nightly, for people who chose nightly</option></select></label>
        <label>Percent of installs <input type="number" name="rollout" min="0" max="100" value="100"><span class="hint">Below 100, only apps that send an install ID can get it.</span></label>
      </div>
    </details>
    <p class="bad" id="composer-problem" role="alert" hidden></p>
    <div class="actions"><button type="button" id="composer-draft">Save as draft</button><button class="primary" id="composer-publish">Publish</button></div>
  </form>
  <div class="window" id="composer-done" hidden>
    <h2 tabindex="-1"></h2><p class="soft">People can download it now, and apps that check for updates will find it.</p>
    <div class="actions"><button type="button" id="done-copy">Copy link</button><a class="button out" target="_blank" id="done-open">Open its page</a><a class="button primary" id="done-ok">Done</a></div>
  </div>
</dialog>
<div id="drop-anywhere" hidden><strong>Drop to make a release</strong></div>
