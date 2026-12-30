#!/bin/sh
# W5UOK edit 2026-12-30: optional NodeMin plugin, disabled by default.
set -eu
plugin_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
exec /usr/bin/php "$plugin_dir/manage.php" install "$@"
