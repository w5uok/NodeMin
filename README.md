# NodeMin

**Your radio. Your nodes. One dashboard.**

W5UOK edit 2026-12-29 / v0.1.0 foundation alpha.

NodeMin is a **standalone PHP dashboard for ASL3 on Debian**. It has its own
website, login, configuration, and direct ASL3 status adapter. It does not need
Supermon, Allmon, System Manager, or any of their files or sessions to run.
An optional link to another installed dashboard is simply a shortcut.

## Start with the layout

Open **`preview/index.html`** from the extracted package to review the original
NodeMin design. Overview, Node Links, Web Radio, Applications, and Settings have
offline preview pages. They are clearly labelled as sample data and do not
connect to a node. Midnight and Daylight themes are available.

The supplied reference dashboard ZIP was used only to understand the requested
layout direction. Its screenshots, branding, storefront assets, and source code
are not included in NodeMin.

## What works in this foundation

- Independent, password-protected NodeMin pages. Accounts are managed with sudo/root.
- Original desktop/mobile interface using PHP templates and local CSS/JavaScript.
- Actual host uptime, memory usage, and thermal sensor temperature in Fahrenheit.
- Direct, read-only ASL3 AMI snapshots for configured local nodes: RX/COS, radio
  PTT state, linked node numbers, direction, connection duration, and link state.
- Browser microphone recording, local review, and save, capped at 60 seconds and
  4 MiB. Recordings are not uploaded to the node.
- Optional links to separately installed applications without sharing their logins.
- Optional System Manager pages sharing the NodeMin session, with root-managed
  access permissions and the installed PHP manager backend.
- Announcement Manager in a NodeMin-authenticated workspace, reusing the installed
  N5AD announcement interface and backend with request-token checks.
- Isolated installer, private backups, update guards, and uninstaller.

**Not implemented:** connect/disconnect commands, live receive audio, live IAX2
transmission through Web Radio, recorded-message transmission through Web Radio,
USB PTT, automatic installation of optional application backends,
and multi-network voice gateways. Those controls are
disabled or absent. This is not a finished replacement for all station tools.

AMI supplies node status. **IAX2 is the planned voice connection** for the next
Web Radio stage. They have different roles. This package does not send any radio
commands, key the transmitter, register a node, or modify Asterisk configuration.

## Install on a development node

Use a test node first. Requires Debian, PHP CLI/web PHP 8.2+, the `www-data`
account, `/var/www/html`, and a functioning **trusted HTTPS** website. ASL3 is
needed for radio status; login and the host dashboard can run before AMI is set
up. The installer does not install packages, obtain certificates, change firewall
rules, or restart services. HTTPS is enforced for login and browser microphone
access. Reverse-proxy deployments must set PHP's HTTPS status through trusted
server configuration; NodeMin does not trust client-supplied forwarding headers.

Extract into a new folder in your Debian home directory, outside the web root:

```bash
cd ~/nodemin
sudo sh install.sh --check
sudo sh install.sh
```

The `.sh` launcher runs the included PHP installer and passes through its options
and exit status. PHP CLI 8.2+ is still required; Python and Git are not required.
Keep `install.sh` beside `install.php` in the complete extracted package. No
`chmod` step is needed with `sudo sh install.sh`. Direct `sudo php install.php`
also works. If PHP CLI is missing on Debian, install it first:

```bash
sudo apt update
sudo apt install php-cli
```

The first install asks for a NodeMin username and password. Password input is
hidden; use 12-72 UTF-8 bytes. Existing accounts are preserved on reinstall.
Open `https://YOUR-NODE/nodemin/` and sign in with that NodeMin account.

| Purpose | Path |
| --- | --- |
| Independent website | `/var/www/html/nodemin/` |
| Private ASL3 settings | `/etc/nodemin/config.json` |
| Root-managed account hashes | `/etc/nodemin/users.json` |
| Private sessions, cache, throttle | `/var/lib/nodemin/web/` |
| Root-owned installation record | `/var/lib/nodemin/install/` |
| Private recovery copies | `/var/backups/nodemin/` |

No existing dashboard pages are edited or overwritten. The installer refuses an
unmanaged nonempty NodeMin destination. It preserves `app/settings.php` on
updates. Other modified managed files require deliberate backup/replacement:

```bash
sudo php install.php --replace-customized
```

## Accounts and passwords

From the extracted package, use:

```bash
sudo php account.php
```

Enter an existing username to update its password, or a new username to add a
second account. Other accounts remain unchanged. A password update revokes that
user's existing NodeMin sessions on their next request. There is no web password
editor. Accounts have the same read-only foundation permissions in this version.
Idle sessions expire after 30 minutes; background status requests do not extend
the activity timer. Five failed logins per client address within a 15-minute window block further
attempts until that window expires. Reverse-proxy clients share an address unless a trusted deployment
is configured; do not loosen this using untrusted HTTP headers.

## Connect ASL3 monitoring

1. Create a dedicated, loopback-only AMI user on the local Asterisk server.
   See `docs/manager-nodemin.conf.example`. Use a new secret, not a node
   registration password. Have an ASL3 operator review/reload that configuration
   through the normal ASL3 tools; this installer does not do it.
2. Edit the private NodeMin connection:

```bash
sudo nano /etc/nodemin/config.json
```

Use the shape in `docs/config.example.json`. Set your node number, local AMI
port, username, and secret. Keep this file outside the web directory. The supplied
sample has placeholders and must not be used as a working credential.

3. Sign in and select **Start node status**. This requests snapshots while the
   page is visible. It stops on an error or when the tab is hidden. Restart it
   manually when you return. NodeMin does not auto-start repeated reconnects.

The PHP adapter sends only AMI `Login` and `RptStatus` (`XStat`/`NodeStat`)
requests. It does not expose a general AMI action or CLI command endpoint. Each
refresh is bounded to about four seconds and 256 KiB per AMI frame. Only configured
node numbers can be requested. The first version supports local AMI loopback
connections, not remote AMI servers.

The display updates about every five seconds after each completed request, with
a shared five-second cache across viewers. This is a status snapshot, not a
continuous RF activity recorder; brief transmissions can occur between samples.
Remote per-link activity and callsign descriptions are not supplied by this
first adapter and are shown as unknown/generic instead of invented. Live ASL3
version compatibility, AMI privileges, and timing need real-node verification.

## Resource approach

PHP does server work. JavaScript is limited to small UI updates, the node request
loop, and browser audio. There is no database service, framework runtime, Python
service, new daemon, external font, CDN dependency, or arbitrary shell command
endpoint. The optional System Manager invokes only four fixed installed helpers
with array arguments and bounded JSON input/output. Host snapshots refresh manually. Audio processing and recording are
in the browser. No automatic server-side audio archive is created.

Pi CPU, RAM, SD-card writes, and audio latency are not yet benchmarked. Bounds and
caching reduce work; they are not a measured performance guarantee.

## Announcement Manager with the NodeMin login

Applications opens `/nodemin/announcement-manager.php` in a new tab. This uses
your NodeMin session and the installed N5AD Announcement Manager in
`/usr/local/share/announcement-manager/`; Supermon and Allmon3 browser sessions
are not required for the NodeMin entry point. The original backend URLs retain
their original authentication and are not modified by this integration.

Root/sudo must authorize account names in the existing private
`/etc/nodemin/config.json`, for example this additional top-level setting:

```json
"announcement_manager_users": ["YOUR_NODEMIN_USERNAME"]
```

Access is denied by default and is checked on every page, list and operation.
The existing installer-managed announcement node list and file/cron validators
remain in use. Playback, generation, uploads, deletion and scheduling require
POST plus the current NodeMin request token. Unknown backend operations are
refused. NodeMin logout and the 30-minute idle timeout also lock this workspace.

The existing announcement backend and audio helpers must already be installed.
The page uses Debian's local jQuery rather than downloading a CDN script; if it
is missing, run `sudo apt install libjs-jquery`. NodeMin does not add audio sudo
permissions, install voices or change schedules automatically. Source interface
credit belongs to N5AD; the installed interface is reused, not bundled here.

WAV generation uses the installed `/usr/bin/piper` directly as the web account,
with model names limited to readable installed voices in `/var/lib/piper-tts/`.
It avoids legacy handlers that pass unsupported `asl-tts -F` flags or discard the
WAV after making a UL file. Only installed models appear in the dropdown.
Generation accepts up to 2,000 UTF-8 bytes of text, runs one job at a time, and is
limited to 60 seconds and 8 MiB output. SoX normalizes the result to mono 8 kHz,
16-bit PCM WAV before saving to `/mp3/`, without overwriting an existing filename.
Generation only saves a file; it never calls Asterisk or transmits audio.

Local/Global Play validates the configured node and prepares WAV/MP3 inputs as
mono 8 kHz mu-law audio before calling the installed playback helpers. Prepared
files have dedicated `.nodemin-radio-*.ul` basenames so Asterisk cannot prefer an
incompatible WAV beside them. Original recordings are preserved. Conversion is
cached by content, bounded to 20 seconds/8 MiB, and serialized. Standard readable
audio permissions (0644) allow the running Asterisk process to read prepared
files even if it started before web-group membership was added. No Asterisk
restart or additional sudo permissions are required. SoX (`sudo apt install sox`)
is required for generation normalization and radio playback preparation.

The Install Announcement function separately prepares library files for manual
playback and scheduling using the existing backend. Global Play targets the
selected local node and its linked nodes; it is not browser-speaker playback.

Tests verify the interface, lists, authorization and rejected unsafe requests;
they do not transmit audio or alter station schedules.

## System Manager with the NodeMin login

Applications opens `system-manager.php` in a new tab. The firewall, system-status,
and login-history pages now live under `/nodemin/` and use the same NodeMin
session and account password. No Supermon web session or second manager password
is needed on these NodeMin pages. Logout, account password resets, and the
30-minute idle timeout invalidate access; background snapshots do not keep the
session unlocked. CSRF validation and the backend's preview, temporary apply,
two-minute rollback, and explicit confirmation remain in force.

The separately installed **PHP System Manager helpers** are currently required.
NodeMin does not yet install that backend automatically or give the web server
new sudo privileges. Its original Supermon pages retain their original
authentication. NodeMin's main dashboard does not require this optional backend.

For the **Inbound and outbound connections / Kernel-tracked flows** table,
install Debian's small `conntrack` reader on the Pi:

```bash
sudo apt install --no-install-recommends conntrack
```

Then click **Refresh now** on System Status. The helper detects it automatically;
no web-server restart, new service, firewall rule change, or open port is needed.
If it is absent, CPU, memory, disks, interfaces, processes and host sockets still
work, but kernel flow directions may be unavailable. Socket direction estimates
are distinct from the kernel's original flow tuples. These are live samples,
not a historical record of every connection. Installing the reader does not
flush the existing connection-tracking table.

Root/sudo controls which NodeMin accounts may access the manager. Edit the
existing `/etc/nodemin/config.json` and add this top-level setting, keeping the
existing nodes and AMI settings:

```json
"system_manager_users": ["YOUR_NODEMIN_USERNAME"]
```

Use `sudo nano /etc/nodemin/config.json`; add a comma between JSON properties.
Access is denied by default and is checked on each request. New accounts do not
inherit manager privileges. The existing protected audit log records manager
entry with the authenticated NodeMin username in its Browser field and records
manager logout. Passwords and session tokens are never included.

## Optional appearance for the old Supermon manager pages

The old Supermon pages can separately use NodeMin's Midnight/Daylight theme.
This legacy styling option is unnecessary for the native NodeMin manager pages.
To apply it to the original manager pages, run from this extracted package:

```bash
sudo php tools/style-system-manager.php --check
sudo php tools/style-system-manager.php
```

This legacy option only styles the existing Supermon System Manager.
Its Supermon login, secondary password,
CSRF checks, audit trail, and controlled firewall editor remain in place.
NodeMin itself continues to run independently of Supermon. The four original
pages are kept in a root-only recovery record. Modified or unrecognized page
structures are refused. Theme preference is shared with NodeMin in the browser.

Before updating/removing either application, restore the original manager pages:

```bash
sudo php tools/style-system-manager.php --uninstall
```

If themed manager files were edited later, restoration stops for review. This
tool never changes firewall rules, credentials, sudo access, or manager helpers.

## Uninstall and recovery

Keep this extracted folder for removal:

```bash
cd ~/nodemin
sudo sh install.sh --uninstall
```

Only managed NodeMin website files are removed. Other websites and unknown files
in the NodeMin folder are preserved. Accounts, private configuration, sessions,
and cache remain for recovery. If managed files were modified, uninstall stops;
after reviewing those edits, this option makes private backups and removes them:

```bash
sudo sh install.sh --uninstall --force
```

## Development checks

Node.js is a developer test tool only; it is not needed on the Pi.

```bash
sudo php tests/run.php
node tests/status.cjs
node tests/recording.cjs
node tests/standalone.cjs
php tools/render-preview.php
php tools/manifest.php
```

The standalone HTTP tests run a temporary PHP server and a simulated AMI server
on loopback. No live ASL3, radio, or production files are used. Temporary fixture
HTTPS flags exist only in the test router; do not deploy that test router.
Linux filesystem ownership, Apache/TLS, real phones, and live-node integration
still require development-node testing. The automated headless Chrome visual
check was unavailable in the development environment because its GPU process
could not start; inspect the included preview on your devices.

See `docs/ROADMAP.md` for the independent NodeMin development plan.

## Project download

Source repository: https://github.com/w5uok/NodeMin

For installation without Git, download `downloads/nodemin-foundation-0.1.0-shell.zip`
from this repository, extract it, and use `sudo sh install.sh` as described above.
The archive is the original foundation testing package; this repository README
also includes the repository location. This is an alpha for testing, not a
finished radio console. GitHub hosts the source; run the PHP website on Debian,
not GitHub Pages.

Git is optional. To use it on Debian:

```bash
sudo apt update
sudo apt install git
git clone https://github.com/w5uok/NodeMin.git
cd NodeMin
sudo sh install.sh --check
sudo sh install.sh
```
