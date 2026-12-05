#!/usr/bin/env bash
# Regenera database/dinahosting/esquema-postgres.sql a partir de las migraciones del proyecto.
#
# Para qué sirve: en un hosting sin consola (solo FTP + una herramienta web de bases de datos)
# no se puede ejecutar «php artisan migrate». Este fichero se importa desde esa herramienta
# (phpPgAdmin, Adminer, pgAdmin…) y deja la base de datos igual que las migraciones, con la tabla
# `migrations` rellena para poder usar artisan más adelante. Es el equivalente PostgreSQL de
# generar-esquema-sql.sh (MySQL).
#
# Hay que volver a generarlo cada vez que se añada o cambie una migración (un test de Pest avisa
# si se queda desfasado). Necesita un PostgreSQL local con una base de datos VACÍA, PHP con
# pdo_pgsql y pg_dump:
#
#   DB_HOST=127.0.0.1 DB_DATABASE=selecto DB_USERNAME=postgres DB_PASSWORD=... \
#       bash scripts/dinahosting/generar-esquema-postgres.sh
#
# ¡Ojo!: ejecuta «migrate:fresh», que BORRA todo lo que haya en esa base de datos.
set -euo pipefail
cd "$(dirname "$0")/../.."

: "${DB_DATABASE:?Indica DB_DATABASE (una base de datos local vacía)}"
: "${DB_USERNAME:?Indica DB_USERNAME}"
export DB_CONNECTION=pgsql DB_HOST="${DB_HOST:-127.0.0.1}" DB_PORT="${DB_PORT:-5432}" DB_PASSWORD="${DB_PASSWORD:-}" APP_ENV=local
export PGPASSWORD="$DB_PASSWORD"

SALIDA=database/dinahosting/esquema-postgres.sql
CONEXION=(-h "$DB_HOST" -p "$DB_PORT" -U "$DB_USERNAME")

php artisan migrate:fresh --force

{
  pg_dump "${CONEXION[@]}" --schema-only --no-owner --no-privileges --no-comments "$DB_DATABASE"
  pg_dump "${CONEXION[@]}" --data-only --inserts --no-owner --no-privileges --table=migrations "$DB_DATABASE"
} | sed \
      -e '/^\\\(un\)\{0,1\}restrict /d' \
      -e '/^SET /d' \
      -e "/^SELECT pg_catalog.set_config('search_path'/d" \
      -e '/^--/d' \
  | cat -s > "$SALIDA.tmp"
# Se quitan: las órdenes propias de psql (\restrict, que añaden las versiones recientes de pg_dump),
# los SET de sesión y los comentarios, para que cualquier herramienta web pueda importarlo.

{
  echo "-- Esquema de Selecto Asesores para PostgreSQL (generado con scripts/dinahosting/generar-esquema-postgres.sh)."
  echo "-- Se importa UNA vez desde la herramienta de PostgreSQL de tu hosting (pestaña «SQL» o «Importar»),"
  echo "-- con la base de datos ya seleccionada. Crea las tablas vacías en el esquema «public» y deja anotadas"
  echo "-- las migraciones ya aplicadas. No contiene usuarios ni datos."
  cat "$SALIDA.tmp"
} > "$SALIDA"
rm -f "$SALIDA.tmp"

echo "Generado $SALIDA ($(wc -l < "$SALIDA") líneas, $(grep -c '^CREATE TABLE' "$SALIDA") tablas)"
