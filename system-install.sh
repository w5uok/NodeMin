#!/bin/sh
# W5UOK edit 2026-12-29: PHP-first native System Manager setup, no Git or Python required.
set -eu
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec php "$script_dir/system-install.php" "$@"
