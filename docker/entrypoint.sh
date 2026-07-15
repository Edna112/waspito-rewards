#!/bin/sh
set -e

# Render assigns the external port via $PORT at runtime (not build time), so
# Apache's listen port is patched here rather than hardcoded in the image.
PORT="${PORT:-8080}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Config/route/view caches are built here (not in the Dockerfile) because
# real secrets (DB credentials, APP_KEY, ...) only exist as env vars at
# container runtime on Render, not during the image build.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Safe to run on every boot/restart: Laravel tracks applied migrations and
# skips ones already run.
php artisan migrate --force

# Also safe to repeat: DatabaseSeeder detects the grader user and skips
# entirely if it already exists, instead of duplicating the demo data.
php artisan db:seed --force

exec apache2-foreground
