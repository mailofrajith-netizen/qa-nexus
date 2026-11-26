#!/usr/bin/env bash
# Runs ON THE SERVER for each deploy. Usage: remote-deploy.sh <release-id>
set -euo pipefail

RELEASE="$1"
APP_DIR="$HOME/qanexus-app"
REL_DIR="$APP_DIR/releases/$RELEASE"
KEEP_RELEASES=5

echo "==> Activating release $RELEASE"
cd "$REL_DIR"

# Shared, persistent files
rm -rf storage
ln -sfn "$APP_DIR/shared/storage" storage
ln -sfn "$APP_DIR/shared/.env" .env
mkdir -p bootstrap/cache

# Migrations run BEFORE the switch: if they fail, the old release keeps serving traffic.
php artisan migrate --force --no-interaction

# Cache config/routes/views for speed.
php artisan optimize

# Atomic switch of the `current` symlink.
ln -sfn "$REL_DIR" "$APP_DIR/current.new"
mv -Tf "$APP_DIR/current.new" "$APP_DIR/current"
echo "==> current -> $(readlink "$APP_DIR/current")"

# Keep only the newest N releases.
cd "$APP_DIR/releases"
ls -1t | tail -n +$((KEEP_RELEASES + 1)) | xargs -r rm -rf
echo "==> Releases on disk:"; ls -1t
