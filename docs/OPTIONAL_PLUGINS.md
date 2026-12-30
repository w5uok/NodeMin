# Optional NodeMin plugins: proposed design

W5UOK / December 30, 2026. Design and upstream reference only; no plugin is implemented by this document.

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

[Download the pinned upstream source reference](../downloads/plugin-sources/kd5fmu-multi-app-source-95335fdab7ed.zip).
This download is a source reference, not a finished NodeMin plugin installer.

Publish versioned source/download links and SHA-256 checksums for approved plugin
packages in the NodeMin repository. Pin external installer versions rather than
running a moving main branch as root. Keep developer credits, notices and
component licenses. A mirrored bootstrap script alone does not contain all of
its downloaded packages and is not a guarantee of offline installation.

The upstream reference is stored at
[vendor/installers/kd5fmu-multi-app](../vendor/installers/kd5fmu-multi-app/README.md).
It is not wired into the base installer or any web endpoint. The optional-plugins
branch is separate from the tested beta.2 download; no current beta package was
replaced by this planning work.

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
