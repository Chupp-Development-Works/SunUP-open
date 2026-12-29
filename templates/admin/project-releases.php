<?php require __DIR__ . '/project-head.php'; $recent = array_sum($days); ?>
<?php if (!$releases): ?>
<div class="card start"><h2>Publish the first release</h2><p class="soft">Drop the files anywhere on this page. Already on GitHub? <a href="<?= $base ?>/settings">Copy your releases</a> instead.</p><div class="actions"><button type="button" class="primary" data-compose="<?= e($project['slug']) ?>">Choose files</button></div></div>
<?php else: ?>
<div class="with-side">
<div class="card panel"><table>
  <thead><tr><th>Version</th><th>Status</th><th>For</th><th class="num">Downloads</th><th class="num">Published</th></tr></thead>
  <tbody>
<?php foreach ($releases as $r): ?>
  <tr>
    <td><a href="<?= $base ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['version']) ?></a><?= $r['channel'] === 'stable' ? '' : ' <span class="tag">' . ucfirst($r['channel']) . '</span>' ?></td>
    <td><?= Admin::state($r) ?></td>
    <td class="soft"><?= e(implode(', ', array_unique(array_map(fn (array $a) => Platform::OS[$a['os']], $r['assets']))) ?: 'No files yet') ?></td>
    <td class="num"><?= number_format(array_sum(array_column($r['assets'], 'downloads'))) ?></td>
    <td class="num soft"><?= $r['published_at'] ? human_date($r['published_at']) : 'Not yet' ?></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<div class="card pad">
  <div class="line"><h2>Downloads, last <?= count($days) ?> days</h2><strong><?= number_format($recent) ?></strong></div>
  <?= $recent ? Admin::chart($days) : '<p class="soft">None counted yet.</p>' ?>
</div>
</div>
<?php endif ?>
