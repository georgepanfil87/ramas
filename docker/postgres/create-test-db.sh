#!/bin/sh
# Runs once, on the first start of an empty volume: creates the test database used by Pest (phpunit.xml).
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    -c "CREATE DATABASE ramas_test OWNER \"$POSTGRES_USER\";"
