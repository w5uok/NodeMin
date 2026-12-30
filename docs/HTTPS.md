# HTTPS Certificate settings

W5UOK edit 2026-12-30.

NodeMin administrators can open **Settings → HTTPS Certificate** to check the
certificate configured in the standard ASL3 Apache HTTPS site, its expiry, and
the Certbot renewal timer. Each installation uses its own hostname. No operator's
hostname, email, password or private key is included in the package.

## One-time setup

Install NodeMin first. From its extracted package directory:

```sh
sudo sh https-install.sh
```

This installs Debian packages `certbot`, `python3-certbot-apache` and `pamtester`,
then creates a dedicated PAM policy. NodeMin's code is PHP and browser JavaScript;
Certbot's packaged Apache plugin uses its upstream Python runtime. No custom
Python program, DNS credential storage, resident PHP certificate daemon, or router
management service is added. If the packages are already installed, root can run
`sudo php https-install.php` to configure the authorization policy alone.

## Request a certificate

1. Give the Pi a public DNS/dynamic-DNS hostname. Use that hostname in NodeMin.
2. Open **Settings → HTTPS Certificate**, enter the hostname, and choose **Check
   hostname**. A DNS match helps identify the Pi but does not prove public reachability.
3. Ensure incoming public TCP **80** reaches this Pi for Let's Encrypt HTTP-01
   validation, including later renewals. Allow TCP **443** for browser HTTPS.
   A home router may need port forwarding; a 44Net interface may only need its
   firewall zone configured. NodeMin does not change routers or firewall rules.
   A published AAAA record must also reach the correct Pi.
4. Enter the owner's contact email, confirm reachability, and explicitly accept
   the linked Let's Encrypt subscriber agreement. Issued hostnames are public in
   Certificate Transparency logs.
5. Choose **Request / install certificate**. In the centered popup, enter the
   **Pi Linux administrator username and password**, not the NodeMin password.
   A working root or sudo-group Linux account is required in addition to an
   authorized NodeMin administrator session. Cancel changes nothing.
6. Wait for completion. The job backs up Apache, runs Certbot, tests Apache's
   configuration, verifies the active certificate with normal TLS validation,
   and enables `certbot.timer`. Open the hostname link and sign in again if it is
   a different address from your previous NodeMin session.

The password is passed through process stdin to PAM. It is never placed in a
command argument, environment variable, job file, temporary file, or audit log.
Each change requires a new check. Wrong-password attempts are limited. Status
views do not require a Pi password or expose private keys.

The current implementation supports a single public hostname on the existing
`000-asl3-appliance-ssl.conf` site. It fills an absent ServerName to avoid Certbot's
ambiguous-vhost prompt. It refuses to replace a different existing ServerName.
Custom Apache virtual hosts, DNS-01 validation and internal CA certificates need
manual administrator configuration. A public certificate will not cover a
different IP address or `.local` name.

## Renewal and recovery

Use **Test automatic renewal** to run Certbot's staging dry-run for an installed
certificate after fresh Pi authorization. The live certificate is not replaced.
The timer performs ordinary renewals; NodeMin polls job progress only while its
settings page is visible and a job is running.

Root-only Apache copies are under `/var/backups/nodemin/https-*`. Review failures
with `sudo journalctl -u nodemin-https` and Certbot's logs. Certbot retains its own
certificate and renewal data. A failed job retains backups for administrator
review; NodeMin does not blindly restore an entire Apache tree over later edits.

To remove only NodeMin's Pi-authorization policy:

```sh
sudo sh https-install.sh --uninstall
```

Removing NodeMin also removes that policy. Existing certificates, Apache HTTPS
settings, Certbot packages and renewals are preserved for other ASL3 pages.

Password fields on the login and dashboard forms include **Hold to view**. Keep
the button pressed to see the entered password; release it to hide the text.
