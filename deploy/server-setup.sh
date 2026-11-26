#!/usr/bin/env bash
# ONE-TIME server preparation on Hostinger shared hosting. Safe to re-run.
# Usage: bash server-setup.sh <subdomain-docroot>
#   e.g. bash server-setup.sh ~/domains/arizensitsolutions.com/public_html/qanexus
set -euo pipefail

DOCROOT="${1:?Pass the subdomain document root}"
APP_DIR="$HOME/qanexus-app"

mkdir -p "$APP_DIR/releases" \
         "$APP_DIR/shared/storage/app/public" \
         "$APP_DIR/shared/storage/framework/cache/data" \
         "$APP_DIR/shared/storage/framework/sessions" \
         "$APP_DIR/shared/storage/framework/views" \
         "$APP_DIR/shared/storage/logs"
chmod -R 775 "$APP_DIR/shared/storage"

if [ ! -f "$APP_DIR/shared/.env" ]; then
  echo "!! $APP_DIR/shared/.env is missing — create it from deploy/.env.production.example"
fi

# Point the subdomain document root at the current release's public/ folder.
if [ -L "$DOCROOT" ]; then
  echo "Docroot is already a symlink -> $(readlink "$DOCROOT")"
else
  if [ -d "$DOCROOT" ]; then
    mkdir -p "$APP_DIR/backup"
    mv "$DOCROOT" "$APP_DIR/backup/docroot-$(date +%Y%m%d%H%M%S)"
    echo "Moved original docroot contents to $APP_DIR/backup/"
  fi
  ln -s "$APP_DIR/current/public" "$DOCROOT"
  echo "Linked $DOCROOT -> $APP_DIR/current/public"
fi
