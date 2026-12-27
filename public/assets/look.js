'use strict';

const form = document.getElementById('look');
const live = document.getElementById('live');
const toggle = document.getElementById('live-toggle');
const stage = live.querySelector('.stage');
const frame = live.querySelector('iframe');
const page = document.getElementById('live-page');
let problem;
const wide = matchMedia('(min-width: 1100px)');
let width = 1280;

// What this browser remembers is a convenience, so it's fine when storage is blocked.
const remember = (value) => { try { localStorage.setItem('live-view', value); } catch { /* blocked */ } };
const remembered = () => { try { return localStorage.getItem('live-view'); } catch { return null; } };

// fitFrame() is in admin.js, which every manager page loads first.
const fit = () => fitFrame(stage, width);

const pageUrl = () => `/manage/look/preview?page=${encodeURIComponent(page.value)}`;
function show(open) {
  live.hidden = !open;
  toggle.hidden = open;
  toggle.setAttribute('aria-expanded', open);
  document.querySelector('.look').classList.toggle('with-live', open);
  if (open && !frame.src) frame.src = pageUrl();
  fit();
}
toggle.addEventListener('click', () => { show(true); remember('open'); });
document.getElementById('live-close').addEventListener('click', () => { show(false); remember('closed'); toggle.focus(); });
new ResizeObserver(fit).observe(stage);
page.addEventListener('change', () => frame.contentWindow.location.replace(pageUrl()));
for (const button of live.querySelectorAll('[data-width]')) {
  button.addEventListener('click', () => {
    width = Number(button.dataset.width);
    for (const other of live.querySelectorAll('[data-width]')) other.setAttribute('aria-pressed', other === button);
    fit();
  });
}

// One message at a time, gone as soon as it's fixed.
function complain(message) {
  if (problem?.isConnected && problem.querySelector('p').textContent === message) return;
  problem?.remove();
  problem = message ? toast(message, 'error') : undefined;
}

// Sends what's in the form, without saving it, then draws the page again.
let waiting;
let latest = 0;
function preview() {
  clearTimeout(waiting);
  waiting = setTimeout(async () => {
    const mine = ++latest;
    try {
      const res = await fetch('/manage/look/preview', { method: 'POST', body: new FormData(form) });
      const answer = await res.json();
      if (mine !== latest) return;
      complain(answer.problem);
      if (!answer.problem && !live.hidden) frame.contentWindow.location.reload();
    } catch {
      complain("The live view can't reach the server.");
    }
  }, 300);
}
form.addEventListener('input', preview);

form.elements.accent.addEventListener('input', () => { form.elements.use_accent.checked = true; });

form.elements.logo.addEventListener('change', (event) => {
  const [file] = event.target.files;
  if (!file) return;
  if (form.elements.remove_logo) form.elements.remove_logo.checked = false;
  document.getElementById('logo-name').textContent = file.name;
  const reader = new FileReader();
  reader.addEventListener('load', () => {
    for (const img of form.querySelectorAll('.tiles img')) img.src = reader.result;
    form.querySelector('.tiles').hidden = false;
  });
  reader.readAsDataURL(file);
});

for (const button of form.querySelectorAll('.insert')) {
  button.addEventListener('click', () => {
    const css = form.elements.css;
    css.value = `${css.value.trimEnd()}\n\n${button.dataset.insert}\n`.trimStart();
    css.focus();
    css.dispatchEvent(new Event('input', { bubbles: true }));
  });
}

// On a phone, start with the page as a phone shows it.
if (innerWidth < 700) live.querySelector('[data-width="390"]').click();
show(wide.matches && remembered() !== 'closed');
