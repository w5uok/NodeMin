#!/bin/sh
# W5UOK edit 2026-12-30: remove only NodeMin Digital Voice files.
set -eu
plugin_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
exec /usr/bin/php "$plugin_dir/manage.php" uninstall "$@"
