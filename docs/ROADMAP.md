# NodeMin development plan

W5UOK edit 2026-12-29. Project name: **NodeMin**.

## Architecture decision

NodeMin is independent from the start. Its own website lives at `/nodemin/`,
alongside other applications. It owns its authentication, configuration, APIs,
PHP templates, CSS, and browser code. It connects to ASL3 directly. Supermon can
be installed, absent, or removed without breaking the NodeMin core. Optional
application shortcuts do not make those applications dependencies.

PHP is the primary server language. Only browser audio and small UI interactions
need JavaScript. Protocol-specific adapters isolate ASL3 and future networks
from the view templates. Site configuration and credentials live outside the web
root. Browser audio is not pushed through long-running normal PHP page requests.

## Development sequence

1. **Foundation:** original responsive layout, independent accounts, station
   configuration, real host snapshots, direct read-only ASL3 node snapshots.
   This alpha includes the first implementation and isolated tests. Review
   desktop/phone layout and verify on a Debian development node next.
2. **Node management:** verified connect/disconnect/favorites and a narrowly
   scoped control API, with permissions, CSRF checks, and audit records.
3. **Native tools:** System Manager pages and the Announcement Manager workspace
   now share the NodeMin login with separate root-managed permissions and reuse
   their installed backends. Automatic backend installation and Freeloader
   integration remain future work.
4. **Web Radio:** browser microphone/speaker, live receive, IAX2 voice bridge,
   bounded audio buffers, one transmitter at a time, server-side PTT timeout,
   disconnect/unkey behavior, and recorded-message transmission. The alpha only
   records/reviews/downloads locally; it cannot transmit.
5. **USB PTT:** press/hold to transmit, release to stop, with explicit cancellation
   and timeout behavior. Confirm whether hardware attaches to the browser device
   or the Pi. Keyboard-style USB switches are the initial compatibility direction;
   other USB interfaces and mobile hardware still need testing.
6. **Optional networks:** EchoLink, SVXLink, DMR BrandMeister/TGIF, YSF, D-STAR,
   NXDN, P25, M17. Each needs its own tested connector and, where applicable,
   codec/gateway. These are goals, not advertised supported modes. Browser-only
   operation does not remove server-side gateway or codec requirements.

## Resource acceptance

Prefer one selected network at a time. Measure idle and active CPU, RAM, network
traffic, SD-card writes, audio latency, and recovery behavior on actual Pi
hardware. Do not claim a resource budget until measurements exist. Keep optional
features off until needed. Avoid continuous audio recording, unbounded history,
busy polling, heavy animations, and large frontend dependencies.

## Compatibility and source reference

The ASL3 status adapter follows the current upstream `RptStatus` `XStat` and
`NodeStat` response fields, implemented here without copying the upstream code:
https://github.com/AllStarLink/app_rpt/blob/master/apps/app_rpt/rpt_manager.c

The independent web UI is original. The supplied dashboard screenshot archive
is a private visual reference, not a code dependency or redistributed asset.
