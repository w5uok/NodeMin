# NodeMin 0.2.0-beta.3

Released for community beta testing on December 30, 2026. Maintainer: W5UOK.

These are the historical beta.3 release notes. The one-command installer now
installs beta.4; see the [current beta.4 release notes](https://github.com/w5uok/NodeMin/blob/beta/docs/RELEASE_NOTES.md).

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
[HTTPS setup](HTTPS.md) for certificate options.

The setup script now installs **beta.4** and retains its verified package folder for
recovery. For an existing NodeMin installation, read the update instructions and
keep a station backup first; the packaged installer's existing update guards
still apply.

## Complete package

For the historical beta.3 package, download [nodemin-0.2.0-beta.3.zip](../downloads/nodemin-0.2.0-beta.3.zip).
Extract it outside the website directory and run `sudo sh install.sh --check`,
then `sudo sh install.sh`. Use `--install-deps` when Debian prerequisites are
missing. Git and a custom Python application are not required by NodeMin.

The package includes the dashboard, login and settings, Node Link/Controls,
Diagnostics, Favorites, File Loader & Editor, System Manager, Asterisk Service
View, Help, Backup & Restore and native Voice Announcements. Web Radio
and Terminal services are bundled and installed together by the fresh-install
command above. SkywarnPlus-NG is a separately installed upstream application
with its own optional installer and login.

## Updates in beta 3

- Add the complete GPL version 3 license and apply GPL-3.0-or-later to original
  NodeMin code and project documentation, with third-party license exceptions.
- Preserve MIT terminal notices and the LGPL MP3 encoder notices and source.
- Document voluntary support and GitHub Sponsor-button setup. A live funding
  destination remains unset until the maintainer supplies a verified public link.
- Include the license and notices in the complete source/installer archive.
  No radio routing, network, service or authentication behavior changes.

## Updates in beta 2

- Web Radio opens in its own reusable tab. Other NodeMin tools share the main
  dashboard tab, while third-party tools and external references open separately.
- Clicking Web Radio again focuses its existing matching-node tab without
  reconnecting audio. Links from that radio tab return to the main dashboard tab.
- Receive audio stays connected when switching tabs. Returning checks the selected
  microphone; a previously disabled microphone is prepared again with its transmit
  gate muted. Browser-denied access still needs the manual permission controls.
- Switching tabs releases PTT. Closing or reloading the radio tab disconnects audio;
  mobile browser suspension can also pause it. No hidden-page workspace is used.
- Automated tab, microphone, playback, status and HTTP checks run without live RF.
  This update did not run a local or global transmission test.

## Included beta features

- Native Voice Announcements retains the compact centered layout and now uses
  NodeMin-owned PHP templates and helpers. No separate Announcement Manager,
  Freeloader, Supermon or jQuery installation is needed.
- Speech generation, WAV/MP3 upload, WAV downloads, installed clips, local/global
  playback and editable numeric schedules are included. Schedules default to
  local/polite and use the Pi timezone. Polite skips a busy or unreadable node.
- Voice Announcements stays microphone-only. Web Radio separately supports
  recording Microphone, Incoming node audio or Both and confirmed Play over radio.
  WAV/MP3 PC downloads and private seven-day recording staging remain available.
- Website, node-control, radio and terminal authentication use the shared
  two-hour inactivity policy. File Editor has its separate absolute two-hour,
  page-bound unlock. Linux authentication is used by the terminal.
- Station backups include native announcement audio and schedules. Restored
  jobs start paused and require explicit enable/edit authorization.
- The installer, website footer, backup metadata, documentation, previews and
  download now identify the same beta version.

## Updating an existing NodeMin installation

Keep a current station backup and a PC copy. Extract this complete package in a
new directory; keep the old folder available for recovery. Run the normal
installer from the new package. Private accounts and settings are preserved;
customized managed files stop the upgrade for review. Do not copy a few web
files from one version into another.

An installed optional Web Radio or Terminal service is refreshed by the full
installer. Plan a brief interruption to those sessions. ASL3 itself is not
restarted. Radio setup can reload the dedicated Asterisk configuration includes.

For an old separate Announcement Manager, test the native page first, then use
`sudo php tools/retire-legacy-announcements.php` to check and add `--apply` to
retire it. The tool preserves audio, makes a private recovery copy and blocks
unmigrated schedules or ASL3 references. It does not remove Freeloader or other
applications. Fresh installations need no legacy retirement step.

## Verification and beta limits

Native announcement local speech and global speech to a linked node were heard
and confirmed by the operator on the development station on December 30, 2026.
Automated tests cover isolated scheduling/command dispatch, authentication,
install/uninstall, backup recovery, recording and download behavior. Those tests
do not transmit on a live radio. The desktop page was inspected in Chrome.

Continue testing your own Pi, radio interface, phone and browser. No universal
hardware certification, unattended-operation guarantee or measured whole-system
resource budget is claimed. Web Radio supports one browser audio session per
server and 1/3/5-minute PTT limits; station hardware/rpt.conf can stop it sooner.
USB/Bluetooth PTT integration and multi-network voice gateways are future work.

Historical alpha commits remain in Git history. The current package is beta.
