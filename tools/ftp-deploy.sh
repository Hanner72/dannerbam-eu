#!/usr/bin/env bash
# Lädt alle Programmdateien (= alles, was in Git versioniert ist) per FTP auf den Server.
# Gedacht für die Erstinstallation – danach Updates über Admin → System-Update / Webhook.
#
#   tools/ftp-deploy.sh            alle Dateien hochladen
#   tools/ftp-deploy.sh --dry-run  nur anzeigen
set -euo pipefail
cd "$(dirname "$0")/.."

ENV_FILE=tools/ftp.env
[[ -f $ENV_FILE ]] || { echo "Fehlt: $ENV_FILE (Vorlage: tools/ftp.env.example)"; exit 1; }
# shellcheck disable=SC1090
source "$ENV_FILE"
: "${FTP_HOST:?}" "${FTP_USER:?}" "${FTP_PASS:?}"
FTP_DIR="${FTP_DIR:-/}"; FTP_DIR="/${FTP_DIR#/}"; FTP_DIR="${FTP_DIR%/}"
DRY=0; [[ "${1:-}" == "--dry-run" ]] && DRY=1

# Zugangsdaten über netrc statt Kommandozeile (nicht in der Prozessliste sichtbar)
NETRC=$(mktemp); trap 'rm -f "$NETRC"' EXIT; chmod 600 "$NETRC"
printf 'machine %s login %s password %s\n' "$FTP_HOST" "$FTP_USER" "$FTP_PASS" > "$NETRC"
SSL_OPT=(); [[ "${FTP_SSL:-1}" == "1" ]] && SSL_OPT=(--ssl-reqd)

mapfile -t FILES < <(git ls-files)
echo "→ ${#FILES[@]} Dateien nach ftp://$FTP_HOST$FTP_DIR/"
n=0
for f in "${FILES[@]}"; do
    n=$((n+1))
    printf '[%3d/%d] %s\n' "$n" "${#FILES[@]}" "$f"
    (( DRY )) && continue
    curl -sS --fail --netrc-file "$NETRC" "${SSL_OPT[@]}" --ftp-create-dirs --retry 2 \
        -T "$f" "ftp://$FTP_HOST$FTP_DIR/$f"
done
echo "✓ Fertig. Jetzt https://<domain>/install.php aufrufen."
