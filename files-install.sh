#!/bin/sh
# W5UOK edit 2026-12-29: portable launcher for the native PHP file editor backend.
set -eu
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec php "$script_dir/files-install.php" "$@"
