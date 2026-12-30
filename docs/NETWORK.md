# Network / Wi-Fi

W5UOK edit 2026-12-29.

Open **Settings → Network / Wi-Fi** as a NodeMin user administrator. The page
uses the Pi's existing NetworkManager through PHP, nmcli and systemd busctl.
It does not depend on Cockpit or ASL Web UI. The bundled NodeMin System Manager
runtime must be installed. Installation does not restart networking or change
connections, hotspot settings, Ethernet, WireGuard, routes or firewall rules.

## Save and connect

1. Choose a Wi-Fi adapter and optionally scan. Scans run only when requested,
   at most once every twenty seconds. Hidden SSIDs can be entered manually.
2. Enter the SSID and security type: WPA/WPA2 Personal, WPA3 Personal or Open.
   Choose **Save Wi-Fi profile**, then enter your current NodeMin password in
   the centered popup. This saves a new connection without disconnecting the current one.
   Auto-connect lets NetworkManager use it at boot or when an interface is available.
3. To switch, choose **Connect with rollback** beside the saved profile and
   enter your NodeMin password in the popup. NetworkManager creates a checkpoint for that Wi-Fi
   adapter before activation. A failed checkpoint prevents switching.
4. Reopen NodeMin at its new address if necessary. Choose **Confirm / keep this connection** and enter your password in the popup within two minutes. Otherwise
   NetworkManager attempts to restore the previous state, even if the browser
   closes. **Restore previous connection** requests an earlier rollback.

Changing networks can interrupt SSH, radio links and browser audio. Use a
controlled maintenance window for the first real switch. Rollback cannot repair
a missing access point, broken hardware or a separate networking service failure.
Only the administrator who started a change can confirm or roll it back.

Existing Wi-Fi client profiles may be connected. Only inactive profiles created
by NodeMin may be forgotten, after typing FORGET. New profiles use DHCP; this
page does not edit static addressing, routers, enterprise/802.1X or WEP networks.
Status lists at most 24 Wi-Fi profiles and scans display at most 100 results.

## ASL3 fallback hotspot

The page displays the existing ASL3 fallback timer state, hotspot activity, SSID
and configured address when available. Enable/Disable controls operate ASL3's
own fallback timer; NodeMin does not install a competing recovery service.
Saving Wi-Fi networks leaves fallback enabled if it was already enabled.

Disabling fallback is blocked while its hotspot is active, during a pending
connection change, or while ASL3's recovery journal shows suppressed client
profiles awaiting restoration. Scanning is blocked on an active hotspot adapter;
type the desired SSID instead. A single Wi-Fi adapter generally cannot host the
fallback hotspot and act as a normal client at the same time. Behavior and timing
belong to the installed ASL3 release. ASL3 package updates may re-enable its timer.

See [ASL3 fallback instructions](https://allstarlink.github.io/adv-topics/fallback-ap/).
If fallback is not installed, NodeMin reports it unavailable rather than installing
or configuring a new hotspot. The hotspot password is never displayed here.

## Credentials, resources and uninstall

All changes require a current NodeMin administrator session, request token and
current password. Read-only status and manual scanning do not require password
re-entry. NodeMin audits change operations without Wi-Fi passwords or PSKs.
New profiles are root-owned mode 0600 files under
`/etc/NetworkManager/system-connections/nodemin-wifi-UUID.nmconnection`.
Wi-Fi passwords are sent in the HTTPS request body and written privately; they
are never placed in process arguments, status responses or browser storage.
Password fields clear after use or when the page is hidden. The NodeMin password
entry appears only in a centered dialog for the selected action. Cancel or Escape
closes the dialog without submitting a change.

There is no background daemon or idle polling. Only an outstanding connection
checkpoint causes short, visible-page status polling. Root-only checkpoint and
scan journals are kept under `/var/lib/nodemin/network`.

Uninstalling NodeMin preserves NetworkManager profiles, the current connection
and ASL3 fallback configuration. An existing NetworkManager checkpoint still
expires independently of NodeMin. Remove unwanted profiles using NetworkManager
or Forget before uninstalling; no network profile is removed automatically.
