# NodeMin Digital Voice — optional dashboard preview

Copyright (C) 2026 Rodger Williams (W5UOK) and NodeMin contributors.
SPDX-License-Identifier: GPL-3.0-or-later. See the repository's [LICENSE](../../LICENSE).

This first version provides an original, responsive NodeMin interface and a
bounded local service/configuration readiness report. It is **disabled by
default**. It does not install DVSwitch, start/stop services, open network
sessions, change ASL configuration, play audio or transmit. Connection controls
are visibly disabled placeholders. Last-heard feeds are not implemented yet.

The visual direction is one **Connect to** area for analog and digital
destinations, plus favorites clearly labeled by network family. The listed
AllStar, EchoLink, DMR, YSF, D-Star, NXDN, P25, SVXLink and M17 buttons are design
placeholders, not a claim that connectors or cross-mode bridges are implemented.

## Install and remove

With NodeMin already installed, from the NodeMin source directory:

```sh
sudo sh plugins/digital-voice/install.sh
```

Interactive installation asks whether to enable the **read-only dashboard**;
the default is **No**. Noninteractive installation stays disabled. No apt or Git
is required by this plugin installer; PHP CLI is already required by NodeMin.
It neither runs the referenced multi-app installer nor claims existing DVSwitch
packages. Existing digital services retain their current running/boot state.

Visit `https://YOUR-NODE/nodemin/digital-voice.php` with a trusted HTTPS
certificate and an existing NodeMin administrator account. This initial plugin
uses the `user_admin_users` access list. No second login is created. Background
JSON requests do not extend the two-hour NodeMin idle timeout.

```sh
# Enable or disable local read-only status; these commands never activate audio:
sudo php plugins/digital-voice/manage.php enable
sudo php plugins/digital-voice/manage.php disable
# Remove only this optional plugin:
sudo sh plugins/digital-voice/uninstall.sh
```

Updated NodeMin pages detect this plugin and add Digital Voice to Applications
and the left menu, including its Disabled or Read-only label. Both links open
the same dashboard tab and do not activate the plugin. Without the plugin files,
these optional shortcuts are omitted. The stable beta download is unchanged;
this navigation integration is on the optional-plugins development branch.
Core NodeMin uninstall does not remove this separately owned plugin: remove the
plugin first. Its files do not replace core managed files.

To inspect the sample layout while remaining disabled, open
`https://YOUR-NODE/nodemin/digital-voice.php?preview=1`. This also requires your
NodeMin administrator login and does not collect live status.

## Small by design

Status uses one bounded, unprivileged `systemctl show` call for eight fixed units.
The deadline is two seconds and the output limit is 64 KiB. Only allowlisted
states and configuration flags are returned, never raw configuration or secrets.
Configuration reads are limited to 256 KiB and reject symlinks. Unreadable
configuration is reported as unknown. Included rpt.conf files are not scanned.
No root helper, new sudo rule, daemon, cron job or audio engine is installed.
One on-demand cache is shared for 30 seconds; refreshing is manual. Opening the
disabled page does not collect status. There is no automatic browser polling.

Files are root-owned under `/var/www/html/nodemin/digital-voice/`, plus the
`digital-voice.php` entry point. Root controls activation in
`/etc/nodemin/digital-voice.json` (root:www-data, 0640). Ownership hashes are in
`/var/lib/nodemin/digital-voice-install.json`. Before changes the installer saves
a private recovery copy under `/var/backups/nodemin/digital-voice-*`. It refuses
unmanaged or customized destinations rather than silently overwriting them.
The tiny status cache can remain after removal; no collector remains to update it.

## Preview and validation

```sh
php plugins/digital-voice/tools/preview.php
php plugins/digital-voice/tests/run.php
php plugins/digital-voice/tests/access.php
# Root-only isolated installer fixtures (temporary files, no service operations):
sudo php plugins/digital-voice/tests/lifecycle.php
```

Open `plugins/digital-voice/preview/index.html`. All displayed states in that
offline preview are illustrative. It makes no status, microphone or audio calls.

## Credits and network boundaries

Thanks to the DVSwitch developers for Analog_Bridge, MMDVM_Bridge,
Analog_Reflector, the HTML client and related tools. Their software remains
separately licensed; this plugin does not copy or redistribute their interface.
The [official client guide](https://dvswitch.org/Analog_Reflector.pdf) informed
the information layout. The optional upstream installer reference is maintained
separately on the development branch, with original author/license notices.

Network permission is separate from technical compatibility. BrandMeister US's
[published bridge policy](https://help.brandmeister.us/bridges/bridging-to-brandmeister)
does not support analog-network bridges. Do not assume that a DMR connector
permits ASL-to-BrandMeister bridging. Other networks require their own review.
Future transmit or routing tests require explicit operator approval.
