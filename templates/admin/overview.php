<div class="top"><h1>Overview</h1></div>
<div class="card facts">
  <div><strong><?= number_format($facts['projects']) ?></strong><span class="soft">Projects</span></div>
  <div><strong><?= number_format($facts['downloads']) ?></strong><span class="soft">Downloads</span></div>
  <div><strong><?= number_format($facts['installs']) ?></strong><span class="soft">Active installs</span></div>
  <div><strong><?= human_size($facts['free']) ?></strong><span class="soft">Free disk space</span></div>
</div>
<?php foreach ($syncProblems as $p): ?>
<p class="flash error">GitHub sync for <a href="/admin/projects/<?= e($p['slug']) ?>/settings"><?= e($p['name']) ?></a>: <?= e($p['last_sync_result']) ?></p>
<?php endforeach ?>
<div class="card">
  <header><h2>Latest releases</h2><a href="/admin/projects">All projects</a></header>
<?php if ($releases): ?>
  <div class="panel"><table>
    <thead><tr><th>Release</th><th>Status</th><th class="num">Downloads</th><th>Published</th></tr></thead>
    <tbody>
<?php foreach ($releases as $r): ?>
    <tr>
      <td><a href="/admin/projects/<?= e($r['slug']) ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['name']) ?> <?= e($r['version']) ?></a></td>
      <td><?= Admin::state($r) ?></td>
      <td class="num"><?= number_format((int) $r['downloads']) ?></td>
      <td><?= human_date($r['published_at']) ?></td>
    </tr>
<?php endforeach ?>
    </tbody>
  </table></div>
<?php else: ?>
  <p class="empty">Nothing published yet. Start by adding a project.</p>
<?php endif ?>
</div>
