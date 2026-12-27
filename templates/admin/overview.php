<?php
$firstUrl = $firstProject ? "/manage/projects/$firstProject" : '/manage/projects';
$steps = [
    [$facts['projects'] > 0, 'Add a project', 'One for each app you want people to download.', '<button type="button" class="primary" data-open="add-project">Add project</button>'],
    [$hasRelease, 'Publish a release', $facts['projects'] ? 'Upload the files here, or copy them from GitHub under Settings.' : 'Upload the files here, or let SunUP copy them from GitHub.', $facts['projects'] ? "<a class=\"button\" href=\"$firstUrl\">Open project</a>" : ''],
    [Look::isCustom(), 'Choose how your page looks', 'Pick a theme, then add your name, logo and color.', '<a class="button" href="/manage/look">Open Look</a>'],
];
$done = count(array_filter(array_column($steps, 0)));
$recent = array_sum($days);
$most = max(array_column($platforms, 'n') ?: [1]);
?>
<div class="top"><h1>Overview</h1></div>
<?php foreach ($syncProblems as $p): ?>
<p class="flash error">GitHub sync for <a href="/manage/projects/<?= e($p['slug']) ?>/settings"><?= e($p['name']) ?></a>: <?= e($p['last_sync_result']) ?></p>
<?php endforeach ?>
<div class="card facts">
  <div><strong><?= number_format($facts['projects']) ?></strong><span class="soft">Projects</span></div>
  <div><strong><?= number_format($facts['downloads']) ?></strong><span class="soft">Downloads</span></div>
  <div><strong><?= number_format($facts['installs']) ?></strong><span class="soft">Active installs</span></div>
  <div><strong><?= human_size($facts['free']) ?></strong><span class="soft">Free disk space</span></div>
</div>
<div class="with-side">
<div class="stack">
<?php if ($done < count($steps)): ?>
  <div class="card">
    <header><h2>Get started</h2><span class="soft"><?= $done ?> of <?= count($steps) ?> done</span></header>
    <ol class="steps">
<?php foreach ($steps as $i => [$isDone, $name, $about, $action]): ?>
      <li<?= $isDone ? ' class="done"' : '' ?>><span class="mark-off" aria-hidden="true"><?= $isDone ? '<svg viewBox="0 0 16 16"><path d="M3.500 8.500l3 3 6-7"/></svg>' : $i + 1 ?></span><div><strong><?= $name ?></strong><?= $isDone ? '<span class="sr"> (done)</span>' : '' ?><p class="soft"><?= $about ?></p></div><?= $isDone ? '' : $action ?></li>
<?php endforeach ?>
    </ol>
  </div>
<?php endif ?>
<?php if (!$hasRelease) require __DIR__ . '/page-preview.php' ?>
<?php if ($hasRelease): ?>
  <div class="card pad">
    <div class="line"><h2>Downloads, last <?= count($days) ?> days</h2><strong><?= number_format($recent) ?></strong></div>
<?php if ($recent): ?>
    <?= Admin::chart($days) ?>
<?php else: ?>
    <p class="soft"><?= $facts['downloads'] ? 'SunUP started counting by day in version 0.4.0, so older downloads are only in the total.' : 'Nobody has downloaded anything yet.' ?></p>
<?php endif ?>
  </div>
<?php endif ?>
<?php if ($releases): ?>
  <div class="card">
    <header><h2>Latest releases</h2><a href="/manage/projects">All projects</a></header>
    <div class="panel"><table>
      <thead><tr><th>Release</th><th>Status</th><th class="num">Downloads</th><th>Published</th></tr></thead>
      <tbody>
<?php foreach ($releases as $r): ?>
      <tr>
        <td><a href="/manage/projects/<?= e($r['slug']) ?>/releases/<?= e(rawurlencode($r['version'])) ?>"><?= e($r['name']) ?> <?= e($r['version']) ?></a></td>
        <td><?= Admin::state($r) ?></td>
        <td class="num"><?= number_format((int) $r['downloads']) ?></td>
        <td><?= human_date($r['published_at']) ?></td>
      </tr>
<?php endforeach ?>
      </tbody>
    </table></div>
  </div>
<?php endif ?>
</div>
<div class="stack">
<?php if ($platforms): ?>
  <div class="card pad"><h2>Downloads by platform</h2>
<?php foreach ($platforms as $row): $name = Platform::OS[$row['label']]; ?>
    <div class="bar"><span><?= e($name) ?></span><progress max="<?= $most ?>" value="<?= $row['n'] ?>" aria-label="<?= e($name) ?>"></progress><span class="num"><?= number_format((int) $row['n']) ?></span></div>
<?php endforeach ?>
  </div>
<?php endif ?>
<?php if ($hasRelease) require __DIR__ . '/page-preview.php' ?>
  <div class="card pad"><h2>Activity</h2><?php $entries = array_slice($activity, 0, $platforms ? 6 : 8); require __DIR__ . '/activity.php' ?></div>
</div>
</div>
<?php require __DIR__ . '/add-project.php' ?>
