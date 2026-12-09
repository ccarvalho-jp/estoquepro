#!/usr/bin/env bash
# Cria o banco de testes (${MYSQL_DATABASE}_test) e concede acesso ao usuário
# da aplicação. Executado uma única vez pelo entrypoint do MySQL na
# inicialização de um volume novo. Idempotente: pode rodar novamente sem erro.
set -euo pipefail

: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD precisa estar definido}"
: "${MYSQL_DATABASE:?MYSQL_DATABASE precisa estar definido}"
: "${MYSQL_USER:?MYSQL_USER precisa estar definido}"

TEST_DB="${MYSQL_DATABASE}_test"

echo "[init] criando banco de testes '${TEST_DB}' e concedendo acesso a '${MYSQL_USER}'"

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${TEST_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${TEST_DB}\`.* TO '${MYSQL_USER}'@'%';
FLUSH PRIVILEGES;
SQL

echo "[init] banco de testes '${TEST_DB}' pronto"
