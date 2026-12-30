# SkywarnPlus-NG alerts in NodeMin

NodeMin shows the enabled-county Active Alerts reported by the installed SkywarnPlus-NG dashboard. The desktop logo remains visible when the sidebar is hidden, with alert names beside the menu button. Overview also lists names and headlines next to the station heading. On phones the indicator sits in the header.

The signed-in page checks every 30 seconds while visible. A shared 30-second server cache reads only the fixed local NG status endpoint, without passwords or administrative commands. Changes also depend on NG's own NWS polling interval. It does not transmit audio or change alert delivery settings.

**No active alerts** means NG reports a current, connected NWS poll with an empty alert list. **Alert feed unavailable** means the current state cannot be confirmed; it must not be treated as an all-clear. Previously reported details may remain visible during an outage. County alerts do not include separate hurricane or wildfire feeds in this build.

## Testing

`php tests/skywarn-alerts.php` and `node tests/skywarn-alerts.cjs` use isolated sample data; they do not create live alerts or transmit.

NG's Configuration → Development & Testing → Enable Test Alert Injection creates a simulated Tornado Warning for configured counties and bypasses the normal NWS feed. It can trigger NG announcements. Use only during an explicitly planned test, then turn it off and confirm normal NWS polling has resumed. NodeMin never enables it automatically. A test-audio/chime button alone does not create an active weather alert.
