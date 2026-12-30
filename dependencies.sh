#!/bin/sh
# W5UOK edit 2026-12-29: optional Debian prerequisite installation, without changing firewall services.
set -eu
if [ "$(id -u)" -ne 0 ]; then printf '%s\n' 'Use sudo sh dependencies.sh --install' >&2; exit 1; fi
if [ "${1:-}" != '--install' ] || [ "$#" -ne 1 ]; then
    printf '%s\n' 'Installs Debian prerequisites for the dashboard and native System Manager:' 'php-cli php-common php-zip libapache2-mod-php sudo iproute2 util-linux procps conntrack sox libsox-fmt-mp3 cron certbot python3-certbot-apache pamtester' 'Run: sudo sh dependencies.sh --install' 'Does not install, start or reconfigure firewalld, replace ASL3, or request a certificate.'
    exit 0
fi
command -v apt-get >/dev/null 2>&1 || { printf '%s\n' 'This helper requires Debian apt-get.' >&2; exit 1; }
apt-get update
apt-get install -y php-cli php-common php-zip libapache2-mod-php sudo iproute2 util-linux procps conntrack sox libsox-fmt-mp3 cron certbot python3-certbot-apache pamtester
printf '%s\n' 'Debian prerequisites installed. Configure trusted HTTPS, then run sudo sh install.sh.'
