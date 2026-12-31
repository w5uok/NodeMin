#!/bin/sh
# Copyright (C) 2026 W5UOK. SPDX-License-Identifier: GPL-3.0-or-later
# Standalone downloader for the complete, published NodeMin beta.3 package.
set -eu
umask 077

case "${1:-}" in
    --help|-h)
        printf '%s\n' 'Usage: sh setup.sh' \
            'Installs NodeMin beta.3, Web Radio and Terminal together on ASL3/Debian.' \
            'Asks before starting; sudo and NodeMin prompt for passwords when needed.'
        exit 0 ;;
    '') [ "$#" -eq 0 ] || { printf '%s\n' 'Unexpected argument.' >&2; exit 2; } ;;
    *) printf '%s\n' 'Usage: sh setup.sh' >&2; exit 2 ;;
esac

install_dir=''
finish() {
    result=$1
    trap - 0
    if [ -n "$install_dir" ]; then
        printf '\nPackage and installer files retained at: %s\n' "$install_dir"
    fi
    if [ "$result" -ne 0 ]; then
        printf '%s\n' 'Setup stopped. Review the error above before trying again.' >&2
    fi
    exit "$result"
}
trap 'finish $?' 0
trap 'exit 130' INT
trap 'exit 143' TERM

[ -f /etc/debian_version ] && command -v apt-get >/dev/null 2>&1 || {
    printf '%s\n' 'This installer requires Debian with an existing ASL3 installation.' >&2
    exit 1
}
for tool in id mktemp sha256sum; do
    command -v "$tool" >/dev/null 2>&1 || {
        printf 'Required Debian tool is missing: %s\n' "$tool" >&2
        exit 1
    }
done
current_uid=$(id -u)
as_root() {
    if [ "$current_uid" -eq 0 ]; then "$@"; else sudo "$@"; fi
}
if [ "$current_uid" -ne 0 ] && ! command -v sudo >/dev/null 2>&1; then
    printf '%s\n' 'sudo is required. Ask the Pi administrator to run this script.' >&2
    exit 1
fi

printf '%s\n' 'NodeMin beta.3 setup (setup revision 2)' \
    'This installs NodeMin, Web Radio and Terminal together on your ASL3 Pi.' \
    'Required Debian packages may be installed. Existing NodeMin accounts and' \
    'settings are handled by the packaged installer and its update guards.' \
    'Use a test node first. HTTPS must already be configured for browser login.'
printf 'Continue with installation? [y/N] '
if ! IFS= read -r answer; then
    printf '\n%s\n' 'No answer received. Download this script and run it with sh setup.sh.' >&2
    exit 1
fi
case "$answer" in
    y|Y|yes|YES|Yes) ;;
    *) printf '%s\n' 'Installation cancelled.'; exit 0 ;;
esac
if [ "$current_uid" -ne 0 ]; then
    printf '%s\n' 'Authorizing installation. Enter your Pi sudo password if prompted.'
    sudo -v
fi

# Only bootstrap missing download tools; the packaged installer handles PHP
# and the complete application dependencies after archive verification.
set --
command -v curl >/dev/null 2>&1 || set -- "$@" curl
command -v unzip >/dev/null 2>&1 || set -- "$@" unzip
[ -s /etc/ssl/certs/ca-certificates.crt ] || set -- "$@" ca-certificates
if [ "$#" -gt 0 ]; then
    as_root apt-get update
    as_root apt-get install -y "$@"
fi
command -v curl >/dev/null 2>&1 && command -v unzip >/dev/null 2>&1 || {
    printf '%s\n' 'Download tools were not installed successfully.' >&2
    exit 1
}

install_dir=$(mktemp -d "${HOME:?Home directory is required}/nodemin-beta3.XXXXXX")
archive='nodemin-0.2.0-beta.3.zip'
printf '\n%s\n' 'Downloading and verifying the complete NodeMin beta.3 package...'
curl --fail --location --show-error --proto '=https' --proto-redir '=https' \
    --tlsv1.2 --connect-timeout 20 --max-time 180 --retry 2 \
    --output "$install_dir/$archive" \
    'https://raw.githubusercontent.com/w5uok/NodeMin/main/downloads/nodemin-0.2.0-beta.3.zip'
(
    cd "$install_dir"
    printf '%s\n' '991f98c2a93c3dd8c0095ffef7d4ca23b58ce9907b54b58ca238506712fe95c8  nodemin-0.2.0-beta.3.zip' | sha256sum -c -
)
unzip -q "$install_dir/$archive" -d "$install_dir"
cd "$install_dir/nodemin"
for file in install.sh install.php dependencies.sh radio-install.sh terminal-install.sh; do
    [ -f "$file" ] && [ ! -L "$file" ] || {
        printf 'The verified package is missing an installer file: %s\n' "$file" >&2
        exit 1
    }
done
printf '\n%s\n' 'Step 1 of 3: Installing the NodeMin dashboard and dependencies...'
as_root /bin/sh ./install.sh --install-deps

# The published beta.3 archive starts with an empty node list. Configure a
# confirmed, running local node before enabling its Web Radio allowlist.
printf '\n%s\n' 'Step 2 of 3: Checking the local ASL3 node for Web Radio...'
curl --fail --location --show-error --proto '=https' --proto-redir '=https' \
    --tlsv1.2 --connect-timeout 20 --max-time 60 --retry 2 \
    --output "$install_dir/bootstrap-node.php" \
    'https://raw.githubusercontent.com/w5uok/NodeMin/main/tools/bootstrap-node.php'
(
    cd "$install_dir"
    printf '%s\n' 'f0649f06609111c50de57da7f632e9a5d045b020e3e6e0fe5c6ea0582e979d62  bootstrap-node.php' | sha256sum -c -
)
as_root php "$install_dir/bootstrap-node.php" "$install_dir/nodemin"

printf '\n%s\n' 'Step 3 of 3: Installing the bundled Web Radio and Terminal services...'
as_root /bin/sh ./radio-install.sh
as_root /bin/sh ./terminal-install.sh
printf '\n%s\n' 'NodeMin setup finished. Open https://YOUR-PI-IP/nodemin/ to sign in.'
