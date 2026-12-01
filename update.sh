#!/bin/bash
# Atualiza o codigo, dependencias e migrations.
# Nao importa a base limpa, nao zera tabelas e nao apaga usuarios, saldos ou jogadas.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

move_env_if_needed() {
    local old="$1"
    local new="$2"
    if [ -f "$old" ] && [ ! -f "$new" ]; then
        mkdir -p "$(dirname "$new")"
        mv "$old" "$new"
    fi
}

move_env_if_needed "$ROOT/santo/htdocs/santo.bet/.env" "$ROOT/home/.env"
move_env_if_needed "$ROOT/santo-backoffice/htdocs/backoffice.santo.bet/.env" "$ROOT/backoffice/.env"
move_env_if_needed "$ROOT/santo-partners/htdocs/partners.santo.bet/.env" "$ROOT/partners/.env"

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

if [ ! -f "$ROOT/VERSION" ]; then
    echo "Arquivo VERSION nao encontrado."
    exit 1
fi

VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION")"
PREVIOUS="$(tr -d '[:space:]' < "$ROOT/.install/version" 2>/dev/null || echo nenhuma)"
echo "Versao instalada: ${PREVIOUS}"
echo "Versao deste codigo: ${VERSION}"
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

printf '%s\n' "$VERSION" > "$ROOT/.install/version"
echo "Atualizacao concluida na versao ${VERSION}. Nenhum usuario, saldo ou historico foi apagado."
