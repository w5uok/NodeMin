<?php
// W5UOK edit 2026-12-30: compact per-installation HTTPS setup; Pi credentials are requested only for changes.
if(!defined('NODEMIN')){http_response_code(404);exit;}
?>
<section class="panel https-panel" id="https-module" data-csrf="<?= nm_h($model['csrf']) ?>">
<div class="section-title"><div><p class="eyebrow">SETTINGS / SECURITY</p><h2>HTTPS Certificate</h2></div><a class="text-link" href="index.php?view=settings">Back to Settings</a></div>
<p>Set up a trusted certificate for this Pi’s public hostname. Certbot manages certificates and scheduled renewals; no continuously running NodeMin certificate service is needed.</p>
<p id="https-message" class="notice" role="status" aria-live="polite">Reading certificate information...</p>
<div class="button-row"><button type="button" class="button secondary" id="https-refresh">Refresh status</button></div>
<dl class="system-list" id="https-status"></dl>
<p id="https-tools" class="notice" hidden>Certificate tools need one-time setup on this Pi. From the NodeMin package directory, run <code>sudo sh https-install.sh</code>. This installs Debian’s Certbot, its Apache plugin, and the small PAM password-verification tool. It does not request a certificate.</p>
</section>
<div class="admin-grid https-grid">
<section class="panel https-panel"><h2>Request / install a certificate</h2>
<form id="https-request-form" class="admin-form"><label>Public hostname<input id="https-hostname" name="https_hostname" maxlength="253" autocomplete="off" placeholder="node12345.dyndns.org" required></label>
<p class="caption">Enter the hostname only. Do not enter https://, a port, an IP address, or a .local name. This setting belongs to this installation.</p>
<div class="button-row"><button type="button" class="button secondary" id="https-check">Check hostname</button></div><p id="https-check-result" class="caption" role="status"></p>
<label>Contact email<input name="https_email" type="email" maxlength="254" autocomplete="email" required></label>
<label class="https-check"><input name="https_reachable" type="checkbox" value="1" required><span>I have confirmed public TCP port 80 reaches this Pi. Public TCP 443 is available for HTTPS.</span></label>
<label class="https-check"><input name="https_terms" type="checkbox" value="1" required><span>I agree to the <a href="https://letsencrypt.org/repository/" target="_blank" rel="noopener noreferrer">Let’s Encrypt subscriber agreement</a>. The hostname will appear in public certificate logs.</span></label>
<p class="caption">Uses the existing ASL3 Apache HTTPS site. Its configuration is backed up first. A different hostname already assigned to that site requires manual review. Your router and firewall are not changed.</p>
<button type="submit" class="button primary" id="https-request" disabled>Request / install certificate</button></form></section>
<section class="panel https-panel"><h2>Certificates and renewal</h2><div id="https-certificates"></div><p>After installation, open NodeMin using the certificate’s hostname. An IP address or .local name will not match a public hostname certificate.</p>
<form id="https-renew-form" class="admin-form"><label>Certificate to test<select id="https-renew-hostname" name="https_hostname" required><option value="">Reading certificates...</option></select></label><button type="submit" class="button secondary" id="https-renew" disabled>Test automatic renewal</button></form>
<p class="caption">The test uses Let’s Encrypt’s staging service. It does not replace the live certificate. Automatic renewal is handled by the existing Certbot timer.</p>
<div id="https-job" class="notice" role="status" hidden></div><a id="https-open" class="button" target="_blank" rel="noopener noreferrer" hidden>Open NodeMin with HTTPS</a>
<details><summary>Requirements and recovery</summary><p>A public DNS or dynamic-DNS hostname must point to this server. With a home router, forward TCP 80 and 443 to the Pi. With 44Net, allow those ports on the tunnel’s firewall zone. A stale AAAA record can also prevent validation.</p><p>This first version supports Let’s Encrypt HTTP validation and the standard ASL3 Apache HTTPS site. DNS-provider validation and custom virtual hosts need manual configuration. NodeMin does not collect DNS-provider credentials.</p><p>Private Apache recovery copies are stored under <code>/var/backups/nodemin/https-*</code>. An administrator can review the job using <code>sudo journalctl -u nodemin-https</code>. Removing NodeMin preserves certificates and Certbot renewals so other ASL3 pages retain HTTPS.</p></details>
</section></div>
<dialog id="https-auth-dialog" class="nm-auth-dialog" aria-labelledby="https-auth-title" aria-describedby="https-auth-note"><form id="https-auth-form" method="dialog"><h2 id="https-auth-title">Authorize certificate change</h2><p class="notice" id="https-auth-note">Password required: your Pi Linux administrator password, not your NodeMin password.</p><p class="caption">Use a root or sudo-group Linux account. Credentials are checked by the Pi’s PAM system for this action and are not saved.</p><label>Pi Linux username<input id="https-pi-user" autocomplete="username" maxlength="32" required></label><label>Pi administrator password<input id="https-pi-password" type="password" autocomplete="current-password" maxlength="512" required></label><div class="button-row"><button type="button" class="button secondary" id="https-auth-cancel">Cancel</button><button type="submit" class="button primary" id="https-auth-submit">Authorize</button></div></form></dialog>
