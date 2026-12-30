#!/bin/sh
# W5UOK edit 2026-12-30: optional HTTPS prerequisites and protected Pi password verification.
set -eu
if [ "$(id -u)" -ne 0 ]; then printf '%s\n' 'Run: sudo sh https-install.sh [--uninstall]' >&2; exit 1; fi
case "${1:-}" in
  '') apt-get update; apt-get install -y certbot python3-certbot-apache pamtester ;;
  --uninstall) ;;
  *) printf '%s\n' 'Run: sudo sh https-install.sh [--uninstall]' >&2; exit 1 ;;
esac
exec /usr/bin/php "$(dirname "$0")/https-install.php" "$@"
