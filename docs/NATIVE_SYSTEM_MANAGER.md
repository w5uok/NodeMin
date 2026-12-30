# Native NodeMin System Manager

W5UOK edit 2026-12-29.

**NodeMin System Manager** is bundled with NodeMin. Its home at `system-manager.php` opens Backup & Restore (`backup.php`), Firewall & Routing (`system-firewall.php`), System Status (`system-status.php`) and Access History (`system-login-history.php`). It uses the authorized NodeMin login and the shared two-hour inactivity policy. Backup operations additionally require a NodeMin administrator and fresh password confirmation. The home page does not collect the firewall or host reports.

## Install and update

After ASL3 and trusted HTTPS are working, extract the complete NodeMin package outside the web root. Use its normal installer for installation and updates:

```sh
sudo sh install.sh --check
sudo sh install.sh
```

The normal installer includes the System Manager backend. For advanced maintenance of only the bundled backend, the same package also provides:

```sh
sudo sh system-install.sh --check
sudo sh system-install.sh
```

Use the complete installer for ordinary upgrades so the website and backend stay matched. Installation checksums protect customized managed files; review or restore those files before updating.

If Debian prerequisites are missing, the explicitly requested bootstrap is:

```sh
sudo sh install.sh --install-deps
```

The bootstrap installs the Debian prerequisites used by NodeMin. Firewall reports and editing require the server's existing firewalld service. Host usage and socket reports remain available without firewalld.

Web Radio and Terminal remain optional bundled features selected with `--with-radio` and `--with-terminal`. Their documented ASL3/Apache/OpenSSH prerequisites still apply.

## Ownership and permissions

| Purpose | NodeMin-owned location |
| --- | --- |
| PHP backend libraries | `/usr/local/lib/nodemin/system/` |
| Fixed System Manager CLI helpers | `/usr/local/sbin/nodemin-firewall-readonly`, `nodemin-firewall-editor`, `nodemin-system-readonly`, `nodemin-firewall-audit`, `nodemin-asterisk` |
| Exact command sudo grant | `/etc/sudoers.d/nodemin-system-manager` |
| Installation checksums | `/var/lib/nodemin/install/system-install.json` |
| Private firewall change journals | `/var/lib/nodemin/system/firewall/` |
| Private access audit | `/var/log/nodemin/system/` |
| Root-only recovery files | `/var/backups/nodemin/system-*` |

The website runs as `www-data`. Only the fixed System Manager helpers are granted, without command-line arguments, with bounded JSON input/output. No general-purpose web shell or arbitrary root command is added. The firewall editor's `--rollback` argument is for root-owned systemd timers; the web sudo grant does not permit it.

Installation validates sudo syntax, refuses unmanaged destinations, restores written files on a failed transaction, and blocks lifecycle changes while a native firewall change awaits confirmation or rollback. No live firewall rules, interface assignments, ASL3 files, legacy helper files, or legacy sudo rules are changed during installation.

## Authentication

Authentication uses the NodeMin account, the shared two-hour login inactivity limit and the explicit `system_manager_users` list in `/etc/nodemin/config.json`. The complete installer seeds that list from NodeMin administrators only if the key is absent; existing lists, including an empty denial list, are preserved. Ordinary new users gain no System Manager access automatically. Every request checks current account/session validity and manager authorization.

NodeMin's login remains separate from Linux accounts to support future viewer/operator/administrator roles. System Manager uses the NodeMin account password for its protected account operations. The terminal uses Linux SSH authentication. Root/sudo can manage NodeMin permissions and recover accounts locally.

System Manager access history records NodeMin entry once per session with the account identified in the browser description. No passwords, session cookies, private keys, or candidate credentials are recorded. This is not a complete Linux/PAM login audit.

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
