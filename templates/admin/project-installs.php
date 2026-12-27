<?php require __DIR__ . '/project-head.php'; $total = array_sum(array_column($byVersion, 'n')); ?>
<?php if ($total): ?>
<p class="soft"><?= number_format($total) ?> active in the last <?= Fleet::ACTIVE_DAYS ?> days, from apps that send an install ID.</p>
<div class="halves">
<?php foreach (['By version' => $byVersion, 'By platform' => $byOs] as $label => $rows): ?>
  <div class="card pad"><h2><?= $label ?></h2>
<?php foreach ($rows as $row): $name = $label === 'By version' ? $row['label'] : (Platform::OS[$row['label']] ?? 'Not sent'); ?>
    <div class="bar"><span<?= $label === 'By version' ? ' class="mono"' : '' ?>><?= e($name) ?></span><progress max="<?= $total ?>" value="<?= $row['n'] ?>" aria-label="<?= e($name) ?>"></progress><span class="num"><?= number_format((int) $row['n']) ?> <span class="soft"><?= round($row['n'] * 100 / $total) ?>%</span></span></div>
<?php endforeach ?>
  </div>
<?php endforeach ?>
</div>
<?php else: ?>
<div class="card"><p class="empty">Nothing to show yet. Installs are counted when your app sends an <code>id</code> with its update checks.</p></div>
<?php endif ?>
