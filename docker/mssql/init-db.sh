#!/usr/bin/env bash
# Applies database/*.sql to the SQL Server container (schema, stored
# procedures, app login, default users, optional demo data).
# Every script is idempotent, so this runs safely on each `docker compose up`.
set -euo pipefail

: "${MSSQL_SA_PASSWORD:?MSSQL_SA_PASSWORD is required (see .env)}"
: "${APP_DB_PASSWORD:?APP_DB_PASSWORD is required (see .env)}"
export DB_NAME="${DB_NAME:-CafeMarahuyoInventory}"
export APP_DB_USER="${APP_DB_USER:-cafe_app}"
export APP_DB_PASSWORD
DB_HOST="${DB_HOST:-db}"
SEED_DEMO_DATA="${SEED_DEMO_DATA:-true}"
SCRIPTS_DIR="${SCRIPTS_DIR:-/database}"

SQLCMD="${SQLCMD:-/opt/mssql-tools18/bin/sqlcmd}"
[ -x "$SQLCMD" ] || SQLCMD=/opt/mssql-tools/bin/sqlcmd

# Values are substituted into the SQL scripts, so keep them simple.
[[ "$DB_NAME" =~ ^[A-Za-z0-9_]+$ ]] || { echo "DB_NAME may only contain letters, digits and _" >&2; exit 1; }
[[ "$APP_DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || { echo "APP_DB_USER may only contain letters, digits and _" >&2; exit 1; }
case "$APP_DB_PASSWORD" in
  *"'"* | *'$('*) echo "APP_DB_PASSWORD must not contain a single quote or \$(" >&2; exit 1 ;;
esac

# The password is passed through SQLCMDPASSWORD so it does not appear in process listings.
export SQLCMDPASSWORD="$MSSQL_SA_PASSWORD"
sql() { "$SQLCMD" -S "$DB_HOST" -U sa -C -b -I "$@"; }

echo "Waiting for SQL Server at $DB_HOST..."
for attempt in $(seq 1 90); do
  if sql -Q "SET NOCOUNT ON; SELECT 1" -h -1 >/dev/null 2>&1; then
    break
  fi
  if [ "$attempt" -eq 90 ]; then
    echo "SQL Server did not become ready in time." >&2
    exit 1
  fi
  sleep 2
done

# After a restart an existing database is still being recovered for a few
# seconds; wait until it accepts connections before running the scripts.
for attempt in $(seq 1 60); do
  state=$(sql -h -1 -W -Q "SET NOCOUNT ON; SELECT CASE WHEN DB_ID(N'$DB_NAME') IS NULL THEN 'MISSING' ELSE CAST(DATABASEPROPERTYEX(N'$DB_NAME', 'Status') AS varchar(20)) END" 2>/dev/null | tr -d '[:space:]')
  if [ "$state" = "MISSING" ]; then
    break
  fi
  if [ "$state" = "ONLINE" ] && sql -d "$DB_NAME" -Q "SET NOCOUNT ON; SELECT 1" -h -1 >/dev/null 2>&1; then
    break
  fi
  if [ "$attempt" -eq 60 ]; then
    echo "Database $DB_NAME is not available (state: ${state:-unknown})." >&2
    exit 1
  fi
  sleep 2
done

# DB_NAME, APP_DB_USER and APP_DB_PASSWORD are read by sqlcmd from the
# environment as scripting variables, so the password is not on the command line.
run() {
  echo "==> $1"
  sql -i "$SCRIPTS_DIR/$1"
}

run 01_schema.sql
run 02_procedures.sql
run 03_security.sql
run 04_seed_users.sql
if [ "$SEED_DEMO_DATA" = "true" ]; then
  run 05_seed_demo.sql
else
  echo "==> Skipping demo data (SEED_DEMO_DATA=$SEED_DEMO_DATA)"
fi

echo "Database $DB_NAME is ready."
