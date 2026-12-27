FROM php:8.3-fpm-alpine
RUN apk add --no-cache nginx su-exec
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zzz-sunup.conf
COPY docker/entrypoint.sh /usr/local/bin/sunup-start
COPY . /app
WORKDIR /app
ENV DATA_DIR=/data ACCEL_REDIRECT=1
VOLUME /data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s CMD wget -qO /dev/null "http://127.0.0.1:8080/healthz" || exit 1
ENTRYPOINT ["sh", "/usr/local/bin/sunup-start"]
