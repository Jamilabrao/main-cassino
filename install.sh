#!/bin/bash
# Instala a plataforma num servidor novo.
# Pede dominio, nome do site, e-mail e senha do admin.
# Nao apaga uma base que ja esteja em uso. Se a instalacao ja comecou, use: ./install.sh --continue

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

if ! command -v docker >/dev/null 2>&1; then
    echo "Docker nao encontrado. Instale o Docker e tente de novo."
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    echo "Docker Compose nao encontrado."
    exit 1
fi

CONTINUE=0
if [ "${1:-}" = "--continue" ]; then
    CONTINUE=1
elif [ -n "${1:-}" ]; then
    echo "Uso: ./install.sh [--continue]"
    exit 1
fi

if [ "$CONTINUE" -eq 0 ] && docker volume inspect santobet_mysql >/dev/null 2>&1; then
    echo "Ja existe uma base neste servidor. O instalador nao apaga dados."
    echo "Para concluir uma instalacao interrompida, use: ./install.sh --continue"
    echo "Para atualizar uma instalacao pronta, use: ./update.sh"
    exit 1
fi

if [ "$CONTINUE" -eq 1 ] && [ ! -f "$ROOT/.env" ]; then
    echo "Nao ha uma instalacao para continuar. Rode ./install.sh sem argumentos."
    exit 1
fi

clean_domain() {
    local value="$1"
    value="${value#http://}"
    value="${value#https://}"
    value="${value%%/*}"
    value="${value%%:*}"
    printf '%s' "$value"
}

random_hex() {
    openssl rand -hex 24
}

app_key() {
    printf 'base64:%s' "$(openssl rand -base64 32 | tr -d '\n')"
}

write_laravel_env() {
    local file="$1"
    local app_name="$2"
    local app_url="$3"
    local app_key="$4"

    cat > "$file" <<EOF
APP_NAME="${app_name}"
APP_ENV=production
APP_KEY=${app_key}
APP_DEBUG=false
APP_TIMEZONE=America/Sao_Paulo
APP_URL=${app_url}

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=${MYSQL_DATABASE}
DB_USERNAME=${MYSQL_USER}
DB_PASSWORD=${MYSQL_PASSWORD}

SESSION_DRIVER=cookie
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_DRIVER=file
CACHE_PREFIX=

MAIL_MAILER=log
MAIL_FROM_ADDRESS="nao-responda@${SITE_DOMAIN}"
MAIL_FROM_NAME="\${APP_NAME}"

VITE_APP_NAME="\${APP_NAME}"
EOF
}

if [ "$CONTINUE" -eq 0 ]; then
    echo
    echo "Instalacao limpa. Nenhum usuario, saldo ou token antigo entra nesta base."
    echo

    read -r -p "Nome do site: " SITE_NAME
    read -r -p "Dominio do site (ex.: exemplo.com): " SITE_DOMAIN_RAW
    SITE_DOMAIN="$(clean_domain "$SITE_DOMAIN_RAW")"
    read -r -p "Dominio do admin [${SITE_DOMAIN:+admin.$SITE_DOMAIN}]: " ADMIN_DOMAIN_RAW
    read -r -p "Dominio dos afiliados [${SITE_DOMAIN:+afiliados.$SITE_DOMAIN}]: " PARTNERS_DOMAIN_RAW
    ADMIN_DOMAIN="$(clean_domain "${ADMIN_DOMAIN_RAW:-admin.$SITE_DOMAIN}")"
    PARTNERS_DOMAIN="$(clean_domain "${PARTNERS_DOMAIN_RAW:-afiliados.$SITE_DOMAIN}")"

    read -r -p "Nome do administrador: " ADMIN_NAME
    read -r -p "E-mail do administrador: " ADMIN_EMAIL
    read -r -s -p "Senha do administrador (minimo 8 caracteres): " ADMIN_PASSWORD
    echo
    read -r -s -p "Confirme a senha: " ADMIN_PASSWORD_CONFIRM
    echo

    if [ -z "$SITE_NAME" ] || [ -z "$SITE_DOMAIN" ] || [ -z "$ADMIN_DOMAIN" ] || [ -z "$PARTNERS_DOMAIN" ]; then
        echo "Nome e dominios sao obrigatorios."
        exit 1
    fi

    if ! [[ "$ADMIN_EMAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]]; then
        echo "E-mail invalido."
        exit 1
    fi

    if [ "${#ADMIN_PASSWORD}" -lt 8 ] || [ "$ADMIN_PASSWORD" != "$ADMIN_PASSWORD_CONFIRM" ]; then
        echo "A senha precisa ter 8 caracteres ou mais e ser igual nos dois campos."
        exit 1
    fi

    if [[ "$SITE_DOMAIN" == "localhost" || "$SITE_DOMAIN" =~ ^[0-9.]+$ ]]; then
        USE_HTTPS=n
        SITE_URL="http://127.0.0.1:8081"
        ADMIN_URL="http://127.0.0.1:8082"
        PARTNERS_URL="http://127.0.0.1:8083"
        COMPOSE_PROFILES=""
    else
        SITE_URL="https://${SITE_DOMAIN}"
        ADMIN_URL="https://${ADMIN_DOMAIN}"
        PARTNERS_URL="https://${PARTNERS_DOMAIN}"
        read -r -p "Ativar HTTPS automatico com Caddy? Os dominios precisam apontar para este servidor [s/N]: " USE_HTTPS
        USE_HTTPS="${USE_HTTPS:-n}"
        if [[ "$USE_HTTPS" =~ ^[sS]$ ]]; then
            COMPOSE_PROFILES="https"
        else
            COMPOSE_PROFILES=""
        fi
    fi

    MYSQL_DATABASE="casino"
    MYSQL_USER="casino"
    MYSQL_PASSWORD="$(random_hex)"
    MYSQL_ROOT_PASSWORD="$(random_hex)"
    TENANT_TOKEN="$(random_hex)"
    SITE_APP_KEY="$(app_key)"
    ADMIN_APP_KEY="$(app_key)"
    PARTNERS_APP_KEY="$(app_key)"

    cat > "$ROOT/.env" <<EOF
MYSQL_DATABASE=${MYSQL_DATABASE}
MYSQL_USER=${MYSQL_USER}
MYSQL_PASSWORD=${MYSQL_PASSWORD}
MYSQL_ROOT_PASSWORD=${MYSQL_ROOT_PASSWORD}
SITE_URL=${SITE_URL}
ADMIN_URL=${ADMIN_URL}
PARTNERS_URL=${PARTNERS_URL}
SITE_DOMAIN=${SITE_DOMAIN}
ADMIN_DOMAIN=${ADMIN_DOMAIN}
PARTNERS_DOMAIN=${PARTNERS_DOMAIN}
COMPOSE_PROFILES=${COMPOSE_PROFILES}
EOF

    write_laravel_env "$ROOT/santo/htdocs/santo.bet/.env" "$SITE_NAME" "$SITE_URL" "$SITE_APP_KEY"
    write_laravel_env "$ROOT/santo-backoffice/htdocs/backoffice.santo.bet/.env" "${SITE_NAME} Admin" "$ADMIN_URL" "$ADMIN_APP_KEY"
    write_laravel_env "$ROOT/santo-partners/htdocs/partners.santo.bet/.env" "${SITE_NAME} Afiliados" "$PARTNERS_URL" "$PARTNERS_APP_KEY"

    if [[ "$USE_HTTPS" =~ ^[sS]$ ]]; then
        cat > "$ROOT/docker/caddy/Caddyfile" <<EOF
${SITE_DOMAIN} {
	reverse_proxy site:80
}

${ADMIN_DOMAIN} {
	reverse_proxy backoffice:80
}

${PARTNERS_DOMAIN} {
	reverse_proxy partners:80
}
EOF
    fi

    mkdir -p "$ROOT/.install"
    cat > "$ROOT/.install/credenciais.txt" <<EOF
Site: ${SITE_URL}
Admin: ${ADMIN_URL}/admin
Afiliados: ${PARTNERS_URL}/app
E-mail do admin: ${ADMIN_EMAIL}
Senha do admin: ${ADMIN_PASSWORD}
Chave da API externa: ${TENANT_TOKEN}
EOF
    chmod 600 "$ROOT/.install/credenciais.txt"
    printf '%s\n' "$SITE_NAME" > "$ROOT/.install/site-name"
else
    set -a
    # shellcheck disable=SC1091
    source "$ROOT/.env"
    set +a
    SITE_NAME="$(cat "$ROOT/.install/site-name" 2>/dev/null || echo Cassino)"
    if [ ! -f "$ROOT/.install/credenciais.txt" ]; then
        echo "A instalacao anterior nao guardou as credenciais. Rode a instalacao num volume novo."
        exit 1
    fi
    ADMIN_EMAIL="$(sed -n 's/^E-mail do admin: //p' "$ROOT/.install/credenciais.txt")"
    ADMIN_PASSWORD="$(sed -n 's/^Senha do admin: //p' "$ROOT/.install/credenciais.txt")"
    TENANT_TOKEN="$(sed -n 's/^Chave da API externa: //p' "$ROOT/.install/credenciais.txt")"
    ADMIN_NAME="Admin"
    SITE_URL="${SITE_URL:-http://127.0.0.1:8081}"
fi

echo
echo "Subindo os containers. A primeira vez instala as dependencias e pode demorar."
docker compose up -d --build --wait

wait_vendor() {
    local service="$1"
    local attempt
    for attempt in $(seq 1 180); do
        if docker compose exec -T "$service" sh -c "test -f /var/www/html/vendor/autoload.php"; then
            return 0
        fi
        sleep 5
    done
    echo "As dependencias de ${service} nao ficaram prontas a tempo."
    exit 1
}

wait_vendor site
wait_vendor backoffice
wait_vendor partners

copy_bootstrap() {
    local service="$1"
    local container
    container="$(docker compose ps -q "$service")"
    docker cp "$ROOT/docker/install/bootstrap.php" "${container}:/tmp/bootstrap.php"
}

copy_bootstrap site
copy_bootstrap backoffice
copy_bootstrap partners

docker compose exec -T site php /tmp/bootstrap.php mark-migrations
docker compose exec -T backoffice php /tmp/bootstrap.php mark-migrations
docker compose exec -T partners php /tmp/bootstrap.php mark-migrations

export ADMIN_EMAIL ADMIN_PASSWORD ADMIN_NAME SITE_NAME SITE_URL TENANT_TOKEN
if ! docker compose exec -T \
    -e ADMIN_EMAIL -e ADMIN_PASSWORD -e ADMIN_NAME -e SITE_NAME -e SITE_URL -e TENANT_TOKEN \
    site php /tmp/bootstrap.php admin; then
    if [ "$CONTINUE" -eq 1 ]; then
        echo "O administrador ja existia. Nada foi apagado."
    else
        echo "Nao foi possivel criar o administrador."
        exit 1
    fi
fi

docker compose exec -T site php artisan view:clear || true
docker compose exec -T backoffice php artisan view:clear || true
docker compose exec -T partners php artisan view:clear || true

date -u +"%Y-%m-%dT%H:%M:%SZ" > "$ROOT/.install/installed"
VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION")"
printf '%s\n' "$VERSION" > "$ROOT/.install/version"

echo
echo "Instalacao concluida. Versao ${VERSION}."
echo "Site: ${SITE_URL}"
echo "Admin: ${ADMIN_URL:-$SITE_URL}/admin"
echo "Afiliados: ${PARTNERS_URL:-$SITE_URL}/app"
echo "E-mail do admin: ${ADMIN_EMAIL}"
echo "A senha e a chave da API externa ficaram em .install/credenciais.txt"
echo "Apague esse arquivo depois de guardar os dados."
echo
echo "Antes de abrir jogos de verdade, cadastre no admin as credenciais do provedor e do gateway."
echo "Atualizacoes futuras: ./update.sh"
