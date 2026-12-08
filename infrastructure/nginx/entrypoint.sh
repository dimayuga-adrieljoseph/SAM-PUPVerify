#!/bin/sh
set -e

# Railway injects $PORT dynamically. Rewrite the listen directive so nginx
# binds to the correct port. Defaults to 80 for local docker-compose usage.
PORT="${PORT:-80}"
sed -i "s/listen  *[0-9]\+;/listen ${PORT};/g" /etc/nginx/conf.d/default.conf

exec nginx -g "daemon off;"
