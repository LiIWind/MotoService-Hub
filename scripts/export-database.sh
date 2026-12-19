#!/bin/sh
# Zapisuje schemat i dane do exports/database.sql. Działa w kontenerze db:
#   docker compose exec db sh -c 'sh /scripts/export-database.sh'
set -eu

# Najpierw plik tymczasowy, żeby przerwany eksport nie zepsuł poprzedniego
pg_dump --no-owner --no-privileges --username="$POSTGRES_USER" --file=/tmp/database.sql "$POSTGRES_DB"
cp /tmp/database.sql /exports/database.sql
rm /tmp/database.sql

echo "Zapisano exports/database.sql"
