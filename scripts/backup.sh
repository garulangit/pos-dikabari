#!/bin/sh
# Run inside a disposable application container. Only the archive goes to stdout.
set -eu
umask 077
db=/var/www/data/pos.sqlite
assets=/var/www/html/storage/app
exec 9>>/var/www/data/pos.lock
flock -n 9 || { echo 'Hentikan aplikasi terlebih dahulu.' >&2; exit 1; }
test -s "$db" && test -d "$assets/private" || { echo 'Data aplikasi tidak ditemukan.' >&2; exit 1; }
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
sqlite3 -readonly -bail "$db" ".backup '$tmp/pos.sqlite'"
result=$(sqlite3 -readonly -bail "$tmp/pos.sqlite" 'PRAGMA integrity_check; PRAGMA foreign_key_check; SELECT count(*) > 0 FROM migrations;')
test "$result" = "$(printf 'ok\n1')" || { echo 'Basis data gagal divalidasi.' >&2; exit 1; }
tar -czf - -C "$tmp" pos.sqlite -C "$assets" private
