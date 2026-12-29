// Publishing a release: drop files anywhere, check what it filled in, publish.
// api(), upload(), copy(), readable() and closeMenus() come from admin.js.

const box = document.getElementById('composer');
const form = box.querySelector('form');
const { project, name, version, notes, channel, rollout } = form.elements;
const projects = JSON.parse(box.dataset.projects);
const list = form.querySelector('.up-files');
const picker = form.querySelector('input[type=file]');
const publishButton = document.getElementById('composer-publish');
const draftButton = document.getElementById('composer-draft');
const problem = document.getElementById('composer-problem');
const bumps = form.querySelector('.bumps');

const OS = { windows: 'Windows', macos: 'macOS', linux: 'Linux', android: 'Android', any: 'Any platform' };
const ARCH = { any: 'Any processor', x64: '64-bit', arm64: 'ARM64', x86: '32-bit', armv7: 'ARMv7', universal: 'Universal' };

let items = [];
let queue = Promise.resolve();
let typedVersion = false;
let pickedProject = box.dataset.project !== '';
let busy = false;
let made = ''; // The draft this window already made, when publishing has to be tried again.

const chosen = () => projects.find((p) => p.slug === project.value);
const complain = (message) => { problem.textContent = message; problem.hidden = !message; };
const options = (names) => Object.entries(names).map(([value, text]) => new Option(text, value));

function versionIn(filename) {
  return filename.match(/(?<!\d)(?<!\d\.)(\d+\.\d+(?:\.\d+){0,2}(?:-(?:alpha|beta|rc|pre|dev|nightly)[.-]?\d*)?)(?![\d]|\.\d)/i)?.[1] ?? '';
}

/** Fills in the project and version, until you type your own. */
function refresh() {
  if (!pickedProject && items.length && projects.length) {
    const plain = (text) => text.toLowerCase().replace(/[^a-z0-9]/g, '');
    const file = plain(items[0].file.name);
    const match = projects.filter((p) => file.includes(plain(p.slug)) || file.includes(plain(p.name))).sort((a, b) => b.name.length - a.name.length)[0];
    if (match) project.value = match.slug;
  }
  const p = chosen();
  name.closest('label').hidden = Boolean(p);
  if (!p && !name.value && items.length) name.value = items[0].file.name.split(/[-_ ]?v?\d|[-_. ](?=setup|win|mac|linux|x64|x86|arm|exe|dmg|apk|zip)|\.[a-z0-9]+$/i)[0];

  const newest = p?.releases.find(([v, status]) => status !== 'draft' && /^\d+(\.\d+)*$/.test(v))?.[0];
  const [major, minor = 0, patch = 0] = (newest ?? '').split('.').map(Number);
  const next = newest ? [['Small fix', `${major}.${minor}.${patch + 1}`], ['New features', `${major}.${minor + 1}.0`], ['Big change', `${major + 1}.0.0`]] : [];
  const found = items.map(({ file }) => versionIn(file.name)).find(Boolean);
  if (!typedVersion) {
    version.value = found || next[0]?.[1] || '1.0.0';
    channel.value = /nightly|dev/i.test(version.value) ? 'nightly' : version.value.includes('-') ? 'beta' : 'stable';
  }
  bumps.hidden = !next.length;
  bumps.replaceChildren(...(newest ? [Object.assign(document.createElement('span'), { className: 'soft', textContent: `Newest is ${newest}.` })] : []), ...next.map(([label, value]) => {
    const button = Object.assign(document.createElement('button'), { type: 'button', textContent: `${label}, ${value}` });
    button.setAttribute('aria-pressed', version.value === value);
    button.addEventListener('click', () => { version.value = value; typedVersion = true; refresh(); });
    return button;
  }));
  describe();
}

function describe() {
  const who = { stable: 'everyone', beta: 'people who chose beta', nightly: 'people who chose nightly' }[channel.value];
  document.getElementById('who-gets').textContent = Number(rollout.value) < 100 ? `${rollout.value}% of ${who}` : who;
  if (busy) return;
  publishButton.textContent = version.value ? `Publish ${version.value}` : 'Publish';
  const p = chosen();
  const status = p?.releases.find(([v]) => v === version.value.trim().replace(/^v/, ''))?.[1];
  publishButton.disabled = draftButton.disabled = Boolean(p?.signed);
  if (p?.signed) complain(`${p.name} only takes signed files, so publish it from a terminal. The API tokens tab shows how.`);
  else if (status && version.value !== made) complain(status === 'draft' ? `${version.value} is already a draft. Open it in ${p.name}, or pick another version.` : `${version.value} is already out. Pick another version.`);
  else complain('');
}

function addFiles(files) {
  for (const file of files) {
    items.find((item) => item.file.name === file.name)?.remove();
    const row = document.createElement('li');
    const title = Object.assign(document.createElement('strong'), { textContent: file.name });
    const os = Object.assign(document.createElement('select'), { disabled: true });
    const arch = Object.assign(document.createElement('select'), { disabled: true });
    const state = Object.assign(document.createElement('span'), { className: 'soft num', textContent: readable(file.size) });
    const drop = Object.assign(document.createElement('button'), { type: 'button', className: 'toast-close' });
    const bar = Object.assign(document.createElement('progress'), { max: 100, value: 0 });
    os.append(...options(OS));
    arch.append(...options(ARCH));
    os.value = 'any'; // Until its upload starts and the server says.
    os.setAttribute('aria-label', `Platform of ${file.name}`);
    arch.setAttribute('aria-label', `Processor of ${file.name}`);
    drop.setAttribute('aria-label', `Remove ${file.name}`);
    bar.setAttribute('aria-label', `Uploading ${file.name}`);
    row.append(title, os, arch, state, drop, bar);
    list.append(row);
    const item = { file, os, arch, percent: 0, attached: false };
    item.remove = () => {
      item.gone = true;
      row.remove();
      items = items.filter((other) => other !== item);
      form.classList.toggle('has-files', items.length > 0);
      refresh();
    };
    drop.addEventListener('click', item.remove);
    item.start = () => {
      row.classList.remove('failed');
      state.textContent = readable(file.size);
      item.error = null;
      // One after the other, so a slow connection finishes something.
      item.ready = queue = queue.then(async () => {
        if (item.gone) return;
        try {
          item.id = await upload(file, (percent) => {
            item.percent = bar.value = percent;
            showWait();
          }, (began) => {
            [os.value, arch.value] = [began.os, began.arch];
            os.disabled = arch.disabled = false;
          }, () => item.gone);
          row.classList.add('up');
        } catch (error) {
          if (item.gone) return;
          item.error = error;
          const again = Object.assign(document.createElement('button'), { type: 'button', textContent: 'Try again' });
          again.addEventListener('click', item.start);
          state.replaceChildren(again);
          row.classList.add('failed');
          complain(`${file.name} didn't upload. ${error.message}`);
        }
      });
    };
    items.push(item);
    item.start();
  }
  form.classList.toggle('has-files', items.length > 0);
  refresh();
}

function showWait() {
  if (!busy) return;
  const total = items.reduce((sum, { file }) => sum + file.size, 0);
  const sent = items.reduce((sum, { file, percent }) => sum + (file.size * percent) / 100, 0);
  publishButton.textContent = sent < total ? `Uploading, ${Math.floor((sent / total) * 100)}%` : 'Finishing';
}

async function send(publish) {
  if (busy) return;
  if (!items.length) return complain('Add at least one file first.');
  if (!version.value.trim()) return complain('Enter a version, such as 1.0.0.');
  if (!project.value && !name.value.trim()) return complain('Name the new project.');
  busy = publishButton.disabled = draftButton.disabled = true;
  complain('');
  showWait();
  try {
    await Promise.all(items.map((item) => item.ready));
    const failed = items.find((item) => item.error);
    if (failed) throw new Error(`${failed.file.name} didn't upload. ${failed.error.message}`);
    publishButton.textContent = 'Finishing';
    if (!project.value) {
      const p = await api('POST', '/api/v1/projects', { name: name.value });
      projects.push({ ...p, signed: false, releases: [] });
      project.add(new Option(p.name, p.slug), 0);
      project.value = p.slug;
      name.closest('label').hidden = true;
    }
    const p = chosen();
    const base = `/api/v1/projects/${p.slug}/releases`;
    const release = await api('POST', base, { version: version.value.trim(), channel: channel.value, notes: notes.value });
    // A new version number after a failed try needs its files again.
    if (made && made !== release.version) for (const item of items) item.attached = false;
    made = version.value = release.version;
    const url = `${base}/${encodeURIComponent(release.version)}`;
    for (const item of items) {
      if (item.attached) continue;
      await api('POST', `${url}/assets`, { upload_id: item.id, os: item.os.value, arch: item.arch.value });
      item.attached = true;
    }
    await api('PATCH', url, { rollout: Number(rollout.value), ...(publish ? { status: 'live' } : {}) });
    items = [];
    const page = `/manage/projects/${p.slug}`;
    if (!publish) return location.assign(`${page}/releases/${encodeURIComponent(release.version)}`);
    form.hidden = true;
    const done = document.getElementById('composer-done');
    const title = done.querySelector('h2');
    title.textContent = `${p.name} ${release.version} is out`;
    if (Number(rollout.value) < 100) done.querySelector('p').textContent = `It goes to ${rollout.value}% of installs. Raise that on the release when you're ready.`;
    document.getElementById('done-open').href = `/${p.slug}`;
    document.getElementById('done-ok').href = page;
    document.getElementById('done-copy').addEventListener('click', () => copy(`${location.origin}/${p.slug}`));
    done.hidden = false;
    title.focus();
  } catch (error) {
    busy = false;
    describe();
    complain(error.message);
    return;
  }
  busy = false;
}

function open(files = []) {
  closeMenus();
  if (!box.open) box.showModal();
  addFiles(files);
}
function close() {
  if (!form.hidden && items.length && !confirm('Throw away this release? Its files are removed.')) return;
  if (form.hidden) return location.assign(document.getElementById('done-ok').href);
  for (const item of [...items]) item.remove();
  box.close();
}

form.addEventListener('submit', (event) => { event.preventDefault(); send(true); });
draftButton.addEventListener('click', () => send(false));
document.getElementById('composer-close').addEventListener('click', close);
box.addEventListener('cancel', (event) => { event.preventDefault(); close(); });
picker.addEventListener('change', () => { addFiles([...picker.files]); picker.value = ''; });
project.addEventListener('change', () => { pickedProject = true; if (!project.value) name.value = ''; refresh(); if (!project.value) name.focus(); });
version.addEventListener('input', () => { typedVersion = version.value !== ''; describe(); });
for (const input of [channel, rollout]) input.addEventListener('input', describe);
for (const button of document.querySelectorAll('[data-compose]')) {
  button.addEventListener('click', () => {
    if (button.dataset.compose) { project.value = button.dataset.compose; pickedProject = true; }
    open();
  });
}
addEventListener('beforeunload', (event) => { if (items.length) event.preventDefault(); });

// Files can be dropped anywhere. A page with its own place for them gets them there.
const cover = document.getElementById('drop-anywhere');
const own = document.querySelector('main form[data-upload] input[type=file]');
const elsewhere = !own && document.querySelector('main .drop');
const hasFiles = (event) => event.dataTransfer?.types.includes('Files');
if (!elsewhere) {
  if (own) cover.querySelector('strong').textContent = 'Drop to upload here';
  addEventListener('dragover', (event) => {
    if (!hasFiles(event) || event.target.closest?.('.drop')) return;
    event.preventDefault();
    cover.hidden = box.open;
  });
  addEventListener('dragleave', (event) => { if (!event.relatedTarget) cover.hidden = true; });
  addEventListener('drop', (event) => {
    cover.hidden = true;
    if (!hasFiles(event) || event.target.closest?.('.drop')) return;
    event.preventDefault();
    if (own && !box.open) {
      own.files = event.dataTransfer.files;
      own.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (!busy && !form.hidden) open([...event.dataTransfer.files]);
  });
}
refresh();
