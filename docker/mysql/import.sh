#!/bin/bash
set -euo pipefail

DB="${MARIADB_DATABASE:-santobet}"

existing="$(mariadb --protocol=socket -u root -p"${MARIADB_ROOT_PASSWORD}" -N -e "SHOW TABLES FROM \`${DB}\` LIKE 'users';" || true)"
if [ -n "$existing" ]; then
    echo "Base ${DB} ja existe. A importacao inicial foi ignorada e nenhum dado foi apagado."
    exit 0
fi

echo "Importando estrutura limpa (sem usuarios, saldos, jogadas ou tokens)..."
mariadb --protocol=socket -u root -p"${MARIADB_ROOT_PASSWORD}" "$DB" \
    --init-command="SET FOREIGN_KEY_CHECKS=0; SET UNIQUE_CHECKS=0; SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';" \
    < /sql/schema.sql
mariadb --protocol=socket -u root -p"${MARIADB_ROOT_PASSWORD}" "$DB" \
    --init-command="SET FOREIGN_KEY_CHECKS=0; SET UNIQUE_CHECKS=0;" \
    < /sql/seed-catalog.sql
mariadb --protocol=socket -u root -p"${MARIADB_ROOT_PASSWORD}" "$DB" \
    --init-command="SET FOREIGN_KEY_CHECKS=0;" \
    < /sql/seed-base.sql
echo "Base inicial pronta."
