/*
 * SunUP download widget.
 *
 *   <script src="https://downloads.example.com/widget.js" data-project="my-app" async></script>
 *
 * data-project    required, the project address
 * data-channel    stable, beta or nightly; defaults to stable, or beta until something stable is out
 * data-changelog  how many releases of notes to show (default 0)
 * data-label      button text; {os} and {version} are filled in
 * data-accent     button color; defaults to the project's own
 * data-target     CSS selector to render into; defaults to where the script tag is
 *
 * Styling hooks: ::part(button), ::part(meta), ::part(others), ::part(changelog)
 */
(() => {
  'use strict';
  const script = document.currentScript;
  const opt = script.dataset;
  const origin = new URL(script.src).origin;
  const OS = { windows: 'Windows', macos: 'macOS', linux: 'Linux', android: 'Android', any: 'any platform' };
  const PREFERRED = { windows: ['exe', 'msi', 'zip'], macos: ['dmg', 'pkg', 'zip'], linux: ['appimage', 'deb', 'rpm', 'gz', 'zip'], android: ['apk'] };

  const ua = navigator.userAgent;
  const os = /iPhone|iPad/.test(ua) ? '' : /Android/.test(ua) ? 'android' : /Windows/.test(ua) ? 'windows' : /Mac OS X/.test(ua) ? 'macos' : /Linux/.test(ua) ? 'linux' : '';

  async function cpu() {
    try {
      const hints = await navigator.userAgentData.getHighEntropyValues(['architecture', 'bitness']);
      if (hints.architecture === 'arm') return 'arm64';
      if (hints.architecture === 'x86') return hints.bitness === '64' ? 'x64' : 'x86';
    } catch { /* Firefox and Safari don't offer this */ }
    // Macs always claim to be Intel, so leave those undecided.
    if (os !== 'macos' && /x86_64|Win64|WOW64/.test(ua)) return 'x64';
    return /aarch64|arm64/i.test(ua) ? 'arm64' : '';
  }

  const rank = (a) => {
    const i = (PREFERRED[a.os] || []).indexOf(a.filename.split('.').pop().toLowerCase());
    return i < 0 ? 50 : i;
  };
  const size = (n) => (n >= 1048576 ? `${(n / 1048576).toFixed(n < 10485760 ? 1 : 0)} MB` : `${Math.ceil(n / 1024)} KB`);
  const onColor = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.32 ? '#111' : '#fff';
  };
  const el = (tag, props = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), props);
    if (props.part) node.setAttribute('part', props.part);
    node.append(...children);
    return node;
  };

  async function main() {
    const notes = Math.max(0, parseInt(opt.changelog || '0', 10) || 0);
    const url = `${origin}/api/v1/projects/${encodeURIComponent(opt.project)}?limit=${Math.max(1, notes)}${opt.channel ? `&channel=${encodeURIComponent(opt.channel)}` : ''}`;
    const [res, arch] = await Promise.all([fetch(url), cpu()]);
    if (!res.ok) throw new Error(`SunUP: ${res.status} for project "${opt.project}"`);
    const { project, releases } = await res.json();
    const release = releases[0];

    const host = el('div');
    const root = host.attachShadow({ mode: 'open' });
    const accent = /^#[0-9a-f]{6}$/i.test(opt.accent || '') ? opt.accent : project.accent;
    const sheet = new CSSStyleSheet(); // works under a strict style-src, unlike a <style> tag
    sheet.replaceSync(`
      :host { display: block; font: inherit; color: inherit; }
      a { color: inherit; text-underline-offset: .18em; }
      [part=button] { display: inline-block; padding: .75em 1.35em; border-radius: 6px; background: ${accent}; color: ${onColor(accent)}; font-weight: 600; text-decoration: none; }
      [part=button]:hover { filter: brightness(1.08); }
      a:focus-visible, summary:focus-visible { outline: 3px solid ${accent}; outline-offset: 2px; }
      [part=meta], [part=others] { font-size: .875em; margin: .6em 0 0; }
      [part=meta] { opacity: .75; }
      summary { cursor: pointer; }
      ul { padding-left: 1.2em; margin: .4em 0; }
      [part=changelog] { margin-top: 1.6em; }
      [part=changelog] > section { padding: .9em 0; border-top: 1px solid color-mix(in srgb, currentColor 20%, transparent); overflow-wrap: anywhere; }
      h3, h4 { font-size: 1em; margin: 0 0 .4em; }
      pre { overflow-x: auto; }
    `);
    root.adoptedStyleSheets = [sheet];

    if (!release) {
      root.append(el('p', { part: 'meta', textContent: 'No release yet.' }));
    } else {
      const fits = release.assets
        .filter((a) => (a.os === os || a.os === 'any') && (!arch || [arch, 'universal', 'any'].includes(a.arch)))
        .sort((a, b) => (a.os === 'any') - (b.os === 'any') || rank(a) - rank(b));
      const main = fits[0];
      const label = (opt.label || 'Download for {os}').replace('{os}', main ? OS[main.os === 'any' ? os || 'any' : os] : '').replace('{version}', release.version);
      root.append(el('a', { part: 'button', href: main ? main.url : project.page, textContent: main ? label : `Download ${project.name}` }));
      root.append(el('p', { part: 'meta', textContent: `Version ${release.version}${main ? `, ${size(main.size)}` : ''}` }));
      const others = release.assets.filter((a) => a !== main);
      if (main && others.length) {
        root.append(el('details', { part: 'others' }, el('summary', { textContent: 'Other platforms' }),
          el('ul', {}, ...others.map((a) => el('li', {}, el('a', { href: a.url, textContent: a.filename }), ` ${size(a.size)}`)))));
      }
      if (notes) {
        root.append(el('div', { part: 'changelog' }, ...releases.slice(0, notes).map((r) => {
          const body = el('div');
          body.innerHTML = r.notes_html; // escaped and built by the server
          const date = new Date(r.published_at).toLocaleDateString(undefined, { dateStyle: 'medium' });
          return el('section', {}, el('h3', { textContent: `${r.version}, ${date}` }), body);
        })));
      }
    }

    const target = opt.target && document.querySelector(opt.target);
    if (target) target.replaceChildren(host);
    else script.after(host);
  }

  main().catch((error) => console.error(error));
})();
