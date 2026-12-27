#!/bin/sh
set -e
mkdir -p "$DATA_DIR"
# Only when needed: a recursive chown over a large library is slow.
[ "$(stat -c %U "$DATA_DIR")" = www-data ] || chown -R www-data:www-data "$DATA_DIR"
chmod 750 "$DATA_DIR"

php-fpm -D
(
  while :; do
    su-exec www-data php /app/bin/console tick || true
    sleep 60
  done
) &
exec nginx -g 'daemon off;'
