#!/bin/sh
# W5UOK edit 2026-12-29: optional SkywarnPlus-NG launcher.
set -eu
script_dir=$(CDPATH= cd -P -- "$(dirname -- "$0")" && pwd)
exec sh "$script_dir/web/app/skywarn-install.sh" "$@"
