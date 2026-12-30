'use strict';
// W5UOK edit 2026-12-29: original browser text editor, virtual-free line gutter, no CDN or privileged browser commands.
(() => {
  // W5UOK edit 2026-12-29: bounded wildcard search across the entire file; no user regex or exponential backtracking.
  function pattern(query,matchCase){
    if(typeof query!=='string'||query.length>256)throw Error('Use a search of at most 256 characters.');
    const chars=Array.from(query),tokens=[];
    for(let i=0;i<chars.length;i++){let c=chars[i],literal=false;if(c==='\\'&&['*','?','\\'].includes(chars[i+1])){c=chars[++i];literal=true;}
      const kind=!literal&&c==='*'?2:!literal&&c==='?'?1:0;if(kind===2&&tokens.at(-1)?.kind===2)continue;tokens.push({kind,value:matchCase?c:c.toLowerCase()});
    }
    if(tokens.length&&!tokens.some(t=>t.kind!==2))throw Error('Include some text or ? with the * wildcard.');return tokens;
  }
  function scan(text,tokens,from,stopStart,matchCase){
    const size=tokens.length;let active=new Int32Array(size+1),next=new Int32Array(size+1),best=null;active.fill(-1);
    function put(a,j,value){if(a[j]===-1||value<a[j])a[j]=value;}
    function epsilon(a){for(let j=0;j<size;j++)if(tokens[j].kind===2&&a[j]!==-1)put(a,j+1,a[j]);}
    for(let i=from;i<text.length;){
      if(i<stopStart&&(!best||i<best.start))put(active,0,i);epsilon(active);next.fill(-1);
      const char=String.fromCodePoint(text.codePointAt(i)),folded=matchCase?char:char.toLowerCase(),end=i+char.length;
      for(let j=0;j<size;j++){const start=active[j];if(start<0)continue;const token=tokens[j];
        if(token.kind===2){if(char!=='\n'&&char!=='\r')put(next,j,start);}
        else if(token.kind===1?char!=='\n'&&char!=='\r':token.value===folded)put(next,j+1,start);
      }
      epsilon(next);if(next[size]>=0&&(!best||next[size]<best.start))best={start:next[size],end};
      if(best){let earlier=false;for(let j=0;j<size;j++)if(next[j]>=0&&next[j]<best.start){earlier=true;break;}if(!earlier)return best;}
      [active,next]=[next,active];i=end;
    }return best;
  }
  function findNext(text,query,from=0,matchCase=false){
    const tokens=pattern(query,matchCase);if(!tokens.length||!text)return null;from=Math.max(0,Math.min(text.length,Math.floor(Number(from)||0)));
    const result=scan(text,tokens,from,text.length,matchCase);if(result)return {...result,wrapped:false};
    const wrapped=from>0?scan(text,tokens,0,from,matchCase):null;return wrapped?{...wrapped,wrapped:true}:null;
  }
  if(typeof module!=='undefined'&&module.exports)module.exports={findNext};
  if(typeof document==='undefined')return;

  const $=id=>document.getElementById(id),editor=$('file-text');if(!editor)return;
  const message=$('file-message'),unlock=$('file-unlock'),workspace=$('file-workspace'),group=$('file-group'),files=$('file-list'),password=$('file-password'),gutter=$('file-line-numbers');
  let current=null,groups=[],busy=false,dirty=false,lastLines=0,frame=0,previousFind=null;
  // W5UOK edit 2026-12-29: page-scoped, absolute two-hour unlock; closing never leaves reusable browser access.
  const requestedFile=new URLSearchParams(window.location.search);let requestOpened=false;
  let pageClosed=false,unlocked=false,deadline=0,expiryTimer=null,heartbeatTimer=null;
  const headers=()=>({'Content-Type':'application/json','X-NodeMin-CSRF':$('file-csrf').value,'X-NodeMin-File-Page':$('file-page').value});
  function stopTimers(){clearTimeout(expiryTimer);clearTimeout(heartbeatTimer);expiryTimer=heartbeatTimer=null;}
  function lockView(clear=false){if($('file-unlock-dialog').open)$('file-unlock-dialog').close();$('file-lock-panel').hidden=false;unlocked=false;stopTimers();workspace.hidden=true;unlock.hidden=false;expand(false);password.value='';if(clear){current=null;editor.value='';files.replaceChildren();$('file-name').textContent='';$('file-meta').textContent='';previousFind=null;lastLines=0;paint();}}
  function revoke(){return fetch('file-editor.php',{method:'POST',credentials:'same-origin',headers:headers(),body:JSON.stringify({operation:'lock'}),keepalive:true}).catch(()=>{});}
  function expired(){if(unlocked&&Date.now()>=deadline){lockView();void revoke();say('Two-hour editor unlock expired. Enter your NodeMin password again to continue.',true);return true;}return false;}
  async function heartbeat(){if(!unlocked||expired())return;try{const r=await api({operation:'heartbeat'});if(!unlocked)return;deadline=Math.min(deadline,Date.now()+r.remaining_seconds*1000);heartbeatTimer=setTimeout(heartbeat,300000);}catch(e){lockView();say(e.message,true);}}
  function activate(r){stopTimers();unlocked=true;deadline=Date.now()+Math.min(7200,r.remaining_seconds)*1000;expiryTimer=setTimeout(expired,Math.max(0,deadline-Date.now()));heartbeatTimer=setTimeout(heartbeat,300000);}
  const say=(text,error=false)=>{message.textContent=text;message.classList.toggle('error',error);};
  function controls(){$('file-unlock-open').disabled=busy;workspace.querySelectorAll('button,select,input').forEach(el=>el.disabled=busy);editor.disabled=busy||!current;$('file-save').disabled=busy||!current||!dirty;$('file-download').disabled=busy||!current;$('file-reopen').disabled=busy||!current;unlock.querySelectorAll('button,input:not([type=hidden])').forEach(el=>el.disabled=busy);}
  async function api(body){if(body.operation!=='unlock'&&body.operation!=='lock'&&expired())throw Error('Editor unlock expired. Enter your NodeMin password again.');const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),18000);try{const r=await fetch('file-editor.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:headers(),body:JSON.stringify(body),signal:controller.signal});const result=await r.json();if(pageClosed)throw Error('Editor page closed. Reload and unlock again.');if(!r.ok||!result.ok){if(r.status===403)lockView(true);else if(/unlock expired|page is no longer active/i.test(result.error||''))lockView();throw Error(result.error||'The file operation did not complete.');}return result;}finally{clearTimeout(timer);}}
  async function run(fn){if(busy)return;busy=true;controls();try{await fn();}catch(e){say(e.name==='AbortError'?'Request timed out. Reopen the server file before retrying a save.':e.message,true);if(/unlock expired/i.test(e.message)){unlock.hidden=false;$('file-unlock-open').focus();}}finally{busy=false;controls();}}
  function cursor(){const before=editor.value.slice(0,editor.selectionStart),line=before.split('\n').length,column=before.length-before.lastIndexOf('\n');$('file-cursor').textContent='Line '+line+', column '+column;}
  function paint(){frame=0;const lines=editor.value.split('\n').length;if(lines!==lastLines){gutter.textContent=Array.from({length:Math.min(lines,20000)},(_,i)=>String(i+1)).join('\n');lastLines=lines;}$('file-line').max=String(lines);gutter.scrollTop=editor.scrollTop;dirty=!!current&&editor.value!==current.base;$('file-dirty').textContent=current?(dirty?'Unsaved changes':'Saved on server'):'Not open';$('file-size').textContent=new TextEncoder().encode(editor.value).length.toLocaleString()+' bytes';cursor();controls();}
  function changed(){if(!frame)frame=requestAnimationFrame(paint);}
  function show(file){current={...file,base:file.text.replace(/\r\n?/g,'\n')};editor.value=current.base;editor.scrollTop=0;editor.scrollLeft=0;$('file-name').textContent=file.name;$('file-meta').textContent=file.path+' · Updated '+new Date(file.modified_utc).toLocaleString();lastLines=0;paint();}
  const discardDraft=()=>!dirty||window.confirm('Discard the unsaved changes in this editor? Download your draft first if you want to keep them.');
  async function list(){const g=groups.find(g=>g.id===group.value);$('file-directory').textContent=g?.path||'';const r=await api({operation:'list',group:group.value});files.replaceChildren();for(const f of r.files){const o=document.createElement('option');o.value=f.name;o.textContent=f.name+' ('+f.bytes.toLocaleString()+' B)'+(f.editable?'':' — too large');o.disabled=!f.editable;files.append(o);}if(files.options.length)files.selectedIndex=0;if(r.limited)say('The file list is limited to 300 entries.');}
  async function open(){if(!files.value||!discardDraft())return;const r=await api({operation:'read',group:group.value,name:files.value});show(r.file);say('Opened '+r.file.path+'. Changes require Save changes.');}
  $('file-unlock-open').addEventListener('click',()=>{if(busy)return;unlock.hidden=false;$('file-unlock-dialog').showModal();password.focus();});$('file-unlock-cancel').addEventListener('click',()=>{password.value='';$('file-unlock-dialog').close();});$('file-unlock-dialog').addEventListener('cancel',()=>{password.value='';});
  unlock.addEventListener('submit',event=>{event.preventDefault();const value=password.value;password.value='';$('file-unlock-dialog').close();run(async()=>{const r=await api({operation:'unlock',password:value});activate(r);groups=r.groups;group.replaceChildren();for(const g of groups){const o=document.createElement('option');o.value=g.id;o.textContent=g.label+(g.available?'':' — not installed');o.disabled=!g.available;group.append(o);}group.value=groups.find(g=>g.available&&g.id===requestedFile.get('group'))?.id||groups.find(g=>g.available)?.id||'';unlock.hidden=true;$('file-lock-panel').hidden=true;workspace.hidden=false;if(group.value)await list();if(!requestOpened&&requestedFile.has('file')&&[...files.options].some(o=>o.value===requestedFile.get('file'))){files.value=requestedFile.get('file');await open();requestOpened=true;}say('Editor unlocked until '+new Date(r.expires*1000).toLocaleTimeString()+'. Reopen files changed by another editor before saving.');});});
  group.addEventListener('change',()=>run(list));$('file-refresh').addEventListener('click',()=>run(list));$('file-open').addEventListener('click',()=>run(open));files.addEventListener('dblclick',()=>run(open));
  $('file-save').addEventListener('click',()=>run(async()=>{if(!current||!dirty)return;const r=await api({operation:'save',group:current.group,name:current.name,text:editor.value,etag:current.etag});show(r.file);say('Saved. A private backup of the previous file is on the Pi. No services were reloaded.');await list();}));
  $('file-reopen').addEventListener('click',()=>run(async()=>{if(!current||!discardDraft())return;show((await api({operation:'read',group:current.group,name:current.name})).file);say('Reopened the server file.');}));
  $('file-download').addEventListener('click',()=>{if(!current)return;const url=URL.createObjectURL(new Blob([editor.value],{type:'text/plain;charset=utf-8'})),a=document.createElement('a');a.href=url;a.download=current.name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);say('Draft downloaded using this browser’s download settings.');});
  $('file-upload-button').addEventListener('click',()=>run(async()=>{const file=$('file-upload').files[0];if(!file)throw Error('Choose a text file to upload.');if(file.size>262144)throw Error('Upload a text file no larger than 256 KiB.');if(!discardDraft())return;
    const text=new TextDecoder('utf-8',{fatal:true}).decode(await file.arrayBuffer());const exists=[...files.options].some(o=>o.value===file.name);let etag=null;
    if(exists){if(!window.confirm('Replace '+file.name+' on the Pi? A private backup will be created first.'))return;etag=(await api({operation:'read',group:group.value,name:file.name})).file.etag;}
    const r=await api({operation:'upload',group:group.value,name:file.name,text,etag});show(r.file);$('file-upload').value='';await list();say('Text file uploaded. No services were reloaded.');
  }));
  $('file-lock').addEventListener('click',()=>{if(!discardDraft())return;run(async()=>{await api({operation:'lock'});lockView(true);say('Editor locked. Enter your NodeMin password to unlock again.');});});
  editor.addEventListener('input',changed);editor.addEventListener('scroll',()=>gutter.scrollTop=editor.scrollTop);for(const e of ['click','keyup','select'])editor.addEventListener(e,cursor);
  editor.addEventListener('keydown',event=>{if(event.key==='Tab'){event.preventDefault();editor.setRangeText('    ',editor.selectionStart,editor.selectionEnd,'end');changed();}});
  // W5UOK edit 2026-12-29: Find next retains progress, highlights each match, and wraps through the full file.
  function searchNext(){
    const query=$('file-find').value,matchCase=$('file-match-case').checked;if(!current||!query||busy)return;
    const same=previousFind&&previousFind.query===query&&previousFind.matchCase===matchCase&&previousFind.text===editor.value;
    try{const result=findNext(editor.value,query,same?editor.selectionEnd:0,matchCase);previousFind={query,matchCase,text:editor.value};
      if(!result){say('No matching text found in this file.');return;}
      editor.focus();editor.setSelectionRange(result.start,result.end);const line=editor.value.slice(0,result.start).split('\n').length;editor.scrollTop=Math.max(0,(line-2)*20);gutter.scrollTop=editor.scrollTop;cursor();
      say('Found on line '+line+'.'+(result.wrapped?' Wrapped to the beginning of the file.':''));
    }catch(e){say(e.message,true);}
  }
  $('file-find-next').addEventListener('click',searchNext);
  $('file-find').addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();searchNext();}});
  function expand(value){document.body.classList.toggle('file-editor-expanded',value);$('file-expand').textContent=value?'Restore view':'Expand view';$('file-expand').setAttribute('aria-pressed',String(value));if(current)editor.focus({preventScroll:true});}
  $('file-expand').addEventListener('click',()=>expand(!document.body.classList.contains('file-editor-expanded')));
  window.addEventListener('keydown',event=>{if(event.key==='Escape'&&document.body.classList.contains('file-editor-expanded')){event.preventDefault();expand(false);}});

  $('file-go').addEventListener('click',()=>{if(!current)return;const lines=editor.value.split('\n'),n=Math.max(1,Math.min(lines.length,Math.floor(Number($('file-line').value))||1));let i=0;for(let j=1;j<n;j++)i+=lines[j-1].length+1;editor.focus();editor.setSelectionRange(i,i);editor.scrollTop=(n-1)*20;cursor();});
  window.addEventListener('keydown',event=>{if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='s'){event.preventDefault();$('file-save').click();}if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='f'&&document.activeElement===editor){event.preventDefault();$('file-find').focus();}});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
  window.addEventListener('pagehide',()=>{pageClosed=true;if(unlocked)void revoke();lockView(true);say('Editor locked. Enter your NodeMin password again.');});
  window.addEventListener('pageshow',event=>{if(event.persisted){pageClosed=false;lockView(true);say('Editor locked. Enter your NodeMin password again.');}});
  document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')expired();else{password.value='';if($('file-unlock-dialog').open)$('file-unlock-dialog').close();}});paint();
})();
