#!/bin/sh
set -eu
# Named volume intentionally preserves installer-generated files and uploads.
if [ ! -f /var/www/html/public/index.php ]; then
    cp -a /opt/yian-source/. /var/www/html/
    mkdir -p /var/www/html/runtime
    chown -R www-data:www-data /var/www/html
fi
exec docker-php-entrypoint "$@"
