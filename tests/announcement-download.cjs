// W5UOK edit 2026-12-30: native generated-file download UI; no audio or radio requests.
const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),events={};
const link={attrs:{},listeners:{},setAttribute(k,v){this.attrs[k]=v;},getAttribute(k){return this.attrs[k];},addEventListener(k,f){this.listeners[k]=f;},removeAttribute(k){delete this[k];}},note={};
const document={getElementById:id=>id==='tts-download'?link:note,addEventListener:(n,f)=>events[n]=f};
vm.runInNewContext(fs.readFileSync(__dirname+'/../web/assets/announcement-download.js','utf8'),{document});
assert.equal(link.attrs['aria-disabled'],'true');let blocked=false;link.listeners.click({preventDefault(){blocked=true;}});assert.ok(blocked);console.log('PASS download starts visibly disabled and cannot navigate');
events['nodemin-wav-generated']({detail:'Test_1.wav'});assert.equal(link.download,'Test_1.wav');assert.equal(link.attrs['aria-disabled'],'false');assert.equal(link.href,'announcement-manager.php?action=download_wav&filename=Test_1.wav');console.log('PASS successful generation exposes the exact WAV as a PC download');
events['nodemin-wav-starting']();assert.equal(link.href,undefined);assert.equal(link.attrs['aria-disabled'],'true');console.log('PASS a new or failed generation cannot offer a stale filename');
events['nodemin-wav-generated']({detail:'../secret.wav'});assert.equal(link.href,undefined);console.log('PASS unsafe basenames cannot become download URLs');
