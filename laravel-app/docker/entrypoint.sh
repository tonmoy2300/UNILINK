#!/bin/sh
set -e

# Sync the built public/ directory (including compiled Vite assets) into the
# shared volume so the nginx container can serve it without its own copy of
# the PHP application.
if [ -d /var/www/html/public ]; then
    cp -r /var/www/html/public/. /shared-public/
fi

exec "$@"
