#!/bin/sh
# Installs SunUP, or updates it when it is already installed.
# Run as root: sh -c "$(curl -fsSL https://raw.githubusercontent.com/Chupp-Development-Works/SunUP-open/main/install.sh)"
set -eu

REPO=${SUNUP_REPO:-https://github.com/Chupp-Development-Works/SunUP-open.git}
DIR=${SUNUP_DIR:-/opt/sunup}
LOCAL=http://127.0.0.1:8080

say() { printf '%s\n' "$*"; }
stop() { printf '\nStopped: %s\n' "$*" >&2; exit 1; }

# ask "Question" "default" -> $REPLY_TEXT
ask() {
    if [ -n "$2" ]; then printf '%s [%s]: ' "$1" "$2"; else printf '%s: ' "$1"; fi
    REPLY_TEXT=
    read -r REPLY_TEXT || say ""
    [ -n "$REPLY_TEXT" ] || REPLY_TEXT=$2
}
yes_to() {
    ask "$1 (y/n)" "$2"
    case $REPLY_TEXT in [Yy]*) return 0 ;; *) return 1 ;; esac
}

# Cleans up an address and stops on anything that isn't one. -> $ADDRESS
address() {
    ADDRESS=$(printf '%s' "$1" | tr -d ' ' | sed 's:/*$::')
    case $ADDRESS in http://* | https://*) ;; *) ADDRESS=https://$ADDRESS ;; esac
    printf '%s' "$ADDRESS" | grep -Eq '^https?://[A-Za-z0-9.-]+(:[0-9]+)?$' ||
        stop "\"$1\" is not a web address. Use something like downloads.example.com, with no path after it."
    case $ADDRESS in
        *.example.com | *.example.net | *.example.org) stop "$1 is the example from the instructions. Use your own domain." ;;
    esac
}

set_env() {
    KEY=$1 VALUE=$2 awk 'index($0, ENVIRON["KEY"] "=") == 1 { print ENVIRON["KEY"] "=" ENVIRON["VALUE"]; next } { print }' .env > .env.new
    cat .env.new > .env
    rm .env.new
}

start() {
    say ""
    say "Building and starting SunUP. The first time takes a minute or two."
    docker compose up -d --build || stop "Docker could not start SunUP. The lines above say why."
    i=0
    until curl -fsS -o /dev/null "$LOCAL/healthz" 2>/dev/null; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || stop "SunUP did not answer within a minute. See what happened with: cd $DIR && docker compose logs"
        sleep 1
    done
}

[ "$(id -u)" = 0 ] || stop "run this as root."

for tool in git curl; do
    command -v "$tool" >/dev/null 2>&1 && continue
    command -v apt-get >/dev/null 2>&1 || stop "$tool is missing. Install it, then run this again."
    say "Installing $tool."
    apt-get update -qq && apt-get install -y -qq "$tool" >/dev/null
done

if ! command -v docker >/dev/null 2>&1; then
    yes_to "Docker is not installed. Install it now with Docker's official script?" y || stop "SunUP needs Docker."
    curl -fsSL https://get.docker.com | sh
fi
docker compose version >/dev/null 2>&1 || stop "the Docker Compose plugin is missing. See https://docs.docker.com/compose/install/linux/"
docker info >/dev/null 2>&1 || stop "Docker is installed but not running. In a Proxmox container, run this on the Proxmox host and try again:
  pct set <ID> --features nesting=1,keyctl=1 && pct reboot <ID>"

if [ -f "$DIR/.env" ]; then
    say "SunUP is already in $DIR. Updating it. Your settings and files are kept."
    cd "$DIR"
    git pull --ff-only || stop "the update could not be downloaded. If you changed files in $DIR, undo that first."
    # 15 was the default before 0.4.0. Anything else was chosen, so it stays.
    sed -i 's/^SYNC_MINUTES=15$/SYNC_MINUTES=10/' .env
    start
    say ""
    say "SunUP is up to date."
    exit 0
fi
if [ -e "$DIR" ] && [ -n "$(ls -A "$DIR" 2>/dev/null)" ]; then
    stop "$DIR already has something else in it. Pick another folder by putting SUNUP_DIR=/some/folder in front of the command."
fi

IP=$(hostname -I 2>/dev/null | awk '{ print $1 }')
[ -n "$IP" ] || IP=127.0.0.1

say ""
say "Press Enter to accept the answer in [brackets]. You can change all of this later."
say ""
ask "Web address for SunUP, such as downloads.example.com" "http://$IP:8080"
address "$REPLY_TEXT"
APP_URL=$ADDRESS
FILES_URL=
TRUSTED=
case $APP_URL in
    https://*)
        ask "Second address just for files, such as files.example.com (safer, Enter to skip)" ""
        if [ -n "$REPLY_TEXT" ]; then
            address "$REPLY_TEXT"
            FILES_URL=$ADDRESS
        fi
        if yes_to "Is it behind Cloudflare, including a Cloudflare tunnel?" y; then TRUSTED=CF-Connecting-IP; fi
        ;;
esac
ask "Name to show at the top of the site" "Downloads"
# Single quotes keep Compose from reading $ and # in the name as syntax.
SITE_NAME="'$(printf '%s' "$REPLY_TEXT" | tr -d "'")'"
PASSWORD=$(head -c 30 /dev/urandom | base64 | tr -d '/+=\n')

git clone -q "$REPO" "$DIR"
cd "$DIR"
( umask 077 && cp .env.example .env )
chmod 600 .env
set_env APP_URL "$APP_URL"
set_env FILES_URL "$FILES_URL"
set_env TRUSTED_IP_HEADER "$TRUSTED"
set_env SITE_NAME "$SITE_NAME"
set_env ADMIN_PASSWORD "$PASSWORD"

start

say ""
say "SunUP is running."
say ""
say "  Sign in:   $APP_URL/manage"
say "  Password:  $PASSWORD"
say "  Settings:  $DIR/.env"
if [ -n "$TRUSTED" ] || [ "$APP_URL" != "http://$IP:8080" ]; then
    say ""
    say "Last step: in your Cloudflare tunnel or proxy, send ${APP_URL#*://}${FILES_URL:+ and ${FILES_URL#*://}} to"
    say "  http://$IP:8080"
fi
say ""
say "To update later, run the install command again."
