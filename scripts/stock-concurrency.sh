#!/usr/bin/env bash
#
# Harness REAL de concorrência para App\Actions\CreateMovement.
#
# Sobe dois processos PHP independentes (conexões MySQL próprias), sincroniza
# ambos por barreira de arquivo e dispara duas saídas de 7 ao mesmo tempo em um
# produto com saldo 10. Espera-se exatamente:
#   - 1 sucesso,
#   - 1 erro SALDO_INSUFICIENTE,
#   - 1 movimento de saída,
#   - saldo final 3 (nunca negativo).
#
# Usa um banco descartável (default estoquepro_concurrency), criado como root no
# container e removido no final. Nunca usa estoquepro nem estoquepro_test.
#
# Uso:
#   scripts/stock-concurrency.sh                 # 5 iterações
#   ITERATIONS=10 scripts/stock-concurrency.sh
#   KEEP_DB=1 scripts/stock-concurrency.sh       # mantém o banco para inspeção
#
# Requisitos: docker compose com o serviço db healthy, PHP + api/vendor.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TEST_DB="${TEST_DB:-estoquepro_concurrency}"
ITERATIONS="${ITERATIONS:-5}"
QUANTITY="${QUANTITY:-7}"
LOG_DIR="${LOG_DIR:-/tmp/opencode}"

# Segurança: este script DROPA o banco de teste; recuse qualquer outro nome.
if [ "$TEST_DB" != "estoquepro_concurrency" ]; then
    echo "recusando TEST_DB='$TEST_DB': use estoquepro_concurrency" >&2
    exit 2
fi

cd "$ROOT"

if ! docker compose ps db 2>/dev/null | grep -q '(healthy)'; then
    echo "serviço db não está healthy; rode: docker compose up -d db" >&2
    exit 1
fi

mkdir -p "$LOG_DIR"

# Credenciais lidas do próprio container (respeitam overrides do compose).
ROOT_PASSWORD="$(docker compose exec -T db printenv MYSQL_ROOT_PASSWORD | tr -d '\r')"
APP_DB_USER="$(docker compose exec -T db printenv MYSQL_USER | tr -d '\r')"

mysql_root() {
    docker compose exec -T -e MYSQL_PWD="$ROOT_PASSWORD" db mysql -uroot "$@"
}

cleanup() {
    local status=$?

    if [ "${KEEP_DB:-0}" = "1" ]; then
        echo "KEEP_DB=1: banco '$TEST_DB' mantido para inspeção."
        return
    fi

    mysql_root -e "DROP DATABASE IF EXISTS \`$TEST_DB\`;" >/dev/null 2>&1 || true
    mysql_root -e "REVOKE ALL PRIVILEGES ON \`$TEST_DB\`.* FROM '$APP_DB_USER'@'%';" >/dev/null 2>&1 || true

    if [ "$status" -eq 0 ]; then
        echo "Banco descartável '$TEST_DB' removido."
    else
        echo "Harness falhou (status=$status); banco '$TEST_DB' removido. Use KEEP_DB=1 para preservar." >&2
    fi
}

trap cleanup EXIT

echo "== preparando banco descartável '$TEST_DB' =="
mysql_root -e "
    DROP DATABASE IF EXISTS \`$TEST_DB\`;
    CREATE DATABASE \`$TEST_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    GRANT ALL PRIVILEGES ON \`$TEST_DB\`.* TO '$APP_DB_USER'@'%';
    FLUSH PRIVILEGES;
"

overall=0

for ((i = 1; i <= ITERATIONS; i++)); do
    echo
    echo "== iteração $i/$ITERATIONS =="

    (cd api && DB_DATABASE="$TEST_DB" php artisan migrate:fresh --force --no-interaction >/dev/null)

    setup_json="$(DB_DATABASE="$TEST_DB" php "$ROOT/scripts/concurrency/setup.php")"
    product_id="$(printf '%s' "$setup_json" | php -r '$j=json_decode(stream_get_contents(STDIN), true); echo (int) ($j["product_id"] ?? 0);')"
    user_id="$(printf '%s' "$setup_json" | php -r '$j=json_decode(stream_get_contents(STDIN), true); echo (int) ($j["user_id"] ?? 0);')"

    if [ "$product_id" -lt 1 ] || [ "$user_id" -lt 1 ]; then
        echo "setup falhou: $setup_json" >&2
        exit 1
    fi

    barrier_dir="$LOG_DIR/stock-concurrency-iter-$i"
    rm -rf "$barrier_dir"
    mkdir -p "$barrier_dir"

    w1_log="$LOG_DIR/stock-concurrency-$i-w1.log"
    w2_log="$LOG_DIR/stock-concurrency-$i-w2.log"

    DB_DATABASE="$TEST_DB" php "$ROOT/scripts/concurrency/movement-worker.php" \
        1 "$barrier_dir" "$product_id" "$user_id" "$QUANTITY" >"$w1_log" 2>&1 &
    p1=$!

    DB_DATABASE="$TEST_DB" php "$ROOT/scripts/concurrency/movement-worker.php" \
        2 "$barrier_dir" "$product_id" "$user_id" "$QUANTITY" >"$w2_log" 2>&1 &
    p2=$!

    # Espera os dois processos estarem prontos (conexão aberta e produto lido).
    for _ in $(seq 1 300); do
        if [ -f "$barrier_dir/ready-1" ] && [ -f "$barrier_dir/ready-2" ]; then
            break
        fi
        sleep 0.1
    done

    if [ ! -f "$barrier_dir/ready-1" ] || [ ! -f "$barrier_dir/ready-2" ]; then
        echo "barreira não sincronizou; abortando" >&2
        kill "$p1" "$p2" 2>/dev/null || true
        wait "$p1" 2>/dev/null || true
        wait "$p2" 2>/dev/null || true
        exit 1
    fi

    # Instante-alvo comum (400ms à frente): os dois processos partem juntos.
    start_at="$(awk -v t="$(date +%s.%N)" 'BEGIN { printf "%.6f", t + 0.4 }')"
    printf '%s\n' "$start_at" > "$barrier_dir/go"

    wait "$p1" || true
    wait "$p2" || true

    if DB_DATABASE="$TEST_DB" php "$ROOT/scripts/concurrency/verify.php" "$barrier_dir" "$product_id" \
        | tee "$LOG_DIR/stock-concurrency-$i-verify.log"; then
        echo "iteração $i: OK"
    else
        echo "iteração $i: FALHOU" >&2
        overall=1
    fi

    echo "logs: $w1_log | $w2_log"
done

if [ "$overall" -ne 0 ]; then
    echo
    echo "RESULTADO: harness FALHOU em pelo menos uma iteração." >&2
else
    echo
    echo "RESULTADO: $ITERATIONS/$ITERATIONS iterações passaram."
fi

exit "$overall"
