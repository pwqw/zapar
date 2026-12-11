#!/bin/sh
set -e

APP_DIR=/var/www/html
cd "$APP_DIR"

# `vp` (Vite+) lives in node_modules/.bin, which the image PATH does not include.
export PATH="$APP_DIR/node_modules/.bin:$PATH"

# Composer dependencies are required before `composer koel:init`.
# Set INSTALL_COMPOSER_DEPS=0 when vendor is already provided (e.g. from a volume).
if [ "${INSTALL_COMPOSER_DEPS:-1}" = "1" ] && [ ! -f vendor/autoload.php ]; then
    echo '📦 Installing Composer dependencies...'
    composer install --no-interaction --prefer-dist
fi

# Node.js dependencies are required to build the front-end assets.
# Set INSTALL_NODE_DEPS=0 when node_modules is already provided (e.g. from a volume).
if [ "${INSTALL_NODE_DEPS:-1}" = "1" ] && [ ! -d node_modules/.bin ]; then
    echo '📦 Installing Node.js dependencies...'
    pnpm install --frozen-lockfile
fi

# Media directory (bind-mounted from the host in dev)
mkdir -p "$APP_DIR/media"
chown -R www-data:www-data "$APP_DIR/media"
chmod -R 775 "$APP_DIR/media"

# Create .env from .env.example when missing. koel:init would do this too, but it
# needs a pre-configured, non-interactive-friendly file.
if [ ! -f "$APP_DIR/.env" ]; then
    echo '📝 Creating .env from .env.example...'
    cp "$APP_DIR/.env.example" "$APP_DIR/.env"

    sed -i 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/' "$APP_DIR/.env"
    sed -i 's/^CACHE_DRIVER=.*/CACHE_DRIVER=file/' "$APP_DIR/.env"
    sed -i 's/^SESSION_DRIVER=.*/SESSION_DRIVER=file/' "$APP_DIR/.env"
    sed -i 's/^MAIL_MAILER=.*/MAIL_MAILER=log/' "$APP_DIR/.env"

    if grep -q '^MEDIA_PATH=' "$APP_DIR/.env"; then
        sed -i "s|^MEDIA_PATH=.*|MEDIA_PATH=$APP_DIR/media|" "$APP_DIR/.env"
    else
        echo "MEDIA_PATH=$APP_DIR/media" >> "$APP_DIR/.env"
    fi
fi

# Run koel:init only once. A reachable database decides from its own migrations;
# the marker only covers a database that is unreachable at boot, and the SQLite
# check covers databases initialized before the marker existed.
DB_CONNECTION_VAL=$(grep '^DB_CONNECTION=' "$APP_DIR/.env" 2>/dev/null | cut -d'=' -f2 | tr -d '"' || echo "")
DB_DATABASE_VAL=$(grep '^DB_DATABASE=' "$APP_DIR/.env" 2>/dev/null | cut -d'=' -f2 | tr -d '"' || echo "")
INIT_SIGNAL="$DB_CONNECTION_VAL:$DB_DATABASE_VAL"
INIT_MARKER="$APP_DIR/storage/.koel-initialized"

INITIALIZED=false
if MIGRATE_STATUS=$(php artisan migrate:status 2>/dev/null); then
    if printf '%s' "$MIGRATE_STATUS" | grep -q ' Ran'; then
        INITIALIZED=true
    fi
elif [ -f "$INIT_MARKER" ] && [ "$(cat "$INIT_MARKER")" = "$INIT_SIGNAL" ]; then
    INITIALIZED=true
elif [ "$DB_CONNECTION_VAL" = "sqlite" ] || [ "$DB_CONNECTION_VAL" = "sqlite-persistent" ]; then
    if [ -n "$DB_DATABASE_VAL" ] && [ -f "$DB_DATABASE_VAL" ] && [ -s "$DB_DATABASE_VAL" ]; then
        if sqlite3 "$DB_DATABASE_VAL" "SELECT name FROM sqlite_master WHERE type='table' AND name='migrations';" 2>/dev/null | grep -q "migrations"; then
            INITIALIZED=true
        fi
    fi
fi

if [ "$INITIALIZED" = "false" ]; then
    echo '🚀 Initializing Koel (composer koel:init)...'
    echo '⚠️  This runs only once. To reinitialize, run: docker exec koel-web-dev php artisan koel:init --no-interaction'
    composer koel:init -- --no-assets --no-composer --no-interaction --no-scheduler
else
    echo '✅ Koel is already initialized. Skipping koel:init to protect existing data.'
    echo 'ℹ️  To reinitialize, run: docker exec koel-web-dev php artisan koel:init --no-interaction'
fi
printf '%s\n' "$INIT_SIGNAL" > "$INIT_MARKER"

# Clear caches in development so changes are picked up without a restart
APP_ENV_VAL=$(grep '^APP_ENV=' "$APP_DIR/.env" 2>/dev/null | cut -d'=' -f2 | tr -d '"' || echo "production")
if [ "$APP_ENV_VAL" = "local" ] || [ "$APP_ENV_VAL" = "development" ]; then
    echo '🧹 Clearing Laravel caches for development...'
    php artisan config:clear 2>/dev/null || true
    php artisan view:clear 2>/dev/null || true
    php artisan route:clear 2>/dev/null || true
    php artisan cache:clear 2>/dev/null || true
fi

# Serve the production-style build and rebuild assets on change (no HMR dev server,
# which keeps CPU usage low with bind-mounted volumes).
echo '✅ Starting development server (production build in watch mode)...'
rm -f "$APP_DIR/public/hot"

# `vp build --watch` takes a moment to emit its first manifest; the initial request
# must not hit a missing manifest.
if [ ! -f "$APP_DIR/public/build/manifest.json" ]; then
    echo '📦 Building initial Vite manifest...'
    pnpm run build
fi

QUEUE_CONN=$(grep '^QUEUE_CONNECTION=' "$APP_DIR/.env" 2>/dev/null | cut -d'=' -f2 || echo "sync")
if [ "$QUEUE_CONN" = "sync" ]; then
    echo 'ℹ️  Queue connection is "sync"; skipping queue:listen to reduce CPU usage'
    exec concurrently -k -c "#93c5fd,#fdba74,#c4b5fd" \
        "php artisan serve --host=0.0.0.0 --port=8000" \
        "vp build --watch" \
        "vp build --watch --config vite.config.sw.js" \
        --names=server,build,build-sw \
        --restart-tries=3
else
    echo "ℹ️  Queue connection is \"$QUEUE_CONN\"; starting queue:listen"
    exec concurrently -k -c "#93c5fd,#c4b5fd,#fdba74,#a7f3d0" \
        "php artisan serve --host=0.0.0.0 --port=8000" \
        "php artisan queue:listen --tries=1 --sleep=3 --max-time=3600" \
        "vp build --watch" \
        "vp build --watch --config vite.config.sw.js" \
        --names=server,queue,build,build-sw \
        --restart-tries=3
fi
