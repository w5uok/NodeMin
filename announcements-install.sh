#!/bin/sh
# W5UOK edit 2026-12-30: portable native PHP voice backend launcher.
set -eu
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec php "$script_dir/announcements-install.php" "$@"
