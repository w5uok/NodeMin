# SkywarnPlus-NG integration

W5UOK edit 2026-12-29.

NodeMin uses the **upstream SkywarnPlus-NG dashboard** for configuration. It does
not duplicate its county, voice, notification, remote-node or alert settings.
Open **Settings > SkywarnPlus-NG**, or the SkywarnPlus-NG Applications entry.

The page checks installation and dashboard readiness on opening and when you
choose Refresh. It has no background polling. Installed NG opens in a separate
tab at `/skywarnplus-ng/`. When missing, **Install SkywarnPlus-NG** requests your
current **NodeMin account password** in the centered authorization popup and
queues the fixed installer as a systemd job. Only NodeMin user administrators can
request installation. No browser-provided command, package URL or filesystem path
is accepted. Status responses never include configuration secrets or passwords.

## Optional installation

ASL3 and NodeMin must already be configured. Supported targets are Debian 12/13,
amd64/arm64. The pinned upstream **2.0.2** package is checked against its GitHub
release SHA-256 digest before installation. Python is used by NG itself; the
NodeMin integration and installer are PHP, with shell launchers. The optional
installer adds Debian's `php-yaml` reader. The main NodeMin installer does not
automatically install NG or add another APT repository.

From the extracted complete NodeMin package, the equivalent terminal command is:

```bash
sudo sh skywarn-install.sh
```

For browser-started installations, check progress with:

```bash
sudo journalctl -u nodemin-skywarn-install --no-pager -n 60
```

The installer preserves original SkywarnPlus files. It backs up its configuration
and recognized `/etc/cron.d/SkywarnPlus` and
`/etc/cron.d/ASL3_Supermon_Workaround` jobs under
`/var/backups/nodemin/skywarn-migration-*`, then disables those jobs. Custom jobs
and legacy jobs found in other crontabs require manual review. Do not run both
weather-alert engines on the same radio.

NG starts with **radio output off**, **Local** playback, no selected counties and
example alert scripts disabled. The backend listens on loopback; the packaged
Apache proxy provides the dashboard URL. No rpt.conf include is enabled, no
Asterisk restart is requested and no radio test is sent by NodeMin.

## Dashboard login and setup

The upstream dashboard uses its **own login**, separate from NodeMin and Linux.
Fresh NodeMin-managed installations use username **nodemin** and a random password
stored root-only on the Pi. Display it in your Pi terminal:

```bash
sudo cat /var/backups/nodemin/skywarn-migration-*/ng-dashboard-login.txt
```

Change that password in NG Configuration. Existing NG credentials are preserved.
NG installation and authentication are not proof that alert radio playback is
configured or tested. Add your actual NWS counties and node numbers in NG, review
Local/Global behavior, then enable the desired announcements deliberately.

For service problems:

```bash
sudo systemctl status skywarnplus-ng
sudo journalctl -u skywarnplus-ng --no-pager -n 60
```

## Removal and legacy recovery

From the complete NodeMin package:

```bash
sudo sh skywarn-install.sh --uninstall
```

This stops/disables NG and removes its Debian package without removing its live
configuration, data, NodeMin or legacy backups. It does not automatically resume
old radio announcements. To explicitly restore the backed-up legacy cron jobs
while NG is stopped:

```bash
sudo sh skywarn-install.sh --restore-legacy
```

Removing NodeMin's website alone leaves this optional upstream package installed.
The original SkywarnPlus source directory is never deleted by this integration.

## Developer credit and thanks

[SkywarnPlus-NG](https://github.com/hardenedpenguin/SkywarnPlus-NG) is maintained by
**Jory A. Pratt / hardenedpenguin** and contributors, based on
[SkywarnPlus](https://github.com/Mason10198/SkywarnPlus) by **Mason Nelson,
N5LSN / WRKF394**. Thank you for sharing this software with the amateur radio
community. SkywarnPlus-NG is a separate GPL-3.0-or-later project. NodeMin downloads
its published Debian package; no NG source or release binaries are bundled here.

Upstream references: [installation](https://github.com/hardenedpenguin/SkywarnPlus-NG/blob/main/docs/debian.md),
[dashboard API](https://github.com/hardenedpenguin/SkywarnPlus-NG/blob/main/docs/api.md).
