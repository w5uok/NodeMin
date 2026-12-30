#!/bin/sh
# W5UOK edit 2026-12-29: portable shell launcher for the PHP installer.
set -eu

current_uid=$(id -u) || exit 1
if [ "$current_uid" -ne 0 ]; then
    printf '%s\n' 'Run this installer with sudo sh install.sh' >&2
    exit 1
fi

# W5UOK edit 2026-12-29: explicitly requested Debian dependency bootstrap can run before PHP exists.
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
if [ "${1:-}" = '--install-deps' ]; then
    sh "$script_dir/dependencies.sh" --install
    shift
fi

if ! command -v php >/dev/null 2>&1; then
    printf '%s\n' 'PHP CLI 8.2 or newer is required.' 'On Debian, install it with: sudo apt update && sudo apt install php-cli' >&2
    exit 1
fi

script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
if [ ! -f "$script_dir/install.php" ]; then
    printf '%s\n' 'Extract the complete NodeMin package first; install.php must be beside install.sh.' >&2
    exit 1
fi

exec php "$script_dir/install.php" "$@"
