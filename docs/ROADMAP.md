# NodeMin development plan

W5UOK / 0.2.0-beta.2 / December 30, 2026.

## Current beta

NodeMin is an independent PHP dashboard for ASL3. It owns its website, login,
settings, templates, browser assets and native helpers. Supermon, Allmon,
Freeloader and a separate Announcement Manager are not required.

Implemented in the complete package:

- Responsive dashboard, themes, host information, weather and live node links.
- Node Link/Controls, Favorites, Diagnostics and an independent local AMI account.
- Native System Manager, Firewall & Routing, System Status, Access History,
  Backup & Restore, File Loader & Editor, Asterisk Service View and Help.
- Native Voice Announcements: speech, uploads, downloads, installed audio,
  local/global radio playback and editable numeric schedules. Local and global
  announcement speech were confirmed on the development station.
- Optional IAX2 Web Radio with browser receive/transmit and device choices;
  microphone/incoming/mixed recording and confirmed recorded-audio transmission.
- Optional native browser Terminal using Linux SSH authentication.
- Explicit optional installation and dashboard links for upstream SkywarnPlus-NG.

See [release notes](RELEASE_NOTES.md) for scope, updating and beta limits.

## Next work

Continue community testing on Pi models, radio interfaces, Android/iOS browsers
and PC browsers. Measure idle/active CPU, RAM, network traffic, SD-card writes,
audio latency and recovery. Fix reported failures before declaring a stable
release. No overall resource budget has been certified yet.

USB/Bluetooth PTT integration is not implemented. Keyboard-style buttons and
browser-supported HID/Bluetooth devices need separate compatibility and release
safety testing. No device is advertised as supported merely because it pairs.

Additional radio networks such as DMR, YSF, D-STAR, NXDN, P25, M17 and SVXLink
require separately designed, tested gateways and codecs where applicable. They
are future work rather than supported direct browser modes.

## Architecture and resource rules

PHP remains the primary server language. Browser JavaScript handles interaction
and audio DSP. Radio and terminal use optional bounded PHP services; ordinary
PHP page requests do not hold open audio sessions. Other native reports are
on demand or use shared, bounded caches. Scheduled announcements use a once-per-
minute check; temporary recordings use a daily cleanup job.

Keep configuration and credentials outside the website, validate exact privileged
operations, preserve backups and avoid continuous recording, unbounded history,
heavy frontend frameworks and needless polling. ASL3's existing supported tools
remain responsible for its OS/network/radio functions where documented.

## Source references

The original ASL3 adapter follows upstream RptStatus XStat/NodeStat fields:
https://github.com/AllStarLink/app_rpt/blob/master/apps/app_rpt/rpt_manager.c

The NodeMin interface and native announcement backend are original code. A
privately supplied dashboard archive was a visual reference only; it is not a
code dependency or redistributed asset. Optional third-party components retain
their own attribution and licenses.
