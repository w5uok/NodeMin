# NodeMin File Loader & Editor

W5UOK edit 2026-12-29. First native version.

This module is independent of Freeloader and Notepad++. It provides a small original browser editor with line numbers, cursor position, wildcard text search, Go to line, upload, server save and local draft download. No editor CDN, new daemon, Python or Windows application is required.

## Find text and enlarge the view

Find searches the whole open file, including lines outside the visible editing area. A plain word finds that text anywhere. Searches ignore case unless **Match case** is checked. Use `*` for zero or more characters on the same line and `?` for one character; for example, `node*29326` or `port?`. Use `\*`, `\?` or `\\` to find a literal wildcard or backslash. Wildcard matches use the shortest matching span. Enter some text or `?` with `*`; a pattern made only of stars is refused.

Click **Find next** or press Enter in the Find box to highlight the next match. After the last match it wraps to the beginning. Changing the search starts again from the top. **Go to line** is retained and works independently of text search. The default editor is taller, remains resizable, and **Expand view** fills the page with the editor. Use **Restore view** or Escape to return. Search, line navigation and expanding the view do not save, change or upload the file, and they make no server requests.

## Access

Open **Applications → NodeMin File Loader & Editor**. An account must be in the existing `user_admin_users` list. An ordinary dashboard login is insufficient. Unlock with the current NodeMin password; the unlock lasts two hours (absolute, not extended by use), or until the editor page is closed, refreshed or left. Each page has a separate unlock; reopening requires the current NodeMin password. While unlocked, a small five-minute heartbeat keeps the website login active without extending the editor deadline. Closing clears local file content and attempts immediate server revocation; a browser crash may prevent that request, but a reopened page starts locked and the old grant expires automatically. The Linux/sudo password is not used by this version.

NodeMin authentication, role and account version are checked on every request. Root also rechecks the administrator role and account version. Password guesses are throttled. Unlock grants are bound to the user's NodeMin browser session and account version, stored privately, and revoked by locking or backend reinstall/removal. The password is cleared from the form immediately; it is not saved in browser storage or audit logs. Keep a downloaded draft before closing or deliberately discarding edits.

## Allowed files

| Location | Editable files |
| --- | --- |
| `/etc/asterisk` | Direct `.conf`, `.ini`, `.txt` files |
| `/etc/asterisk/rpt.d` | Direct `.conf`, `.ini`, `.txt` files, when the directory exists |
| `/etc/asterisk/iax.d` | Same |
| `/etc/asterisk/manager.d` | Same |
| `/etc/asterisk/local` | Same; shell scripts are excluded |
| `/var/www/html/supermon` | Existing `link.php`, `footer.inc`, `global.inc`, `allmon.ini`, `favorites.ini`, `controlpanel.ini`, `privatenodes.txt`, `supermon.css`, `style.css` |
| `/var/www/html/nodemin/assets` | Existing `nodemin.css` only |

Optional directories can be absent. Symlinks, hard-linked files, path traversal, arbitrary roots, binaries, invalid UTF-8, and files over 256 KiB / 20,000 lines are refused. Names use letters, numbers, underscores, dots and hyphens and cannot contain `..`. This version does not browse subdirectories recursively. NodeMin PHP, account files, privileged helpers, private keys and sudo rules are outside the editor allowlist.

Uploads can create new ASL configuration text files in the listed existing ASL directories. Website uploads can replace only listed files that already exist. Replacing a file requires the current server version and a browser confirmation. A new configuration is root-owned, group-readable using the parent directory's group. Existing files keep their owner, group and permissions. Files are never executed or imported by the editor.

Editing a website PHP file takes effect when that website loads it. ASL3 configuration saves do not reload or restart Asterisk; apply changes deliberately through the appropriate administration tools. Editing NodeMin's managed stylesheet can cause its updater to stop for customization review. Use NodeMin's theme settings for routine colors.

## Save protection and recovery

The server compares the loaded file's SHA-256 content version before saving. Changes from another editor produce a conflict instead of replacing that content. Writes use a temporary file and atomic rename. The original file is copied to a root-only backup before replacement; CRLF line endings are preserved when the browser normalizes text. An unsaved draft is retained in memory behind the password prompt when the two-hour unlock expires; unlock again to continue or download it. Closing the page clears that draft. Download draft uses browser download settings and saves on the computer running the browser.

Up to 100 before-save backups are retained under `/var/backups/nodemin/file-editor/`, paired with path/checksum metadata. Review and restore them using sudo on the Pi. This version does not provide a browser restore or delete function. The root-only audit is `/var/lib/nodemin/file-editor/audit.jsonl`, with one rotated copy. It records actor, operation, filename and result, never the file content or passwords.

The conflict check protects normal concurrent editing, but cannot coordinate an unrelated program that writes during the final filesystem commit. Avoid simultaneously editing the same file through several applications.

## Install, update and uninstall

The complete `sudo sh install.sh` includes this backend. For an existing NodeMin website, install/update the matching website and use:

```sh
sudo sh files-install.sh --check
sudo sh files-install.sh
```

The installed source is `/usr/local/lib/nodemin/FileService.php`, launched by `/usr/local/sbin/nodemin-files`. The validated `/etc/sudoers.d/nodemin-files` rule grants only that exact helper without command arguments. Browser requests send bounded JSON over stdin. The website remains unprivileged and no general-purpose root command is exposed. Installation checksums are in `/var/lib/nodemin/install/files-install.json`.

To remove the backend:

```sh
sudo sh files-install.sh --uninstall
```

Complete NodeMin uninstall also removes this backend. Removal first validates its owned files and revokes the sudo grant. Backend installation/removal makes recovery copies, guards customized managed files, and restores prior files after a failed update. Edited ASL/website files, accounts, edit backups, audit history and separate Freeloader installations are preserved. No ASL3 services are reloaded or restarted.
