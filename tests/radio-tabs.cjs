// W5UOK edit 2026-12-30: named same-origin radio/dashboard tabs; simulated browser only, no audio.
'use strict';
const fs=require('fs'),path=require('path'),vm=require('vm'),assert=require('assert/strict');
const text=fs.readFileSync(path.join(__dirname,'../web/assets/nodemin.js'),'utf8'),source=text.slice(text.indexOf('// W5UOK edit 2026-12-30: dedicated radio tab'));
function fixture(radio=false,existingRadio=false){
  const location=new URL('https://node.example/nodemin/index.php?view='+(radio?'radio':'overview')+'&node=1999'),opened=[];
  const links=['index.php?view=radio&node=1999','index.php?view=settings','system-manager.php','/allmon3/','https://chatgpt.com/','announcement-manager.php?action=download_wav','#radio-input','digital-voice.php'].map(href=>({href:new URL(href,location).href,raw:href,target:href.startsWith('https:')||href.startsWith('/allmon')?'_blank':'',rel:'',listeners:{},addEventListener(n,f){this.listeners[n]=f;},getAttribute(){return this.raw;},hasAttribute(){return false;},removeAttribute(k){this[k]='';}}));
  const tab={location:{href:existingRadio?'https://node.example/nodemin/index.php?view=radio&node=1999':'about:blank'},focus(){this.focused=true;}};
  const window={open:(...args)=>{opened.push(args);return tab;}};
  vm.runInNewContext(source,{URL,Set,document:{body:{dataset:{view:radio?'radio':'overview',preview:'false'}},querySelectorAll:()=>links},location,window});
  function click(index,options={}){let prevented=false;links[index].listeners.click?.({button:0,preventDefault(){prevented=true;},...options});return prevented;}
  return{links,opened,window,tab,click};
}
let count=0;function test(name,fn){fn();count++;console.log('PASS '+name);}
test('only Web Radio opens separately from the main dashboard',()=>{const f=fixture();assert.equal(f.window.name,'NodeMinDashboard_node_example');assert.equal(f.links[0].target,'NodeMinWebRadio_node_example');for(const i of [1,2,5,6])assert.equal(f.links[i].target,'');for(const i of [3,4])assert.equal(f.links[i].target,'_blank');assert.equal(f.opened.length,0);});
test('clicking Web Radio creates or selects its named tab only after a user click',()=>{const f=fixture();assert.equal(f.click(0),true);assert.equal(f.opened[0][1],'NodeMinWebRadio_node_example');assert.match(f.tab.location.href,/view=radio/);assert.equal(f.tab.focused,true);});
test('an already open matching radio tab is focused without navigating or reconnecting it',()=>{const f=fixture(false,true);let writes=0;const value=f.tab.location.href;Object.defineProperty(f.tab.location,'href',{get:()=>value,set:()=>writes++});f.click(0);assert.equal(writes,0);assert.equal(f.tab.focused,true);});
test('other NodeMin pages in the radio tab target the main dashboard and keep radio in place',()=>{const f=fixture(true);assert.equal(f.window.name,'NodeMinWebRadio_node_example');assert.equal(f.links[0].target,'');for(const i of [1,2])assert.equal(f.links[i].target,'NodeMinDashboard_node_example');f.click(2);assert.equal(f.opened[0][1],'NodeMinDashboard_node_example');assert.match(f.tab.location.href,/system-manager.php/);});
test('external links, downloads and intentional Ctrl-clicks are not intercepted',()=>{const f=fixture();for(const i of [3,4,5,6])assert.equal(f.click(i),false);assert.equal(f.click(0,{ctrlKey:true}),false);assert.equal(f.opened.length,0);});
test('Digital Voice opens in the dashboard tab while leaving Web Radio connected',()=>{const main=fixture();assert.equal(main.links[7].target,'');assert.equal(main.click(7),false);const radio=fixture(true);assert.equal(radio.links[7].target,'NodeMinDashboard_node_example');assert.equal(radio.click(7),true);assert.match(radio.tab.location.href,/digital-voice.php/);});
console.log(count+' dedicated radio tab checks passed.');
