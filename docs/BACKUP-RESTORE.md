# Station backup and recovery

Open **Applications → NodeMin System Manager → Backup & Restore**. A NodeMin account listed in `user_admin_users` is required. Every create, download, upload, preview, delete and restore operation asks for that administrator's current **NodeMin password** in the centered prompt. No password is saved in the ZIP.

## Create and save a PC copy

1. Choose **Create backup**. NodeMin creates its own ZIP, then invokes ASL3’s supported `asl-backup-menu backup --no-prompt` command to create a separate native `.tgz` and upload it to AllStarLink. The destination node is read from ASL3’s `/etc/asterisk/savenode.conf`, not hard-coded. Native upload must be enabled and its registered node must match a configured NodeMin local node.
2. Choose **Download to PC** beside the new server archive. The browser saves a ZIP in its download location, or asks where to save it according to browser settings.
3. Keep that PC copy in protected storage. Copies remaining on the Pi cannot protect against an SD-card failure.

Archives are **not encrypted**. They contain password hashes, ASL registration credentials and saved service secrets. Do not email, publish, or upload them to GitHub. Protect the downloaded copy using your normal encrypted storage.

Included:

- `/etc/nodemin/config.json`, `users.json`, `radio.json`, `terminal.json`, `favorites.ini` and `terminal_known_hosts`, when present. Display defaults from NodeMin's local settings are incorporated into the saved station configuration.
- Regular `.conf` and `.ini` files beneath `/etc/asterisk` (up to four subdirectory levels), including dedicated NodeMin AMI/IAX includes and ASL HTTP registration settings.
- Non-hidden saved WAV, MP3, UL/ULAW, GSM and SLN audio beneath `/mp3`, `/usr/local/share/asterisk/sounds/announcements` and `/var/lib/asterisk/sounds/custom` (up to three subdirectory levels).
- Native Voice Announcements installed audio in `/var/lib/nodemin/announcements/audio` and its root-owned `schedules.json`. Disposable preview clips are excluded. Restored schedules start paused and require explicit enable/edit authorization.
- A manifest recording checksums, creation time, source hostname and detected NodeMin radio/terminal/system/files/announcements component installation records.

Excluded in this first version: Debian/Linux accounts, OS images, installed applications or PHP source customizations, voice models, TLS certificates, firewall, Wi-Fi and WireGuard configuration, SkywarnPlus-NG and other third-party packages, third-party cron schedules, temporary recordings, hidden conversion files, logs, browser preferences, sessions and installer history. Unsupported filenames/extensions are outside the allowlist. No previous backup folders are recursively included.

Limits: 128 MiB ZIP and expanded payload, 32 MiB per file, 2,048 files, 20 server archives or 512 MiB server archive storage. NodeMin configuration files have a 256 KiB validation limit. Backups use uncompressed payload entries to keep CPU use low; archive large audio collections on your PC separately. Keep enough disk space for staging, a recovery archive and rollback copies. Older archives are deleted only when you choose **Delete server copy**. Abandoned upload/download transfers are cleared after one hour on the next backup-page operation.

## ASL3 native backup and cloud copy

The Create button uses ASL3’s own utility and existing include list. NodeMin does not replace its implementation, change its include list, or collect its node password. Configure native backup first with `sudo asl-backup-menu` if the page reports it is unavailable. ASL3’s native cloud archive has a 2,000,000-byte limit; the NodeMin ZIP is not uploaded to AllStarLink. Keep a PC copy of the NodeMin ZIP for NodeMin accounts and saved audio.

The page shows the configured destination node and the most recent native result. Local and cloud success are separate: a NodeMin ZIP remains available if ASL3 fails or its cloud upload is not confirmed. Upload success means the native utility exited successfully and reported the completed save. A bounded timeout protects the page; check the native cloud list before retrying an uncertain upload. A recent native archive blocks another native run briefly to avoid overwriting ASL3’s minute-based filename. Pre-restore recovery copies and upload/preview/download operations do not trigger native uploads.

ASL3 native archives and cloud restores remain managed by its own backup tools. NodeMin’s ZIP restore page accepts only NodeMin-format ZIPs. See the [ASL3 backup manual](https://allstarlink.github.io/mans/asl-backup-menu/).

## Recover after a crash

1. Reinstall ASL3 on the Pi, then the same or a compatible NodeMin release. Create a temporary NodeMin administrator to sign in.
2. Reinstall the NodeMin components previously used, including radio (`sudo sh radio-install.sh`) and terminal (`sudo sh terminal-install.sh`) when applicable. Native Voice Announcements is bundled. Reinstall optional Piper voice models and any third-party applications separately. Restore does not install software.
3. In the NodeMin installer folder run `sudo sh backup-install.sh`. This installs Debian PHP ZIP support, prepares protected transfer storage and applies NodeMin-only Apache upload limits. It reloads Apache, never Asterisk.
4. Upload the saved PC ZIP. Upload validates it; it does not change station configuration.
5. Choose **Preview restore**. Check the source hostname and the Add/Replace/Unchanged file list, especially when restoring to replacement hardware or another node.
6. Type **RESTORE** and confirm your current NodeMin password. NodeMin first creates a recovery archive of the current station files, then applies the archive. Files absent from the archive are retained.
7. Sign in with the **NodeMin accounts/passwords from the backup**. Restored account hashes retain their passwords, while account versions change to invalidate previous sessions.
8. Review node numbers, credentials, network bindings, sound paths and hardware settings before a planned ASL3 restart. Existing live radio services are not restarted or reloaded by restore; they can continue using their old in-memory configuration until restarted. Regenerate certificates/network settings separately if needed.

The website never extracts arbitrary ZIP paths. It validates an exact format, destination allowlist, counts, expanded sizes, checksums and regular-file paths; rejects links; stages files; preserves current ownership/permissions; and rolls back files on a normal write failure. A recovery copy is retained under `/var/backups/nodemin/station`.

If power is lost during restore, further operations are blocked by the private `restore-pending.json` journal. From the installer folder, run **`sudo php tools/recover-backup.php --rollback`**. It restores only unchanged journaled targets and refuses files edited after the interruption; conflicting files require administrator review. No radio service is restarted. Retain the recovery copies until satisfied that the station works.

## Remove upload support

`sudo sh backup-install.sh --uninstall` removes NodeMin's managed Apache upload settings and reloads Apache. It preserves archives and Debian's PHP ZIP package. Full NodeMin uninstall also removes this managed upload configuration and keeps archives for recovery.
