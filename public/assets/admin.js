'use strict';

const csrf = document.querySelector('main').dataset.csrf;

async function api(method, url, body) {
  const raw = body instanceof Blob;
  const res = await fetch(url, {
    method,
    headers: { 'X-CSRF': csrf, 'Content-Type': raw ? 'application/octet-stream' : 'application/json' },
    body: raw ? body : JSON.stringify(body),
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || `The server answered ${res.status}.`);
  return data;
}

async function upload(file, onProgress) {
  const { id, chunk_size: size } = await api('POST', '/api/v1/uploads', { filename: file.name, size: file.size });
  for (let offset = 0; offset < file.size;) {
    ({ received: offset } = await api('PUT', `/api/v1/uploads/${id}?offset=${offset}`, file.slice(offset, offset + size)));
    onProgress(Math.round((offset / file.size) * 100));
  }
  return id;
}

for (const form of document.querySelectorAll('form[data-upload]')) {
  const status = form.querySelector('.upload-status');
  const button = form.querySelector('button');
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    button.disabled = true;
    try {
      for (const file of form.querySelector('input[type=file]').files) {
        const id = await upload(file, (pct) => {
          status.textContent = pct < 100 ? `${file.name}: ${pct}%` : `${file.name}: checking`;
        });
        const body = { upload_id: id };
        if (form.dataset.upload === 'bucket') {
          const folder = form.elements.folder.value.replace(/^\/+|\/+$/g, '');
          body.path = (folder ? `${folder}/` : '') + file.name;
        } else {
          body.os = form.elements.os.value;
          body.arch = form.elements.arch.value;
        }
        await api('POST', form.dataset.url, body);
      }
      location.reload();
    } catch (error) {
      status.textContent = `Upload failed. ${error.message}`;
      button.disabled = false;
    }
  });
}

for (const button of document.querySelectorAll('[data-open]')) {
  button.addEventListener('click', () => document.getElementById(button.dataset.open).showModal());
}
for (const button of document.querySelectorAll('[data-close]')) {
  button.addEventListener('click', () => button.closest('dialog').close());
}
for (const form of document.querySelectorAll('form[data-confirm]')) {
  form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
}

// The two sidebar menus: opening one, clicking elsewhere or pressing Escape closes the other.
const menus = document.querySelectorAll('details.me');
const closeMenus = (except) => menus.forEach((menu) => menu !== except && menu.removeAttribute('open'));
document.addEventListener('click', (event) => closeMenus(event.target.closest('details.me')));
document.addEventListener('keydown', (event) => event.key === 'Escape' && closeMenus());

// Times are written in UTC. Show them in this computer's time zone.
for (const time of document.querySelectorAll('time[datetime]')) {
  time.textContent = new Date(time.dateTime).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
}
