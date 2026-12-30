// W5UOK edit 2026-12-29: full-file wildcard navigation, literal escaping and bounded search work.
const assert=require('node:assert/strict'),{findNext}=require('../web/assets/file-editor.js');
let count=0;function test(name,fn){fn();count++;console.log('PASS '+name);}
test('plain words are found beyond the visible part of a file',()=>{const text='header\n'+'blank\n'.repeat(1000)+'Target word';const r=findNext(text,'target');assert.equal(text.slice(r.start,r.end),'Target');assert.equal(r.start,text.indexOf('Target'));});
test('Find next advances between occurrences and wraps after the last',()=>{const text='node NODE node';let r=findNext(text,'node');assert.equal(r.start,0);r=findNext(text,'node',r.end);assert.equal(r.start,5);r=findNext(text,'node',r.end);assert.equal(r.start,10);r=findNext(text,'node',r.end);assert.equal(r.start,0);assert.equal(r.wrapped,true);});
test('star matches variable text and question mark matches one character',()=>{assert.deepEqual(findNext('node 29326 / node-28117','node*29326'),{start:0,end:10,wrapped:false});assert.equal(findNext('port1 port2','port?',5).start,6);assert.equal(findNext('p?rt','p?rt').end,4);});
test('wildcards do not span separate lines',()=>{assert.equal(findNext('node\n29326','node*29326'),null);assert.equal(findNext('a\nb','a?b'),null);});
test('regex metacharacters are literal and escaped wildcard characters can be found',()=>{assert.equal(findNext('[1999] a.b','[1999]').end,6);assert.equal(findNext('a.b','a.b').end,3);assert.equal(findNext('x*y','\\*').start,1);assert.equal(findNext('x?y','\\?').start,1);assert.equal(findNext('x\\y','\\\\').start,1);});
test('Match case is optional and empty searches have no matches',()=>{assert.equal(findNext('Node node','node',0,true).start,5);assert.equal(findNext('Node','node',0,true),null);assert.equal(findNext('text',''),null);assert.equal(findNext('','text'),null);assert.throws(()=>findNext('text','***'),/Include/);assert.throws(()=>findNext('text','a'.repeat(257)),/256/);});
test('a wildcard match selects the earliest shortest match and advances to the next',()=>{const t='a1b a22b';const r=findNext(t,'a*b');assert.equal(t.slice(r.start,r.end),'a1b');const n=findNext(t,'a*b',r.end);assert.equal(t.slice(n.start,n.end),'a22b');assert.equal(findNext(t,'a*b',n.end).wrapped,true);});
test('Unicode matches preserve textarea offsets and ? consumes one character',()=>{const t='x 😀z café';const r=findNext(t,'?z');assert.equal(t.slice(r.start,r.end),'😀z');assert.equal(findNext(t,'CAFÉ').start,t.indexOf('café'));});
// Independent small-input oracle: enumerate start/end ranges and use a wildcard DP on each range.
function full(value,query){let row=Array(value.length+1).fill(false);row[0]=true;for(const token of query){const next=Array(value.length+1).fill(false);if(token==='*')next[0]=row[0];for(let i=1;i<=value.length;i++)next[i]=token==='*'?row[i]||(next[i-1]&&value[i-1]!=='\n'):row[i-1]&&(token==='?'?value[i-1]!=='\n':token===value[i-1]);row=next;}return row[value.length];}
function expected(text,query,from){for(const [lo,hi,wrapped]of [[from,text.length,false],[0,from,true]])for(let start=lo;start<hi;start++)for(let end=start+1;end<=text.length;end++)if(full(text.slice(start,end),query))return{start,end,wrapped};return null;}
test('wildcard navigation agrees with an independent exhaustive small-file oracle',()=>{
 const strings=[''];for(let n=0;n<4;n++)for(const s of strings.filter(s=>s.length===n))for(const c of ['a','b','\n'])strings.push(s+c);
 const patterns=[''];for(let n=0;n<3;n++)for(const s of patterns.filter(s=>s.length===n))for(const c of ['a','b','*','?'])patterns.push(s+c);
 for(const text of strings)for(const q of patterns.filter(q=>q&&/[^*]/.test(q)))for(const from of [0,Math.floor(text.length/2),text.length])assert.deepEqual(findNext(text,q,from,true),expected(text,q,from),JSON.stringify({text,q,from}));
});
test('long ambiguous wildcard input finishes without regex backtracking',()=>{assert.equal(findNext('a'.repeat(100000)+'\nz',('a*').repeat(60)+'z'),null);});
console.log(count+' wildcard search checks passed.');
