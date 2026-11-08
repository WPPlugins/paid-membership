(function(){'use strict';
 document.querySelectorAll('.vwpm-series-editor').forEach(root=>{
  const form=root.querySelector('form'),list=root.querySelector('.vwpm-series-selection'),ids=root.querySelector('#vwpm-series-ids'),cover=root.querySelector('#vwpm-series-cover');
  if(!form||!list||!ids||!cover)return;const labels=window.vwpmSeriesEditor||{};let dirty=false;
  root.classList.add('is-enhanced');
  const sync=()=>{ids.value=Array.from(list.children).map(li=>li.dataset.seriesId).join(',');root.querySelectorAll('.vwpm-series-add').forEach(b=>{b.disabled=Array.from(list.children).some(li=>li.dataset.seriesId===b.dataset.itemId);});dirty=true;};
  const controls=li=>{const group=document.createElement('span');group.className='ui tiny buttons';[['up',labels.up||'Move up'],['down',labels.down||'Move down'],['remove',labels.remove||'Remove']].forEach(([action,label])=>{const b=document.createElement('button');b.type='button';b.className='ui button';b.textContent=label;b.addEventListener('click',()=>{if(action==='up'&&li.previousElementSibling)list.insertBefore(li,li.previousElementSibling);if(action==='down'&&li.nextElementSibling)list.insertBefore(li.nextElementSibling,li);if(action==='remove'){const id=li.dataset.seriesId;li.remove();Array.from(cover.options).filter(o=>o.value===id).forEach(o=>o.remove());}sync();});group.append(b);});li.append(group);};
  Array.from(list.children).forEach(controls);
  root.querySelectorAll('.vwpm-series-add').forEach(button=>button.addEventListener('click',()=>{if(list.children.length>=200)return;const li=document.createElement('li');li.dataset.seriesId=button.dataset.itemId;const text=document.createElement('span');text.textContent=button.dataset.itemTitle;li.append(text);controls(li);list.append(li);if(button.dataset.cover==='1'&&!Array.from(cover.options).some(o=>o.value===button.dataset.itemId))cover.add(new Option(button.dataset.itemTitle,button.dataset.itemId));sync();}));
  root.addEventListener('input',()=>{dirty=true;});root.addEventListener('change',()=>{dirty=true;});
  form.addEventListener('submit',()=>{dirty=false;const button=form.querySelector('button[type=submit]');if(button)button.disabled=true;});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});sync();dirty=false;
 });
}());
