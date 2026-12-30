'use strict';
// W5UOK edit 2026-12-29: local Help filtering and copy only; no polling, command execution or AI API.
(() => {
 // W5UOK edit 2026-12-29: fixed external destinations; never attach a prompt, server data or login token.
 function aiChoice(key){
  const choices={chatgpt:{label:'ChatGPT',url:'https://chatgpt.com/'},gemini:{label:'Gemini',url:'https://gemini.google.com/'},claude:{label:'Claude / Sonnet',url:'https://claude.ai/'},sonar:{label:'Perplexity / Sonar',url:'https://www.perplexity.ai/'}};
  if(typeof key!=='string'||!Object.hasOwn(choices,key))throw Error('Choose a listed AI provider.');return choices[key];
 }
 function searchUrl(provider,query){
  if(typeof query!=='string'||query.length>160||/[\x00-\x1f\x7f]/.test(query)||!query.trim())throw Error('Enter a search of 1 to 160 characters.');
  const words=query.trim();if(provider==='manual')return 'https://duckduckgo.com/?q='+encodeURIComponent('site:allstarlink.github.io '+words);
  if(provider==='community')return 'https://community.allstarlink.org/search?q='+encodeURIComponent(words);
  throw Error('Choose a listed search destination.');
 }
 function matches(text,query){const words=query.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);return words.every(word=>text.toLocaleLowerCase().includes(word));}
 if(typeof module!=='undefined'&&module.exports)module.exports={searchUrl,matches,aiChoice};
 if(typeof document==='undefined')return;const $=id=>document.getElementById(id);if(!$('help-workspace'))return;
 const items=[...document.querySelectorAll('[data-help-item]')].map(el=>({el,text:el.textContent.toLocaleLowerCase(),kind:el.dataset.helpKind,context:el.dataset.helpContext||''}));
 const sections=[...document.querySelectorAll('[data-help-section]')];
 const aiSelect=$('help-ai-provider'),aiLink=$('help-ai-open');
 if(aiSelect&&aiLink){const choose=()=>{const choice=aiChoice(aiSelect.value||'chatgpt');aiLink.href=choice.url;aiLink.textContent='Open '+choice.label+' (external)';};aiSelect.addEventListener('change',choose);choose();}
 function filter(){const query=$('help-query').value.slice(0,160),context=$('help-context').value;let count=0;
  for(const item of items){const visible=matches(item.text,query)&&(!context||item.kind!=='command'||item.context===context);item.el.hidden=!visible;if(visible){count++;if(item.kind==='topic'&&query.trim())item.el.open=true;}}
  for(const section of sections)section.hidden=![...section.querySelectorAll('[data-help-item]')].some(el=>!el.hidden);
  $('help-results').textContent=count?count+' matching help entries.':'No matching entries. Try a shorter phrase or choose All command locations.';
 }
 $('help-query').addEventListener('input',filter);$('help-context').addEventListener('change',filter);$('help-filter-form').addEventListener('submit',e=>{e.preventDefault();filter();});
 $('help-clear').addEventListener('click',()=>{$('help-query').value='';$('help-context').value='';filter();$('help-query').focus();});
 for(const button of document.querySelectorAll('[data-help-copy]')){button.hidden=false;button.addEventListener('click',async()=>{const text=$(button.dataset.helpCopy)?.textContent;if(!text)return;
   try{await navigator.clipboard.writeText(text);$('help-copy-fallback').hidden=true;$('help-copy-message').textContent='Command copied. Replace placeholders before entering it in the indicated console.';}
   catch{const fallback=$('help-copy-fallback');fallback.value=text;fallback.hidden=false;fallback.focus();fallback.select();$('help-copy-message').textContent='Clipboard access is unavailable. Copy the selected command manually.';}
  });}
 $('help-online-form').addEventListener('submit',e=>{e.preventDefault();try{const url=searchUrl($('help-provider').value,$('help-online-query').value),a=document.createElement('a');a.href=url;a.target='_blank';a.rel='noopener noreferrer';a.click();$('help-online-message').textContent='Opening the selected search site in another tab. If blocked, allow a new tab for this click or use the manual links above.';}catch(error){$('help-online-message').textContent=error.message;}});
})();
