# NodeMin Asterisk

<!-- W5UOK edit 2026-12-29: independent PHP Asterisk administration workspace. -->

Open **Asterisk** in the sidebar, or **NodeMin Asterisk Service View** under Applications. Applications opens it in the current tab. The page uses the current NodeMin theme and login, with no ASL Web UI, Cockpit or Supermon dependency. The bundled PHP System Manager backend installs its native helper automatically.

## Status

The service panel shows systemd's actual service state, start timestamp, PID, Asterisk version and uptime. Separate reports show HTTP registration, IAX registration and local nodes. HTTP registration is preferred by ASL3; an empty IAX registration list does not prevent IAX audio connections.

Reports refresh every 30 seconds while visible, with a 15-second shared server cache. Refresh can be turned off. A stopped service, unsupported command or report failure is shown explicitly; no command starts Asterisk automatically. The configured IAX port is read from the general stanza and included files; comments are ignored. Asterisk's default 4569 is used only after a successful configuration read without a bindport override. A pending port change can differ from the running port until restart.

Administrators may Start, Stop or Restart **asterisk.service only**, after typing the action and entering their current NodeMin password. Stopping/restarting disconnects all nodes. Starting executes configured startup macros. This page does not validate rpt.conf before restarting; check edits first. Actions are queued to systemd and the actual resulting state is shown by subsequent refreshes. No service action is run during installation or automated live testing.

## Settings

Settings shows the configured IAX UDP port, HTTP registration configuration presence, and links to the existing NodeMin configuration tools:

| Setting | Editor |
| --- | --- |
| IAX port and client configuration | File Loader & Editor, iax.conf |
| HTTP registrations | File Loader & Editor, rpt_http_registrations.conf |
| NodeMin's dedicated local AMI account | Settings, Create a new AMI connection |
| Other AMI accounts | File Loader & Editor, manager.conf and its includes |

The file shortcuts select the requested existing allowed file after the editor's password unlock. No file contents are included in the URL. Configuration changes retain the editor's private backups, conflict checks and two-hour/page-close unlock. Saving does not restart Asterisk. If a shortcut's file is missing, select the appropriate included file in the editor.

Changing IAX port requires coordinated changes to local node entries in rpt.conf, router/firewall forwarding and the AllStarLink portal. Changing a shared AMI secret requires updating every consuming application. This page deliberately does not silently rewrite other dashboards' AMI accounts. NodeMin's dedicated AMI setup preserves existing accounts.

## Console

The diagnostic console supports the commands suggested in its field, including version/uptime, HTTP/IAX registrations, channels, netstats, module state, localnodes and configured-node stats/lstats/nodes/show channels. Commands are executed as a fixed argv without a shell; unlisted, multiline, transmission and configuration commands are refused. The native Pi terminal is linked for other administration using Linux authentication and sudo.

## Permissions and lifecycle

NodeMin users in `system_manager_users` or `user_admin_users` may view reports and run diagnostic commands. Service changes additionally require `user_admin_users` and a fresh password. HTTP mutation requests require CSRF and a current website session. The root helper independently rechecks roles, account version and service-action passwords. Five incorrect passwords block further attempts for 15 minutes. Service requests are separated by at least 30 seconds, and console/service requests are bounded to 30 per minute.

The exact sudo grant permits `/usr/local/sbin/nodemin-asterisk` with **no arguments**, accepting only bounded JSON stdin. Status/console output is limited, and each subprocess has a time limit. Service requests/results are recorded without passwords or command output in `/var/log/nodemin/system/asterisk.jsonl` (2 MiB plus one rotated copy). Cache and rate state are root-only in `/var/lib/nodemin/system/asterisk`.

`sudo sh system-install.sh --uninstall` removes the helper and other bundled System Manager helpers, preserving Asterisk configuration, service state, backups and audit history. The full NodeMin uninstall also removes it. Upgrades recognize older System Manager installations and refuse to overwrite a conflicting unmanaged helper.
