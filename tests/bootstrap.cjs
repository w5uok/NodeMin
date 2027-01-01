// Isolated bootstrap flow checks. All downloads, privilege and package commands are fixtures.
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const cp = require('node:child_process');
const assert = require('node:assert/strict');
const shell = process.env.NODEMIN_TEST_SH || '/bin/sh';
const unix = p => process.platform === 'win32' ? p.replaceAll('\\', '/').replace(/^([A-Za-z]):/, (_, d) => '/' + d.toLowerCase()) : p;
const root = fs.mkdtempSync(path.join(os.tmpdir(), 'nodemin-bootstrap-check-'));
const original = fs.readFileSync(path.join(__dirname, '..', 'setup.sh'), 'utf8');
const helperHash = require('node:crypto').createHash('sha256').update(fs.readFileSync(path.join(__dirname,'..','tools','bootstrap-node.php'))).digest('hex');
assert.ok(original.includes(helperHash+'  bootstrap-node.php'),'Reviewed helper checksum matches');
assert.ok(original.includes('https://raw.githubusercontent.com/w5uok/NodeMin/beta/downloads/nodemin-0.2.0-beta.4.zip'),'Setup downloads the published beta.4 archive');
const checked = cp.spawnSync(shell, ['-n', path.join(__dirname, '..', 'setup.sh')], {encoding:'utf8'});
assert.equal(checked.status, 0, checked.stderr);
let count = 0;
try {
 const cases = [
  ['user', '1000', 'yes\nfixture-response\nyes\n', {}, 0],
  ['root', '0', 'yes\nfixture-response\nyes\n', {}, 0],
  ['cancel', '1000', 'no\n', {}, 0],
  ['no-answer', '1000', '', {}, 1],
  ['sudo-denied', '1000', 'yes\n', {SUDO_DENY:'1'}, 1],
  ['download-fails', '1000', 'yes\n', {DOWNLOAD_FAIL:'1'}, 22],
  ['checksum-fails', '1000', 'yes\n', {CHECKSUM_FAIL:'1'}, 1],
  ['installer-fails', '1000', 'yes\nfixture-response\n', {INSTALL_EXIT:'7'}, 7],
  ['missing-tools', '1000', 'yes\nfixture-response\nyes\n', {MISSING_TOOLS:'1'}, 0],
  ['apt-fails', '1000', 'yes\n', {MISSING_TOOLS:'1',APT_FAIL:'1'}, 23],
  ['node-declined', '1000', 'yes\nfixture-response\nno\n', {}, 1],
  ['radio-fails', '1000', 'yes\nfixture-response\nyes\n', {RADIO_EXIT:'9'}, 9],
  ['terminal-fails', '1000', 'yes\nfixture-response\nyes\n', {TERMINAL_EXIT:'10'}, 10],
  ['helper-checksum-fails', '1000', 'yes\nfixture-response\nyes\n', {HELPER_CHECKSUM_FAIL:'1'}, 1],
 ];
 for (const [name, uid, input, extra, expected] of cases) {
  const work=path.join(root,name), bins=path.join(work,'bin'), home=path.join(work,'home with spaces');
  fs.mkdirSync(bins,{recursive:true});fs.mkdirSync(home);
  const log=path.join(work,'calls.log');
  const marker=path.join(work,'debian'),cert=path.join(work,'ca-certificates.crt');
  fs.writeFileSync(marker,'13');fs.writeFileSync(cert,'fixture CA');
  const candidate=path.join(work,'setup.sh');
  fs.writeFileSync(candidate,original.replaceAll('/etc/debian_version',unix(marker)).replaceAll('/etc/ssl/certs/ca-certificates.crt',unix(cert)));
  const write=(file,txt)=>fs.writeFileSync(file,txt,{mode:0o700});
  const scripts={
   id:'#!/bin/sh\nprintf "%s\\n" "$MOCK_UID"\n',
   sudo:'#!/bin/sh\nprintf "sudo:%s\\n" "$*" >> "$FIXTURE_LOG"\n[ "${SUDO_DENY:-0}" = 0 ] || exit 1\n[ "$1" != -v ] || exit 0\nexec "$@"\n',
   'apt-get':'#!/bin/sh\nprintf "apt:%s\\n" "$*" >> "$FIXTURE_LOG"\n[ "${APT_FAIL:-0}" = 0 ] || exit 23\nif [ "$1" = install ]; then cp "$MOCK_CURL" "$FIXTURE_BIN/curl"; cp "$MOCK_UNZIP" "$FIXTURE_BIN/unzip"; fi\n',
   curl:'#!/bin/sh\nprintf "download\\n" >> "$FIXTURE_LOG"\n[ "${DOWNLOAD_FAIL:-0}" = 0 ] || exit 22\nwhile [ "$#" -gt 0 ]; do if [ "$1" = --output ]; then printf fixture > "$2"; exit 0; fi; shift; done\nexit 88\n',
   sha256sum:'#!/bin/sh\nIFS= read -r line\nif [ "$line" = "$HELPER_HASH  bootstrap-node.php" ]; then printf "verify-helper\\n" >> "$FIXTURE_LOG"; [ "${HELPER_CHECKSUM_FAIL:-0}" = 0 ]; else [ "$line" = "f9e46b173b920eb60252a60d6c227c077c19b589f856ffb6a992bbadb1239637  nodemin-0.2.0-beta.4.zip" ] || exit 87; printf "verify\\n" >> "$FIXTURE_LOG"; [ "${CHECKSUM_FAIL:-0}" = 0 ]; fi\n',
   unzip:'#!/bin/sh\nprintf "extract\\n" >> "$FIXTURE_LOG"\nwhile [ "$#" -gt 0 ]; do if [ "$1" = -d ]; then cd "$2" || exit 85; mkdir nodemin || exit 84; cp "$MOCK_INSTALL" nodemin/install.sh; cp "$MOCK_RADIO" nodemin/radio-install.sh; cp "$MOCK_TERMINAL" nodemin/terminal-install.sh; printf fixture > nodemin/install.php; printf fixture > nodemin/dependencies.sh; exit 0; fi; shift; done\nexit 86\n',
   php:'#!/bin/sh\nprintf "node-setup\\n" >> "$FIXTURE_LOG"\nIFS= read -r answer\n[ "$answer" = yes ] || exit 1\nprintf fixture > "$FIXTURE_BIN/configured"\n'
  };
  for(const [command,content] of Object.entries(scripts))write(path.join(bins,command),content);
  const mockCurl=path.join(work,'curl-fixture'),mockUnzip=path.join(work,'unzip-fixture'),mockInstall=path.join(work,'install-fixture');
  write(mockCurl,scripts.curl);write(mockUnzip,scripts.unzip);
  write(mockInstall,'#!/bin/sh\nprintf "installer:%s\\n" "$*" >> "$FIXTURE_LOG"\nIFS= read -r answer\nprintf "input:%s\\n" "$answer" >> "$FIXTURE_LOG"\nexit "${INSTALL_EXIT:-0}"\n');
  const mockRadio=path.join(work,'radio-fixture'),mockTerminal=path.join(work,'terminal-fixture');
  write(mockRadio,'#!/bin/sh\n[ -f "$FIXTURE_BIN/configured" ] || exit 77\nprintf "radio\\n" >> "$FIXTURE_LOG"\nexit "${RADIO_EXIT:-0}"\n');
  write(mockTerminal,'#!/bin/sh\nprintf "terminal\\n" >> "$FIXTURE_LOG"\nexit "${TERMINAL_EXIT:-0}"\n');
  for(const command of ['mktemp','mkdir','cp']) {
   const located=cp.spawnSync(shell,['-c',`PATH=/usr/bin:/bin; command -v ${command}`],{encoding:'utf8'});
   assert.equal(located.status,0,command);
   write(path.join(bins,command),`#!/bin/sh\nexec '${located.stdout.trim()}' "$@"\n`);
  }
  if(extra.MISSING_TOOLS){fs.unlinkSync(path.join(bins,'curl'));fs.unlinkSync(path.join(bins,'unzip'));}
  const env={...process.env,...extra,PATH:unix(bins),HOME:unix(home),MOCK_UID:uid,FIXTURE_LOG:unix(log),FIXTURE_BIN:unix(bins),MOCK_CURL:unix(mockCurl),MOCK_UNZIP:unix(mockUnzip),MOCK_INSTALL:unix(mockInstall),MOCK_RADIO:unix(mockRadio),MOCK_TERMINAL:unix(mockTerminal),HELPER_HASH:helperHash};
  const result=cp.spawnSync(shell,[candidate],{encoding:'utf8',input,env,timeout:15000});
  assert.equal(result.status,expected,`${name}: ${result.stderr}`);
  const calls=fs.existsSync(log)?fs.readFileSync(log,'utf8').trim().split(/\r?\n/):[];
  const installExpected=['user','root','installer-fails','missing-tools','node-declined','radio-fails','terminal-fails','helper-checksum-fails'].includes(name);
  if(installExpected){assert.ok(calls.indexOf('verify')<calls.indexOf('extract'),name);assert.ok(calls.includes('installer:--install-deps'),name);assert.ok(calls.includes('input:fixture-response'),name);assert.match(result.stdout,/Package and installer files retained at:/);}
  else assert.ok(!calls.some(x=>x.startsWith('installer:')),name);
  if(['user','root','missing-tools','radio-fails','terminal-fails'].includes(name)){assert.ok(calls.indexOf('installer:--install-deps')<calls.indexOf('node-setup'));assert.ok(calls.indexOf('verify-helper')<calls.indexOf('node-setup'));assert.ok(calls.indexOf('node-setup')<calls.indexOf('radio'));}
  if(['user','root','missing-tools','terminal-fails'].includes(name))assert.ok(calls.indexOf('radio')<calls.indexOf('terminal'));
  if(name==='installer-fails'||name==='helper-checksum-fails')assert.ok(!calls.includes('node-setup'));
  if(name==='node-declined')assert.ok(!calls.includes('radio'));
  if(name==='radio-fails')assert.ok(!calls.includes('terminal'));
  if(name==='checksum-fails')assert.ok(!calls.includes('extract'));
  if(['cancel','no-answer'].includes(name))assert.equal(calls.length,0);
  if(uid==='0')assert.ok(!calls.some(x=>x.startsWith('sudo:')));
  if(extra.MISSING_TOOLS)assert.ok(calls.includes('apt:update'));
  else assert.ok(!calls.some(x=>x.startsWith('apt:')));
  console.log('PASS',name);count++;
 }
 console.log(`${count} isolated bootstrap checks passed. No real downloads, package installations, services or radio operations.`);
} finally {
 // This is the exact fresh temporary directory created above, never a supplied path.
 fs.rmSync(root,{recursive:true,force:true});
}
