#!/usr/bin/env bash
# Regenera database/dinahosting/esquema-mysql.sql a partir de las migraciones del proyecto.
#
# Para qué sirve: en un hosting sin consola (solo FTP + phpMyAdmin) no se puede ejecutar
# «php artisan migrate». Este fichero se importa en phpMyAdmin y deja la base de datos igual que
# las migraciones, con la tabla `migrations` rellena para poder usar artisan más adelante.
#
# Hay que volver a generarlo cada vez que se añada o cambie una migración (un test de Pest avisa
# si se queda desfasado). Necesita un MySQL/MariaDB local VACÍO y PHP con pdo_mysql:
#
#   DB_HOST=127.0.0.1 DB_DATABASE=selecto DB_USERNAME=root DB_PASSWORD=... \
#       bash scripts/dinahosting/generar-esquema-sql.sh
set -euo pipefail
cd "$(dirname "$0")/../.."

: "${DB_DATABASE:?Indica DB_DATABASE (una base de datos local vacía)}"
: "${DB_USERNAME:?Indica DB_USERNAME}"
export DB_CONNECTION=mysql DB_HOST="${DB_HOST:-127.0.0.1}" DB_PORT="${DB_PORT:-3306}" DB_PASSWORD="${DB_PASSWORD:-}" APP_ENV=local

DUMP="$(command -v mariadb-dump || command -v mysqldump)"
SALIDA=database/dinahosting/esquema-mysql.sql
CONEXION=(-h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" ${DB_PASSWORD:+-p"$DB_PASSWORD"})

php artisan migrate:fresh --force

{
  echo "-- Esquema de Selecto Asesores para MySQL/MariaDB (generado con scripts/dinahosting/generar-esquema-sql.sh)."
  echo "-- Se importa UNA vez en phpMyAdmin (pestaña «Importar») con la base de datos ya seleccionada."
  echo "-- Crea las tablas vacías y deja anotadas las migraciones ya aplicadas. No contiene usuarios ni datos."
  echo "SET FOREIGN_KEY_CHECKS=0;"
  "$DUMP" "${CONEXION[@]}" --no-data --compact --skip-add-drop-table --no-tablespaces "$DB_DATABASE"
  "$DUMP" "${CONEXION[@]}" --no-create-info --compact --no-tablespaces "$DB_DATABASE" migrations
  echo "SET FOREIGN_KEY_CHECKS=1;"
} > "$SALIDA"

# Quita las líneas de modo de compatibilidad propias de MariaDB, que MySQL no necesita.
sed -i '/^\/\*M!/d;/^\/\*!999999/d' "$SALIDA"

echo "Generado $SALIDA ($(wc -l < "$SALIDA") líneas, $(grep -c '^CREATE TABLE' "$SALIDA") tablas)"
