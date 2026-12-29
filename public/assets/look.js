// A module, so its names stay its own. toast() and fitFrame() come from admin.js.
const form = document.getElementById('look');
const live = document.getElementById('live');
const stage = live.querySelector('.stage');
const frame = live.querySelector('iframe');
const page = document.getElementById('live-page');
const { elements } = form;
let problem;
let width = 1280;
let mode = elements.scheme.value || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

for (const part of form.querySelectorAll('#ready, .swatches, [data-modes], [data-hex]')) part.hidden = false;

const fit = () => fitFrame(stage, width);
new ResizeObserver(fit).observe(stage);

const pageUrl = () => `/manage/look/preview?page=${encodeURIComponent(page.value)}`;
page.addEventListener('change', () => frame.contentWindow.location.replace(pageUrl()));
frame.addEventListener('load', () => {
  frame.contentDocument.documentElement.dataset.mode = mode;
  // It's a picture of the page, so its links and forms stay put.
  for (const type of ['click', 'submit']) {
    frame.contentDocument.addEventListener(type, (event) => {
      if (type === 'submit' || event.target.closest('a')) event.preventDefault();
    });
  }
});

const press = (buttons, isOn) => { for (const button of buttons) button.setAttribute('aria-pressed', isOn(button)); };

for (const button of live.querySelectorAll('[data-width]')) {
  button.addEventListener('click', () => {
    width = Number(button.dataset.width);
    press(live.querySelectorAll('[data-width]'), (other) => other === button);
    fit();
  });
}

// Light or dark: which colors you change, and which ones the preview shows.
function showMode(next) {
  mode = next;
  press(document.querySelectorAll('[data-mode]'), (button) => button.dataset.mode === mode);
  for (const set of form.querySelectorAll('[data-colors]')) set.hidden = set.dataset.colors !== mode;
  if (frame.contentDocument?.documentElement) frame.contentDocument.documentElement.dataset.mode = mode;
  checkColors();
}
for (const button of document.querySelectorAll('button[data-mode]')) button.addEventListener('click', () => showMode(button.dataset.mode));

function brightness(hex) {
  const [r, g, b] = [1, 3, 5].map((at) => parseInt(hex.slice(at, at + 2), 16) / 255).map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
function contrast(a, b) {
  const [low, high] = [brightness(a), brightness(b)].sort((x, y) => x - y);
  return (high + 0.05) / (low + 0.05);
}
function checkColors() {
  const color = (key) => elements[`${mode}_${key}`].value;
  const message = contrast(color('ink'), color('bg')) < 4.5 ? 'This text is hard to read on the page color.'
    : contrast(color('ink'), color('card')) < 4.5 ? 'This text is hard to read on the cards.'
      : contrast(color('accent'), color('top')) < 1.25 ? 'The download button blends into the top area.' : '';
  const note = document.getElementById('hard-to-read');
  note.textContent = message;
  note.hidden = !message;
}

const designOf = (button) => (button.design ??= Object.entries(JSON.parse(button.dataset.set)));
/** Brings everything that repeats a setting in line with it. */
function sync() {
  for (const slider of form.querySelectorAll('.slider')) slider.querySelector('output').value = slider.querySelector('input').value;
  for (const hex of form.querySelectorAll('[data-hex]')) if (hex !== document.activeElement) hex.value = hex.closest('.color').querySelector('[type="color"]').value;
  press(form.querySelectorAll('[data-set]'), (button) => designOf(button).every(([name, value]) => elements[name].value === String(value)));
  checkColors();
}
for (const button of form.querySelectorAll('[data-set]')) {
  button.addEventListener('click', () => {
    for (const [name, value] of designOf(button)) elements[name].value = value;
    if (elements.scheme.value && elements.scheme.value !== mode) showMode(elements.scheme.value);
    sync();
    preview('look');
  });
}

// One message at a time, gone as soon as it's fixed.
function complain(message) {
  if (problem?.isConnected && problem.querySelector('p').textContent === message) return;
  problem?.remove();
  problem = message ? toast(message, 'error') : undefined;
}

// Sends what's in the form, without saving it. Colors, fonts and shape change in place.
// Everything else draws the page again.
const IN_PLACE = /^(light_|dark_|heading$|text$|radius$|width$|size$)/;
let waiting;
let latest = 0;
let redraw = false;
function preview(changed) {
  redraw ||= !IN_PLACE.test(changed);
  clearTimeout(waiting);
  waiting = setTimeout(async () => {
    const mine = ++latest;
    try {
      const res = await fetch('/manage/look/preview', { method: 'POST', body: new FormData(form) });
      const answer = await res.json();
      if (mine !== latest) return;
      complain(answer.problem);
      if (answer.problem) return;
      const look = frame.contentDocument?.getElementById('look');
      if (redraw || !look) frame.contentWindow.location.reload();
      else look.textContent = answer.css;
      redraw = false;
    } catch {
      complain("The preview can't reach the server.");
    }
  }, 120);
}

form.addEventListener('input', ({ target }) => {
  if (target.matches('[data-hex]')) {
    const hex = `#${target.value.trim().replace(/^#/, '').toLowerCase()}`;
    if (!/^#[0-9a-f]{6}$/.test(hex)) return;
    const color = target.closest('.color').querySelector('[type="color"]');
    color.value = hex;
    sync();
    preview(color.name);
    return;
  }
  if (target.name === 'scheme' && target.value) showMode(target.value);
  sync();
  preview(target.name);
});
// A half-typed color code goes back to the real one.
form.addEventListener('focusout', ({ target }) => {
  if (target.matches('[data-hex]')) target.value = target.closest('.color').querySelector('[type="color"]').value;
});

elements.logo.addEventListener('change', (event) => {
  const [file] = event.target.files;
  if (!file) return;
  if (elements.remove_logo) elements.remove_logo.checked = false;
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
    const { css } = elements;
    css.value = `${css.value.trimEnd()}\n\n${button.dataset.insert}\n`.trimStart();
    css.focus();
    css.dispatchEvent(new Event('input', { bubbles: true }));
  });
}

// On a phone, start with the page as a phone shows it.
if (innerWidth < 700) live.querySelector('[data-width="390"]').click();
showMode(mode);
sync();
// The form may already hold changes, so it goes first and the page is drawn from it.
frame.src = pageUrl();
