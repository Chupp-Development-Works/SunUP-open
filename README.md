<img src="public/assets/icon.svg" width="72" height="72" alt="SunUP icon">

# SunUP

An open source home for your software downloads. Publish a release once, and SunUP gives you a download page, a download button for any website, and update checks for your apps. It hosts plain files too, such as images and fonts.

It runs on your own server as a service that starts by itself. There's no database to set up, and everything it stores is in one folder.

![A download page with a button for the visitor's platform, all files and a changelog](docs/page.png)

## Contents

- [What it does](#what-it-does)
- [Install](#install): [your server](#1-set-up-your-server), [the tunnel](#2-add-a-tunnel), [the lock](#3-lock-the-manager), [first steps](#4-first-steps)
- [Start and stop SunUP](#start-and-stop-sunup)
- [Manage your downloads](#manage-your-downloads): [projects](#projects), [releases](#releases), [staged rollouts](#staged-rollouts), [pull a bad release](#pull-a-bad-release), [other files](#other-files)
- [Copy releases from GitHub](#copy-releases-from-github)
- [Publish from a terminal](#publish-from-a-terminal)
- [Download button for your website](#download-button-for-your-website)
- [Update checks in your app](#update-checks-in-your-app): [Electron, Tauri and Sparkle](#electron-tauri-and-sparkle)
- [Sign your files](#sign-your-files)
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
- Tells your apps when there's a newer version, and works with the updaters in Electron, Tauri and Sparkle apps
- Has stable, beta and nightly channels
- Can send a new version to a few people first, then everyone
- Can pull a bad version, and tell the people running it to move to a good one
- Shows how many people run each version, if your app opts in
- Copies releases from GitHub for you
- Hosts images, fonts and other files at addresses that don't change
- Can refuse any file that isn't signed with your key
- Keeps your server private. You don't open any ports, and your home IP stays hidden.
- Tells you when there's a newer version of SunUP

## Install

You need a server or container, and a free [Cloudflare account](https://dash.cloudflare.com/sign-up) with a domain on it. These steps use `example.com`, so put your own domain in its place.

You'll set up two addresses. Both go to the same server:

| Address | What it's for | Who gets in |
| --- | --- | --- |
| `downloads.example.com` | Your download pages and update checks | Anyone |
| `downloads.example.com/admin` | The manager | Only you |
| `files.example.com` | The files themselves, kept away from the address where you sign in | Anyone |

### 1. Set up your server

**Debian 12 or 13.** Use a container or VM of its own, with enough disk for your files. Copy all of this, put in your own two addresses, and run it as root:

```sh
apt update && apt install -y curl
curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash -s -- downloads.example.com files.example.com
```

**Docker.** Run this as root and answer the questions:

```sh
sh -c "$(curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install.sh)"
```

Either way, save the password it shows at the end. SunUP keeps running until you stop it, also after a crash or a reboot. To check it:

```sh
curl http://127.0.0.1:8080/healthz
```

You should see `{"ok":true}`.

Only want to try it on your own network? On Debian, end the command at `bash`. It then shows an address you can open right away.

### 2. Add a tunnel

A Cloudflare Tunnel connects your server to Cloudflare. SunUP doesn't include one, so use one you have or make one here.

1. In the Cloudflare dashboard, go to **Networking**, then **Tunnels**. Open your tunnel, or select **Create a tunnel** and run the command it gives you.
2. On the **Routes** tab, select **Add route**, then **Published application**. Enter `downloads.example.com` and a service URL:

   | Where your tunnel runs | Service URL |
   | --- | --- |
   | On the same machine as SunUP | `http://127.0.0.1:8080` |
   | On another machine | `http://YOUR-SUNUP-IP:8080` |

3. Do the same for `files.example.com`, with the same service URL.
4. **Only if the tunnel is on another machine,** let that machine in. On your SunUP server, run the installer again with the tunnel machine's IP at the end:

   ```sh
   curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash -s -- 192.168.1.20
   ```

   With Docker you can skip this, because every machine on your network can already reach it.
5. Open `https://downloads.example.com`. You should see an empty list of software.

**No Cloudflare?** Any proxy with HTTPS works, such as nginx or Caddy. Send both addresses to port 8080, keep the `Host` header, and allow uploads of 17 MB. Then put the name of the header with the visitor's IP in [`TRUSTED_IP_HEADER`](#settings).

### 3. Lock the manager

The manager has a password. This puts your Cloudflare login in front of it, so nobody else even reaches the password page.

1. In the Cloudflare dashboard, open **Zero Trust**. Go to **Access controls**, then **Applications**. Select **Create new application**, then **Self-hosted and private**.
2. Add the public hostname `downloads.example.com`, with `admin` as the path. Don't leave the path empty, or everyone will have to sign in to download.
3. Add an **Allow** policy that includes only your own email address. Save.

Now open `https://downloads.example.com/admin`. Cloudflare asks who you are first, then SunUP asks for the password. Your apps, the download button and the [terminal tool](#publish-from-a-terminal) aren't affected.

### 4. First steps

Everything here is done in the manager, with no code.

1. **Add a project.** On the **Projects** tab, select **Add project**. Enter a name and an address, such as `my-app`. Its page is then at `/my-app`.
2. **Make it yours.** On the project's **Settings** tab, add a tagline, your website and a color.
3. **Publish a release.** Select **New release** and enter a version, such as `1.0.0`. Upload your files, write the notes, and select **Publish**. Already on GitHub? [Copy your releases](#copy-releases-from-github) instead.
4. **Put a button on your website.** Copy the line on the project's [**Connect**](#download-button-for-your-website) tab.
5. **Tell your app about updates.** [Add an update check](#update-checks-in-your-app).

## Start and stop SunUP

On Debian, it runs as a service named `sunup`.

| To do this | Run this |
| --- | --- |
| See if it's running | `systemctl status sunup` |
| Stop it until the next reboot | `systemctl stop sunup` |
| Stop it for good | `systemctl disable --now sunup` |
| Turn it back on | `systemctl enable --now sunup` |
| See what went wrong | `journalctl -u sunup -u sunup-worker` |

With Docker, use `docker compose stop` and `docker compose start` in `/opt/sunup`. It stays stopped after a reboot.

While SunUP is off, nobody can download anything and apps can't check for updates. They try again the next time they look.

## Manage your downloads

Open `downloads.example.com/admin` and sign in.

![The manager, with a project's releases](docs/manage.png)

| Tab | What you can do |
| --- | --- |
| Overview | See downloads, active installs, free disk space and your latest releases. |
| Projects | Add projects and publish releases. Each project has its own tabs. |
| Files | Host images, fonts and other files that aren't releases. |
| API tokens | Let your terminal or build pipeline publish for you. |

At the bottom of the sidebar:

- **Version** checks for updates. When there's a newer one, a yellow button appears above it.
- The bell shows the last 50 changes, and whether they came from the manager, a token or GitHub.
- The circle lets you sign out.

After ten wrong passwords, an address has to wait 15 minutes. Changing the password signs everyone out.

### Projects

Select a project to open it.

| Tab | What you can do |
| --- | --- |
| Releases | Make releases, and open one to change it. |
| Installs | See how many people run each version, and on what. |
| Connect | Copy the download button and the addresses for update checks. |
| Settings | Change what visitors see, and the options below. |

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

1. Select **New release**, enter a version and choose a channel.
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
- This needs an app that [sends an install ID](#update-checks-in-your-app). Apps that don't send one wait until 100.
- The version stays off the public page until it reaches 100.

### Pull a bad release

Open the release and select **Pull version**. Enter a message, such as "Crashes on startup".

- Its files can't be downloaded any more. A copy cached by a browser or Cloudflare can last another five minutes.
- Apps running it are told to move to the best version left, even if that one is older.
- The download page shows it as pulled, with your message.

Changed your mind? Select **Restore version**.

### Other files

1. On the **Files** tab, select **Add bucket** and enter a name, such as `images`.
2. Open it and upload your files, into a folder if you like.
3. Each file has an address that doesn't change, such as `files.example.com/cdn/images/brand/logo.svg`.

Any website can use these files. If you replace one, visitors can see the old copy until the bucket's cache time runs out, which is an hour unless you change it.

## Copy releases from GitHub

1. Open your project's **Settings** tab.
2. Under **Mirror from GitHub**, enter the repository, such as `your-name/your-app`, and save.
3. Select **Sync from GitHub now**, or wait. SunUP checks every 15 minutes.

- The ten newest releases are copied, with their notes and files. Drafts are skipped.
- Pre-releases go to the beta channel.
- The tag has to be a version, such as `v1.2.0` or `my-app-v1.2.0`.
- The result of the last sync is shown there. If one fails, the **Overview** tab says so.

For a private repository, or if GitHub says you've made too many requests, add a `GITHUB_TOKEN` under [Settings](#settings).

## Publish from a terminal

`cli/sunup.php` is a single file that needs PHP 8.1 or newer, with curl and sodium. Copy it into your own project or build pipeline.

1. On the **API tokens** tab, select **Create token**. Limit it to one project if you can. It's only shown once.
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
| `upload images logo.svg --folder=brand` | Adds a file to a bucket on the **Files** tab. |

`publish` also takes `--channel=beta`, `--notes="..."` and `--draft`. If the file name doesn't say what platform it's for, add it: `app.bin=linux/arm64`.

## Download button for your website

Add one line to your website's HTML, where you want the button. The project's **Connect** tab writes it for you.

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

**About `id`.** Make it once, the first time your app runs, and keep it. It lets the app join [staged rollouts](#staged-rollouts) and counts it on the **Installs** tab. SunUP only keeps a scrambled form of it, and deletes it after 90 days without a check. Tell your users if you send it. Anyone can make up IDs, so treat the counts as an estimate.

### Electron, Tauri and Sparkle

These already have an updater. Point it at your project. The **Connect** tab shows the full addresses.

| Updater | Address | What it needs |
| --- | --- | --- |
| electron-updater | `/feeds/my-app/electron/`, with the `generic` provider | A `.zip` as well as the `.dmg` on macOS. |
| Tauri 2 | `/feeds/my-app/tauri/{{target}}/{{arch}}/{{current_version}}` | Tauri's `.sig` file next to each file when you publish from a terminal. |
| Sparkle | `/feeds/my-app/appcast.xml` | A [signing key](#sign-your-files), `--sparkle` when you publish from a terminal, and a `CFBundleVersion` that matches the version. |

## Sign your files

Do this if your app installs updates by itself. Without it, anyone who breaks into your server could send their own program to all of your users. A checksum doesn't stop that, because it comes from the same server.

1. On your own computer, make a key:

   ```sh
   php cli/sunup.php keygen
   ```

2. Keep `sunup.key` somewhere safe and back it up. Never put it on the server or in a repository.
3. Copy the public key it shows into your project's **Settings** tab, and into your app. From then on, SunUP refuses unsigned files.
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

## Settings

| | Where they are | After a change |
| --- | --- | --- |
| Debian | `/etc/sunup/sunup.env` | Nothing. It works right away. |
| Docker | `/opt/sunup/.env` | Run `docker compose up -d` in `/opt/sunup`. |

| Setting | Required | What it does |
| --- | --- | --- |
| `APP_URL` | Yes | The site's public address, without a slash at the end. |
| `ADMIN_PASSWORD` | Yes | At least 12 characters. Put it in single quotes if it has `$` or `#` in it. |
| `SITE_NAME` | No | The name at the top of your download pages. |
| `FILES_URL` | No | A second address just for files. |
| `TRUSTED_IP_HEADER` | No | The header your proxy puts the visitor's IP address in. It's `CF-Connecting-IP` for Cloudflare. Leave it empty if nothing is in front of SunUP. |
| `MAX_UPLOAD_MB` | No | The largest file, in megabytes. The default is 2048. |
| `GITHUB_TOKEN` | No | For private repositories, or more requests to GitHub. |
| `SYNC_MINUTES` | No | How often to check GitHub. The default is 15. |
| `MIRROR_LIMIT` | No | How many releases to copy from each repository. The default is 10. |

To change a domain or the tunnel's IP on Debian, run the installer again with the new one. What you leave out is kept.

## Update SunUP

The manager shows the version you have, and tells you when there's a newer one. To check, it reads the version number from this repository on GitHub. It sends nothing about you or your projects.

**Debian.** Run this as root:

```sh
curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash
```

**Docker.** Run the [same command](#1-set-up-your-server) you installed it with.

Your settings, releases and files are kept.

## Back up

On Debian, everything is in `/var/lib/sunup`, and your settings are in `/etc/sunup`.

```sh
systemctl stop sunup
tar czf /root/sunup-backup.tar.gz -C / var/lib/sunup etc/sunup
systemctl start sunup
```

Keep a copy on another machine. It has your password in it.

To restore it on a new server, run the installer there first. Then:

```sh
systemctl stop sunup
tar xzf sunup-backup.tar.gz -C /
systemctl start sunup
```

With Docker, copy `data` and `.env` from `/opt/sunup` while it's stopped.

## Troubleshooting

| Problem | What to do |
| --- | --- |
| Your address shows a Cloudflare error | On your server, run `systemctl status sunup`. Then check that the tunnel is connected, and that its service URL starts with `http://` and ends with `:8080`. |
| "403 Forbidden", and the tunnel is on another machine | Run the installer again with that machine's IP, as in [step 4](#2-add-a-tunnel). |
| You can't open it by its IP address any more | That's on purpose. Once it has a domain, only the tunnel can reach it. |
| Visitors have to sign in to download | The Access application covers the whole address. Set its path to `admin`. |
| Signing in sends you back to the sign-in page | Open the exact address in `APP_URL`, with `https://`. |
| "Admin sign-in is off" | `ADMIN_PASSWORD` is missing or shorter than 12 characters. |
| "Too many attempts" when you've only tried once | SunUP sees every visitor as your proxy. Set `TRUSTED_IP_HEADER`. |
| You forgot the password | It's in the [settings file](#settings). |
| A release isn't on the download page | It may be a draft, on another channel, or at less than 100% rollout. |
| An app isn't offered an update | The release needs a file for its `os` and `arch`. Check its channel and rollout too. |
| "This project only accepts signed files" | Publish from a terminal with `SUNUP_KEY` set, or clear the public signing key in the project's settings. |
| A GitHub release is missing | See the result of the last sync in the project's settings. The tag has to be a version, and the release needs a file. |
| The sync says GitHub answered 403 | Add a `GITHUB_TOKEN`. |
| `curl: command not found`, or `404 Not Found` from `apt` | Run `apt update && apt install -y curl`, then the installer again. |
| The installer says something else uses port 8080 | Give SunUP a container of its own. |
| Docker says it isn't running, on Proxmox | On the Proxmox host, run `pct set <ID> --features nesting=1,keyctl=1` and restart the container. The Debian install doesn't need this. |

## Work on it locally

You need PHP 8.2 or newer, with curl, mbstring, sodium and SQLite. There's nothing to install or build.

```sh
git clone https://github.com/Chupp-Development-Works/SunUP-open
cd SunUP-open
export ADMIN_PASSWORD='a password for local use'
php -S localhost:8080 -t public public/index.php
php bin/console tick      # run the GitHub sync and cleanup now
php tests/run.php
```

These are for testing, so don't leave them running.

## Limits

- **Not for lots of large files through a tunnel.** Cloudflare restricts sending those when they're stored on your own server. Small apps are usually fine. For more, send `files.example.com` through a proxy of your own.
- **Offline means offline.** If your server is down, so are your downloads.
- **Files stay on your server.** There's no cloud storage yet, so your upload speed is the limit.
- **One sign-in.** There's a single password, with no separate accounts.
- **Download counts can be low.** A download that comes from a cache isn't counted.
- **Pages are public.** Anyone who knows an address can open it.

## License

SunUP is open source under the [GNU Affero General Public License, version 3](LICENSE).

- **You can** use it, change it and share it for free.
- **If you change it and other people use your version,** even only over the internet, you have to offer them the source code of that version under the same license.

This is a summary. The license itself is what counts.

The font is Hanken Grotesk, under the [SIL Open Font License](public/assets/sans-license.txt).
