# Optional NodeMin plugins

W5UOK / December 30, 2026. Development branch; separate from the current stable beta package.

## Digital Voice dashboard preview is available

The first optional NodeMin Digital Voice plugin is implemented in
[plugins/digital-voice](../plugins/digital-voice/README.md). Its installer defaults
to disabled and offers an explicit No-by-default choice to enable only local
read-only status. It never starts DVSwitch, changes ASL routes, opens digital
network connections or transmits. The connection controls and activity feeds are
visibly marked as planned rather than presented as working features.

The responsive dashboard includes a sample-data preview, fixed-unit service
states, identity/mode/route readiness checks, NodeMin administrator authentication,
manual refresh with a shared bounded cache, and a separate ownership-checked
uninstaller. No sudo rule, daemon, timer or cron entry is added. The existing
DVSwitch software is preserved. Updated NodeMin pages detect the installed plugin
and add shortcuts to Applications and the left menu, including a Disabled or
Read-only label. Opening these links does not activate the plugin. Backend
package installation and approved operating profiles remain future work.

The design below governs later stages, including any backend-package installer.

## Installation and activation are separate

NodeMin must work without Digital Voice or other optional third-party tools.
The base installer offers an explicit choice; default is No. A plugin can be
added later or removed without reinstalling NodeMin. Merely downloading,
installing or opening a dashboard must not activate a radio bridge.

Track distinct states: not installed, installed but inactive, configured,
activated, and error. Also report the real backend service/network state.
A disabled NodeMin plugin does not imply that an independently installed
DVSwitch instance has stopped.

## Digital Voice plugin

Use established DVSwitch audio/network components with a NodeMin-owned PHP
interface and a .sh entry point. First add read-only detection/status. Subsequent
work can add approved profiles, destinations, favorites and explicit audio
routing. Keep one selected profile initially; do not automatically bridge
multiple networks. Keep network access subject to the selected operator's rules.
BrandMeister's published US rules do not support analog-network bridging; the
plugin must not treat a connector or a directory entry as bridging permission.

New plugin-managed backend installs must stay stopped and disabled at boot until
activation is requested. Account for package maintainer scripts, dependencies,
Monit and other service supervisors. Preserve and restore any temporary installer
startup controls. Do not modify shared system startup controls permanently.

Detect a pre-existing DVSwitch installation and its service state before making
changes. Do not reinstall, stop, purge or claim ownership of existing software
silently. Activating the NodeMin UI and enabling an audio route are separate
operator actions. Tests that could transmit require fresh operator approval;
opening a page, updating a directory or running a check must never start a test.

## Uninstall and recovery

Record exactly which files, settings, service changes and packages were created
by the plugin. Offer a private configuration backup. Removing the NodeMin plugin
removes its own UI/helper integration while retaining pre-existing third-party
software and user data. Removal of plugin-installed backend packages needs its
own explicit choice and dependency/ownership checks. Do not blindly autoremove
shared libraries or delete existing ASL configuration. Provide rollback for a
failed installation or activation.

## Downloads and provenance

Publish versioned source/download links and SHA-256 checksums for approved plugin
packages in the NodeMin repository. Pin external installer versions rather than
running a moving main branch as root. Keep developer credits, notices and
component licenses. A mirrored bootstrap script alone does not contain all of
its downloaded packages and is not a guarantee of offline installation.

The upstream reference is stored at
[vendor/installers/kd5fmu-multi-app](../vendor/installers/kd5fmu-multi-app/README.md).
It is not wired into the base installer or any web endpoint. The optional-plugins
branch includes the current beta.3 licensing baseline, but does not replace its
published download. The first dashboard does not execute this external installer.

## Other tools in the reference installer

| Tool | Planned handling |
| --- | --- |
| DVSwitch Server | Candidate backend for optional NodeMin Digital Voice; installed inactive by default in the future wrapper. |
| AllScan | Optional external application; separately reviewed install/remove flow. |
| Supermon | Optional external legacy dashboard, never a NodeMin requirement or automatic install. |
| Original SkywarnPlus | Reference only; preserve the existing SkywarnPlus-NG integration and do not replace it automatically. |

Review each tool's current installer, license, dependencies, activation and
uninstall independently. Do not expose an unrestricted multi-application shell
runner through a web page. NodeMin's account permissions and bounded privileged
helpers must enforce each allowed operation.
