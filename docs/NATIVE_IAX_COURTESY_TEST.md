# Native IAX PTT — experimental courtesy-tone repair

W5UOK edit 2026-12-30. Development feature; explicitly enabled on the test station
after the operator approved a supervised test. Existing/fresh installations do
not switch transports automatically.

## Observed problem

The operator receives radio speech, CW identification and courtesy tones after
other stations unkey, but hears no native courtesy tone after releasing the Web
Radio PTT. The existing bridge uses `Rpt(node,S,caller)` and AMI PlayDTMF `*`/`#`.
In the installed app_rpt 3.10.9 source, that phone path changes `lastrealrx`.
The separate native RADIO_KEY/RADIO_UNKEY path runs the link-unkey handling that
queues LINKUNKEY courtesy telemetry. In the supervised test on node 29326, the
operator confirmed that the actual ASL courtesy tone returned after browser
PTT release. No synthetic beep or forced courtesy playback was used.

## Prepared change

An opt-in, PHP-only loopback IAX client replaces the internal phone-style leg.
Browser audio devices, controls and the existing login stay in place. Native
PTT controls go to ASL3's ordinary IAX endpoint; ASL generates the configured
courtesy tone and returns the audio. No synthetic browser beep or manually
queued courtesy-tone playback is added. Other nodes' telemetry settings and
`rpt.conf` are not edited.

The normal installer preserves the existing transport. A fresh configuration
continues to use `websocket`. Only this explicit root command opts into testing:

```sh
sudo sh radio-install.sh --native-iax
```

It installs the PHP transport and reloads NodeMin's local IAX/dialplan includes,
then briefly restarts the NodeMin Web Radio service. It does not restart ASL3.
Browser audio disconnects/reconnects; local connection/disconnection notices can
key the radio. Obtain the operator's approval before doing this on a live node.
Do not run an automatic transmission or global audio test.

Rollback to the previous transport is explicit:

```sh
sudo sh radio-install.sh --legacy-ptt
```

Rollback also briefly restarts Web Radio. The installer retains private recovery
copies and its original uninstall ownership record. Older records are accepted
only with the exact previous owned-file set; unknown new destinations are refused.

## Bounds

The UDP endpoint is fixed to `127.0.0.1` and the configured local IAX port. The
client uses authenticated call setup, call tokens and G.711 mu-law. Credentials
remain in the existing root-only NodeMin radio configuration. Only the server
chooses transport, context, peer and node; a browser cannot supply them.

Existing login/CSRF/node checks, takeover checks, PTT limits of 1/3/5 minutes,
heartbeat protection and AMI hangup failsafe remain. Protocol queues and packet
sizes are bounded. There is no audio recording, external network session,
additional daemon, package dependency or native C module. Incoming IAX text and
DTMF are never interpreted as NodeMin management commands.

## Validation completed before activation

- Pure packet fixtures cover setup, authentication, call tokens, native key/unkey,
  media gating, returned audio, duplicate/foreign frames, timestamps and timeouts.
- An isolated fake UDP PBX verifies the socket adapter; it never connects to ASL.
- The existing simulated browser lifecycle checks still pass.
- Receive-only authentication/answer and the matching AMI ready event were
  verified against the installed ASL3 app_rpt 3.10.9. Asterisk's early ACK and
  pre-call token-source behavior are covered by regression fixtures.
- The operator confirmed native courtesy-tone return after browser PTT release
  on node 29326. This is one test station, not broad hardware certification.
  Longer voice sessions, lossy-network behavior and resource use still need
  wider validation. The older transport remains available for rollback.

Primary references: [ASL dialplan modes](https://allstarlink.github.io/adv-topics/apprpt-dialplan/),
[installed app_rpt source](https://github.com/AllStarLink/app_rpt/tree/3.10.9),
[IAX specification](https://datatracker.ietf.org/doc/html/rfc5456), and
[Asterisk's IAX definitions](https://github.com/asterisk/asterisk/blob/master/channels/iax2/include/iax2.h).
