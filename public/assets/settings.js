'use strict';

// Shows what a visitor picks right away, and saves it for their next visit.
const settings = document.getElementById('settings');
settings.addEventListener('change', async ({ target }) => {
  if (target.name === 'mode') document.documentElement.dataset.mode = target.value;
  if (target.name === 'theme') {
    const { theme } = target.dataset;
    const old = document.getElementById('theme');
    const next = old.cloneNode();
    next.href = old.getAttribute('href').replace(/theme-[a-z]+\.css/, `theme-${theme}.css`);
    // The old one stays until the new one is here, so the page never shows without a theme.
    next.addEventListener('load', () => {
      old.remove();
      document.body.className = document.body.className.replace(/theme-[a-z]+/, `theme-${theme}`);
    });
    old.after(next);
  }
  // Following the redirect would load the whole page again for nothing.
  await fetch(settings.action, { method: 'POST', body: new FormData(settings), redirect: 'manual' }).catch(() => {});
});
