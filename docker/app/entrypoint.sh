#!/bin/sh
# Punto de entrada común de la API y el Worker del stack endurecido.
# - Genera una APP_KEY local la primera vez y la conserva en el volumen de storage.
# - Aplica migraciones solo cuando RUN_MIGRATIONS=true (nunca las deshace).
set -eu

APP_KEY_FILE="${APP_KEY_FILE:-/var/www/html/storage/app/.app-key}"

if [ -z "${APP_KEY:-}" ]; then
    if [ -s "$APP_KEY_FILE" ]; then
        APP_KEY="$(cat "$APP_KEY_FILE")"
    else
        command -v flock >/dev/null 2>&1 || {
            echo 'entrypoint: flock es necesario para generar APP_KEY sin carreras.' >&2
            exit 1
        }
        mkdir -p "$(dirname "$APP_KEY_FILE")"
        # flock sobre un descriptor: el kernel libera el bloqueo si el proceso
        # muere, así que nunca se borra un lock que pertenece a otro proceso.
        exec 9>"$APP_KEY_FILE.lock"
        # BusyBox flock no soporta -w: se reintenta sin borrar nunca el lock.
        tries=0
        until flock -n 9; do
            tries=$((tries + 1))
            if [ "$tries" -ge 300 ]; then
                echo 'entrypoint: no se pudo obtener el bloqueo de APP_KEY en 60s.' >&2
                exit 1
            fi
            sleep 0.2
        done
        if [ -s "$APP_KEY_FILE" ]; then
            APP_KEY="$(cat "$APP_KEY_FILE")"
        else
            APP_KEY="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
            tmp_key="$(mktemp "$APP_KEY_FILE.XXXXXX")"
            printf '%s' "$APP_KEY" > "$tmp_key"
            mv "$tmp_key" "$APP_KEY_FILE"
        fi
        flock -u 9
        exec 9>&-
    fi
    export APP_KEY
fi

# Descubre paquetes si bootstrap/cache está vacío (volumen nuevo).
if [ ! -f bootstrap/cache/packages.php ]; then
    php artisan package:discover --ansi >/dev/null
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${RUN_SEED:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec "$@"
