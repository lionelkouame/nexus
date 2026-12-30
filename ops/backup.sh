#!/usr/bin/env bash
# Encrypted backup of the production data: the database and the uploaded images.
# Run it on the server, from the directory of the project. See docs/backups.md.
#
#   BACKUP_RECIPIENT   age public key (age1...). The private key stays OFF the server.
#   BACKUP_DIRECTORY   where the files are written (default: /var/backups/adess)
#   BACKUP_REMOTE      rclone destination, such as "coffre:adess". Without it, nothing leaves the server.
#   BACKUP_KEEP_DAYS   local files older than this are deleted (default: 7)
#   BACKUP_ENV_FILE    settings of the production (default: .env.prod.local)
set -euo pipefail
umask 077

: "${BACKUP_RECIPIENT:?the age public key is required, see docs/backups.md}"
directory=${BACKUP_DIRECTORY:-/var/backups/adess}
keep=${BACKUP_KEEP_DAYS:-7}
compose=(docker compose --env-file "${BACKUP_ENV_FILE:-.env.prod.local}" -f compose.yaml -f compose.prod.yaml)

mkdir -p "$directory"
work=$(mktemp -d "$directory/.current.XXXXXX")
trap 'rm -rf "$work"' EXIT
name="adess-$(date -u +%Y%m%dT%H%M%SZ)"

# The database first: an image is never changed once stored, so every image the dump knows is still there.
# Nothing is written in clear: each stream is encrypted on the fly, and any failure stops the script.
# shellcheck disable=SC2016 # the variables are those of the container
"${compose[@]}" exec -T database sh -c 'pg_dump --format=custom --username="$POSTGRES_USER" "$POSTGRES_DB"' |
	age --recipient "$BACKUP_RECIPIENT" --output "$work/$name.database.age"
"${compose[@]}" run --rm --no-deps -T --entrypoint tar php --create --file=- --directory=/app/var/media . |
	age --recipient "$BACKUP_RECIPIENT" --output "$work/$name.media.age"
(cd "$work" && sha256sum "$name.database.age" "$name.media.age" >"$name.sha256")

mv "$work/$name".* "$directory/"
find "$directory" -maxdepth 1 -type f -name 'adess-*' -mtime "+$keep" -delete
echo "Backup written: $directory/$name.*"

if [ -z "${BACKUP_REMOTE:-}" ]; then
	echo "WARNING: BACKUP_REMOTE is not set, this backup is only on this server." >&2
	exit 0
fi
rclone copy "$directory" "$BACKUP_REMOTE" --include "$name.*"
rclone check "$directory" "$BACKUP_REMOTE" --include "$name.*" --one-way
echo "Backup copied to $BACKUP_REMOTE"
