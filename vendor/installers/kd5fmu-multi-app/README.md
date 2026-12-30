# KD5FMU multi-application installer: upstream reference

This is an unmodified upstream source snapshot, not an activated NodeMin plugin.
The normal NodeMin installer does not execute these files.

Upstream: https://github.com/KD5FMU/ASL3_Multi_App_Install
Pinned commit: 95335fdab7edcbe4845a0fc57ed6da230aeec8e6
Reviewed: December 30, 2026.

The source script offers DVSwitch Server, AllScan, Supermon and original SkywarnPlus.
Its SkywarnPlus option is not SkywarnPlus-NG. Do not use that option to replace an
existing NodeMin SkywarnPlus-NG integration. Supermon remains optional and is not
being restored as a NodeMin dependency.

Credits and licensing
--------------------
The original script credits Freddie Mac (KD5FMU), Allan (OCW3AW), and
Jory A. Pratt (W5GLE). All original copyright, licensing and warranty notices
are retained. The script header specifies GPL version 2 or any later version;
the upstream repository supplies the GPL version 3 text in LICENSE. These are
preserved without rewriting either notice. NodeMin's own licensing decision is
separate from this unmodified third-party source.

Included files
--------------
- m_app.sh: unmodified upstream installer.
- swp-install-trixie.patch: unmodified companion patch used by its SkywarnPlus option.
- LICENSE: unmodified upstream license text.
- UPSTREAM.json: commit, source links and SHA-256 digests for provenance.

This is not an offline DVSwitch distribution. The script downloads additional
installers and packages from their original hosts; retaining this snapshot does
not make those dependencies permanently available. Mirroring any binaries later
requires a separate license, corresponding-source and update review.

Review findings
---------------
The script's DVSwitch path downloads the Bookworm repository setup program,
installs dvswitch-server, and adjusts a dashboard port setting. It does not
implement NodeMin's proposed disabled-by-default installation or ownership-aware
uninstall. It also makes privileged host changes when executed; even its help
and dry-run paths create its temporary directory and log before parsing options.
It has not been executed as part of this snapshot.

Before using this as the basis for a NodeMin plugin, review the selected operation,
replace moving download targets with approved versions and verified digests,
check Debian/architecture compatibility, prevent package/service autostart and
automatic network connections, preserve existing settings, and implement the
separate activation and uninstall behavior described in the plugin plan.

The reference ZIP is not a ready-to-run NodeMin Digital Voice plugin. No bridge,
network, radio, cron job or service is enabled by adding these source files.
