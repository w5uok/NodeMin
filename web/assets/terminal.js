'use strict';
// W5UOK edit 2026-12-29: explicit Linux SSH login in NodeMin; no saved credentials or automatic commands.
(() => {
  const $=id=>document.getElementById(id),form=$('terminal-connect-form');if(!form||document.body.dataset.preview==='true')return;
  const connect=$('terminal-connect'),disconnect=$('terminal-disconnect'),username=$('terminal-username'),status=$('terminal-status'),container=$('terminal-screen');
  if(!window.Terminal||!window.FitAddon||!window.WebSocket){status.textContent='Terminal display is unavailable. Reload NodeMin or update its installed package.';connect.disabled=true;return;}
  let socket=null,terminal=null,fit=null,generation=0,ready=false,resizeTimer=null,loginPending=false;
  function say(text){status.textContent=text;}
  function controls(busy=false){connect.disabled=busy||ready;disconnect.disabled=!busy&&!ready;username.disabled=busy||ready;}
  function palette(){const css=getComputedStyle(document.documentElement);return {background:css.getPropertyValue('--page').trim()||'#101c26',foreground:css.getPropertyValue('--text').trim()||'#eaf0ef',cursor:css.getPropertyValue('--teal').trim()||'#8fd4c5'};}
  function close(message='Terminal disconnected.'){loginPending=false;if($('terminal-login-dialog').open)$('terminal-login-dialog').close();$('terminal-home').append(container);generation++;clearTimeout(resizeTimer);resizeTimer=null;const old=socket;socket=null;ready=false;old?.close();if(terminal)terminal.options.disableStdin=true;controls();say(message);}
  function resize(){clearTimeout(resizeTimer);resizeTimer=setTimeout(()=>{if(!terminal||!fit)return;fit.fit();if(ready&&socket?.readyState===WebSocket.OPEN)socket.send(JSON.stringify({type:'resize',cols:Math.max(20,Math.min(240,terminal.cols)),rows:Math.max(10,Math.min(80,terminal.rows))}));},150);}
  form.addEventListener('submit',event=>{event.preventDefault();if(ready||socket)return;const user=username.value.trim();if(!/^[a-z_][a-z0-9_-]{0,31}$/.test(user)){say('Enter your Pi Linux username.');return;}if(!window.isSecureContext){say('Use the trusted HTTPS address for your NodeMin terminal.');return;}
    terminal?.dispose();container.replaceChildren();loginPending=true;$('terminal-login-screen').append(container);try{$('terminal-login-dialog').showModal();}catch{close('The Pi password popup could not open. Refresh NodeMin or use a current browser.');return;}terminal=new Terminal({cols:80,rows:24,scrollback:1000,cursorBlink:true,fontFamily:'ui-monospace, SFMono-Regular, Consolas, monospace',fontSize:14,theme:palette(),allowProposedApi:false,disableStdin:true,windowOptions:{},linkHandler:{activate(){}}});fit=new FitAddon.FitAddon();terminal.loadAddon(fit);terminal.open(container);fit.fit();controls(true);say('Connecting to the Pi SSH login...');const id=++generation;
    socket=new WebSocket('wss://'+location.host+'/nodemin/terminal-socket');socket.binaryType='arraybuffer';
    socket.onopen=()=>{if(id!==generation)return;socket.send(JSON.stringify({type:'connect',csrf:$('terminal-csrf').value,username:user,cols:Math.max(20,Math.min(240,terminal.cols)),rows:Math.max(10,Math.min(80,terminal.rows))}));};
    socket.onmessage=({data})=>{if(id!==generation)return;if(data instanceof ArrayBuffer){if(data.byteLength<=4096)terminal.write(new Uint8Array(data));return;}try{const message=JSON.parse(data);if(message.type==='ready'){ready=true;terminal.options.disableStdin=false;controls();say(message.message||'Enter your Pi Linux password at the SSH prompt.');terminal.focus();resize();}else if(message.type==='error'||message.type==='closed')close(message.message||'SSH session ended.');else close('Invalid terminal response.');}catch(_){close('Invalid terminal response.');}};
    socket.onerror=()=>{if(id===generation)close('Terminal service unavailable or another terminal is already open.');};socket.onclose=()=>{if(id===generation)close('SSH connection ended. Reconnect to sign in again.');};
    terminal.onData(data=>{if(!ready||socket?.readyState!==WebSocket.OPEN)return;const bytes=new TextEncoder().encode(data);if(bytes.length>16384||socket.bufferedAmount>16384){close('Terminal input queue is full. Reconnect to continue.');return;}for(let offset=0;offset<bytes.length;offset+=2048)socket.send(bytes.slice(offset,offset+2048));});
    setTimeout(()=>{if(id===generation&&!ready)close('Terminal connection timed out.');},10000);
  });
  $('terminal-login-cancel').addEventListener('click',()=>close('Pi SSH login cancelled.'));$('terminal-login-dialog').addEventListener('cancel',e=>{e.preventDefault();close('Pi SSH login cancelled.');});$('terminal-login-dialog').addEventListener('close',()=>{if(loginPending)close('Pi SSH login cancelled.');});$('terminal-login-continue').addEventListener('click',()=>{loginPending=false;$('terminal-login-dialog').close();$('terminal-home').append(container);resize();terminal?.focus();});
  disconnect.addEventListener('click',()=>close());window.addEventListener('pagehide',()=>close());window.addEventListener('resize',resize);
  if(window.ResizeObserver)new ResizeObserver(resize).observe(container);
  if(window.MutationObserver)new MutationObserver(()=>{if(terminal)terminal.options.theme=palette();}).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme','style']});
  controls();
})();
