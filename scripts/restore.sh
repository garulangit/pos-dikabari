#!/bin/sh
# Only restore trusted, authenticated backups into fresh volumes.
set -eu
umask 077
data=/var/www/data
assets=/var/www/html/storage/app/private
exec 9>>"$data/pos.lock"
flock -n 9 || { echo 'Hentikan aplikasi terlebih dahulu.' >&2; exit 1; }
existing=$(find "$data" "$assets" -mindepth 1 ! -path "$data/pos.lock" -print -quit)
test -z "$existing" || { echo 'Volume harus kosong. Pilih VOLUME_SET baru.' >&2; exit 1; }
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
tar --no-same-owner --no-same-permissions -xzf - -C "$tmp"
unexpected=$(find "$tmp" ! -type f ! -type d -print -quit)
test -z "$unexpected" && test -s "$tmp/pos.sqlite" && test -d "$tmp/private" || {
    echo 'Struktur cadangan tidak valid.' >&2
    exit 1
}
result=$(sqlite3 -readonly -bail "$tmp/pos.sqlite" 'PRAGMA integrity_check; PRAGMA foreign_key_check; SELECT count(*) > 0 FROM migrations;')
test "$result" = "$(printf 'ok\n1')" || { echo 'Basis data gagal divalidasi.' >&2; exit 1; }
cp -R "$tmp/private/." "$assets/"
cp "$tmp/pos.sqlite" "$data/pos.sqlite"
echo 'Basis data dan berkas berhasil dipulihkan.'
