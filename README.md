<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/assets/logo-dark.svg">
    <img alt="SunUP" src="public/assets/logo.svg" width="360">
  </picture>
</h1>

A self-hosted home for your software downloads. Publish a release once and get a download page, an update API, feeds for common app updaters, and a download button for any website. It also hosts plain files at permanent addresses.

One container, PHP and SQLite, no build step and no packages to install.

## Install

You need a Linux server you can sign in to as root. Run:

```sh
sh -c "$(curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install.sh)"
```

It asks for your web address, installs Docker if it is missing, starts SunUP, and shows you the admin password. If `curl` is missing, run `apt update && apt install -y curl` first.

Then sign in at `/admin`, add a project, and publish.

**Update:** run the same command again. Your settings and files are kept.

**Back up:** everything is in `/opt/sunup/data`, and your settings are in `/opt/sunup/.env`. Stop SunUP with `docker compose stop`, copy both, and start it with `docker compose start`.

### On Proxmox

Give SunUP its own unprivileged Debian container with 1 GB of memory or more. Docker needs two features, which you turn on from the Proxmox host:

```sh
pct set <ID> --features nesting=1,keyctl=1
pct reboot <ID>
```

Then run the install command inside the container.

### With a Cloudflare tunnel

Add a public hostname for each address you gave the installer, both going to `http://<container IP>:8080`. You don't need nginx in between.

### By hand

```sh
git clone https://github.com/Chupp-Development-Works/SunUP-open.git /opt/sunup
cd /opt/sunup
cp .env.example .env    # set APP_URL and ADMIN_PASSWORD
docker compose up -d --build
```

## Publish

From the admin area, or with the CLI. It is one PHP file (8.1+, with curl and sodium), so you can copy it into any repository.

```sh
export SUNUP_URL=https://downloads.example.com
export SUNUP_TOKEN=dl_...          # admin area, API tokens

php cli/sunup.php publish kiosk 1.4.0 dist/* --notes-file=NOTES.md
php cli/sunup.php publish kiosk 1.5.0 dist/* --rollout=10
php cli/sunup.php rollout kiosk 1.5.0 100
php cli/sunup.php pull kiosk 1.5.0 "Crashes on startup"
php cli/sunup.php upload images logo.svg --folder=brand
```

The platform is read from the file name. Set it yourself with `app.bin=linux/arm64`. If a publish fails halfway, run it again.

Published files can't be replaced. Release a new version instead.

## Check for updates

```
GET /api/v1/projects/kiosk/latest?current=1.3.0&os=linux&arch=x64&channel=stable&id=<uuid>
```

Only the project is required. `os` is `windows`, `macos`, `linux` or `android`; `arch` is `x64`, `arm64`, `x86` or `armv7`; `channel` is `stable`, `beta` or `nightly`. Beta clients also get stable releases.

| `action` | Meaning |
|---|---|
| `none` | Nothing to do |
| `update` | `latest` is newer |
| `rollback` | The running version was pulled, and `latest` is older |

`latest.asset` is the file for that platform. `current.pulled` and `current.message` say whether the running version was pulled, and why.

`id` is optional. Generate a random UUID on first run and keep it. It counts the install in the admin area and lets it join staged rollouts. Only a hash is stored, and it is deleted after 90 days without a check. Tell your users if you send it. Anyone can make up ids, so treat the counts as an estimate.

## App updaters

| Updater | Address | Needs |
|---|---|---|
| electron-updater | `/feeds/<project>/electron/` with the `generic` provider | A `.zip` on macOS |
| Tauri 2 | `/feeds/<project>/tauri/{{target}}/{{arch}}/{{current_version}}` | `<file>.sig` next to the file when you publish |
| Sparkle | `/feeds/<project>/appcast.xml` | `--sparkle` when you publish, and a `CFBundleVersion` equal to the release version |

Releases still rolling out are left out of the Sparkle feed. Tauri clients join a rollout by adding `?id=<uuid>`. electron-updater runs its own rollout from the percentage in the feed.

## Download button

```html
<script src="https://downloads.example.com/widget.js" data-project="kiosk" data-changelog="3" async></script>
```

Options are listed at the top of `public/widget.js`. Style it with `::part(button)`, `::part(meta)`, `::part(others)` and `::part(changelog)`. On a site with a Content-Security-Policy, allow this address in `script-src` and `connect-src`.

For docs and scripts, `/dl/kiosk/latest/linux-x64` always redirects to the newest file.

## Signing

If your app installs updates by itself, sign them. Otherwise, anyone who gets into this server can send code to all of your users. A checksum doesn't help, because it comes from the same server.

```sh
php cli/sunup.php keygen                 # writes sunup.key, prints the public key
export SUNUP_KEY=sunup.key
```

Put the public key in the project settings and in your app. The server then refuses unsigned uploads. Never copy the secret key to the server.

Your app checks the Ed25519 signature over this text, with a newline after every line, and then compares the SHA-256 of the file it downloaded:

```
sunup-v1
<project>
<version>
<os>
<arch>
<filename>
<size>
<sha256>
```

Always use the key built into the app, not one fetched from the server. Refuse older versions unless you choose to trust `rollback`, since whoever controls the server also controls that answer.

## GitHub mirror

Set `owner/repository` in the project settings. New GitHub releases are copied over every 15 minutes, and pre-releases go to Beta. Mirrored files are unsigned. Sign them from your own copy with `php cli/sunup.php sign kiosk 1.4.0 dist/*`.

## Behind a proxy

- Set `APP_URL` to the public `https://` address, so sign-in cookies are marked secure.
- Set `FILES_URL` to a second address for the same container, so hosted files never share an address with the admin area.
- Set `TRUSTED_IP_HEADER`, so sign-in limits apply per visitor and not to the proxy.
- Cloudflare's terms restrict serving large files through its proxy when they are stored elsewhere. For big downloads without a tunnel, use a DNS-only record for `FILES_URL`. A tunnel always goes through the proxy.

## Limits

- One admin account.
- Files are stored on local disk only.
- Downloads served from a CDN cache are not counted.

## Tests

```sh
php tests/run.php
```

## License

Copyright (C) 2026 Chupp Development Works.

SunUP is open source under the [GNU Affero General Public License, version 3](LICENSE).
If you change it and other people use your version, even only over the internet, you have to
offer them the source code of that version under the same license.

This is a summary. The license itself is what counts.
