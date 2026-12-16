#!/bin/sh
# Încarcă setările scrise de env-init (/run/secrets/app.env, o copie a .env) și apoi pornește
# imaginea PHP obișnuită. Compose citește env_file la crearea containerelor, deci fișierul
# nu poate fi folosit ca env_file. Variabilele deja setate de Compose (ex. DB_CONNECTION=mysql)
# nu sunt suprascrise de valorile din .env.
set -eu

ENV_SOURCE=/run/secrets/app.env

if [ ! -f "$ENV_SOURCE" ]; then
    echo "Lipsește $ENV_SOURCE. Rulează serviciul env-init." >&2
    exit 1
fi

while IFS= read -r line || [ -n "$line" ]; do
    case "$line" in
        ''|'#'*) continue ;;
    esac

    key=${line%%=*}
    value=${line#*=}

    case "$key" in
        ''|[0-9]*|*[!A-Za-z0-9_]*) continue ;;
    esac

    if eval "[ -n \"\${$key+x}\" ]"; then
        continue
    fi

    case "$value" in
        \"*\") value=${value#\"}; value=${value%\"} ;;
        \'*\') value=${value#\'}; value=${value%\'} ;;
    esac

    export "$key=$value"
done < "$ENV_SOURCE"

exec docker-php-entrypoint "$@"
