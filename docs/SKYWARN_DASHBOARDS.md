# SkywarnPlus-NG dashboard choices

Applications and Settings → SkywarnPlus-NG offer two links:

- **Original Skywarn dashboard** opens the upstream dashboard in a separate tab.
- **NodeMin-themed dashboard** opens the full same-origin upstream dashboard inside NodeMin, using Midnight, Dusk, Daylight or custom colors.

The themed workspace requires a NodeMin administrator session and retains Skywarn's own login, permissions and request protections. It uses the existing /skywarnplus-ng/ reverse proxy; no extra port is needed. No upstream files, alert settings, services or radio configuration are changed. Configuration, logs and other upstream pages stay available within the workspace. Skywarn's controls still perform their normal actions when you use them; opening this workspace does not trigger a transmission or test.

NodeMin polls its authorization every 30 seconds without extending the two-hour idle timeout. Trusted clicks and key presses count as activity, at most once a minute. Expired or unverifiable access removes the embedded dashboard; the original Skywarn login remains independent.

Only the framed page receives the appearance adapter. Use the original dashboard if a future upstream UI change conflicts with the adapter. This is an upstream SkywarnPlus-NG dashboard integration, not a replacement implementation. Thanks to Jory A. Pratt / hardenedpenguin and original SkywarnPlus author Mason Nelson, N5LSN / WRKF394.
