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
for (const box of document.querySelectorAll('[data-fit]')) {
  new ResizeObserver(() => fitFrame(box, Number(box.dataset.fit))).observe(box);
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
