<div class="top"><div><h1>Update SunUP</h1><p class="soft">You have version <?= e(SUNUP_VERSION) ?>.</p></div></div>
<div class="halves">
<div class="card pad">
<?php if ($newer): ?>
  <p><span class="state warn">Version <?= e($newer) ?> is out</span></p>
  <p>On your server, run this as root. Your settings, releases and files are kept.</p>
  <code class="secret"><?= e(Updates::command()) ?></code>
  <p><a class="out" href="https://github.com/Chupp-Development-Works/SunUP-open/commits/main">See what changed</a></p>
<?php elseif (Updates::checkedAt() !== ''): ?>
  <p><span class="state good">You're up to date</span></p>
<?php else: ?>
  <p>SunUP hasn't been able to look for a newer version yet.</p>
<?php endif ?>
  <form method="post" action="/manage/update" class="actions start"><?= $csrf ?>
    <button>Check now</button>
    <span class="soft"><?= Updates::checkedAt() !== '' ? 'Last checked ' . '<time datetime="' . e(Updates::checkedAt()) . '">' . gmdate('M j, H:i', (int) strtotime(Updates::checkedAt())) . ' UTC</time>' : '' ?></span>
  </form>
</div>
<div class="card pad">
  <h2>How it works</h2>
  <p>SunUP looks on GitHub every 10 minutes. When there's a new version, an Update button shows up in the sidebar.</p>
  <p>Nothing is installed until you run the command yourself.</p>
  <p class="soft">It only reads the version number, and sends nothing about you or your projects.</p>
</div>
</div>
