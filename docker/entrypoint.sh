#!/bin/sh
# Render injects $PORT; the serversideup image reads the Nginx port from NGINX_HTTP_PORT.
# Scripts in /etc/entrypoint.d run in subshells, so the export has to happen here.
set -e
export NGINX_HTTP_PORT="${PORT:-8080}"
exec docker-php-serversideup-entrypoint "$@"
