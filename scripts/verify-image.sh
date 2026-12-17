#!/bin/sh
# Disposable containers, no published ports, no real mail, no mounts.
set -eu
umask 077
image=${1:?Provide an image tag}
key=$(openssl rand -base64 32)
export APP_KEY="base64:$key"
archive=$(mktemp)
trap 'rm -f "$archive"' EXIT
run_app() {
    docker run --rm --network none -i \
        -e APP_KEY -e APP_ENV=staging -e APP_URL=https://staging.dikabari.my.id \
        -e APP_DEBUG=false -e LOG_CHANNEL=stderr -e MAIL_MAILER=array \
        -e CACHE_STORE=file -e SESSION_DRIVER=file -e DB_CONNECTION=sqlite \
        -e DB_DATABASE=/var/www/data/pos.sqlite "$image" sh -euc "$1"
}
run_app '
    test "$(id -u)" -ne 0
    php --version >&2
    php -r "exit(PHP_VERSION_ID >= 80601 && PHP_VERSION_ID < 80700 ? 0 : 1);"
    php -m | grep -qx mbstring
    test ! -e .env
    test ! -e database/seeders
    test -s public/build/manifest.json
    test ! -w app
    test -w storage/framework/sessions
    php artisan migrate --force >&2
    test "$(sqlite3 "$DB_DATABASE" "PRAGMA journal_mode;")" = wal
    echo sample >storage/app/private/example
    flock -Fn /var/www/data/pos.lock apache2-foreground >&2 &
    server=$!
    for n in 1 2 3 4 5; do
        sleep 1
        curl -fsS http://127.0.0.1:8080/up >/dev/null && break
    done
    test "$(curl -sS -o /dev/null -w "%{http_code}" http://127.0.0.1:8080/up)" = 200
    for path in / /login /register; do
        curl -fsS -H "Host: staging.dikabari.my.id" -H "X-Forwarded-Proto: https" \
            "http://127.0.0.1:8080$path" > /tmp/check.html
        grep -q "https://staging.dikabari.my.id/build/assets/" /tmp/check.html
    done
    grep -q "name=\"business_name\"" /tmp/check.html
    if pos-backup >/dev/null; then exit 1; fi
    kill -WINCH "$server"
    wait "$server"
    pos-backup
' >"$archive"
run_app '
    pos-restore
    php artisan migrate:status
    test "$(cat storage/app/private/example)" = sample
    if pos-restore </dev/null; then exit 1; fi
' <"$archive"
