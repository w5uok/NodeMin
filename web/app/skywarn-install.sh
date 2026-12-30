#!/bin/sh
# W5UOK edit 2026-12-29: optional NG installation; the main NodeMin installer never installs it automatically.
set -eu
export DEBIAN_FRONTEND=noninteractive
[ "$(id -u)" -eq 0 ] || { echo 'Use sudo sh skywarn-install.sh'; exit 1; }
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
command -v php >/dev/null || { echo 'Install PHP CLI first.'; exit 1; }
if [ "${1:-}" != '--uninstall' ] && [ "${1:-}" != '--restore-legacy' ]; then
    if ! php -r 'exit(extension_loaded("yaml") ? 0 : 1);'; then
        apt-get install -y php-yaml
    fi
fi
exec php "$script_dir/SkywarnInstall.php" "$@"
