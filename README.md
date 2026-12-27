<img src="public/assets/icon.svg" width="72" height="72" alt="SunUP icon">

# SunUP

An open source home for your software downloads. Publish a release once, and SunUP gives you a download page, a download button for any website, and update checks for your apps. It hosts plain files too, such as images and fonts.

It runs on your own server as a single Docker container, with everything it stores in one folder. There's no separate database to set up.

![A download page with a button for the visitor's platform, all files and a changelog](docs/page.png)

## Contents

- [What it does](#what-it-does)
- [Install](#install): [which way to choose](#which-way-to-choose), [first steps](#first-steps)
- [Use your own domain](#use-your-own-domain): [Cloudflare Tunnel](#cloudflare-tunnel), [another proxy](#another-proxy)
- [Manage your downloads](#manage-your-downloads): [projects](#projects), [releases](#releases), [staged rollouts](#staged-rollouts), [pull a bad release](#pull-a-bad-release)
- [Copy releases from GitHub](#copy-releases-from-github)
- [Publish from a terminal](#publish-from-a-terminal)
- [Download button for your website](#download-button-for-your-website)
- [Update checks in your app](#update-checks-in-your-app): [Electron, Tauri and Sparkle](#electron-tauri-and-sparkle)
- [Sign your files](#sign-your-files)
- [Host other files](#host-other-files)
- [Settings](#settings)
- [Update SunUP](#update-sunup)
- [Back up](#back-up)
- [Troubleshooting](#troubleshooting)
- [Work on it locally](#work-on-it-locally)
- [Limits](#limits)
- [License](#license)

## What it does

- Gives each project a download page that picks the right file for the visitor's computer
- Shows release notes, checksums and older versions
- Adds a download button to any website with one line of HTML
- Tells your apps when there's a newer version
- Works with the updaters built into Electron, Tauri and Sparkle apps
- Has stable, beta and nightly channels
- Can send a new version to a few people first, then everyone
- Can pull a bad version, and tell the people running it to move to a good one
- Shows how many people run each version, if your app opts in
- Copies releases from GitHub for you
- Hosts images, fonts, scripts and other files at addresses that don't change
- Can refuse any file that isn't signed with your key

## Install

You need a Linux server or container where you can sign in as root, with about 1 GB of memory and enough disk for your files.

### Which way to choose

| | Best for | How you update later |
| --- | --- | --- |
| [One command](#one-command) | Most people | Run the same command again |
| [On Proxmox](#on-proxmox) | A home server | Run the same command again |
| [By hand](#by-hand) | Seeing every step, or your own Docker setup | Run two commands |

### One command

1. Sign in to your server as root and run:

   ```sh
   sh -c "$(curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install.sh)"
   ```

2. Answer the questions. Press Enter to accept the answer in brackets. If Docker is missing, it offers to install it.
3. Save the password it shows at the end.
4. Open the address it gives you and sign in.

If it says `curl: not found`, run `apt update && apt install -y curl` first.

Then follow the [first steps](#first-steps).

### On Proxmox

1. Create a new unprivileged Debian container just for SunUP. Don't share one with your proxy or tunnel.
2. On the Proxmox host, turn on the two features Docker needs. Use your container's ID:

   ```sh
   pct set <ID> --features nesting=1,keyctl=1
   pct reboot <ID>
   ```

3. In the container, run `apt update && apt install -y curl`.
4. Follow [One command](#one-command), inside the container.

### By hand

You need Git and Docker with the Compose plugin.

```sh
git clone https://github.com/Chupp-Development-Works/SunUP-open.git /opt/sunup
cd /opt/sunup
cp .env.example .env
nano .env                      # set APP_URL and ADMIN_PASSWORD
docker compose up -d --build
```

Use a password of at least 12 characters. SunUP then answers on port 8080.

### First steps

Everything here is done at `/admin`, with no code.

1. **Add a project.** On the **Projects** page, enter a name and an address, such as `my-app`. Its page is then at `/my-app`.
2. **Make it yours.** Under **Settings**, add a tagline, your website and a color.
3. **Publish a release.** Enter a version, such as `1.0.0`, and select **New release**. Upload your files, write the notes, and select **Publish**.
4. **Use your own address.** [Connect a domain](#use-your-own-domain), such as `downloads.example.com`.
5. **Put a button on your website.** Copy the line under [**Put it on your site**](#download-button-for-your-website).
6. **Tell your app about updates.** [Add an update check](#update-checks-in-your-app).

Already publishing on GitHub? Skip step 3 and [copy your releases](#copy-releases-from-github) instead.

## Use your own domain

SunUP listens on port 8080 without HTTPS. Put a tunnel or a proxy in front of it before you share it.

Use two addresses if you can, such as `downloads.example.com` for the site and `files.example.com` for the files. That keeps hosted files away from the address where you sign in. Both go to the same container.

### Cloudflare Tunnel

You don't open any ports, and you don't need nginx in between.

1. In the Cloudflare dashboard, go to **Networking**, then **Tunnels**, and select your tunnel.
2. On the **Routes** tab, select **Add route**, then **Published application**.
3. Enter the subdomain and choose your domain.
4. For **Service URL**, enter `http://` and your container's IP address with port 8080, such as `http://192.168.1.50:8080`. Use `localhost` only if the tunnel runs on the same machine.
5. Do the same for your files address, with the same service URL.
6. Check that `.env` has the same addresses, and turn on Cloudflare's visitor header:

   ```ini
   APP_URL=https://downloads.example.com
   FILES_URL=https://files.example.com
   TRUSTED_IP_HEADER=CF-Connecting-IP
   ```

If you changed `.env`, run `docker compose up -d` in `/opt/sunup`.

> [!WARNING]
> **Do you have big or very popular downloads?** Cloudflare's terms limit how many large files you can send through its network when they're stored on your own server, and a tunnel always uses its network. Small apps are usually fine. For more, use [another proxy](#another-proxy) for your files address.

### Another proxy

With nginx, Caddy or Traefik, send both addresses to port 8080, and:

- Keep the original `Host` header.
- Allow request bodies of at least 17 MB. Uploads arrive in 16 MB pieces.
- Set a header with the visitor's IP address, such as `X-Real-IP`, and put its name in `TRUSTED_IP_HEADER`.

## Manage your downloads

Open `/admin` and sign in.

![A project in the manager, with its releases and active installs](docs/manage.png)

| Page | What you can do |
| --- | --- |
| Projects | Add projects, publish releases, see downloads and active installs, and change settings. |
| Files | Host images, fonts and other files that aren't releases. |
| API tokens | Let your terminal or build pipeline publish for you. |

After ten wrong passwords, an address has to wait 15 minutes. Changing the password signs everyone out.

### Projects

| Setting | What it does |
| --- | --- |
| Name | What visitors see. |
| Tagline | A short line under the name. Optional. |
| Website | Adds a link to your project's own site. Optional. |
| Accent color | The color of the download button and version number. |
| Public signing key | SunUP then refuses files that [aren't signed](#sign-your-files). Optional. |
| Mirror from GitHub | [Copies releases](#copy-releases-from-github) from a repository. Optional. |
| Show on the front page | Untick it for a project only people with the link should find. The page itself stays public. |

### Releases

1. Enter a version and choose a channel, then select **New release**.
2. Add your files. SunUP reads the platform from the file name, such as `MyApp-linux-x64.AppImage`. Choose it yourself if the name doesn't say.
3. Write the notes. You can use Markdown headings, lists, bold, links and code.
4. Select **Publish**. Until then it's a draft that nobody else can see.

| Channel | Who gets it |
| --- | --- |
| Stable | Everyone |
| Beta | People who chose beta. They get stable releases too. |
| Nightly | People who chose nightly. They get everything. |

You can't replace a file once it's published, so nobody ends up with two different copies of the same version. Publish a new version instead.

### Staged rollouts

Set **Rollout** to less than 100 before you publish, such as 10. About one in ten installs is then offered the new version, and the rest stay on the last one. If all is well, raise it to 100.

- Raising the number only adds people. Nobody who already had the update loses it.
- This needs an app that [sends an install id](#update-checks-in-your-app). Apps that don't send one wait until 100.
- The version stays off the public page until it reaches 100.

### Pull a bad release

Open the release, enter a message such as "Crashes on startup", and select **Pull version**.

- Its files can't be downloaded any more. A copy cached by a browser or Cloudflare can last another five minutes.
- Apps running it are told to move to the best version left, even if that one is older.
- The download page shows it as pulled, with your message.

Changed your mind? Select **Restore version**.

## Copy releases from GitHub

1. Open your project's **Settings**.
2. Under **Mirror from GitHub**, enter the repository, such as `your-name/your-app`, and save.
3. Select **Sync from GitHub now**, or wait. SunUP checks every 15 minutes.

- The ten newest releases are copied, with their notes and files. Drafts are skipped.
- Pre-releases go to the beta channel.
- The tag has to be a version, such as `v1.2.0` or `my-app-v1.2.0`.
- The result of the last sync is shown beside the button.

For a private repository, or if GitHub says you've made too many requests, add a `GITHUB_TOKEN` under [Settings](#settings).

## Publish from a terminal

`cli/sunup.php` is a single file that needs PHP 8.1 or newer, with curl and sodium. Copy it into your own project or build pipeline.

1. At `/admin`, open **API tokens** and create one. Limit it to a single project if you can. It's only shown once.
2. Tell the tool where your server is:

   ```sh
   export SUNUP_URL=https://downloads.example.com
   export SUNUP_TOKEN=dl_...
   ```

3. Publish:

   ```sh
   php cli/sunup.php publish my-app 1.4.0 dist/* --notes-file=NOTES.md
   ```

If it stops halfway, run it again.

| Command | What it does |
| --- | --- |
| `publish my-app 1.4.0 dist/*` | Uploads the files and publishes the release. |
| `publish my-app 1.5.0 dist/* --rollout=10` | Publishes it to about 10% of installs. |
| `rollout my-app 1.5.0 100` | Changes the rollout. |
| `pull my-app 1.5.0 "Crashes on startup"` | Pulls the release, with a message. |
| `restore my-app 1.5.0` | Puts it back. |
| `upload images logo.svg --folder=brand` | Adds a file to a bucket under **Files**. |

`publish` also takes `--channel=beta`, `--notes="..."` and `--draft`. If the file name doesn't say what platform it's for, add it: `app.bin=linux/arm64`.

## Download button for your website

Add one line to your website's HTML, where you want the button:

```html
<script src="https://downloads.example.com/widget.js" data-project="my-app" data-changelog="3" async></script>
```

| Setting | What it does |
| --- | --- |
| `data-project` | The project's address. Required. |
| `data-channel` | `stable`, `beta` or `nightly`. The default is `stable`. |
| `data-changelog` | How many releases of notes to show. The default is none. |
| `data-label` | The button's text. `{os}` and `{version}` are filled in for you. |
| `data-accent` | The button's color, such as `#1f5fbf`. The default is the project's color. |
| `data-target` | Where to put it, as a CSS selector. The default is where the line is. |

- To style it further, use `::part(button)`, `::part(meta)`, `::part(others)` and `::part(changelog)` in your CSS.
- If your website has a Content Security Policy, allow your SunUP address in `script-src` and `connect-src`.

For a plain link that always gets the newest file, use `/dl/my-app/latest/linux-x64`, with your own platform at the end.

## Update checks in your app

Have your app open this address, for example when it starts:

```
https://downloads.example.com/api/v1/projects/my-app/latest?current=1.3.0&os=linux&arch=x64
```

| Part | What to send |
| --- | --- |
| `current` | The version that's running. |
| `os` | `windows`, `macos`, `linux` or `android`. |
| `arch` | `x64`, `arm64`, `x86` or `armv7`. |
| `channel` | `stable`, `beta` or `nightly`. The default is `stable`. |
| `id` | A random ID for this install, such as a UUID. Optional. |

The answer is JSON. Start with `action`:

| `action` | What your app should do |
| --- | --- |
| `none` | Nothing. |
| `update` | Offer the version in `latest`. The right file is in `latest.asset`. |
| `rollback` | The running version was pulled. Offer the older one in `latest`, and show `current.message`. |

**About `id`.** Make it once, the first time your app runs, and keep it. It lets the app join [staged rollouts](#staged-rollouts) and counts it under **Active installs**. SunUP only keeps a scrambled form of it, and deletes it after 90 days without a check. Tell your users if you send it. Anyone can make up IDs, so treat the counts as an estimate.

### Electron, Tauri and Sparkle

These already have an updater. Point it at your project:

| Updater | Address | What it needs |
| --- | --- | --- |
| electron-updater | `/feeds/my-app/electron/`, with the `generic` provider | A `.zip` as well as the `.dmg` on macOS. |
| Tauri 2 | `/feeds/my-app/tauri/{{target}}/{{arch}}/{{current_version}}` | Tauri's `.sig` file next to each file when you publish from a terminal. |
| Sparkle | `/feeds/my-app/appcast.xml` | A [signing key](#sign-your-files), `--sparkle` when you publish from a terminal, and a `CFBundleVersion` that matches the version. |

Your project's page at `/admin` shows the full addresses.

## Sign your files

Do this if your app installs updates by itself. Without it, anyone who breaks into your server could send their own program to all of your users. A checksum doesn't stop that, because it comes from the same server.

1. On your own computer, make a key:

   ```sh
   php cli/sunup.php keygen
   ```

2. Keep `sunup.key` somewhere safe and back it up. Never put it on the server or in a repository.
3. Copy the public key it shows into your project's **Settings**, and into your app. From then on, SunUP refuses unsigned files.
4. Publish with the key:

   ```sh
   export SUNUP_KEY=sunup.key
   php cli/sunup.php publish my-app 1.4.0 dist/*
   ```

Files copied from GitHub aren't signed. Sign them from your own copy with `php cli/sunup.php sign my-app 1.4.0 dist/*`.

**In your app,** check the Ed25519 `signature` in `latest.asset` against this text, with a line break after every line. Then check that the file you downloaded has the same SHA-256.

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

Use the public key built into your app, not one it downloads. Refuse older versions unless you choose to trust `rollback`, because someone who controls the server controls that answer too.

## Host other files

1. At `/admin`, open **Files** and add a bucket, such as `images`.
2. Open it and upload your files, into a folder if you like.
3. Each file has an address that doesn't change, such as `/cdn/images/brand/logo.svg`.

Any website can use these files. If you replace one, visitors can see the old copy until the bucket's cache time runs out, which is an hour unless you change it.

## Settings

These are in `/opt/sunup/.env`. After a change, run `docker compose up -d` in `/opt/sunup`.

| Setting | Required | What it does |
| --- | --- | --- |
| `APP_URL` | Yes | The site's public address, without a slash at the end. |
| `ADMIN_PASSWORD` | Yes | At least 12 characters. Put it in single quotes if it has `$` or `#` in it. |
| `SITE_NAME` | No | The name at the top of the site. |
| `FILES_URL` | No | A second address just for files. |
| `TRUSTED_IP_HEADER` | No | The header your proxy puts the visitor's IP address in. Leave it empty if nothing is in front of SunUP. |
| `MAX_UPLOAD_MB` | No | The largest file, in megabytes. The default is 2048. |
| `GITHUB_TOKEN` | No | For private repositories, or more requests to GitHub. |
| `SYNC_MINUTES` | No | How often to check GitHub. The default is 15. |
| `MIRROR_LIMIT` | No | How many releases to copy from each repository. The default is 10. |

## Update SunUP

Copies don't update themselves. Your settings, releases and files aren't touched by an update.

- **From the one command, or on Proxmox:** run the [same command](#one-command) again.
- **By hand:** run these in `/opt/sunup`:

  ```sh
  git pull
  docker compose up -d --build
  ```

To hear about changes by email, select **Watch** at the top of this page on GitHub.

## Back up

Everything is in two places: the folder `/opt/sunup/data`, and your settings in `/opt/sunup/.env`.

```sh
cd /opt/sunup
docker compose stop
tar czf /root/sunup-backup.tar.gz data .env
docker compose start
```

Keep a copy on another machine. It has your password in it.

## Troubleshooting

| Problem | What to do |
| --- | --- |
| The installer says Docker isn't running | On Proxmox, turn on the [two features](#on-proxmox) and restart the container. |
| "Port is already allocated" | Something else uses port 8080. Give SunUP its own container, or stop the other program. |
| Your address shows a Cloudflare error | Check the tunnel's service URL. It needs `http://`, the container's IP address and `:8080`. Then open that address from your own network. |
| Signing in sends you back to the sign-in page | Open the exact address in `APP_URL`, with `https://`. |
| "Admin sign-in is off" | `ADMIN_PASSWORD` is missing or shorter than 12 characters. |
| "Too many attempts" when you've only tried once | SunUP sees every visitor as your proxy. Set `TRUSTED_IP_HEADER`. |
| You forgot the password | It's in `/opt/sunup/.env`. |
| A release isn't on the download page | It may be a draft, on another channel, or at less than 100% rollout. |
| An app isn't offered an update | The release needs a file for its `os` and `arch`. Check its channel and rollout too. |
| "This project only accepts signed files" | Publish from a terminal with `SUNUP_KEY` set, or clear the public signing key in the project's settings. |
| A GitHub release is missing | See the result of the last sync in the project's settings. The tag has to be a version, and the release needs a file. |
| The sync says GitHub answered 403 | Add a `GITHUB_TOKEN`. |
| An upload is too large | Raise `MAX_UPLOAD_MB`. |

To see what SunUP is doing, run `docker compose logs --tail 50` in `/opt/sunup`.

## Work on it locally

You need PHP 8.3 or newer, with curl, mbstring, sodium and SQLite. There's nothing to install or build.

```sh
export ADMIN_PASSWORD='a password for local use'
php -S localhost:8080 -t public public/index.php
php bin/console tick      # run the GitHub sync and cleanup now
php tests/run.php
```

## Limits

- **One sign-in.** There's a single admin password, with no separate accounts.
- **Files stay on your server.** There's no cloud storage yet, so your upload speed is the limit.
- **If your server is down, so are your downloads.** Apps can't check for updates until it's back.
- **Download counts can be low.** A download that comes from a cache isn't counted.
- **Pages are public.** Anyone who knows an address can open it.

## License

SunUP is open source under the [GNU Affero General Public License, version 3](LICENSE).

- **You can** use it, change it and share it for free.
- **If you change it and other people use your version,** even only over the internet, you have to offer them the source code of that version under the same license.

This is a summary. The license itself is what counts.

Copyright (C) 2026 Chupp Development Works.
