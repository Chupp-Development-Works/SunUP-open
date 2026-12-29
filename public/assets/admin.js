'use strict';

const csrf = document.querySelector('main').dataset.csrf;

// Messages in the corner. Good news leaves by itself, and problems stay until they're closed.
const toasts = document.querySelector('.toasts');
function settle(item) {
  item.querySelector('.toast-close').addEventListener('click', () => item.remove());
  if (!item.classList.contains('ok')) return;
  let timer;
  const start = () => { timer = setTimeout(() => item.remove(), 5000); };
  const stop = () => clearTimeout(timer);
  item.addEventListener('pointerenter', stop);
  item.addEventListener('pointerleave', start);
  start();
}
function toast(message, kind = 'ok') {
  const item = document.createElement('div');
  const text = document.createElement('p');
  const close = document.createElement('button');
  item.className = `toast ${kind}`;
  if (kind === 'error') item.setAttribute('role', 'alert');
  text.textContent = message;
  Object.assign(close, { type: 'button', className: 'toast-close' });
  close.setAttribute('aria-label', 'Close');
  item.append(text, close);
  toasts.append(item);
  settle(item);
  return item;
}
toasts.querySelectorAll('.toast').forEach(settle);

async function api(method, url, body) {
  const raw = body instanceof Blob;
  const res = await fetch(url, {
    method,
    headers: { 'X-CSRF': csrf, 'Content-Type': raw ? 'application/octet-stream' : 'application/json' },
    body: raw ? body : JSON.stringify(body),
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw Object.assign(new Error(data.error || `The server answered ${res.status}.`), { status: res.status });
  return data;
}

async function upload(file, onProgress, onBegin = () => {}, isCancelled = () => false) {
  const began = await api('POST', '/api/v1/uploads', { filename: file.name, size: file.size });
  onBegin(began);
  const url = `/api/v1/uploads/${began.id}`;
  let offset = 0;
  let tries = 0;
  while (offset < file.size) {
    if (isCancelled()) throw new Error('Cancelled.');
    try {
      // After a hiccup, ask how much arrived and go on from there.
      if (tries) ({ received: offset } = await api('GET', url));
      if (offset < file.size) ({ received: offset } = await api('PUT', `${url}?offset=${offset}`, file.slice(offset, offset + began.chunk_size)));
      tries = 0;
      onProgress(Math.round((offset / file.size) * 100));
    } catch (error) {
      const canWait = !error.status || error.status >= 500 || error.status === 409;
      if (!canWait || ++tries > 6) throw error.status ? error : new Error('The connection dropped.');
      await new Promise((resolve) => { setTimeout(resolve, 1000 * tries); });
    }
  }
  return began.id;
}

for (const form of document.querySelectorAll('form[data-upload]')) {
  let failed;
  const picker = form.querySelector('input[type=file]');
  form.addEventListener('submit', (event) => event.preventDefault());
  picker.addEventListener('change', async () => {
    if (!picker.files.length) return;
    picker.disabled = true;
    failed?.remove();
    const busy = toast('Uploading', 'busy');
    const bar = document.createElement('progress');
    bar.max = 100;
    bar.setAttribute('aria-label', 'Upload');
    busy.append(bar);
    busy.querySelector('.toast-close').remove();
    try {
      for (const file of picker.files) {
        busy.querySelector('p').textContent = `Uploading ${file.name}`;
        bar.value = 0;
        const id = await upload(file, (pct) => { bar.value = pct; });
        busy.querySelector('p').textContent = `Checking ${file.name}`;
        const body = { upload_id: id };
        if (form.dataset.upload === 'bucket') {
          const folder = form.elements.folder.value.replace(/^\/+|\/+$/g, '');
          body.path = (folder ? `${folder}/` : '') + file.name;
        }
        await api('POST', form.dataset.url, body);
      }
      location.reload();
    } catch (error) {
      busy.remove();
      failed = toast(`Upload failed. ${error.message}`, 'error');
      picker.disabled = false;
      picker.value = '';
    }
  });
}

// Forms that save as soon as something is picked.
for (const form of document.querySelectorAll('form[data-saves]')) form.addEventListener('change', () => form.requestSubmit());

// A new project's address follows its name, until you type your own.
const addProject = document.querySelector('#add-project form');
if (addProject) {
  const { name, slug } = addProject.elements;
  let own = false;
  const show = () => { addProject.querySelector('[data-slug]').textContent = slug.value || 'my-app'; };
  name.addEventListener('input', () => {
    if (!own) slug.value = name.value.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 64);
    show();
  });
  slug.addEventListener('input', () => { own = slug.value !== ''; show(); });
}

// The areas you can drop files on.
for (const area of document.querySelectorAll('.drop')) {
  const over = (on) => () => area.classList.toggle('over', on);
  area.addEventListener('dragover', over(true));
  for (const name of ['dragleave', 'drop']) area.addEventListener(name, over(false));
}
const readable = (bytes) => (bytes >= 1e9 ? `${(bytes / 1e9).toFixed(1)} GB` : bytes >= 1e6 ? `${Math.round(bytes / 1e6)} MB` : `${Math.max(1, Math.round(bytes / 1e3))} KB`);
for (const area of document.querySelectorAll('main .files-drop')) {
  const picked = area.querySelector('.picked');
  const empty = picked.textContent;
  area.querySelector('input').addEventListener('change', ({ target: { files } }) => {
    const size = readable([...files].reduce((sum, file) => sum + file.size, 0));
    picked.textContent = files.length ? `${files.length === 1 ? files[0].name : `${files.length} files`}, ${size}` : empty;
  });
}

for (const button of document.querySelectorAll('[data-open]')) {
  button.addEventListener('click', () => {
    closeMenus();
    document.getElementById(button.dataset.open).showModal();
  });
}
for (const button of document.querySelectorAll('[data-close]')) {
  button.addEventListener('click', () => button.closest('dialog').close());
}
for (const form of document.querySelectorAll('form[data-confirm]')) {
  form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
}

// A picture that won't open shows its kind, like the other files.
for (const img of document.querySelectorAll('.thumb img')) {
  const name = () => img.replaceWith(img.closest('[data-path]').dataset.path.split('.').pop().slice(0, 4).toUpperCase());
  if (img.complete && !img.naturalWidth && img.currentSrc) name();
  else img.addEventListener('error', name);
}

// The list of files: picking several, and looking at one.
const files = document.getElementById('files');
if (files) {
  const all = document.getElementById('pick-all');
  const boxes = [...files.querySelectorAll('[name="paths[]"]')];
  const picked = () => boxes.filter((box) => box.checked).length;
  const count = () => {
    document.getElementById('picked-count').textContent = `${picked()} picked`;
    all.checked = boxes.length > 0 && picked() === boxes.length;
    all.indeterminate = picked() > 0 && !all.checked;
  };
  all.addEventListener('change', () => { for (const box of boxes) box.checked = all.checked; count(); });
  for (const box of boxes) box.addEventListener('change', count);
  // Firefox keeps the ticks when the page is loaded again.
  count();
  files.addEventListener('submit', (event) => {
    const what = picked() === 1 ? 'this file' : `these ${picked()} files`;
    if (event.submitter?.value === 'delete' && !confirm(`Delete ${what}? Websites that use ${picked() === 1 ? 'it' : 'them'} will stop showing ${picked() === 1 ? 'it' : 'them'}.`)) event.preventDefault();
  });
}
const preview = document.getElementById('preview');
if (preview) {
  const stage = preview.querySelector('.preview-stage');
  const tags = { image: 'img', video: 'video', audio: 'audio' };
  for (const link of document.querySelectorAll('[data-preview]')) {
    link.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey) return; // They want a new tab.
      event.preventDefault();
      const { path, about } = link.dataset;
      const tag = tags[link.dataset.preview];
      const view = document.createElement(tag || 'p');
      const failed = () => stage.replaceChildren(Object.assign(document.createElement('p'), { className: 'soft', textContent: 'Your browser can\u2019t show this file.' }));
      if (tag) {
        view.addEventListener('error', failed);
        if (tag === 'img') view.alt = '';
        else view.controls = true;
        view.src = link.href;
      } else {
        view.className = 'soft';
        view.textContent = 'There\u2019s no preview for this kind of file.';
      }
      stage.replaceChildren(view);
      document.getElementById('preview-title').textContent = path.split('/').pop();
      document.getElementById('preview-about').textContent = about;
      document.getElementById('preview-open').href = link.href;
      const form = preview.querySelector('form');
      form.elements.path.value = path;
      form.elements.to.value = path;
      preview.querySelector('details').open = false;
      preview.showModal();
    });
  }
  // Stops a video from playing on, and from loading.
  preview.addEventListener('close', () => {
    const media = stage.querySelector('video, audio');
    if (media) { media.pause(); media.removeAttribute('src'); media.load(); }
    stage.replaceChildren();
  });
}

// Copying links to files. A private file asks what the link is for first.
async function copy(text) {
  try {
    await navigator.clipboard.writeText(text);
    toast('Link copied.');
    return true;
  } catch {
    return false; // Browsers only allow this over https, and some only right after a click.
  }
}
for (const button of document.querySelectorAll('[data-copy]')) {
  button.addEventListener('click', async () => {
    if (!await copy(button.dataset.copy)) prompt('Copy this link', button.dataset.copy);
  });
}
const linkWindow = document.getElementById('make-link');
if (linkWindow) {
  const form = linkWindow.querySelector('form');
  const { path, label, new_label: newLabel, made } = form.elements;
  const row = (input) => input.closest('label');
  const pickLabel = () => {
    const isNew = label.value === '';
    row(newLabel).hidden = !isNew;
    newLabel.required = isNew;
  };
  label.addEventListener('change', () => { pickLabel(); if (label.value === '') newLabel.focus(); });
  for (const button of document.querySelectorAll('[data-link]')) {
    button.addEventListener('click', () => {
      path.value = button.dataset.link;
      document.getElementById('link-file').textContent = button.dataset.link;
      row(made).hidden = true;
      linkWindow.showModal();
      label.focus();
    });
  }
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error);
      if (![...label.options].some((option) => option.value === data.label)) label.add(new Option(data.label), label.options.length - 1);
      label.value = data.label;
      newLabel.value = '';
      pickLabel();
      if (await copy(data.url)) return linkWindow.close();
      // Couldn't copy by itself, so show it ready to copy by hand.
      row(made).hidden = false;
      made.value = data.url;
      made.select();
    } catch (error) {
      linkWindow.close();
      toast(error.message || 'The link could not be made.', 'error');
    }
  });
}

// The account menu closes when you click elsewhere, press Escape or pick something in it.
const menus = document.querySelectorAll('details.me');
const closeMenus = (except) => menus.forEach((menu) => menu !== except && menu.removeAttribute('open'));
document.addEventListener('click', (event) => closeMenus(event.target.closest('details.me')));
document.addEventListener('keydown', (event) => event.key === 'Escape' && closeMenus());

// Picking a color turns on the checkbox that goes with it.
for (const input of document.querySelectorAll('[data-turns-on]')) {
  input.addEventListener('input', () => { input.form.elements[input.dataset.turnsOn].checked = true; });
}

// Shrinks a page that thinks it's this wide until it fits its box.
function fitFrame(box, width) {
  const frame = box.querySelector('iframe');
  const { width: room, height } = box.getBoundingClientRect();
  if (!room) return;
  const scale = Math.min(1, room / width);
  Object.assign(frame.style, { width: `${width}px`, height: `${height / scale}px`, transform: `scale(${scale})`, left: `${Math.max(0, (room - width * scale) / 2)}px` });
}

// Charts: point at a day to see its number.
for (const chart of document.querySelectorAll('.chart')) {
  const tip = document.createElement('div');
  const number = document.createElement('strong');
  const day = document.createElement('span');
  tip.className = 'tip';
  tip.hidden = true;
  tip.append(number, ' ', day);
  chart.append(tip);
  chart.addEventListener('pointerover', (event) => {
    const hit = event.target.closest('.hit');
    tip.hidden = !hit;
    if (!hit) return;
    number.textContent = hit.dataset.n;
    day.textContent = hit.dataset.label;
    const [box, bar] = [chart.getBoundingClientRect(), hit.getBoundingClientRect()];
    const half = tip.offsetWidth / 2;
    tip.style.left = `${Math.max(half, Math.min(box.width - half, bar.left + bar.width / 2 - box.left))}px`;
  });
  chart.addEventListener('pointerleave', () => { tip.hidden = true; });
}

// The server looks for a new version every ten minutes. Ask it as often, so the button shows up here too.
setInterval(async () => {
  try {
    const { version } = await (await fetch('/manage/update/newer')).json();
    const button = document.querySelector('.update');
    button.hidden = !version;
    button.querySelector('span').textContent = version || '';
  } catch { /* Offline or signed out. The next page load sorts it out. */ }
}, 600_000);

// Times are written in UTC. Show them in this computer's time zone.
for (const time of document.querySelectorAll('time[datetime]')) {
  time.textContent = new Date(time.dateTime).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
}
