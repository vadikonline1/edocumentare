#!/bin/sh
# Generează în .env secretele care lipsesc: DB_PASSWORD, DB_ROOT_PASSWORD și APP_KEY.
# Valorile existente nu se schimbă, deci redeploy-ul păstrează aceleași parole.
# Rulează în containerul env-init din docker-compose.yml, cu proiectul montat la /workspace.
set -eu

ENV_FILE="${ENV_FILE:-/workspace/.env}"

if [ ! -f "$ENV_FILE" ]; then
    if [ -f /workspace/.env.example ]; then
        cp /workspace/.env.example "$ENV_FILE"
    else
        : > "$ENV_FILE"
    fi
    echo "Creat $ENV_FILE."
fi

# Scrie cheia doar dacă lipsește sau e goală.
set_if_missing() {
    key="$1"
    value="$2"
    if grep -qE "^${key}=.+" "$ENV_FILE"; then
        return 0
    fi
    sed -i "/^${key}=/d" "$ENV_FILE"
    printf '%s=%s\n' "$key" "$value" >> "$ENV_FILE"
    echo "Generat $key."
}

random_alnum() {
    tr -dc 'A-Za-z0-9' < /dev/urandom | head -c "$1"
}

set_if_missing DB_PASSWORD "$(random_alnum 40)"
set_if_missing DB_ROOT_PASSWORD "$(random_alnum 40)"
set_if_missing APP_KEY "base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"

# Containerul MySQL citește MYSQL_*; le ținem egale cu DB_*.
db_password=$(grep -E '^DB_PASSWORD=' "$ENV_FILE" | head -n1 | cut -d= -f2-)
db_root_password=$(grep -E '^DB_ROOT_PASSWORD=' "$ENV_FILE" | head -n1 | cut -d= -f2-)
set_if_missing MYSQL_PASSWORD "$db_password"
set_if_missing MYSQL_ROOT_PASSWORD "$db_root_password"
