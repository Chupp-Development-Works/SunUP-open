<?php /* $entries: rows from Activity::latest() */ if ($entries): ?>
<ol class="log">
<?php foreach ($entries as $a): ?>
  <li><?= e($a['what']) ?><div class="soft"><?= e($a['who']) ?>, <time datetime="<?= e($a['at']) ?>"><?= gmdate('M j, H:i', (int) strtotime($a['at'])) ?> UTC</time></div></li>
<?php endforeach ?>
</ol>
<?php else: ?><p class="soft">Changes you make show up here.</p><?php endif ?>
