<?php /* $command: what to run after the two settings */ ?>
<div class="card pad">
  <h2><?= $heading ?></h2>
  <p class="soft">Get <a class="out" href="https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/cli/sunup.php">sunup.php</a>, one file that needs PHP. Give it <?= $section === 'tokens' ? 'a token from this page' : 'an <a href="/manage/tokens">API token</a>' ?>, then run it:</p>
  <code class="secret lines">export SUNUP_URL=<?= e(app_url()) . "\n" ?>export SUNUP_TOKEN=your-token
<?= e($command) ?></code>
</div>
