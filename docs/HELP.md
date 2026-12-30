# NodeMin Help

<!-- W5UOK edit 2026-12-29: original PHP-first Help page, with browser-only search. -->

Open **Help** in the sidebar or **NodeMin Help** under Applications. All signed-in NodeMin users can read it. Application shortcuts follow the existing new-tab convention. The sidebar opens the internal Help workspace.

## Included help

- 45 common command examples, grouped by Linux terminal, Asterisk CLI and radio DTMF. Each has its effect, explanation, usage note, official reference and a copy button.
- Troubleshooting for registration, linking, microphone/PTT/audio, announcements, editor locks/conflicts and the different account/password types.
- Common configuration files, default ports and an original short glossary.
- Direct links to relevant NodeMin tools and the complete official ASL3 command index.

Replace `NODE`, `REMOTE` and `FILE` placeholders before using examples. DTMF mappings can be customized in rpt.conf. Optional utilities and radio-driver commands depend on installed packages/modules. `core show help rpt` inside the installed Asterisk console is the authoritative local command list. Newer text-to-speech manuals may describe switches absent from an older installation; check the installed manual first.

The page is documentation only. Search and Copy do not execute commands, connect links, play audio or key a transmitter. Administrative tool links retain their existing permission checks. Copy requires browser clipboard support; a selected read-only field is provided if access fails.

## Search and external AI

The built-in text filter searches all bundled command rows, troubleshooting answers, file/port entries and glossary definitions. Words are matched without case sensitivity; multiple words must all occur in an entry. The command-location selector filters command rows while other matching notes remain available. Matching troubleshooting answers open on the same page. Clear restores all entries.

Built-in search makes no requests and stores no query history. The entire page is rendered by PHP; its content remains available without JavaScript. It adds no PHP API, root helper, service, polling timer, model, API key or CDN dependency.

Official references open in a new tab with `noopener noreferrer`. The explicit online-search form sends only entered search words to either DuckDuckGo with an official ASL3 manual site filter, or the AllStarLink community search. It does not attach node numbers, login details, server files or logs automatically. The main Help content stays open.

The optional AI dropdown lists **ChatGPT**, **Gemini**, **Claude / Sonnet**, and **Perplexity / Sonar**, in that order. Its Open link changes locally in the browser and opens the selected provider's normal website in a new tab, with no prompt/query supplied. Sonnet and Sonar are model families; the provider/account determines model availability. The links do not force a specific model. AI runs on the providers' servers; the Pi only serves the normal Help assets. No backend AI request or local model is added. It uses that service's own account and terms; it is not an embedded AI assistant or an open-source model. The user chooses what to share. No NodeMin credential, log, configuration or clipboard value is sent by this link. Running an internal AI service would be a separate future feature.

## Sources and maintenance

Command syntax and notes were checked December 29, 2026 against these official resources and the installed ASL3 CLI help. Explanations are concise NodeMin notes; complete manuals remain at their sources:

- [ASL3 CLI commands and tools](https://allstarlink.github.io/user-guide/asl-cmds-tools/)
- [ASL3 command changes](https://allstarlink.github.io/install/whats-new/)
- [Standard DTMF commands](https://allstarlink.github.io/basics/standardcommands/)
- [Asterisk CLI syntax and help](https://docs.asterisk.org/Operation/Asterisk-Command-Line-Interface/CLI-Syntax-and-Help-Commands/)
- Individual ASL3 manpages linked beside the relevant commands.

Maintain the command/topic arrays in `web/app/HelpData.php`, the presentation in `web/app/HelpPanel.php`, and local filter/search URL builders in `web/assets/help.js`. References are bundled with releases; no third-party page is scraped at runtime. Update the reviewed date after checking a release. Regenerate the website manifest before packaging.

Existing Asterisk-era website installs upgrade automatically. The regular NodeMin uninstall removes the managed Help assets; no additional uninstall command is needed.
