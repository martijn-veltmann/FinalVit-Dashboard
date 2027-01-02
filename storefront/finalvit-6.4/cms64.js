// Keep any additional sections published around the protected commerce block.
function published64(target,source,kind){
 if(!target||!source)return
 const native=source.querySelector('[data-native="'+kind+'"]')?.closest('section')
 if(!native)return
 const old=[...native.parentElement.children].filter(el=>el.tagName==='SECTION')
 const index=old.indexOf(native)
 if(index<0)return
 let before=target.querySelector('.heading')
 const end=target.querySelector('main')
 for(const block of old){
  if(block===native||block.querySelector('[data-native]'))continue
  const copy=block.cloneNode(true)
  const h=copy.querySelector('h1')
  if(h){
   if(kind==='cart'&&h.textContent.trim())target.querySelector('.heading h1').textContent=h.textContent.trim()
   h.remove()
   if(!copy.textContent.trim()&&!copy.querySelector('img,video'))continue
  }
  copy.classList.add('details64')
  if(old.indexOf(block)<index)before.after(copy),before=copy
  else end.append(copy)
 }
}
