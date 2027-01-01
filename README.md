# NodeMin

**Your radio. Your nodes. One dashboard.**

W5UOK / **Latest public installer: v0.2.0-beta.4** / December 30, 2026.

The main branch retains the beta.3 source; the [beta branch](https://github.com/w5uok/NodeMin/tree/beta) contains the current tested release and [beta.4 release notes](https://github.com/w5uok/NodeMin/blob/beta/docs/RELEASE_NOTES.md).

**Beta release:** the bundled tools are ready for community testing. Review
[release notes](docs/RELEASE_NOTES.md) and keep a station backup before updating.

NodeMin is a **standalone PHP dashboard for ASL3 on Debian**. It has its own
website, login, configuration, and direct ASL3 status adapter. It does not need
Supermon, Allmon, or a separately installed System Manager to run.
An optional link to another installed dashboard is simply a shortcut.

## Fresh install — start here

On your existing **ASL3 Pi running Debian**, open SSH and run this one line:

```bash
curl -fL 'https://raw.githubusercontent.com/w5uok/NodeMin/refs/heads/main/setup.sh?v=3' -o nodemin-setup.sh && sh nodemin-setup.sh
```

Setup asks **yes/no before starting**, requests your **Pi sudo password** when
needed, and then handles the download, package verification, dependencies and
installation. **NodeMin, Web Radio and Terminal install together.** You do not
need to enter separate commands for those components. The packaged installer
asks you to create your **NodeMin username and password**.

Setup installs the dashboard first. If its node list is empty, it detects running
local ASL3 nodes and asks you to confirm which node Web Radio should use before
installing Web Radio and Terminal. An existing node list is kept. If an earlier
setup stopped with **Configure at least one NodeMin node first**, run the same
setup command again; your saved account and settings are retained.

You can also [download the setup script](https://raw.githubusercontent.com/w5uok/NodeMin/refs/heads/main/setup.sh),
copy it to the Pi, and run `sh nodemin-setup.sh` (or `sh setup.sh` if saved with
that name). The script can install missing download tools itself.

After setup finishes, open `https://YOUR-PI-IP/nodemin/` and sign in.
A working trusted HTTPS website is required for login and browser microphone
access; setup does not request a certificate. See
[HTTPS setup](docs/HTTPS.md) for certificate options.

The setup script installs **beta.4** and retains its verified package folder for
recovery. For an existing NodeMin installation, read the update instructions and
keep a station backup first; the packaged installer's existing update guards
still apply. Beta.3 and beta.4 do not include the built-in update checker;
existing installations can use the full-package update procedure.

## License and voluntary support

NodeMin original code and documentation are **GPL-3.0-or-later**, except where
third-party files specify their own licenses. See [LICENSE](LICENSE),
[copyright and scope](COPYRIGHT.md), and [third-party notices](docs/THIRD_PARTY_LICENSES.md).
NodeMin is a hobby project: no purchase or donation is required. See
[voluntary support and Sponsor-button setup](docs/SUPPORT.md). No payment
destination has been configured yet.

## Start with the layout

Open **`preview/index.html`** from the extracted package to review the original
NodeMin design. Overview, Node Links, Web Radio, Applications, and Settings have
offline preview pages. They are clearly labelled as sample data and do not
connect to a node. Midnight, Dusk, Daylight and browser-local Custom themes are available.

The supplied reference dashboard ZIP was used only to understand the requested
layout direction. Its screenshots, branding, storefront assets, and source code
are not included in NodeMin.

## Included in this beta

- Optional [SkywarnPlus-NG integration](docs/SKYWARN_NG.md): detect/install NG and open
  its own dashboard, with developer credit and preserved legacy backups.
- Independent NodeMin login, administrator-only station/user forms, and sudo/root recovery.
- Centered authorization popups clearly identify NodeMin versus Pi Linux passwords;
  see [Password prompts](docs/AUTHORIZATION.md).
- Settings → Network / Wi-Fi: save networks, manual scans, protected connection changes
  with a two-minute rollback window, and the existing ASL3 fallback hotspot status
  and controls. See [Network setup](docs/NETWORK.md).
- Original desktop/mobile interface using PHP templates and local CSS/JavaScript.
- Actual host uptime, memory usage, and thermal sensor temperature in Fahrenheit.
- Direct, read-only ASL3 AMI snapshots for configured local nodes: RX/COS, radio
  PTT state, linked node numbers, direction, connection duration, and link state.
- Node Link/Controls: Connect, Disconnect, Monitor, Local Monitor, Permanent,
  DTMF, Lookup, Bubble Chart and Favorites. Reports and radio-changing Control
  items are on Diagnostics.
- Web Radio with IAX2 receive/transmit, selected microphone/speakers, PTT and
  1/3/5-minute transmit limits. Recording supports Microphone, Incoming node
  audio or Both, with WAV/MP3 review, PC download and confirmed Play over radio.
- Voice Announcements has its own microphone-only recorder and device selectors.
  Finished recordings from either page can be staged privately on the Pi for
  seven days, downloaded to a PC or explicitly kept in the announcement library.
  Recording and ordinary review do not key PTT.
- Optional links to separately installed applications without sharing their logins.
- Bundled native System Manager: firewall reports/editing with timed rollback,
  host usage, connections and access history, using NodeMin's login and permissions.
- **NodeMin Voice Announcements** is bundled: native PHP generation, uploads,
  installed announcements, local/global playback and numeric scheduling, plus
  microphone recording, saved-audio downloads and NodeMin authentication.
- Isolated installer, private backups, update guards, and uninstaller.

**Not included:** hardware USB/Bluetooth PTT integration, unattended installation
of every third-party application, or multi-network voice gateways. SkywarnPlus-NG
has its own explicit optional installer. Beta testing continues across devices.

AMI supplies node status. **IAX2 carries live Web Radio audio into ASL3** when
the optional bridge below is installed. Browser audio uses a secure WebSocket
bridge because browsers cannot directly send IAX2 UDP packets. Authorized Node Link/Controls and
Announcement Manager actions can affect the radio and connected nodes. There is
no general shell/AMI command endpoint. Settings can create a
dedicated local AMI account, as described below.

## One-package installation

ASL3 plus NodeMin is the target. The dashboard, its System Manager backend, and
the optional Web Radio and Terminal services ship together. NodeMin installs
independently. Voice Announcements and File Loader & Editor are bundled native modules.
Neither requires Announcement Manager, Freeloader or Supermon. NodeMin itself is PHP and does not require Git. Optional HTTPS certificate management uses Debian’s Certbot and Apache plugin, including their packaged Python dependencies.

The [fresh-install commands above](#fresh-install--start-here) download the complete
package and install Debian prerequisites before the PHP installer runs.

## Install the beta on ASL3

Use a test node first. Requires Debian, PHP CLI/web PHP 8.2+, the `www-data`
account, `/var/www/html`, and a functioning **trusted HTTPS** website. ASL3 is
needed for radio status; login and the host dashboard can run before AMI is set
up. The standard installer provisions the bundled helpers and scheduled cleanup
jobs. It makes no APT changes unless --install-deps is selected, requests no
certificate and changes no firewall rules. Managed Apache configuration can be
reloaded. Optional Web Radio setup also reloads its Asterisk includes and starts
or refreshes its own PHP bridge; it does not restart Asterisk. HTTPS is required
for login and microphone access. Reverse-proxy deployments must set PHP's HTTPS status through trusted
server configuration; NodeMin does not trust client-supplied forwarding headers.

Extract into a new folder in your Debian home directory, outside the web root:

```bash
cd ~/nodemin
sudo sh install.sh --check
sudo sh install.sh --install-deps --with-radio --with-terminal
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
user's existing NodeMin sessions on their next request.

**Settings** now contains station information, node descriptions, new local AMI
setup, and add/reset/remove user forms. Every change requires the current
administrator's password and a valid request token. Passwords use 12-72 UTF-8
bytes. Passwords and AMI secrets are never displayed. New users receive dashboard and node-control
access; System Manager and Voice Announcements require their explicit
root-controlled access lists. Removing a user also removes their tool roles.
The current account and the last administrator cannot be deleted.

The first sole account becomes administrator on installation/upgrade when no
administrator list exists. For multiple existing users, or recovery, choose an
existing account explicitly using sudo:

```bash
sudo php account.php --admin YOUR_NODEMIN_USERNAME
```

Administrator names are stored in `user_admin_users` in the root-owned private
configuration. Root can revoke administrator access there with `sudo nano
/etc/nodemin/config.json`. These permissions cannot be self-granted in the browser.
The website cannot write private configuration or account files directly. One
exact sudo rule invokes the installed root-owned PHP service, which independently
checks the current account, administrator role, session version and password.
Five incorrect administrator passwords block changes for 15 minutes. Bounded
root-only audit records are kept in `/var/lib/nodemin/install/user-administration.jsonl`.
Uninstall removes that exact sudo rule along with the website; private accounts,
configuration and recovery copies remain.

Idle sessions expire after two hours; background status requests do not extend
the activity timer. Five failed logins per client address within a 15-minute window block further
attempts until that window expires. Reverse-proxy clients share an address unless a trusted deployment
is configured; do not loosen this using untrusted HTTP headers.

## Connect ASL3 monitoring

1. Sign in as a NodeMin administrator and open **Settings**.
2. Under **Create a new AMI connection**, enter your current NodeMin password and
   select **Create new ASL3 connection**. ASL3 must already be running with its
   local AMI listener enabled. This generates a fresh dedicated account with
   loopback-only access and no general AMI read/write permissions. ASL3's
   `RptStatus` action supplies the status reports. It never shows or imports
   credentials belonging to other dashboards.
3. The service uses `/etc/asterisk/manager-nodemin.conf`, adds its include to
   `manager.conf` if needed, and reloads **manager only**. It does not restart
   Asterisk. Existing accounts are left intact; only an earlier dedicated
   NodeMin account may be replaced. Customized sections in the dedicated file
   stop the operation for root review. It verifies the fresh connection before
   saving and restores prior files on failure. Private recovery copies are
   retained under `/var/backups/nodemin/ami-web-*`. Other applications must not
   share this dedicated account. If the node list is empty, local nodes are
   detected; otherwise your existing list remains intact.
4. Edit station name, callsign, location and `number | description` node lines
   in Settings, then select **Save station settings**. These values are stored
   in private JSON, outside the website. No executable PHP is written by the form.

For manual root-managed configuration instead:

```bash
sudo nano /etc/nodemin/config.json
```

Use the shape in `docs/config.example.json`. Set your node number, local AMI
port, username, and secret. Keep this file outside the web directory. The supplied
sample has placeholders and must not be used as a working credential.

Overview and Node Links start status automatically while visible, refresh every
two seconds using a shared cache, and resume when you return to the tab. Use
**Refresh status** for an immediate read. Temporary failures mark fields Unknown
and retry with a delay capped at 30 seconds. Expired login stops polling until
you sign in and reload. Background status does not extend the login idle timeout.

The PHP adapter sends only AMI `Login` and `RptStatus` (`XStat`/`NodeStat`/`SawStat`)
requests. It does not expose a general AMI action or CLI command endpoint. Each
refresh is bounded to about four seconds and 256 KiB per AMI frame. Only configured
node numbers can be requested. The first version supports local AMI loopback
connections, not remote AMI servers.

The display updates about every two seconds after each completed request, with
a shared two-second cache across viewers. This is a status snapshot, not a
continuous RF activity recorder; brief transmissions can occur between samples.
The link table separates Node, Node Information, Received, Link, Direction,
Connected and Mode. A local row shows receive/transmit/idle status. `SawStat`
supplies receive history (`Never` is shown only for ASL3's -1 value), `XStat`
supplies link state/direction/duration and reported link modes, and the local
ASL3 directory supplies station descriptions in one bounded scan per shared
snapshot. Missing fields remain Unknown. LsNodes lists the network nodes ASL3
reports, including indirect links, capped at 200; the main table shows direct
links, capped at 50. The title links to public statistics and the AllStarLink Bubble
Chart in its own window. Supermon and its CGI scripts are not required.

## Settings: WireGuard / 44Net Connect

Administrators can open **Settings → WireGuard / 44Net Connect**. This is a PHP
interface to the already-installed ASL Web UI 44Net privileged backend, tested
with `asl-web-ui` 1.1. It does not install a new Python service or duplicate
NetworkManager's routing/rollback logic. The ASL3 44Net backend must be installed,
available and authorized by its existing polkit rules. NodeMin does not loosen
those rules or modify the original ASL3 pages.

The module shows the tunnel's address, state, mode, endpoint, handshake, transfer
counters, public keys and firewall services/ports. It supports firewall-zone
setup, portal configuration import, split/full routing, guarded start with a
120-second confirmation window, confirm/autostart, stop, migration and explicitly
confirmed removal. Each change requires the current NodeMin administrator password
and CSRF token. No network operation runs automatically. Read-only status refresh
does not require repeated password entry. Use the installed backend's supported
configuration format; stop an active tunnel before replacing it. Firewall controls
show standard ports; verify custom IAX2/RTCM/AMI ports before saving a zone.

**Reveal private key** opens a fresh password form. Every reveal is independently
reauthenticated on the server; there is no remembered key-view authorization.
The key is read only from the recognized root-owned 44Net NetworkManager profile
or legacy `/etc/wireguard/wg44net.conf`. It never appears in initial HTML, public
status, session storage, browser storage or audit messages. The HTTPS response is
`no-store`, and the visible key is cleared after 60 seconds, on Hide, tab hiding,
focus loss and navigation. Revealing while a request is pending cannot resurface
the key after focus loss. The site's audit records the attempt/result, not the key
or password. Setup configuration and override fields are also cleared after submit.

Live tests read status and verify rejected key requests with a temporary account.
They do not reveal a real key, alter a tunnel, change a firewall zone or transmit.

## Node Link/Controls

The selected local node is the source for every command. Enter a remote node
number and select Connect, Disconnect, Monitor or Local Monitor. **Permanent**
uses persistent ASL3 link modes; it does not write a startup connection into
`rpt.conf`. Check Permanent when disconnecting a permanent link. Ordinary
disconnect uses ilink 1; permanent disconnect uses ilink 11. Monitor and Local
Monitor select ASL3 link modes, not browser speaker audio.

Other buttons:

| Button | Behavior |
| --- | --- |
| DTMF | Open a field for the local node's configured DTMF functions; explicit Send runs the sequence. |
| Lookup | Read the remote node's callsign, description and location from `/var/lib/asterisk/astdb.txt`. |
| Rpt Stats (Diagnostics page) | With an empty remote field, read local `rpt stats`; with a remote number, open public AllStar statistics in a new tab. |
| Bubble Chart | Open AllStarLink's classic public Bubble Chart for the selected local node in a separate 1200×850 resizable popup. The connection-table link also supports a normal new tab. |
| Control (Diagnostics page) | Select a named, fixed ASL3 report or repeater control and explicitly run it. Radio-changing choices are labelled. |
| Favorites | Add or update a node number, name, connection mode, Permanent option and shared/local list. Select a saved entry and explicitly click Connect or Monitor; selecting alone never changes a radio link. |

Every signed-in NodeMin account can use node commands and edit favorites. There
is no separate node-control password, unlock form, operator role or expiring
control authorization. The root helper independently checks the actual website
session file, account identity, password version and two-hour inactivity limit.
It parses only scalar session records and never unserializes session objects.
Logout, session removal and password changes revoke node-control access. PHP
session identifiers are never returned by the control API. Older
`radio_control_users` entries are no longer used. WireGuard key reveals, account
management and other administrator changes retain their password checks.

AMI status permissions are unchanged. A second exact sudo rule runs the installed
root-owned `NodeControlService.php`, which validates configured local nodes,
numeric targets, bounded DTMF and a fixed control catalog. It never accepts an
arbitrary CLI string or shell command. Unknown actions, unlisted nodes, missing
request tokens and unauthorized accounts are rejected. Commands use POST, have
bounded execution/output, a 20-request/minute operator limit and duplicate request
protection; the browser never retries a command automatically. An acknowledgement
means submitted, not proof that the remote link connected: verify node status.
Audit records in `/var/lib/nodemin/install/node-commands.jsonl` are bounded and
omit passwords, authorization values and DTMF contents. Favorites are stored in
`/etc/nodemin/favorites.ini`, using Supermon-style `[general]` and local-node sections with paired `label[]` and `cmd[]` values. Only the supported ilink connection modes are accepted; no arbitrary CLI commands are loaded from the file. Earlier `node-favorites.json` entries migrate on the first save, retaining the original JSON file. NodeMin uses its own file and needs no Supermon installation. Uninstall retains private data for recovery
and removes both exact sudo grants with the managed website.

DTMF and radio-changing controls can key the radio, disconnect links or disable
the repeater according to your local ASL3 configuration. Development tests use
isolated fixtures and simulate commands; an operator must validate live radio
behavior on the intended node. No automated installation test transmits or
changes live connections.

Command semantics reference: https://allstarlink.github.io/adv-topics/permanentnode/
and https://allstarlink.github.io/config/rpt_conf/ . The implementation is original
and independent of Supermon source and sessions.

## Overview, weather and browser terminal

Overview is the station summary: public/WAN IP, LAN/interface addresses, web,
IAX2, AMI and SSH ports, local date/time, uptime, Linux login-session count, load
averages, memory, temperature and disk use. Host details refresh every 30 seconds
while visible; the clock updates in the browser. WAN IP is checked through
AllStarLink's fixed HTTPS address service and cached for 15 minutes. Both Overview
and Node Link/Controls show live connections. Operating controls appear only on
Node Link/Controls; Overview keeps the station information and weather above its
connection table.

Set **Weather ZIP code** and **Weather location label** in Settings. Leave ZIP
blank to disable weather. Open-Meteo supplies current weather estimates with
Fahrenheit/Celsius, humidity, conditions, wind direction/speed and gusts. Its
GeoNames-based location lookup is cached by ZIP and readings are shared for 15
minutes. Weather failures do not stop station status; old readings are labelled.
The free endpoint is intended for non-commercial use and retains source attribution.

The **Terminal** link in the sidebar opens NodeMin's embedded Pi SSH terminal.
It uses the optional PHP/OpenSSH backend and the Linux account's own password
and sudo permissions. See **Standalone Terminal** below for setup and removal.

## Resource approach

PHP handles server work; browser JavaScript handles the interface and audio DSP.
NodeMin adds no database service, frontend framework, external font or CDN.
The bundled System Manager uses five fixed helpers with bounded requests. Radio
and Terminal use optional PHP services only when enabled. The announcement
scheduler checks once per minute; temporary recordings use a daily cleanup timer.
There is no continuous recording or background audio archive. User-finished
recordings are staged for seven days; explicitly saved library files remain
until removed. Piper generation and SoX conversion run only when requested.

Shared caches and bounds reduce work. Overall Pi CPU, RAM, SD-card writes and
radio latency are not yet benchmarked across hardware; beta is not a performance
or unattended-operation guarantee.

## NodeMin File Loader & Editor

A native text file utility is included in the complete installer. It has line
numbers, line/column status, Find next, Go to line, upload, download and saving.
No Notepad++, Freeloader, CDN editor, Git or Python installation is needed.
Administrators unlock it with their current NodeMin password for up to two hours;
closing, refreshing or leaving the editor locks it again.
See [File Loader & Editor](docs/FILE_EDITOR.md) for its exact allowlist, safeguards,
installation and removal. Open the bundled editor from Applications.

## NodeMin Voice Announcements

**Included in the NodeMin package, with its own PHP code and backend.** No separately
installed Announcement Manager, Freeloader, Supermon or jQuery is required.
The familiar compact, centered two-column layout remains: speech and recording
on the left, upload and announcement controls on the right, and the schedule
table across the bottom. On phones the cards stack.

Open Voice Announcements from Applications. Every page, list, download and action
requires the NodeMin session and an explicit `announcement_manager_users` role in
`/etc/nodemin/config.json`. POST actions also require the session's CSRF token.
The fixed root helper independently checks the current account version and role.
On first setup, a missing voice access list is initialized from the existing
NodeMin administrators; an existing empty list remains an explicit denial.
Logout, account removal/password reset and the two-hour idle timeout revoke access.

Generate Text to Speech uses installed Piper voices, normalizes to mono 8 kHz PCM
WAV and saves in `/mp3` without overwriting an existing filename. Only installed
voices appear. Generation is bounded to 2,000 UTF-8 bytes, 60 seconds and 8 MiB
output. Piper and its voice models are needed only for text-to-speech; they are
not downloaded by NodeMin. SoX and MP3 decoding support are included in the optional
Debian prerequisite installation. Uploads accept WAV/MP3 and save normalized WAV.
Use Download file to copy generated or saved WAVs from the Pi to your PC.

Install Announcement snapshots compatible mono 8 kHz raw mu-law audio into
`/var/lib/nodemin/announcements/audio`. It does not play audio. Source files in
`/mp3` remain separate. Local Play and Play Now use ASL3 `rpt localplay`;
Global Play explicitly uses `rpt playback` and can reach connected nodes.
Nodes come from NodeMin's configuration, not a legacy package's node list.
No arbitrary shell commands or user-supplied Asterisk commands are accepted.

Schedule installed audio using numeric cron fields (numbers, *, lists, ranges,
steps), optional week of month, the selected node and local/global scope. Local
and polite are the defaults. Polite skips a busy node or unavailable idle status;
it never forces transmission after waiting. Priority may interrupt. Jobs run in
the Pi timezone, shown above the table. Schedules can be edited, paused or deleted.
The root-owned schedule store is `/var/lib/nodemin/announcements/schedules.json`;
a fixed cron entry checks once per minute, with no resident announcement daemon.
Jobs require a current authorized owner, and each due minute runs at most once.
They do not catch up missed occurrences after downtime. After password resets or
restoring a station backup, edit/re-enable the desired jobs to authorize them again.
Native schedules and installed audio are included in station Backup & Restore.

Record a WAV or MP3 file remains microphone-only here, with the existing device
selectors, 60-second limit, review, PC download/save and private seven-day staging.
It never keys PTT or sends the recording to ASL3. Incoming/both sources and explicit
Play over radio remain exclusive to Web Radio. Keep permanent copies on your PC
and periodically purge unneeded Pi library files. Installed announcements are
kept until deleted; only temporary recording staging is purged after seven days.

The complete `sudo sh install.sh` installs the native backend. For a website that
has already been updated, `sudo sh announcements-install.sh` installs just this
backend. Its `--check` mode is read-only, and `--uninstall` removes its helper,
sudo rule and schedule runner while retaining audio, schedules and private backups.
No ASL3 restart is required.

For a separately installed old Announcement Manager, first test the native page.
Then check `sudo php tools/retire-legacy-announcements.php` and apply with
`--apply`. It refuses to remove a package with unmigrated legacy schedules or
ASL3 configuration references, copies compatible installed audio, preserves
`/mp3`, and moves old package files and permissions into a private recovery copy
under `/var/backups/nodemin/legacy-announcements-*`. Only Apache is gracefully
reloaded. Freeloader and other applications are left alone. Fresh installations
do not need this retirement step. The native implementation is original NodeMin
code; earlier testing used N5AD's separate Announcement Manager.

## NodeMin System Manager

**NodeMin System Manager is included in the complete NodeMin package.** Open it
from Applications to access the station's administration tools.

| Tool | Purpose |
| --- | --- |
| **Backup & Restore** | Create a station backup, download it to your PC, upload a saved backup and preview a restore. Create backup also runs ASL3's native backup and cloud upload using its configured node number. |
| **Firewall & Routing** | View current and saved firewall settings, service ports, policies and forwarding. Preview changes, apply them temporarily, then confirm within two minutes or let them roll back. |
| **System Status** | View CPU, memory, disks, temperature, interfaces, current connections and processes. |
| **Access History** | Review recorded access to NodeMin System Manager. |

Application and tool names are clickable, and the existing Open buttons remain
available. The manager home opens quickly; Firewall & Routing collects its fresh
report in the background after that page opens.

### Login and access

System Manager uses your authorized **NodeMin login**. Login expires after
**two hours of inactivity**. Logout, account removal and password resets revoke
access. Background reports and audio traffic do not extend the login timeout.
Backup operations ask for your current NodeMin password in a centered prompt.

Access is controlled by the `system_manager_users` list in
`/etc/nodemin/config.json`. The installer initializes a missing list from existing
NodeMin administrators and preserves any list already configured. Newly created
users do not automatically receive System Manager access. Backup & Restore also
requires membership in `user_admin_users`.

### Install and update

Use the complete NodeMin package for both installation and updates:

```bash
sudo sh install.sh --check
sudo sh install.sh
```

System Manager's PHP backend and limited helper permissions are installed with
the dashboard. To enable the optional bundled services, use:

```bash
sudo sh install.sh --with-radio --with-terminal
```

Use either flag individually when only one service is wanted. If ZIP support for
Backup & Restore is missing, run `sudo sh backup-install.sh` once.

Firewall reporting and editing require the server's existing firewalld service.
System Status uses the optional Debian `conntrack` reader for kernel-tracked
connection directions:

```bash
sudo apt install --no-install-recommends conntrack
```

Host socket estimates remain available when that reader is absent. Connection
reports show current samples rather than a complete connection history.

See [NodeMin System Manager](docs/NATIVE_SYSTEM_MANAGER.md) for technical paths,
permissions and maintenance, and [Backup & Restore](docs/BACKUP-RESTORE.md) for
archive scope and crash recovery.

## Uninstall and recovery

Keep this extracted folder for removal:

```bash
cd ~/nodemin
sudo sh install.sh --uninstall
```

The full uninstaller removes NodeMin-managed website files, native backend
helpers and optional NodeMin services, including the voice schedule runner. It
pauses retained announcement schedules. Other websites and unknown files in the
NodeMin folder are preserved. Accounts, settings, audio and recovery data remain. If managed files were modified, uninstall stops;
after reviewing those edits, this option makes private backups and removes them:

```bash
sudo sh install.sh --uninstall --force
```

## Development checks

Node.js is a developer test tool only; it is not needed on the Pi.
After source edits, regenerate the manifest and previews. Build the complete
versioned ZIP using PHP ZIP support, then validate it before publishing:

```bash
php tools/manifest.php
php tools/render-preview.php
php tools/package.php
php tools/check-package.php
```

```bash
sudo php tests/run.php
sudo php tests/administration.php
sudo php tests/native-announcements.php
sudo php tests/announcement-install.php
sudo php tests/backups.php
node tests/announcement-download.cjs
node tests/announcement-library.cjs
sudo php tests/node-controls.php
node tests/node-controls.cjs
sudo php tests/wireguard.php
node tests/wireguard.cjs
node tests/live-status.cjs
node tests/status.cjs
node tests/recording.cjs
node tests/standalone.cjs
php tools/render-preview.php
php tools/manifest.php
php tools/check-package.php
```

The standalone HTTP tests run a temporary PHP server and a simulated AMI server
on loopback. No live ASL3, radio, or production files are used. Temporary fixture
HTTPS flags exist only in the test router; do not deploy that test router.
Linux ownership, Apache/TLS and integration checks also ran on the development
Pi. Native Voice Announcements local playback and global playback to a linked
node were confirmed by an operator on December 30, 2026. Browser layout was
reviewed in Chrome. Continue testing your own hardware and phone/browser;
isolated tests do not certify every station.

See `docs/ROADMAP.md` for the independent NodeMin development plan.

## Project download

Source repository: https://github.com/w5uok/NodeMin

For installation without Git, download the complete
[nodemin-0.2.0-beta.4.zip](https://github.com/w5uok/NodeMin/raw/refs/heads/beta/downloads/nodemin-0.2.0-beta.4.zip), extract it outside
the web root, then run the included shell installer:

```bash
unzip nodemin-0.2.0-beta.4.zip
cd nodemin
sudo sh install.sh --check
sudo sh install.sh
```

If `unzip` is missing, install it with `sudo apt install unzip`.
If NodeMin prerequisites are missing, use `sudo sh install.sh --install-deps`.
Web Radio and Terminal are optional bundled services; select
`--with-radio --with-terminal` if wanted. The current archive, beta branch source and beta branch release notes
use the same version. GitHub hosts the source and downloads; run the PHP
website on Debian, not GitHub Pages.

Git is optional. To use it on Debian:

```bash
sudo apt update
sudo apt install git
git clone --branch beta https://github.com/w5uok/NodeMin.git
cd NodeMin
sudo sh install.sh --check
sudo sh install.sh
```

### Live radio activity

W5UOK edit 2026-12-29: both Overview and Node Link/Controls show local
**PTT-Keyed**, **COS-Keyed**, combined COS/PTT, or Idle. Local PTT uses a pink
row; the connected node sending audio uses a teal row and a Receiving label.
Activity is taken from ASL3 NodeStat and SawStat flags. A zero last-key timer
does not mean a node is still keyed. Highlights clear on the next idle report
or an unavailable/stale report. Shared two-second snapshots stop in hidden
tabs and use no new background service. Transmissions shorter than a sampling
interval may be missed.

### Display themes

W5UOK edit 2026-12-29: Settings offers **Midnight**, **Dusk**, and **Daylight**.
Dusk uses muted gray surfaces and teal accents to soften bright whites while
keeping dark readable body text. The header theme button cycles through all
presets plus Custom. The preference stays in this browser and follows NodeMin pages,
including System Manager, Announcement Manager and the login screen. Existing
Midnight and Daylight preferences are preserved. This is CSS and a small
browser preference only; it adds no polling or server service.

Open **Settings → Customize colors** for native color pickers covering the page,
panels, fields, text, borders, sidebar and accent. Edits preview immediately;
**Save custom theme** keeps a separate Custom theme in this browser.
**Reset to Dusk** clears custom colors and restores Dusk. Unsaved edits are
not kept after navigation. Only validated six-digit hexadecimal colors are
applied. No color choices or credentials are sent to the server.

W5UOK edit 2026-12-30: after **Generate Text to Speech with ASL-TTS** finishes,
choose **Download file** beside Generate to copy the WAV from the Pi to your computer or phone. The download button remains visible and grayed out until generation succeeds.
The server copy remains in the announcement library. The same speech section lists saved WAV files from `/mp3`, including generated speech and uploaded WAVs. Choose **Download file** or **Use for announcement**; Use only selects the scheduler file and never starts playback. Downloads require the same
NodeMin login and Voice Announcements permission and never play or transmit audio.

## HTTPS Certificate settings

W5UOK edit 2026-12-30: **Settings → HTTPS Certificate** checks this Pi’s hostname,
installed certificate, expiration, and automatic renewal timer. Owners can request
and install their own Let’s Encrypt certificate or test renewal from the page.
Certificate changes use a centered **Pi Linux administrator username/password**
prompt, separate from NodeMin login. Password fields include **Hold to view**.

After installing NodeMin, set up the optional Debian tools once from this package:

```sh
sudo sh https-install.sh
```

Use a public hostname pointing to this Pi and allow public TCP 80 for validation
and 443 for HTTPS. The page does not modify a router or firewall. Owners explicitly
accept the Let’s Encrypt agreement before requesting a certificate. Existing ASL3
Apache configuration is backed up; certificates and renewals are preserved when
NodeMin is removed. See [HTTPS setup and recovery](docs/HTTPS.md).

## Live IAX2 Web Radio (beta)

W5UOK edit 2026-12-29: the installer explicitly loads `app_senddtmf.so`
and verifies that its `PlayDTMF` manager action is available. This is required
on ASL3 installations that disable automatic module loading. The radio broker
checks PTT availability before creating a call. Updating an existing bridge
requires rerunning `sudo sh radio-install.sh` from the updated package.

PTT releases on button or window mouse/pointer release, lost pointer capture,
Space release, or loss of focus. A heartbeat reporting an unheld button also
releases the server PTT. If a requested release is not acknowledged within
1.5 seconds, the browser disconnects its radio call. These protections are
in addition to the independent heartbeat and selected transmit limits below.

W5UOK edit 2026-12-30. **Development-node testing is still required before
unattended or production use.** This beta supports one active browser
audio session per server. If another device is connected, a prominent notice appears
below PTT. Tap PTT or Connect receive audio to open a centered confirmation.
Cancel leaves the other device connected; **Disconnect other device & connect here**
requests an authenticated takeover. The server releases the old PTT and hangs up
its call before starting the new receive connection. A fresh PTT press is required
to transmit. The replaced device does not automatically take the connection back.
If release cannot be confirmed, the takeover is refused. Phone/tablet compatibility testing continues; USB/Bluetooth PTT integration
remains future work.

The audio path is:

**Browser microphone/speaker → HTTPS WebSocket → PHP audio bridge → Asterisk
media channel → authenticated local IAX2 call → app_rpt / configured node.**

The IAX2 call uses the server's actual bind port (4569 by default), its IAX2
configuration, and the node already configured in rpt.conf. Existing IAX2
accounts are preserved. A dedicated localhost-only account is included from
`/etc/asterisk/iax-nodemin-radio.conf`; its secret never goes to the browser.
No SIP endpoint, cloud service, Python service, TURN server, new public UDP
port, or browser plug-in is required. The Asterisk WebSocket media driver
serves only as a local audio adapter; the call into app_rpt is IAX2.

### Install and remove

Requires a running ASL3 with chan_websocket (Asterisk 22.8+ recommended),
PHP CLI, systemd, Apache proxy modules, and an existing trusted HTTPS NodeMin
installation. It uses the Asterisk modules supplied by ASL3 and aborts if a
required module is missing or another application already uses Asterisk HTTP.

From the complete extracted NodeMin package:

```bash
sudo sh install.sh
sudo sh radio-install.sh --check
sudo sh radio-install.sh
```

Alternatively use `sudo sh install.sh --with-radio`. Future full package
updates refresh an already-installed radio bridge. Changing the configured
node list or the IAX2 port requires rerunning the radio installer.

To remove only browser radio and retain NodeMin, all other IAX2 users, and
rpt.conf:

```bash
sudo sh radio-install.sh --uninstall
```

A full `sudo sh install.sh --uninstall` removes the optional bridge first.
Private recovery copies are under `/var/backups/nodemin/radio-*`. The radio
installer adds separate include files to modules.conf, http.conf, manager.conf,
iax.conf and extensions.conf. Uninstall restores unmodified originals or
removes only its include when another edit has been made. rpt.conf is read for
compatibility checks and is never rewritten. Native modules loaded during
setup may remain loaded until the next Asterisk restart after removal.

### Use

1. Sign into NodeMin and open **Web Radio**.
2. Receive audio connects automatically while the page is visible, with the
   microphone prepared automatically after receive connects and PTT off. If browser autoplay is blocked, choose **Start
   listening** once to allow sound. **Connect receive audio** can retry a failed
   connection. Station telemetry may announce the new connection.
3. Allow microphone permission if asked. The selected microphone enables automatically; **Enable microphone** remains available if your browser needs a retry.
4. Hold **PTT — Push to Talk** to transmit. Release it to listen. Receive speaker
   audio is muted while transmitting to reduce acoustic feedback. A focused
   PTT button also supports holding Space.
5. Switching tabs keeps receive audio and the prepared microphone connected;
   PTT releases immediately. Web Radio opens in a dedicated tab; keep it open
   while other NodeMin pages use the main dashboard tab. Returning to Web Radio
   checks the selected microphone and prepares it if needed; PTT is still required
   to transmit. Closing or reloading the radio tab disconnects audio. Third-party
   applications and external links open separately. **Disable microphone** stops the microphone explicitly.
   **Disconnect** stops automatic reconnection until you choose Connect or open
   the page again. Web Radio recording can capture the live connection; the
   Voice Announcements recorder stays separate and microphone-only.

The browser uploads only 8 kHz G.711 mu-law frames while PTT is acknowledged.
Audio is decoded/resampled on the user's device. The PHP service relays bytes
and does not archive recordings. Its buffers are bounded; delayed network
audio disconnects instead of building a long transmission queue. The Web Radio recorder supports the live receive connection without keying PTT;
only its explicit Play over radio action transmits a recording. Use a headset
for testing.

### Access and PTT protection

The bridge binds only to 127.0.0.1:9077; Asterisk media HTTP binds only to
127.0.0.1:8088. Apache exposes only the same-origin HTTPS radio socket. The
broker validates the existing NodeMin session, password version, two-hour
inactivity limit, origin, CSRF token and configured node before creating a
call. Password changes, account deletion, logout, or expired login disconnect
audio. No IAX2/AMI secret or general shell/AMI command endpoint is exposed.

PTT uses ASL3 simplex phone-control mode through IAX2, with fixed * to key and
# to release. Custom function/end characters are refused during setup. The
PHP broker enforces a selected **1, 3 or 5-minute transmit limit** and a **two-second
PTT heartbeat deadline**, releases on disconnect and closes its call on failure.
Repeated PTT-down messages do not toggle a keyed call. A server timeout
requires release before keying again. No other DTMF commands are accepted
by this audio endpoint. Activity metadata (not audio or secrets) is written to
`/var/lib/nodemin/install/web-radio.jsonl` with bounded rotation.

Diagnostics:

```bash
sudo systemctl status nodemin-radio
sudo journalctl -u nodemin-radio -n 30 --no-pager
sudo asterisk -rx 'iax2 show channels'
```

Browser DSP, socket framing and failure handling have fixture tests; these
do not replace hearing an actual receive/transmit test on the intended node.
Official references: [ASL3 app_rpt modes](https://allstarlink.github.io/adv-topics/apprpt-dialplan/),
[Asterisk media WebSocket](https://docs.asterisk.org/Configuration/Channel-Drivers/WebSocket/),
and [AMI PlayDTMF](https://docs.asterisk.org/Asterisk_22_Documentation/API_Documentation/AMI_Actions/PlayDTMF/).

### Web Radio audio devices

W5UOK edit 2026-12-29: Web Radio has separate **Microphone** and
**Speakers / audio output** dropdowns. **System default microphone** and
**System default speakers** are always included. Preferences and volume stay
in this browser; device IDs are not sent to the Pi.

Use **Allow audio device access** if names are missing. This explicitly requests
browser permission, lists devices and stops its temporary microphone stream.
It does not connect to the node or transmit. **Refresh devices** updates the
list without opening the microphone. USB/Bluetooth changes update the lists
through the browser's device-change event.

Select a microphone before enabling it or change it while connected. Changing
an enabled microphone releases PTT, stops the previous input, and opens the
selected input with its transmit gate off. If a microphone disappears, PTT
is disabled and receive audio stays connected.

Speaker selection uses the browser's AudioContext.setSinkId support. A native
**Choose speakers** permission button is shown when selectAudioOutput is
available. If the browser cannot route to a specific speaker, it uses System
default and the page directs users to their operating-system/browser sound
settings. Failed live speaker changes keep the previous working route.

**Test speakers** plays a short quiet tone on the selected output. This works
without a radio connection, never requests microphone permission, and sends
no test audio to ASL3. Speaker volume is independent of the computer's system
volume. Microphone and speaker choices belong to the phone/tablet/computer
running the browser, not the Pi's USB radio interface.

References: [AudioContext output selection](https://developer.chrome.com/blog/audiocontext-setsinkid)
and [speaker permission API](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/selectAudioOutput).

### Maximum transmit time

W5UOK edit 2026-12-29: the Web Radio **Maximum transmit time** dropdown
offers exactly **1 minute, 3 minutes, and 5 minutes**. The default
is one minute; the last selection is remembered in this browser. Select the
limit before pressing PTT. It is locked for that transmission and cannot be
extended by changing the menu or repeating PTT-down. Both pointer and Space
PTT use the selected timer. The PHP broker independently validates the choice
and always refuses a limit over five minutes. Normal release, connection loss,
login expiry and the separate two-second heartbeat deadline still release PTT
earlier. These choices do not override an ASL3/rpt.conf or radio hardware
timeout that may be shorter. Local Record and review retains its separate
60-second recording limit.

The Web Radio hard maximum is five minutes. The ten-minute choice is not
available. When raising a separate ASL3 station timeout, apply the override
only to the intended node and back up rpt.conf first; that setting applies to
all transmit sources on that node. The browser still enforces a selected
shorter limit, and the heartbeat watchdog is independent of either timeout.

W5UOK edit 2026-12-29: the **Maximum transmit time** menu is directly below
the **PTT — Push to Talk** button. Hold the button to transmit and release it
to listen. The choices remain 1, 3 and 5 minutes, with a five-minute hard cap.


### Favorites and Diagnostics layout

W5UOK edit 2026-12-29: Node Link/Controls places the operating controls above
Connected links. Open Favorites there to save, update, select, connect or remove
entries. All local nodes uses the shared `[general]` favorites list; This local
node only uses the selected node's section. Shared and local entries can coexist.
To rename the label or update connection settings, select the entry, edit and
save with the same node number and list. To change its node number or list,
save a new entry and remove the old one. Save and Remove never connect nodes.

The sidebar Diagnostics page now contains Rpt Stats and the Control catalog.
Both remain available to signed-in NodeMin users with the existing request-token
and fixed-command validation. The page uses the selected local node and the
existing NodeMin theme. No additional background polling is added.


### Native LsNodes page

W5UOK edit 2026-12-29: the LsNodes link under Connected links opens a separate,
authenticated NodeMin tab. It shows node statistics, local/direct/indirect
network entries, callsign, frequency/description, location, direct connection
details, HTTP/RPT registrations and IAX2 registrations. Diagnostics also links
to this page. Missing directory details and unavailable reports stay explicit.

The PHP implementation is independent of Supermon and its Perl CGI script.
It runs only the fixed read-only commands `rpt nodes`, `rpt stats`, `rpt lstats`,
`rpt show registrations` and `iax2 show registry`, for a configured local node.
It adds no command or transmit controls. Reports have time and size limits,
share a fifteen-second server cache, and refresh every thirty seconds while
the page is visible. Hiding the tab pauses polling. There are no reverse-DNS
lookups, external public-IP calls or external directory requests in this page.
The local ASL3 directory is read once per report to resolve up to 200 entries.
Detailed local reports include peer and registration addresses and require a
current NodeMin login.

Checks: `php -n tests/lsnodes.php` and `node tests/lsnodes.cjs`.

### Standalone Terminal

W5UOK edit 2026-12-29: **Terminal** in the sidebar opens an embedded Pi SSH
terminal in NodeMin. It uses your current NodeMin login, followed by your Pi
Linux username and password (normally the same account password used for sudo).
Use `sudo` inside the shell when required. NodeMin does not save Linux passwords
or terminal contents. Session open/close events, website user and Linux username
are logged to the service journal. Linux SSH/PAM may also log login attempts.

The fresh-install command at the top of this page already installs Terminal.
For an existing installation that does not yet have its backend, run from the
extracted package:

```sh
sudo sh terminal-install.sh --check
sudo sh terminal-install.sh
```

The combined fresh installation also includes Web Radio; use the complete
command at the top of this page.
Later complete installer runs refresh an already installed terminal backend.
To remove only the backend, keeping the website and Linux SSH configuration:

```sh
sudo sh terminal-install.sh --uninstall
```

Requires PHP CLI 8.2+, POSIX support, Apache proxy modules, OpenSSH client/server
and util-linux (`script` and `stty`). Setup detects the SSH port and pins the
Pi's full Ed25519 host public key. It does not change SSH passwords, firewall
rules or sshd configuration. If the host key changes, rerun terminal setup after
verifying that change. The Linux account must permit local SSH password or
keyboard-interactive authentication. Public-key-only accounts cannot sign in
through this terminal.

The PHP relay runs as www-data, accepts only loopback connections and proxies
through the same trusted HTTPS website. It checks the NodeMin session, request
token and WebSocket origin before starting SSH. The SSH destination is fixed to
this Pi. One terminal is supported at a time, up to one hour, with bounded input,
output and scrollback. Leaving the page disconnects it. Linux permissions and
sudo policy remain in force. No Cockpit, Python, Node.js runtime or CDN is needed.

The browser display vendors xterm.js 6.0.0 and addon-fit 0.11.0 under their MIT
licenses in `web/assets/vendor/`. Four style creation sites in xterm.js call
`NodeMinTerminalStyle` so only generated terminal styles receive the page's
random CSP nonce; global inline-style permissions remain disabled. The backend
uses PHP and the Pi's standard OpenSSH client. Checks: `php tests/terminal.php`.

### Background Web Radio audio

W5UOK edit 2026-12-29: switching tabs or applications releases PTT immediately
while keeping receive audio, the selected speakers and the prepared microphone
connected. The microphone enables automatically after receive connects and remains ready until Disable microphone,
Disconnect, a device removal or the radio document closes. The microphone track
and transmit gate remain muted outside held, server-acknowledged PTT. The existing
two-second transmit watchdog and 1/3/5-minute limits still apply.

While the radio is connecting or connected, its NodeMin sidebar links open a
separate tab. Keep the radio tab open while browsing other NodeMin tools. Closing
or reloading that radio tab still ends its audio session. This avoids an extra
radio connection or a permanently running application shell. A suspended mobile
browser or sleeping device may pause audio; browser autoplay permission still
applies. Native WebSocket ping/pong monitors receive connectivity separately from
JavaScript transmit heartbeats, so background timer throttling alone does not
end receive. Logout, revoked credentials and the two-hour login expiry still
close the radio connection. No audio is recorded by this change.

### Web Radio connection announcement scope

W5UOK edit 2026-12-29: the Web Radio page defaults its own connection and
disconnection notices to Local. Global is an explicit per-session dropdown
choice; it is never saved. Disconnect returns the selector to Local. This
does not change microphone/PTT routing or courtesy-tone settings.

The broker uses a 0-prefixed ASL3 client identity, which suppresses the native
network CONNECTED/REMDISC notices for this client in the reviewed app_rpt 3.10.9
code. It then queues the installed ASL3 English connected/disconnected sound
through fixed, validated `rpt localplay` commands for Local or `rpt playback`
for Global, matching Announcement Manager's playback distinction. It requires
no speech synthesis, extra process running in the background, or ASL3 rebuild.
The dropdown controls future notices; changing it does not replay a connection
announcement. To explicitly request a Global connection notice, Disconnect,
select Global, then Connect receive audio. Normal page entry starts Local.

Scope is limited to **NodeMin Web Radio's own client notices**. ASL3 continues
to exchange telemetry for other native node-to-node links; this feature does
not guarantee that remote nodes remain silent or filter their events. Old
NM-prefixed sessions must disconnect before the new identity takes effect.
No changes are made to rpt.conf, other clients, voice links, or the ASL3 module.

Source reviewed for client-name handling: [ASL3 app_rpt 3.10.9](https://github.com/AllStarLink/app_rpt/tree/3.10.9), especially `apps/app_rpt.c` and `apps/app_rpt/rpt_telemetry.c`. Automated checks validate the command scope, fixed sound paths, configured nodes, default/reset behavior, and PTT separation. An on-air playback comparison requires an operator-led test.

### Automatic microphone preparation

W5UOK edit 2026-12-29: opening Web Radio automatically connects receive audio
and then requests the selected microphone. With existing browser permission,
no Enable microphone click is needed. A first permission request or browser
autoplay restriction still needs the user's normal approval. A denied or
missing microphone leaves receive connected and PTT unavailable, with a manual
retry control. Selecting another microphone retries that chosen device.

Microphone audio stays muted and no microphone packets are sent until held PTT
is acknowledged by the server. Explicit Disable microphone is respected while
that connection remains open. Disconnect/navigation cancels a pending permission
request and stops any stream returned later. A new page or explicit receive
connection prepares the microphone again. No passwords, permissions or device
choices are changed on the server.

### Returning through another Web Radio tab

W5UOK edit 2026-12-29: pages in the same NodeMin login coordinate radio ownership
through a browser-local BroadcastChannel. A newly opened or returning radio view
requests the older view to release its call and microphone. The foreground view
then connects receive and automatically prepares its selected microphone. The
older view stays idle until returned to, preventing competing calls and repeated
Enable microphone clicks. Background receive still continues while browsing
non-radio pages. Browser Back/Forward cache restoration also starts receive and
microphone preparation again. Explicit Disconnect remains respected.

PTT is released immediately on a handoff; it never resumes automatically.
The existing server authentication and watchdog remain in force. Same-login tab
handoffs suppress this client's duplicate connection/disconnection notices;
other telemetry scope settings remain unchanged. Different logins/browsers
cannot take over through this browser-local channel. Browsers without the
coordination API must use the original active radio tab or close it first.
Close pre-update duplicate radio tabs once when installing this change. No
additional background service, audio copy or Pi radio session is added.

<!-- W5UOK edit 2026-12-29: page-specific file editor unlock. -->
File Loader & Editor requires your current NodeMin password on every new page. Its unlock lasts at most two hours and ends on closing, refreshing or leaving the page. A lightweight heartbeat maintains the website session only while that grant is valid; the editor deadline is never extended. See [File Editor](docs/FILE_EDITOR.md).

<!-- W5UOK edit 2026-12-29: independent Asterisk workspace. -->
### NodeMin Asterisk

Open **Asterisk** in the side menu or **NodeMin Asterisk** in Applications. Status shows service state, uptime, HTTP/IAX registrations and local nodes. Settings opens the existing protected configuration tools; Console runs diagnostic reports. Service changes require administrator access, confirmation and the current NodeMin password. The native PHP helper is included in the bundled System Manager installer and uninstall. See [Asterisk](docs/ASTERISK.md).

<!-- W5UOK edit 2026-12-29: original bundled Help workspace. -->
### Help and ASL3 command reference

**Help** is available in the sidebar and Applications to every signed-in NodeMin user. It includes searchable Linux, Asterisk CLI and DTMF examples, copy buttons, troubleshooting, file/port notes and a glossary. Search runs in the browser with no API or model on the Pi. Official manuals, an explicit online search and an optional AI-provider dropdown open separately; no server configuration or logs are sent automatically. The dropdown offers ChatGPT, Gemini, Claude / Sonnet and Perplexity / Sonar; AI processing stays on provider servers. See [Help](docs/HELP.md).

## WAV / MP3 recording and temporary Pi storage

W5UOK edit 2026-12-30: choose WAV or MP3 before recording. MP3 encoding happens in the browser, not on the Pi. Finished recordings are staged privately on the Pi for seven days, with visible PC download and saved-file browsing. Authorized users can explicitly keep a permanent announcement-library copy. Daily cleanup only purges expired temporary recordings; existing announcements are never automatically deleted. Archive files to a PC and periodically purge unneeded permanent library files. See [recording formats, limits, retention and encoder credits](docs/RECORDINGS.md).

## Station Backup & Restore

W5UOK edit 2026-12-30: System Manager now provides administrator-only station archives, PC download/upload, validated restore previews and pre-restore recovery copies. After reinstalling ASL3 and NodeMin, upload the PC backup to recover saved configuration, accounts, favorites and announcement audio. Run `sudo sh backup-install.sh` once for PHP ZIP support and NodeMin-only upload limits. This is a sensitive, unencrypted configuration archive, not an OS image. See [backup scope, limits and crash recovery](docs/BACKUP-RESTORE.md).

W5UOK edit 2026-12-30: Create backup also runs ASL3’s native backup and AllStarLink upload using its configured node identity. NodeMin reports native local/cloud results separately; the larger NodeMin ZIP remains a separate PC-download archive. See the backup guide for native setup and the 2 MB cloud limit.

W5UOK edit 2026-12-30: Web Radio recording can capture the microphone, incoming node audio, or both. Its review panel also offers explicitly confirmed Play over radio and Stop controls through the existing IAX2 connection. Other recorders remain unchanged. See [recording behavior and limits](docs/RECORDINGS.md).

W5UOK edit 2026-12-30: NodeMin website login now expires after **two hours of inactivity**. Pages, node controls, Web Radio authentication and terminal authentication share the same policy. Background status/audio traffic does not extend it. File Editor retains its separate two-hour unlock deadline; the terminal retains its separate one-hour connection cap.
