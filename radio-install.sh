#!/bin/sh
# W5UOK edit 2026-12-29: portable launcher for the PHP IAX2 radio installer.
set -eu
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec php "$script_dir/radio-install.php" "$@"
