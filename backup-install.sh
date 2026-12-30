#!/bin/sh
# W5UOK edit 2026-12-30: Debian PHP ZIP prerequisite, no Python application and no radio changes.
set -eu
if [ "$(id -u)" -ne 0 ]; then printf '%s\n' 'Run sudo sh backup-install.sh [--uninstall]' >&2; exit 1; fi
if [ "$#" -gt 1 ]; then exit 1; fi
case "${1:-}" in
  '') apt-get update; apt-get install -y php-zip ;;
  --uninstall) ;;
  *) printf '%s\n' 'Unknown option' >&2; exit 1 ;;
esac
exec /usr/bin/php "$(dirname "$0")/backup-install.php" "$@"
