<?php
$bare = empty($admin);
$csrfField = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> - SunUP</title>
<link rel="icon" href="/assets/favicon.png" sizes="32x32">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="stylesheet" href="/assets/manage.css?v=<?= SUNUP_VERSION ?>">
</head>
<?php if ($bare): ?>
<body class="plain">
<?= $content ?>
</body>
<?php else: ?>
<body>
<aside>
  <a class="brand" href="/admin"><img src="/assets/icon.svg" alt=""> SunUP</a>
  <nav aria-label="Manager">
<?php foreach (['overview' => ['/admin', 'Overview'], 'projects' => ['/admin/projects', 'Projects'], 'buckets' => ['/admin/buckets', 'Files'], 'tokens' => ['/admin/tokens', 'API tokens']] as $key => [$href, $label]): ?>
    <a href="<?= $href ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
  </nav>
  <div class="side-end">
<?php if ($newer): ?>
    <a class="update" href="/admin/update">Update to <?= e($newer) ?></a>
<?php endif ?>
    <a class="open" href="/" target="_blank">Open download page</a>
    <a class="version" href="/admin/update">Version <?= e(SUNUP_VERSION) ?></a>
    <details class="me bell">
      <summary><span class="face"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2a4 4 0 0 0-4 4c0 3.5-1.5 5-1.5 5h11S12 9.500 12 6a4 4 0 0 0-4-4zM6.500 13.500a1.600 1.600 0 0 0 3 0"/></svg></span><span class="who-am-i">Activity</span></summary>
      <div class="menu">
<?php if ($activity): ?>
        <ol>
<?php foreach ($activity as $a): ?>
          <li><?= e($a['what']) ?><div class="soft"><?= e($a['who']) ?>, <time datetime="<?= e($a['at']) ?>"><?= gmdate('M j, H:i', (int) strtotime($a['at'])) ?> UTC</time></div></li>
<?php endforeach ?>
        </ol>
<?php else: ?><p class="soft">Changes you make show up here.</p><?php endif ?>
      </div>
    </details>
    <details class="me">
      <summary><span class="face"><?php /* Cloudflare's logo is theirs. See the readme. */ ?><?= $cloudflare ? '<img class="cf" src="/assets/cloudflare-cloud.png" alt="">' : '<img src="/assets/icon.svg" alt="">' ?></span><span class="who-am-i"><?= $cloudflare ? e($who) : 'Account' ?></span></summary>
      <div class="menu">
<?php if ($cloudflare): ?>
        <p class="soft">Signed in with Cloudflare</p>
        <p><?= e($who) ?></p>
<?php else: ?>
        <p class="soft">Signed in with the password</p>
<?php endif ?>
        <form method="post" action="/admin/logout"><?= $csrfField ?><button>Sign out</button></form>
<?php if ($cloudflare): ?>
        <form method="post" action="/admin/sign-in" data-confirm="Go back to SunUP's own password? Cloudflare still asks first, for as long as its application covers this page."><?= $csrfField ?><button class="link" name="with" value="password">Use the password instead</button></form>
<?php elseif ($visitor): ?>
        <form method="post" action="/admin/sign-in"><?= $csrfField ?><button class="link" name="with" value="cloudflare">Only use Cloudflare to sign in</button></form>
<?php endif ?>
      </div>
    </details>
  </div>
</aside>
<main data-csrf="<?= e(Auth::csrf()) ?>">
<?php if (!empty($flash)): ?><p class="flash <?= e($flash[0]) ?>" role="<?= $flash[0] === 'error' ? 'alert' : 'status' ?>"><?= e($flash[1]) ?></p><?php endif ?>
<?= $content ?>
</main>
<script src="/assets/admin.js?v=<?= SUNUP_VERSION ?>"></script>
</body>
<?php endif ?>
</html>
