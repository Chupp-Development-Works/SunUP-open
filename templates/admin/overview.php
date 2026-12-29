<?php
$recent = array_sum($days);
$most = max(array_column($platforms, 'n') ?: [1]);
?>
<div class="top"><h1>Home</h1><div class="actions"><button type="button" data-open="add-project">Add project</button><button type="button" class="primary" data-compose>New release</button></div></div>
<?php if (!$hasRelease): ?>
<div class="card start"><h2>Publish your first release</h2><p class="soft">Drop your app's files anywhere on this page. SunUP works out the platforms and version, and makes the project for you.</p><div class="actions"><button type="button" class="primary" data-compose>Choose files</button><a class="button" href="/manage/look">Change how your page looks</a></div></div>
<?php else: ?>
<div class="card at-a-glance">
  <div class="glance-chart"><div class="line"><h2>Downloads, last <?= count($days) ?> days</h2><strong><?= number_format($recent) ?></strong></div><?= Admin::chart($days) ?></div>
  <dl class="glance">
    <div><dt>All downloads</dt><dd><?= number_format($facts['downloads']) ?></dd></div>
    <div><dt>Active installs</dt><dd><?= number_format($facts['installs']) ?></dd></div>
    <div><dt>Free disk space</dt><dd><?= human_size($facts['free']) ?></dd></div>
  </dl>
</div>
<?php endif ?>
<?php if ($projects): ?>
<div class="card panel"><table class="project-list">
  <thead><tr><th>Project</th><th>Newest</th><th>Last <?= count($days) ?> days</th><th class="num">Downloads</th><th class="num">Installs</th><th></th></tr></thead>
  <tbody>
<?php foreach ($projects as $p): ?>
  <tr>
    <td><a href="/manage/projects/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a><?php if ($p['tagline'] !== '' || !$p['listed']): ?><div class="soft"><?= e($p['listed'] ? $p['tagline'] : 'Not on the front page') ?></div><?php endif ?></td>
    <td><?= $p['latest'] ? e($p['latest']['version']) . '<div class="soft">' . human_date($p['latest']['published_at']) . '</div>' : '<span class="soft">Nothing yet</span>' ?></td>
    <td><?= Admin::smallChart($p['days']) ?></td>
    <td class="num"><?= number_format((int) $p['downloads']) ?></td>
    <td class="num"><?= number_format((int) $p['installs']) ?></td>
    <td class="row-actions"><a class="button out" href="/<?= e($p['slug']) ?>" target="_blank">Page</a> <button type="button" data-compose="<?= e($p['slug']) ?>">New release</button></td>
  </tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<div class="thirds">
<?php if ($releases): ?>
  <div class="card">
    <header><h2>Latest releases</h2></header>
    <div class="panel"><table><tbody>
<?php foreach (array_slice($releases, 0, 6) as $r): ?>
      <tr><td><a href="/manage/projects/<?= e($r['slug']) ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['name']) ?> <?= e($r['version']) ?></a></td><td><?= Admin::state($r) ?></td><td class="num soft"><?= gmdate('M j', (int) strtotime($r['published_at'])) ?></td></tr>
<?php endforeach ?>
    </tbody></table></div>
  </div>
<?php endif ?>
<?php if ($platforms): ?>
  <div class="card pad"><h2>Downloads by platform</h2>
<?php foreach ($platforms as $row): $name = Platform::OS[$row['label']]; ?>
    <div class="bar"><span><?= e($name) ?></span><progress max="<?= $most ?>" value="<?= $row['n'] ?>" aria-label="<?= e($name) ?>"></progress><span class="num"><?= number_format((int) $row['n']) ?></span></div>
<?php endforeach ?>
  </div>
<?php endif ?>
  <div class="card pad"><h2>Activity</h2><?php $entries = array_slice($activity, 0, 5); require __DIR__ . '/activity.php' ?></div>
</div>
<?php require __DIR__ . '/add-project.php' ?>
