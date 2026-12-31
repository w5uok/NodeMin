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
const checked = cp.spawnSync(shell, ['-n', path.join(__dirname, '..', 'setup.sh')], {encoding:'utf8'});
assert.equal(checked.status, 0, checked.stderr);
let count = 0;
try {
 const cases = [
  ['user', '1000', 'yes\nfixture-response\n', {}, 0],
  ['root', '0', 'yes\nfixture-response\n', {}, 0],
  ['cancel', '1000', 'no\n', {}, 0],
  ['no-answer', '1000', '', {}, 1],
  ['sudo-denied', '1000', 'yes\n', {SUDO_DENY:'1'}, 1],
  ['download-fails', '1000', 'yes\n', {DOWNLOAD_FAIL:'1'}, 22],
  ['checksum-fails', '1000', 'yes\n', {CHECKSUM_FAIL:'1'}, 1],
  ['installer-fails', '1000', 'yes\nfixture-response\n', {INSTALL_EXIT:'7'}, 7],
  ['missing-tools', '1000', 'yes\nfixture-response\n', {MISSING_TOOLS:'1'}, 0],
  ['apt-fails', '1000', 'yes\n', {MISSING_TOOLS:'1',APT_FAIL:'1'}, 23],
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
   sha256sum:'#!/bin/sh\nIFS= read -r line\n[ "$line" = "991f98c2a93c3dd8c0095ffef7d4ca23b58ce9907b54b58ca238506712fe95c8  nodemin-0.2.0-beta.3.zip" ] || exit 87\nprintf "verify\\n" >> "$FIXTURE_LOG"\n[ "${CHECKSUM_FAIL:-0}" = 0 ]\n',
   unzip:'#!/bin/sh\nprintf "extract\\n" >> "$FIXTURE_LOG"\nwhile [ "$#" -gt 0 ]; do if [ "$1" = -d ]; then cd "$2" || exit 85; mkdir nodemin || exit 84; cp "$MOCK_INSTALL" nodemin/install.sh; printf fixture > nodemin/install.php; printf fixture > nodemin/dependencies.sh; exit 0; fi; shift; done\nexit 86\n'
  };
  for(const [command,content] of Object.entries(scripts))write(path.join(bins,command),content);
  const mockCurl=path.join(work,'curl-fixture'),mockUnzip=path.join(work,'unzip-fixture'),mockInstall=path.join(work,'install-fixture');
  write(mockCurl,scripts.curl);write(mockUnzip,scripts.unzip);
  write(mockInstall,'#!/bin/sh\nprintf "installer:%s\\n" "$*" >> "$FIXTURE_LOG"\nIFS= read -r answer\nprintf "input:%s\\n" "$answer" >> "$FIXTURE_LOG"\nexit "${INSTALL_EXIT:-0}"\n');
  for(const command of ['mktemp','mkdir','cp']) {
   const located=cp.spawnSync(shell,['-c',`PATH=/usr/bin:/bin; command -v ${command}`],{encoding:'utf8'});
   assert.equal(located.status,0,command);
   write(path.join(bins,command),`#!/bin/sh\nexec '${located.stdout.trim()}' "$@"\n`);
  }
  if(extra.MISSING_TOOLS){fs.unlinkSync(path.join(bins,'curl'));fs.unlinkSync(path.join(bins,'unzip'));}
  const env={...process.env,...extra,PATH:unix(bins),HOME:unix(home),MOCK_UID:uid,FIXTURE_LOG:unix(log),FIXTURE_BIN:unix(bins),MOCK_CURL:unix(mockCurl),MOCK_UNZIP:unix(mockUnzip),MOCK_INSTALL:unix(mockInstall)};
  const result=cp.spawnSync(shell,[candidate],{encoding:'utf8',input,env,timeout:15000});
  assert.equal(result.status,expected,`${name}: ${result.stderr}`);
  const calls=fs.existsSync(log)?fs.readFileSync(log,'utf8').trim().split(/\r?\n/):[];
  const installExpected=['user','root','installer-fails','missing-tools'].includes(name);
  if(installExpected){assert.ok(calls.indexOf('verify')<calls.indexOf('extract'),name);assert.ok(calls.includes('installer:--install-deps --with-radio --with-terminal'),name);assert.ok(calls.includes('input:fixture-response'),name);assert.match(result.stdout,/Package and installer files retained at:/);}
  else assert.ok(!calls.some(x=>x.startsWith('installer:')),name);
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
