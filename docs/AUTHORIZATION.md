# Password prompts

W5UOK edit 2026-12-29.

Protected actions use centered dialogs, with the required account stated before
the password is entered. No password is kept in browser storage or remembered
for another action.

| Action | Password required |
| --- | --- |
| Station settings, AMI setup, add/reset/remove NodeMin users | Current signed-in NodeMin account password |
| Wi-Fi save/connect/confirm/forget and fallback changes | Current signed-in NodeMin account password |
| WireGuard configuration, operations, firewall zone and private-key reveal | Current signed-in NodeMin account password |
| Start, stop or restart Asterisk | Current signed-in NodeMin account password, plus the typed action confirmation |
| Unlock File Loader & Editor | Current signed-in NodeMin account password |
| Create, download, upload, preview, delete or restore a station backup | Current signed-in NodeMin administrator password |
| Install optional SkywarnPlus-NG | Current signed-in NodeMin account password |
| SkywarnPlus-NG dashboard configuration | Separate NG dashboard login |
| Pi SSH terminal login | Pi Linux account password; normally the sudo password for an administrator |

Click the intended action to open its popup. Cancel or Escape dismisses an
unsubmitted authorization without making the change. Returning to a hidden page
does not restore an entered authorization password. Ordinary settings forms are
submitted only after the popup is confirmed; server-side authorization, request
tokens, role checks and password throttling remain in place.

The editor still grants two hours of access on that page. Closing, refreshing or
leaving it locks it again. Saving a file within that existing unlock does not add
a second password requirement. Node Link/Controls keep using the signed-in
website session; they do not gain a new password prompt. Firewall actions retain
their existing authorization, preview and rollback behavior.

The terminal opens its existing interactive SSH display inside the centered Pi
login window. Type the Pi password at SSH's password prompt. After the shell
opens, choose **Continue to terminal** to return the same session to the page.
This button moves the display; SSH determines whether authentication succeeded.
Cancel or Escape disconnects the session. Passwords are not extracted from the
terminal, copied into HTTP requests, stored by NodeMin or sent as automatic shell
commands. Later sudo and command-specific prompts remain part of the interactive
terminal session.

New user passwords, Wi-Fi passphrases and WireGuard keys remain in their own
configuration fields: these are values being configured, not the password used
to authorize the change. External applications retain their own login pages.

No new daemons, polling or Pi authentication service are added by the dialogs.
