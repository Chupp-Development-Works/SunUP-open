<dialog id="add-project" aria-labelledby="add-project-title">
  <form method="post" action="/manage/projects/new"><?= $csrf ?>
    <h2 id="add-project-title">Add a project</h2>
    <label>Name <input name="name" required maxlength="80" placeholder="My App"></label>
    <label>Address <input name="slug" required maxlength="64" placeholder="my-app"><span class="hint">Its page will be at <?= e(app_url('/')) ?><span data-slug>my-app</span>. This can't be changed later.</span></label>
    <div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Add project</button></div>
  </form>
</dialog>
