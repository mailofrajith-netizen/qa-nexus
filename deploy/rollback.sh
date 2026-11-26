#!/usr/bin/env bash
# Runs ON THE SERVER. Usage: rollback.sh [release-id]   (default: previous release)
# Note: database migrations are NOT reverted automatically.
set -euo pipefail

APP_DIR="$HOME/qanexus-app"
CURRENT="$(basename "$(readlink "$APP_DIR/current")")"
TARGET="${1:-}"

if [ -z "$TARGET" ]; then
  TARGET="$(ls -1t "$APP_DIR/releases" | grep -vx "$CURRENT" | head -n1 || true)"
fi
if [ -z "$TARGET" ] || [ ! -d "$APP_DIR/releases/$TARGET" ]; then
  echo "No release to roll back to (current: $CURRENT)"; exit 1
fi

ln -sfn "$APP_DIR/releases/$TARGET" "$APP_DIR/current.new"
mv -Tf "$APP_DIR/current.new" "$APP_DIR/current"
cd "$APP_DIR/current" && php artisan optimize
echo "Rolled back: $CURRENT -> $TARGET"
