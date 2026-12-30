# WAV / MP3 recording and seven-day staging

W5UOK edit 2026-12-30.

**Record a WAV or MP3 file** is available on Web Radio and Voice Announcements.
Choose the output format before recording. Voice Announcements records only its
selected microphone. Web Radio also offers Incoming node audio and Both while
connected, and uses the devices selected in Talk with your station. Capture is
limited to 60 seconds. Recording, ordinary review and file management never key
PTT. Web Radio alone has a separate, explicitly confirmed Play over radio action.

WAV output is 16-bit mono PCM at 16 kHz. MP3 output is mono 16 kHz / 64 kbit/s,
encoded in an on-demand browser worker using the separately served LGPL LAME
JavaScript encoder. The Pi does not perform MP3 encoding. If that encoder fails,
the original WAV remains available under its correct `.wav` extension.

## Download and recover a recording

The **Download file** control stays visible and becomes active when a local
recording is ready. It saves the selected-format file to the PC or phone. **Save
file as...** provides a filename/folder picker in browsers that support it; other
browsers use their download preferences.

Finished recordings are also uploaded privately to this Pi for **seven days**.
Wait for the temporary-save confirmation before closing the page. If a save fails
or storage is full, the browser copy remains available for download.

Choose **Browse saved recordings / Download** to list this account's staged WAV
and MP3 files, their expiration times, and the following actions:

- **Download file** copies a staged recording from the Pi to the PC.
- **Keep in announcement library**, available to accounts authorized for Voice
  Announcements, creates a separate permanent copy in `/mp3`. It does not install,
  play, schedule, or transmit that recording.
- **Delete temporary copy** removes only that staged copy after confirmation.

**Clear review** clears the browser's review copy, not its Pi staging copy. Files
in `/mp3`, including explicitly kept recordings and existing announcements, are
never automatically purged by this feature. Archive permanent files to a PC and
periodically remove unneeded library files to conserve the Pi's disk.

## Retention, limits and installation

Staging is outside the website under `/var/lib/nodemin/web/recordings`, in private
per-account folders. Every API operation requires the current NodeMin login;
writes also require CSRF validation. One account cannot retrieve another account's
recording by guessing its identifier. There is no public staging-directory URL.

Limits: 4 MiB per file, 20 files / 20 MiB per account, and 100 MiB of total staged
audio. The server validates file signatures and duration using installed SoX.
These limits apply to staging rather than the existing announcement library.

Expired files become unavailable after seven days. Listing or saving removes
expired staged files; `nodemin-recordings-cleanup.timer` also runs a short PHP
cleanup daily with a randomized delay. It has no resident daemon and no radio
privileges. Normal installation provisions the private directory and enables the
timer. Cleanup only visits the dedicated staging directory, never `/mp3`.

Removing NodeMin disables/removes its cleanup timer but retains private staged
files for recovery. Root can remove retained staging separately after archiving.

## Third-party encoder

MP3 export uses the unmodified **@breezystack/lamejs 1.2.7**, a JavaScript port of
the [LAME MP3 encoder](https://lame.sourceforge.net/), by Alex Zhukov and
contributors, licensed LGPL-3.0. It is loaded separately and can be replaced
independently of NodeMin. Full LGPL/GPL texts, the notice, and the corresponding
JavaScript source/build archive are provided in `web/assets/vendor/lamejs-*`.
No audio examples or third-party recordings are included in that archive.

## Web Radio only: capture source and radio playback

W5UOK edit 2026-12-30: the Web Radio Record a WAV or MP3 file panel adds Microphone, Incoming node audio and Both. Incoming/Both require the existing receive connection. Incoming capture taps received audio before speaker volume/muting; Both mixes the microphone and received audio equally with headroom. Use a headset to avoid picking up speaker audio twice. The original Voice Announcements recorder remains microphone-only.

Record does not activate PTT. A prepared live microphone is cloned for local capture, leaving its original transmit track muted unless ordinary PTT is deliberately used. Capture leases stop only their own tracks and receive tap. Disconnect finishes an incoming/Both recording and keeps its review. The existing 60-second/4 MiB limits, WAV/MP3 encoding, seven-day staging and PC downloads remain.

Review uses the selected local speakers. Play over radio is a separate action available only for the current reviewed recording on Web Radio. Its confirmation explicitly warns that the recording is sent through the node to the radio and connected links. It uses the existing authenticated IAX2/PTT path, waits for PTT acknowledgement, leaves the physical microphone out of file playback, and releases PTT at completion. Stop, lost connection, backgrounding, missing acknowledgement and the 60-second cap stop playback. It does not loop or begin automatically. A short key-up delay precedes the file. A recording at the full 60-second limit can be cut short by the transmit cap/key-up time.

Software tests use simulated audio and sockets; check a short recording on your own node before relying on it for audio testing. These options and transmit controls are not added to other recorder sections.
