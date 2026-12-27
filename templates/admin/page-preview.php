<div class="card">
  <header><h2><?= $hasRelease ? 'Your download page' : 'How a project will look' ?></h2><a href="/manage/look">Change the look</a></header>
  <div class="stage snapshot" data-fit="1280"><iframe src="/manage/look/preview?saved=1&amp;page=<?= $hasRelease ? '' : '_example' ?>" title="<?= $hasRelease ? 'Your download page' : 'An example project page' ?>" sandbox="allow-same-origin" tabindex="-1" loading="lazy"></iframe></div>
</div>
