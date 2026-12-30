#!/bin/sh
# W5UOK edit 2026-12-29: portable shell launcher for the independent PHP/OpenSSH terminal installer.
set -eu
if [ "$(id -u)" -ne 0 ]; then printf '%s\n' 'Use sudo sh terminal-install.sh' >&2; exit 1; fi
command -v php >/dev/null 2>&1 || { printf '%s\n' 'Install Debian php-cli first.' >&2; exit 1; }
terminal_package_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec php "$terminal_package_dir/terminal-install.php" "$@"
