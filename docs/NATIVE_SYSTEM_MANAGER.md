# Native NodeMin System Manager

W5UOK edit 2026-12-29.

**NodeMin System Manager** is part of NodeMin. Its home at `system-manager.php` links to separate `system-firewall.php`, `system-status.php`, and `system-login-history.php` pages. The home page does not run expensive firewall or CPU reports. It requires no Supermon, Allmon, external System Manager package, Python, or Git. Announcement Manager and Freeloader remain optional separate integrations for now.

## Install and update

After ASL3 and trusted HTTPS are working, extract the complete NodeMin archive outside the web root:

```sh
sudo sh install.sh --check
sudo sh install.sh
```

The normal installer includes the native System Manager backend. For an existing NodeMin installation, the backend alone can be checked or updated without reloading Asterisk, the radio bridge, or Apache:

```sh
sudo sh system-install.sh --check
sudo sh system-install.sh
```

Update the website from the same package to use the new helpers. Old NodeMin versions still call the separately installed helpers; installing the backend alone does not change an old website. Existing customizations are guarded by installation checksums. Restore customized managed files before replacing them; the installer does not silently overwrite them.

If Debian prerequisites are missing, the explicitly requested bootstrap is:

```sh
sudo sh install.sh --install-deps
```

This installs Debian PHP CLI/web PHP, sudo, iproute2, util-linux, procps and conntrack. HTTPS remains a deployment prerequisite. It does not install or activate firewalld. On systems without a working firewalld backend, system usage and socket reports still work; the firewall page reports that firewalld is unavailable. Existing firewalld is required for firewall reports and editing. Do not replace another active firewall automatically.

Web Radio and Terminal remain optional bundled features selected with `--with-radio` and `--with-terminal`. Their documented ASL3/Apache/OpenSSH prerequisites still apply.

## Ownership and permissions

| Purpose | NodeMin-owned location |
| --- | --- |
| PHP backend libraries | `/usr/local/lib/nodemin/system/` |
| Four fixed CLI helpers | `/usr/local/sbin/nodemin-firewall-readonly`, `nodemin-firewall-editor`, `nodemin-system-readonly`, `nodemin-firewall-audit` |
| Exact command sudo grant | `/etc/sudoers.d/nodemin-system-manager` |
| Installation checksums | `/var/lib/nodemin/install/system-install.json` |
| Private firewall change journals | `/var/lib/nodemin/system/firewall/` |
| Private access audit | `/var/log/nodemin/system/` |
| Root-only recovery files | `/var/backups/nodemin/system-*` |

The website runs as `www-data`. Only four fixed root helpers are granted, without command-line arguments, with bounded JSON input/output. No general-purpose web shell or arbitrary root command is added. The firewall editor's `--rollback` argument is for root-owned systemd timers; the web sudo grant does not permit it.

Installation validates sudo syntax, refuses unmanaged destinations, restores written files on a failed transaction, and blocks lifecycle changes while a native firewall change awaits confirmation or rollback. No live firewall rules, interface assignments, ASL3 files, legacy helper files, or legacy sudo rules are changed during installation.

## Authentication

Current authentication remains the NodeMin account and the explicit `system_manager_users` list in `/etc/nodemin/config.json`. The complete installer seeds that list from NodeMin administrators only if the key is absent; existing lists, including an empty denial list, are preserved. Ordinary new users gain no System Manager access automatically. Every request checks current account/session validity and manager authorization.

NodeMin's login remains separate from Linux accounts to support future viewer/operator/administrator roles. A new Pi Linux-password/sudo verification step has **not** been added in this update. The existing terminal still uses Linux SSH authentication. Root/sudo can manage NodeMin permissions and recover accounts locally.

New System Manager access history is separate from legacy Supermon logs. It records NodeMin entry once per session with the account identified in the browser description. No passwords, session cookies, private keys, or candidate credentials are recorded. This is not a complete Linux/PAM login audit.

## Firewall scope

The existing constrained editor supports services, single TCP/UDP ports, and IPv4 port forwards in `allstarlink` and `44NetConnect`, plus existing HOST-ingress outbound policies. It does not offer an arbitrary rules console. Management services and standard management ports are protected. The actual local SSH ports are detected from `sshd -T` and protected too; edits that need those protections fail closed if they cannot be determined.

Changes require preview, temporary apply, and confirmation. A root-owned systemd timer reverts an unconfirmed change after two minutes. Confirmed changes persist in runtime and permanent configuration. Install/uninstall never flushes the firewall or connection tracking.

System snapshots are on demand with optional page refresh. No monitoring daemon is added. CPU sampling takes about 0.6 seconds. Kernel-tracked directions use the optional `conntrack` reader; socket-only direction estimates are labeled as estimates, especially for UDP.

## Uninstall and recovery

Remove only the native System Manager backend:

```sh
sudo sh system-install.sh --uninstall
```

Or remove the complete NodeMin package through its normal installer:

```sh
sudo sh install.sh --uninstall
```

Uninstall first verifies the exact owned file list and checksums. It revokes the native sudo grant and removes only NodeMin-owned backend files. Confirmed firewall rules, NodeMin accounts, audit logs, firewall journals, and other applications are preserved. Recovery copies are saved under `/var/backups/nodemin/`. No separate Supermon/System Manager installation is removed. Existing pending changes must be confirmed or reverted first.

The backend comes from W5UOK's PHP System Manager code, adapted into the NodeMin namespace and package lifecycle. No Supermon application pages are bundled with this backend.

## Firewall report loading

W5UOK edit 2026-12-30: Firewall & Routing renders its authenticated page immediately and fetches the current report once in the background. It does not poll. Retry is available for failed requests, and a no-JavaScript link can render the full report directly. The report request repeats the same System Manager access checks.

The collector resolves live and permanent service definitions with firewalld’s read-only D-Bus API through Debian’s lightweight `busctl` client when available, including custom ports and nested included services. Older or unsupported responses fall back to the original `firewall-cmd` lookups. Definitions remain separate for runtime and saved settings, and every report re-reads them without a stale cache. Firewall mutation validation, management-port protection, previews and the independent two-minute rollback timer are unchanged.

On the development Pi, the original collector took about 18.1 seconds and skipped five checks at its time limit. The updated full report took about 6.4 seconds, with the initial HTTPS page available in about 0.17 seconds. These are measured examples, not performance guarantees for every installation.
