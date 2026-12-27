#!/bin/bash
# Installs SunUP on Debian 12 or 13 as a service named sunup. Run it as root.
#
#   bash debian.sh                                   try it on your own network
#   bash debian.sh downloads.example.com             your tunnel or proxy runs on this machine
#   bash debian.sh downloads.example.com 192.0.2.20  your tunnel or proxy is the machine with that IP
#
# A second domain, such as files.example.com, gives files an address of their own.
# Run it again at any time to update, or to change any of these. What you leave out is kept.
set -euo pipefail
umask 022

SOURCE=${SUNUP_SOURCE:-https://github.com/Chupp-Development-Works/SunUP-open/archive/refs/heads/main.tar.gz}
APP=/opt/sunup
DATA=/var/lib/sunup
CONF=/etc/sunup/nginx.conf
SETTINGS=/etc/sunup/sunup.env

fail() { echo "SunUP: $1" >&2; exit 1; }

setting() { sed -n "s/^$1=//p" "$SETTINGS" | head -n 1; }

# Replaces one line of the settings, or adds it. Keeps the file's owner and mode.
set_setting() {
  local text
  text=$(KEY=$1 VALUE=$2 awk '
    index($0, ENVIRON["KEY"] "=") == 1 { print ENVIRON["KEY"] "=" ENVIRON["VALUE"]; done = 1; next }
    { print }
    END { if (!done) print ENVIRON["KEY"] "=" ENVIRON["VALUE"] }' "$SETTINGS")
  printf '%s\n' "$text" >"$SETTINGS"
}

# Removes the temporary folder this script made, and nothing else.
clean_up() {
  [[ $tmp =~ ^/opt/sunup-install\.[A-Za-z0-9]{6}$ ]] || return 0
  rm -rf -- "$tmp"
}

main() {
  local site="" files="" proxy_ip="" arg
  for arg in "$@"; do
    arg=${arg#http://}; arg=${arg#https://}; arg=${arg%/}
    if [[ $arg =~ (^|\.)example\.(com|net|org)$ ]]; then
      fail "$arg is the example from the instructions. Put your own domain there and run it again."
    fi
    if [[ $arg =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}$ ]]; then
      proxy_ip=$arg
    elif [[ $arg =~ ^[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+$ ]]; then
      if [ -z "$site" ]; then site=$arg; elif [ -z "$files" ]; then files=$arg; else fail "use at most two domains"; fi
    else
      fail "$arg is not a domain or an IPv4 address"
    fi
  done

  [ "$(id -u)" = 0 ] || fail "run this as root"
  command -v apt-get >/dev/null || fail "this needs Debian. On other systems, use Docker."
  [ -d /run/systemd/system ] || fail "this machine does not use systemd, so it cannot run the service"
  if [ -e "$APP/.git" ] || [ -e "$APP/.env" ]; then
    fail "it already runs here with Docker, in $APP. The readme says how to update that one."
  fi
  if [ -d "$APP" ] && [ ! -f "$APP/src/bootstrap.php" ]; then
    fail "$APP already has something else in it"
  fi

  local had_nginx=
  ! command -v nginx >/dev/null || had_nginx=yes
  echo "Installing nginx and PHP..."
  apt-get update -qq </dev/null
  DEBIAN_FRONTEND=noninteractive apt-get install -y -qq ca-certificates curl iproute2 nginx \
    php-cli php-fpm php-curl php-mbstring php-sqlite3 </dev/null >/dev/null
  # Only sunup is needed here. An nginx that was already in use is left alone.
  [ -n "$had_nginx" ] || systemctl disable --quiet --now nginx || true

  if ! systemctl is-active --quiet sunup && [ -n "$(ss -Hltn 'sport = :8080')" ]; then
    fail "something else on this machine uses port 8080. Give SunUP a container of its own."
  fi

  echo "Getting SunUP..."
  tmp=$(mktemp -d /opt/sunup-install.XXXXXX)
  trap clean_up EXIT
  mkdir "$tmp/new"
  curl -fsSL "$SOURCE" | tar xz -C "$tmp/new" --strip-components=1
  [ -f "$tmp/new/src/bootstrap.php" ] || fail "the download is incomplete, so nothing was changed"
  chmod 755 "$tmp/new"

  local ip php_version php_fpm password=
  ip=$(hostname -I | awk '{print $1}')
  php_version=$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
  php_fpm=php$php_version-fpm

  # Settings: made once, then only what was asked for is changed.
  install -d /etc/sunup
  install -d -o www-data -g www-data -m 750 "$DATA"
  if [ ! -f "$SETTINGS" ]; then
    password=$(head -c 30 /dev/urandom | base64 | tr -d '/+=\n')
    install -o root -g www-data -m 640 "$tmp/new/.env.example" "$SETTINGS"
    set_setting APP_URL "http://$ip:8080"
    set_setting ADMIN_PASSWORD "$password"
    printf '\n# Where releases, files and the database are kept.\nDATA_DIR=%s\n' "$DATA" >>"$SETTINGS"
  fi
  if [ -n "$site" ]; then
    set_setting APP_URL "https://$site"
    set_setting TRUSTED_IP_HEADER CF-Connecting-IP
  fi
  [ -z "$files" ] || set_setting FILES_URL "https://$files"
  # 15 was the default before 0.4.0. Anything else was chosen, so it stays.
  sed -i 's/^SYNC_MINUTES=15$/SYNC_MINUTES=10/' "$SETTINGS"

  # Who can reach it: everyone on the network while trying it out, then only the tunnel.
  if [ -z "$proxy_ip" ] && [ -f "$CONF" ]; then
    proxy_ip=$(sed -n 's/^ *allow \([0-9.]*\);$/\1/p' "$CONF" | grep -v '^127\.' | head -n 1 || true)
  fi
  local app_url reach=here
  app_url=$(setting APP_URL)
  if [ -n "$proxy_ip" ]; then
    reach=proxy
    sed -i -e 's/listen 127\.0\.0\.1:8080;/listen 8080;/' \
      -e "s/^\( *\)# ACCESS$/\1allow 127.0.0.1;\n\1allow $proxy_ip;\n\1deny all;/" "$tmp/new/install/nginx.conf"
    grep -q 'deny all;' "$tmp/new/install/nginx.conf" || fail "could not limit who can reach SunUP, so nothing was changed"
  elif [[ $app_url != https://* ]]; then
    reach=network
    sed -i 's/listen 127\.0\.0\.1:8080;/listen 8080;/' "$tmp/new/install/nginx.conf"
  fi
  sed -i "s/PHP_FPM/$php_fpm/" "$tmp/new/install/sunup.service"

  # Releases, files and settings are elsewhere, so the code can be swapped as a whole.
  [ ! -d "$APP" ] || mv "$APP" "$tmp/old"
  mv "$tmp/new" "$APP"

  install -d "/etc/systemd/system/$php_fpm.service.d"
  install -m 644 "$APP/install/nginx.conf" "$CONF"
  install -m 644 "$APP/install/fpm.conf" "/etc/php/$php_version/fpm/pool.d/sunup.conf"
  install -m 644 "$APP/install/sunup.service" "$APP/install/sunup-worker.service" /etc/systemd/system/
  printf '[Unit]\nStartLimitIntervalSec=0\n\n[Service]\nRestart=always\nRestartSec=2\n' \
    >"/etc/systemd/system/$php_fpm.service.d/sunup.conf"
  nginx -t -q -c "$CONF"

  systemctl daemon-reload
  systemctl enable --quiet "$php_fpm" sunup
  systemctl restart "$php_fpm" sunup

  curl --noproxy '*' -fs --retry 5 --retry-delay 1 --retry-connrefused http://127.0.0.1:8080/healthz >/dev/null ||
    fail "SunUP does not answer. Look at: journalctl -u sunup -u $php_fpm"

  echo
  echo "Done. SunUP $(cat "$APP/VERSION") is running, and starts by itself after a reboot or a crash."
  echo
  echo "  systemctl status sunup          is it running?"
  echo "  systemctl stop sunup            stop it until the next reboot"
  echo "  systemctl disable --now sunup   stop it for good"
  echo "  systemctl enable --now sunup    turn it back on"
  echo
  echo "  Manager:   $app_url/manage"
  [ -z "$password" ] || echo "  Password:  $password"
  echo "  Settings:  $SETTINGS"
  echo
  case $reach in
    proxy)
      echo "Only this machine and $proxy_ip can reach it. In your tunnel, use this service URL:"
      echo
      echo "  http://$ip:8080"
      ;;
    here)
      echo "Only this machine can reach it. If your tunnel runs here too, use this service URL:"
      echo
      echo "  http://127.0.0.1:8080"
      echo
      echo "If your tunnel runs on another machine, run this again with that machine's IP."
      ;;
    network)
      echo "Everyone on your network can reach it. To put it online, run this again with your domain."
      ;;
  esac
  [ -z "$password" ] || { echo; echo "Save the password now. If you lose it, it's in the settings file."; }
}

main "$@"
