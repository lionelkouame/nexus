#!/usr/bin/env bash
# Replaces the database and the uploaded images with those of a backup. See docs/backups.md.
#
#   ops/restore.sh <directory>/adess-<date> <file of the age private key>
#
# Everything recorded since the backup is lost: the script asks for the name of the backup first.
set -euo pipefail

[ $# -eq 2 ] || {
	echo "Usage: ops/restore.sh <directory>/adess-<date> <age private key file>" >&2
	exit 2
}
backup=$1
key=$2
name=$(basename "$backup")
compose=(docker compose --env-file "${BACKUP_ENV_FILE:-.env.prod.local}" -f compose.yaml -f compose.prod.yaml)

(cd "$(dirname "$backup")" && sha256sum --check "$name.sha256")
# The whole files are decrypted once before anything is touched: a wrong key stops here.
age --decrypt --identity "$key" "$backup.database.age" >/dev/null
age --decrypt --identity "$key" "$backup.media.age" >/dev/null

echo "The current database and images will be REPLACED by $name."
read -r -p "Type the name of the backup to go on: " answer
[ "$answer" = "$name" ] || {
	echo "Nothing was changed." >&2
	exit 1
}

"${compose[@]}" stop php scheduler
"${compose[@]}" up --detach --wait database
# shellcheck disable=SC2016 # the variables are those of the container
"${compose[@]}" exec -T database sh -c 'dropdb --force --if-exists --username="$POSTGRES_USER" --maintenance-db=template1 "$POSTGRES_DB" && createdb --username="$POSTGRES_USER" --maintenance-db=template1 "$POSTGRES_DB"'
# shellcheck disable=SC2016
age --decrypt --identity "$key" "$backup.database.age" |
	"${compose[@]}" exec -T database sh -c 'pg_restore --exit-on-error --no-owner --username="$POSTGRES_USER" --dbname="$POSTGRES_DB"'
"${compose[@]}" run --rm --no-deps -T --entrypoint find php /app/var/media -mindepth 1 -delete
age --decrypt --identity "$key" "$backup.media.age" |
	"${compose[@]}" run --rm --no-deps -T --entrypoint tar php --extract --file=- --directory=/app/var/media --no-same-owner --no-overwrite-dir

echo "Restored. Start the version of the application that matches this backup, then check it:"
echo "  ${compose[*]} up --detach --wait"
