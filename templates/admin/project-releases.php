<?php require __DIR__ . '/project-head.php'; $recent = array_sum($days); ?>
<div class="with-side">
<div class="card panel">
<?php if ($releases): ?>
<table>
  <thead><tr><th>Version</th><th>Channel</th><th>Status</th><th class="num">Files</th><th class="num">Downloads</th><th>Published</th></tr></thead>
  <tbody>
<?php foreach ($releases as $r): ?>
  <tr>
    <td class="mono"><a href="<?= $base ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['version']) ?></a></td>
    <td><?= ucfirst($r['channel']) ?></td>
    <td><?= Admin::state($r) ?></td>
    <td class="num"><?= count($r['assets']) ?></td>
    <td class="num"><?= number_format(array_sum(array_column($r['assets'], 'downloads'))) ?></td>
    <td><?= human_date($r['published_at']) ?></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table>
<?php else: ?><p class="empty">No releases yet. Make one here, or copy them from GitHub under Settings.</p><?php endif ?>
</div>
<div class="stack">
  <div class="card pad">
    <div class="line"><h2>Downloads, last <?= count($days) ?> days</h2><strong><?= number_format($recent) ?></strong></div>
    <?= $recent ? Admin::chart($days) : '<p class="soft">None counted yet.</p>' ?>
  </div>
</div>
</div>
