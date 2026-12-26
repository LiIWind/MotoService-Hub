#!/bin/sh
# Zapisuje schemat i dane do exports/database.sql. Działa w kontenerze db:
#   docker compose exec db sh -c 'sh /scripts/export-database.sh'
set -eu

# Aplikacja zapisuje konta. Publiczny eksport zawsze odtwarzamy z plików SQL.
file=$(mktemp /tmp/motoservice_export_XXXXXXXX)
database=${file##*/}
trap 'rm -f "$file"' EXIT
createdb -U "$POSTGRES_USER" "$database"
# Sprzątamy wyłącznie bazę, którą udało się utworzyć w tym uruchomieniu.
trap 'rm -f "$file"; dropdb -U "$POSTGRES_USER" "$database"' EXIT
for script in /docker-entrypoint-initdb.d/*.sql; do
    psql -X -q -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$database" -f "$script"
done

counts=$(psql -XAt -U "$POSTGRES_USER" -d "$database" -c 'SELECT count(*), count(password_hash) FROM users')
if [ "$counts" != '16|0' ]; then
    echo "Nieoczekiwane konta lub hashe w danych demo." >&2
    exit 1
fi

pg_dump --no-owner --no-privileges --username="$POSTGRES_USER" --file="$file" "$database"
cp "$file" /exports/database.sql

echo "Zapisano exports/database.sql"
