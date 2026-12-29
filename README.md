<img src="public/assets/icon.svg" width="72" height="72" alt="SunUP icon">

# SunUP

An open source home for your software downloads. Publish a release once, and SunUP gives you a download page, a download button for any website, and update checks for your apps. It hosts plain files too, such as images and fonts.

It runs on your own server as a service that starts by itself. There's no database to set up, and everything it stores is in one folder.

![Dropping three files on the manager, publishing them as version 1.4.1, opening the download page, then trying other looks](docs/demo.gif)

## Contents

- [What it does](#what-it-does)
- [Install](#install): [the container](#1-make-a-container), [SunUP](#2-install-sunup), [your addresses](#3-connect-your-addresses), [the lock](#4-lock-the-manager), [your first release](#5-publish-something)
- [Start and stop SunUP](#start-and-stop-sunup)
- [Manage your downloads](#manage-your-downloads): [projects](#projects), [releases](#releases), [staged rollouts](#staged-rollouts), [pull a bad release](#pull-a-bad-release), [other files](#other-files), [private files](#private-files)
- [Change how it looks](#change-how-it-looks): [custom CSS](#custom-css)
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

- Publishes a release when you drop its files on the page
- Gives each project a download page that picks the right file for the visitor's computer
- Shows release notes, checksums and older versions
- Looks how you want: eight ready-made looks, or pick your own layout, colors, fonts and shape
- Adds a download button to any website with one line of HTML
- Tells your apps when there's a newer version, and works with the updaters in Electron, Tauri and Sparkle apps
- Has stable, beta and nightly channels
- Can send a new version to a few people first, then everyone
- Can pull a bad version, and tell the people running it to move to a good one
- Shows how many people run each version, if your app opts in
- Copies releases from GitHub for you
- Hosts images, fonts and other files at addresses that don't change
- Can keep files private, with links that you can end
- Can refuse any file that isn't signed with your key
- Keeps your server private. You don't open any ports, and your home IP stays hidden.
- Tells you when there's a newer version of SunUP

![A download page with a button for the visitor's platform, all files and a changelog](docs/page.png)

## Install

Follow these five steps in order. You don't need to look anything up elsewhere, and you can stop after any step and pick it up later.

**What you need**

- A Proxmox server, or any machine or VM with Debian 12 or 13.
- A free [Cloudflare account](https://dash.cloudflare.com/sign-up), with [a domain added to it](https://developers.cloudflare.com/fundamentals/manage-domains/add-site/).

These steps use `example.com`, so put your own domain in its place. You'll end up with this:

| Address | What it's for | Who gets in |
| --- | --- | --- |
| `downloads.example.com` | Your download pages and update checks | Anyone |
| `downloads.example.com/manage` | The manager | Only you |
| `files.example.com` | The files themselves, kept away from the address where you sign in | Anyone |

### 1. Make a container

Already have a Debian machine just for this? Sign in to it as root and go to [step 2](#2-install-sunup).

In the Proxmox web page:

1. In the list on the left, select your **local** storage, then **CT Templates**, then **Templates**. Search for `debian-13-standard`, select it, and select **Download**.
2. At the top right, select **Create CT**, and go through the tabs:

   | Tab | What to enter |
   | --- | --- |
   | General | Hostname `sunup`, and a password you'll remember. Leave **Unprivileged container** and **Nesting** ticked. Debian 13 doesn't start properly without Nesting. |
   | Template | The Debian template you downloaded. |
   | Disks | 8 GB, plus room for your files. |
   | CPU | 2 cores. |
   | Memory | 1024 MB. |
   | Network | Under **IPv4**, choose **Static**. Enter a free address on your network, such as `192.168.1.50/24`, and your router as the gateway, such as `192.168.1.1`. |
   | DNS | Leave it as it is. |

3. On **Confirm**, tick **Start after created**, and select **Finish**.
4. Select the new container, then **Options**. Set **Start at boot** to **Yes**, so SunUP comes back when Proxmox restarts.
5. Select **Console**. Sign in as `root`, with the password you chose.

The address you entered, without the `/24`, is your **SunUP IP**. You may need it in step 3.

### 2. Install SunUP

In the container, run these two lines as root. **Before you run the second one, change `example.com` to your own domain, in both places:**

```sh
apt update && apt install -y curl sudo
curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash -s -- downloads.example.com files.example.com
```

At the end it says `Done`, and shows your password. **Save the password now.**

To check that it's running:

```sh
curl http://127.0.0.1:8080/healthz
```

You should see `{"ok":true}`. Your address doesn't work yet. That's the next step.

<details>
<summary>Just trying it out, or using Docker instead?</summary>

**To try it on your own network,** without a domain, run this instead. It shows an address you can open right away, and you can skip steps 3 and 4. To put it online later, run the command above.

```sh
curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash
```

**With Docker,** on any Linux server, run this as root and answer the questions:

```sh
sh -c "$(curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install.sh)"
```

</details>

### 3. Connect your addresses

A Cloudflare Tunnel connects your server to your domain. You don't open any ports on your router. Choose the one that fits you:

#### You don't have a tunnel yet

Put it in the same container as SunUP.

1. In the [Cloudflare dashboard](https://dash.cloudflare.com), go to **Networking**, then **Tunnels**, and select **Create a tunnel**.
2. Enter a name, such as `sunup`, and select **Create Tunnel**.
3. Choose **Debian**. Copy the command it shows, and run it in the SunUP container.
4. Wait until it says it's connected, then select **Continue**.

Then [add your addresses](#add-your-addresses).

#### You already have a tunnel on another machine

SunUP lets nobody in but itself until you tell it where the tunnel is.

1. On the machine with the tunnel, run `hostname -I`. The first number is its IP.
2. In the SunUP container, run this with that IP at the end:

   ```sh
   curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash -s -- 192.168.1.20
   ```

3. Go back to the machine with the tunnel and run this, with your SunUP IP. You should see `{"ok":true}`:

   ```sh
   curl http://192.168.1.50:8080/healthz
   ```

Then [add your addresses](#add-your-addresses).

#### Add your addresses

1. In the Cloudflare dashboard, go to **Networking**, then **Tunnels**, and select your tunnel. It should say **Healthy**.
2. On the **Routes** tab, select **Add route**, then **Published application**.
3. For the subdomain, enter `downloads`. Then choose your domain.
4. For **Service URL**, enter one of these, and select **Add route**:

   | Where your tunnel is | Service URL |
   | --- | --- |
   | In the same container as SunUP | `http://127.0.0.1:8080` |
   | On another machine | `http://192.168.1.50:8080`, with your SunUP IP |

5. Do it once more, with `files` as the subdomain and the same service URL.
6. Open `https://downloads.example.com`. You should see a page that says nothing has been published yet.

**No Cloudflare?** Any proxy with HTTPS works, such as nginx or Caddy. Send both addresses to port 8080, keep the `Host` header, and allow uploads of 17 MB. Then put the name of the header with the visitor's IP in [`TRUSTED_IP_HEADER`](#settings).

### 4. Lock the manager

This makes your Cloudflare sign-in the only one. After it, you don't need SunUP's password any more. You can skip this step and come back later, because until then the password protects the manager.

1. In the Cloudflare dashboard, open **Zero Trust**. The first time, it asks for a team name, a plan and payment details. Choose the **Free** plan. It still asks for payment details, but Cloudflare says you won't be charged.
2. Go to **Integrations**, then **Identity providers**. If **One-time PIN** isn't in your list, select **Add new identity provider**, then **One-time PIN**. It emails you a code when you sign in.
3. Go to **Access controls**, then **Applications**. Select **Create new application**, then **Self-hosted and private**.
4. Select **Add public hostname**. Enter `downloads` as the subdomain, choose your domain, and enter `manage` as the path. Don't leave the path empty, or everyone will have to sign in to download.
5. Under **Access policies**, create a policy with the action **Allow** that includes **Emails**, and enter only your own email address.
6. Select **Create**.
7. Open `https://downloads.example.com/manage`. Cloudflare asks who you are, and then SunUP asks for its password one last time. Leave **From now on, only ask Cloudflare** ticked, and sign in.

To check it, open `https://downloads.example.com/manage/projects` in a private window. Only Cloudflare should ask who you are. Then open `https://downloads.example.com` there too. That one should open without signing in.

Everyone your Cloudflare policy allows can now use the manager, so keep it to your own email address.

Your apps, the download button and the [terminal tool](#publish-from-a-terminal) aren't affected.

### 5. Publish something

Everything here is done in the manager, at `https://downloads.example.com/manage`. If you skipped step 4, sign in with the password from step 2.

1. **Drop your files on the page.** Any page of the manager works, or select **New release**. SunUP reads the version and platforms from their names, such as `MyApp-1.0.0-linux-x64.AppImage`.
2. **Check what it filled in.** The first time, name the new project too. Say what's new if you like.
3. **Select Publish.** Already on GitHub? [Copy your releases](#copy-releases-from-github) instead.
4. **See it.** Select **Open its page**, and download your file.

Then open the project from the sidebar and select **Settings**, to add a tagline, your website and a color.

That's all you need. When you're ready:

- [Pick a look, and add your name and logo](#change-how-it-looks).
- [Put a download button on your website](#download-button-for-your-website).
- [Have your app check for updates](#update-checks-in-your-app).
- [Set up backups](#back-up).

### Go back to the password

In the manager, select your account at the bottom of the sidebar, then **Sign-in settings**. Tick **Password**, enter it once, and save. You can keep both ways on, or untick **Cloudflare**. If you can't get into the manager, run this on your server as root:

```sh
su -s /bin/sh www-data -c 'php /opt/sunup/bin/console use-password'
```

With Docker, run `docker compose exec -u www-data sunup php bin/console use-password` in `/opt/sunup`. The password is in the [settings file](#settings).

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

Open `downloads.example.com/manage` and sign in.

![The manager's home page, with downloads per day](docs/manage.png)

| Tab | What you can do |
| --- | --- |
| Home | See your projects, downloads per day and by platform, active installs, free disk space and recent changes. |
| Files | Host images, fonts and other files that aren't releases. |
| Look | Set the layout, colors, fonts, name and logo of your download pages. |
| API tokens | Let your terminal or build pipeline publish for you. |

Your projects are in the sidebar too, and **New release** is there on every page. Select your account at the bottom for the rest:

- **Open download page** shows what your visitors see.
- **Sign-in settings** has the ways to sign in: Cloudflare, the password, or both.
- **Check for updates** looks for a newer version. SunUP also looks by itself every 10 minutes, and a yellow button appears when there's a newer one.
- **Activity** shows the last 50 changes and who made them. That's an email address, a token's name or GitHub.
- **Sign out** signs you out. With Cloudflare, that's for everything behind it.

If you use the password, an address has to wait 15 minutes after ten wrong tries. Changing the password signs everyone out.

### Projects

Select a project in the sidebar to open it.

| Tab | What you can do |
| --- | --- |
| Releases | Make releases, open one to change it, and see downloads per day. |
| Installs | See how many people run each version, and on what. |
| Connect | Copy the download button and the addresses for update checks. |
| Settings | Change what visitors see, and the options below. |

| Setting | What it does |
| --- | --- |
| Name | What visitors see. |
| Tagline | A short line under the name. Optional. |
| Website | Adds a link to your project's own site. Optional. |
| Show on the front page | Untick it for a project only people with the link should find. The page itself stays public. |
| Use its own color | Gives this project a different color from the rest. |
| Copy releases from GitHub | [Copies releases](#copy-releases-from-github) from a repository. Optional. |
| Public signing key | SunUP then refuses files that [aren't signed](#sign-your-files). Optional. |

### Releases

1. Drop the files on any page of the manager, or select **New release**. They upload while you fill in the rest.
2. Check the project, version and platforms. SunUP reads them from the file names. When a name has no version, it suggests the next one.
3. Say what's new. You can use Markdown headings, lists, bold, links and code.
4. Select **Publish**, or **Save as draft** to finish later. Nobody else can see a draft.

![Publishing a release](docs/release.png)

**Who gets it** has the channel and [rollout](#staged-rollouts). A version such as `1.4.0-beta.1` goes to Beta by itself. Picked the wrong platform? Change it on the release's page at any time.

| Channel | Who gets it |
| --- | --- |
| Stable | Everyone |
| Beta | People who chose beta. They get stable releases too. |
| Nightly | People who chose nightly. They get everything. |

Until a project has a stable release, its page, download button and update checks use the newest beta or nightly one. Apps that ask for a channel by name only get that channel.

You can't replace a file once it's published, so nobody ends up with two different copies of the same version. Publish a new version instead.

### Staged rollouts

Under **Who gets it**, set the percent to less than 100 before you publish, such as 10. About one in ten installs is then offered the new version, and the rest stay on the last one. If all is well, raise it to 100 on the release's page.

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

Select a file to see it, or to rename or move it. Tick several to move or delete them together. Moving a file changes its address.

### Private files

Open a bucket and choose **Only people with a link from me**. From then on, its files only open with a link you made. Without one, people see "File not found", as if the file isn't there.

1. Select **Copy link** next to a file.
2. Pick what the link is for, such as "Discord", or add a new label. Only you see it. If you don't need labels, leave it on **Default**.
3. Pick when it stops working, and select **Copy link**. You get an address that ends in `?token=` and a code that only opens that file.

To stop links from working, select **Turn off** next to their label on the **Files** tab.

- **Anyone who has the link can use it or pass it on.** If you put it on a public page, every visitor can see it.
- **Private files are slower.** Cloudflare doesn't keep copies of them, so every view comes from your server. Keep pictures and fonts for your websites in a public bucket.
- **When you make a public bucket private,** copies that Cloudflare or a browser already has can still open for a few hours. To clear Cloudflare's, use **Caching**, **Configuration**, **Custom Purge** in its dashboard.
- Don't set Cloudflare to cache everything on your files address. It would keep private files too.
- Uploading from a terminal to a private bucket gives you a **Default** link.

## Change how it looks

Open the **Look** tab. The preview next to the settings shows every change right away, in light or dark, on a computer or a phone. Visitors see it after you select **Save changes**.

![The Look tab, with the preview next to it](docs/look.png)

Start from a ready-made look, then change any part of it:

| Setting | What you can change |
| --- | --- |
| Layout | Cards, Centered, Banner, Split, Dashboard, Editorial or List. |
| Colors | Pick one of twelve sets, or choose the page, cards, top area, text and buttons yourself. Light and dark have their own colors. |
| Light or dark | Match each visitor's device, or always use one. |
| Fonts | Six fonts, one for headings and one for text. |
| Shape | How round the corners are, how wide the page is and how big the text is. |

![The eight ready-made looks](docs/themes.png)

- Text on buttons and on the top area turns dark or light by itself, so it stays readable. The Look tab tells you when a color you picked makes other text hard to read.
- The logo can be a PNG, JPEG, WebP or SVG, up to 200 KB. It's also the icon in the browser tab. The manager shows your logo and name too.
- Visitors can pick another look, or light or dark, with the **Settings** button at the bottom of every page. They see it right away. It's only for their browser, and you can turn it off.
- **Powered by SunUP** always shows. It's how visitors find the source code, which the [license](#license) asks for.

### Custom CSS

Open **Custom CSS** on the Look tab. It's added last, so it can change anything. Select a name in the lists there to add it. To make every corner square, for example:

```css
:root {
  --radius: 0;
}
```

To give dark mode its own color, use `light-dark()`:

```css
:root {
  --bg: light-dark(#fffaf0, #14110b);
}
```

Pictures can come from your own [Files buckets](#other-files), but not from other websites.

## Copy releases from GitHub

1. Open your project's **Settings** tab.
2. Under **Copy releases from GitHub**, enter the repository, such as `your-name/your-app`, and save.
3. Select **Check GitHub now**, or wait. SunUP checks every 10 minutes.

- The ten newest releases are copied, with their notes and files. Drafts are skipped.
- Pre-releases go to the beta channel.
- The tag has to be a version, such as `v1.2.0` or `my-app-v1.2.0`.
- The result of the last check is shown there. If one fails, the **Home** tab says so.

For a private repository, or if GitHub says you've made too many requests, add a `GITHUB_TOKEN` under [Settings](#settings).

## Publish from a terminal

The terminal tool is a single file. It needs PHP 8.1 or newer, with curl and sodium. Use it on your own computer, or in your build pipeline.

1. Download it:

   ```sh
   curl -fsSLO https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/cli/sunup.php
   ```

2. On the **API tokens** tab, select **Create token**. Limit it to one project if you can. It's only shown once.
3. Tell the tool where your server is:

   ```sh
   export SUNUP_URL=https://downloads.example.com
   export SUNUP_TOKEN=dl_...
   ```

4. Publish:

   ```sh
   php sunup.php publish my-app 1.4.0 dist/* --notes-file=NOTES.md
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
| `data-channel` | `stable`, `beta` or `nightly`. The default is `stable`, or the newest beta until a stable release is out. |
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

1. On your own computer, [download the terminal tool](#publish-from-a-terminal) and make a key:

   ```sh
   php sunup.php keygen
   ```

2. Keep `sunup.key` somewhere safe and back it up. Never put it on the server or in a repository.
3. Copy the public key it shows into your project's **Settings** tab, and into your app. From then on, SunUP refuses unsigned files.
4. Publish with the key:

   ```sh
   export SUNUP_KEY=sunup.key
   php sunup.php publish my-app 1.4.0 dist/*
   ```

Files copied from GitHub aren't signed. Sign them from your own copy with `php sunup.php sign my-app 1.4.0 dist/*`.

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
| `ADMIN_PASSWORD` | Yes | At least 12 characters. It isn't used while Cloudflare is your only sign-in, but keep it as your way back in. Put it in single quotes if it has `$` or `#` in it. |
| `SITE_NAME` | No | The name of your download pages, until you set one on the [Look tab](#change-how-it-looks). |
| `FILES_URL` | No | A second address just for files. It has no pages of its own, so opening it by itself takes you to your download pages. |
| `TRUSTED_IP_HEADER` | No | The header your proxy puts the visitor's IP address in. It's `CF-Connecting-IP` for Cloudflare. Leave it empty if nothing is in front of SunUP. |
| `MAX_UPLOAD_MB` | No | The largest file, in megabytes. The default is 2048. |
| `GITHUB_TOKEN` | No | For private repositories, or more requests to GitHub. |
| `SYNC_MINUTES` | No | How often to check GitHub for releases to copy. The default is 10. |
| `MIRROR_LIMIT` | No | How many releases to copy from each repository. The default is 10. |

To change one, open the file as root, such as with `nano /etc/sunup/sunup.env`. Save with Ctrl+O and Enter, and close with Ctrl+X.

To change a domain or the tunnel's IP on Debian, run the installer again with the new one. What you leave out is kept.

## Update SunUP

SunUP looks for a newer version every 10 minutes. When there is one, a yellow **Update** button appears in the manager's sidebar. Nothing is installed until you run the command below.

To check, it reads the version number from this repository on GitHub. It sends nothing about you or your projects.

**Debian.** Run this as root:

```sh
curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install/debian.sh | bash
```

**Docker.** Run the [same command](#2-install-sunup) you installed it with.

Your settings, releases and files are kept.

### From a version before 0.5.0

The manager moved from `/admin` to `/manage`. The old address sends you to the new one.

If you use Cloudflare to [lock the manager](#4-lock-the-manager), cover the new address before you update:

1. In **Zero Trust**, go to **Access controls**, then **Applications**, and open your SunUP application.
2. Select **Add public hostname**. Enter the same subdomain and domain, with `manage` as the path.
3. Keep the one with `admin`, and save.

Add it to the application you already have. SunUP doesn't trust a new one.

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
| "403 Forbidden", and the tunnel is on another machine | Run the installer again with that machine's IP, as in [step 3](#you-already-have-a-tunnel-on-another-machine). |
| You can't open it by its IP address any more | That's on purpose. Once it has a domain, only the tunnel can reach it. |
| Visitors have to sign in to download | The Access application covers the whole address. Set its path to `manage`. |
| The manager sends you to `downloads.example.com` | SunUP has the example address saved. Run the second line of [step 2](#2-install-sunup) again with your own two addresses. Your password and files are kept. |
| Signing in sends you back to the sign-in page | Open the exact address in `APP_URL`, with `https://`. |
| "Admin sign-in is off" | `ADMIN_PASSWORD` is missing or shorter than 12 characters. |
| "Too many attempts" when you've only tried once | SunUP sees every visitor as your proxy. Set `TRUSTED_IP_HEADER`. |
| You forgot the password | It's in the [settings file](#settings). |
| SunUP asks for a password after the Cloudflare sign-in | Enter it once more, with **From now on, only ask Cloudflare** ticked. If that isn't there, [update SunUP](#update-sunup), and check that the Access application covers `manage`. |
| "Sign in through Cloudflare", but you can't | If you set it up before version 0.5.0, [add `manage` to it](#from-a-version-before-050). Otherwise the Access application is gone, or was made again. [Go back to the password](#go-back-to-the-password), then switch to Cloudflare again. |
| A release isn't on the download page | It may be a draft, on another channel, or at less than 100% rollout. |
| An app isn't offered an update | The release needs a file for its `os` and `arch`. Check its channel and rollout too. |
| "This project only accepts signed files" | Publish from a terminal with `SUNUP_KEY` set, or clear the public signing key in the project's settings. |
| A GitHub release is missing | See the result of the last check in the project's settings. The tag has to be a version, and the release needs a file. |
| The sync says GitHub answered 403 | Add a `GITHUB_TOKEN`. |
| `curl: command not found`, or `404 Not Found` from `apt` | Run `apt update && apt install -y curl`, then the installer again. |
| The installer says something else uses port 8080 | Give SunUP a container of its own. |
| Docker says it isn't running, on Proxmox | On the Proxmox host, run `pct set <ID> --features nesting=1,keyctl=1` and restart the container. |
| On Proxmox, the container's console stays black, or services don't start | Select the container, then **Options**, then **Features**. Tick **Nesting** and restart it. |
| `sudo: command not found` when you add the tunnel | Run `apt install -y sudo`, then the command again. |
| A video, sound or PDF from **Files** opens but won't play | [Update SunUP](#update-sunup) to 0.6.0 or newer. Cloudflare can keep the old answer for a few hours. To clear it, open your domain in the Cloudflare dashboard, then **Caching**, **Configuration**, **Custom Purge**, and enter the file's address. |
| The emailed code never arrives | Cloudflare only sends it to an address your policy allows. Check the email address in the policy. |
| It worked, then stopped after a restart | Check that the container is running, and that **Start at boot** is on. Its IP also has to be the one in your tunnel. |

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
- **No separate accounts.** Everyone who can sign in to the manager can change everything.
- **Download counts can be low.** A download that comes from a cache isn't counted.
- **Pages are public.** Anyone who knows an address can open it, except files in a [private bucket](#private-files).

## License

SunUP is open source under the [GNU Affero General Public License, version 3](LICENSE).

- **You can** use it, change it and share it for free.
- **If you change it and other people use your version,** even only over the internet, you have to offer them the source code of that version under the same license.

This is a summary. The license itself is what counts.

The fonts are Hanken Grotesk and Newsreader, under the [SIL Open Font License](public/assets/fonts-license.txt). The Cloudflare logo in the manager belongs to Cloudflare, Inc. SunUP isn't affiliated with or endorsed by Cloudflare.
