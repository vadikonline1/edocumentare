#!/bin/sh
# Încarcă secretele scrise de env-init în volumul /run/secrets, apoi pornește imaginea PHP
# obișnuită. Fără fișier, containerul oprește pornirea, ca să nu pornească fără parolă.
set -eu

if [ ! -f /run/secrets/app.env ]; then
    echo "Lipsește /run/secrets/app.env. Rulează serviciul env-init." >&2
    exit 1
fi

. /run/secrets/app.env
exec docker-php-entrypoint "$@"
