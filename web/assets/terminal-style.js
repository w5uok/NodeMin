'use strict';
// W5UOK edit 2026-12-29: nonce xterm's generated styles without relaxing the website CSP.
window.NodeMinTerminalStyle=owner=>{const style=owner.createElement('style');style.nonce=document.querySelector('meta[name="nodemin-terminal-style"]')?.content||'';return style;};
