#!/bin/bash
# Atualiza o codigo, dependencias e migrations.
# Nao importa a base limpa, nao zera tabelas e nao apaga usuarios, saldos ou jogadas.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

for arg in "$@"; do
    case "$arg" in
        *fresh*|*wipe*|*seed*|*down*|*volume*|*reset*)
            echo "update.sh nao aceita opcoes que apagam dados."
            exit 1
            ;;
    esac
done

if [ ! -f "$ROOT/.install/installed" ] || [ ! -f "$ROOT/.env" ]; then
    echo "Nao ha uma instalacao concluida. Rode ./install.sh primeiro."
    exit 1
fi

if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
    echo "Docker Compose nao encontrado."
    exit 1
fi

echo "Atualizando containers sem mexer no volume do banco..."
docker compose up -d --build --no-recreate mysql
docker compose up -d --build

compose_run() {
    local service="$1"
    shift
    docker compose exec -T "$service" "$@"
}

echo "Instalando dependencias..."
compose_run site composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader
compose_run backoffice composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader
compose_run partners composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader

echo "Aplicando migrations novas. Tabelas e dados existentes sao mantidos."
compose_run site php artisan migrate --force --no-interaction
compose_run backoffice php artisan migrate --force --no-interaction
compose_run partners php artisan migrate --force --no-interaction

compose_run site php artisan view:clear || true
compose_run backoffice php artisan view:clear || true
compose_run partners php artisan view:clear || true
compose_run backoffice php artisan filament:assets || true

echo "Atualizacao concluida. Nenhum usuario, saldo ou historico foi apagado."
