(function(){'use strict';
var root=document.querySelector('[data-content-catalog]');if(!root)return;
var type=root.getAttribute('data-content-catalog'),id=new URLSearchParams(location.search).get('id')||'';
function el(tag,cls,txt){var n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n;}
function link(url,label,cls){var a=el('a',cls,label);a.href=url;return a;}
function readText(html){var n=document.createElement('div');n.innerHTML=html||'';return (n.textContent||'').replace(/\s+/g,' ').trim();}
fetch('/api/v1/content.php?type='+encodeURIComponent(type)+(id?'&id='+encodeURIComponent(id):''),{credentials:'same-origin'}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка загрузки');return d;});}).then(function(d){
 var items=d.items||[];root.innerHTML='';
 if(!items.length){root.appendChild(el('article','panel','Материалы пока не опубликованы.'));return;}
 if(id){
  if(!items.length){location.replace('/404.php');return;}
  var x=items[0],back=link(location.pathname,'← НАЗАД КО ВСЕМ МАТЕРИАЛАМ','page-back');root.appendChild(back);
  var full=el('article','panel content-full');if(x.date)full.appendChild(el('small','admin-note',x.date));full.appendChild(el('h2','',x.title));
  if(x.image){var im=el('img','content-cover');im.src=x.image;im.alt=x.title;full.appendChild(im);}
  var body=el('div','rich-content');body.innerHTML=x.body||'';full.appendChild(body);
  if(x.youtube){var yt=link(x.youtube,'ОТКРЫТЬ ВИДЕО ↗','action-button secondary');yt.target='_blank';yt.rel='noopener';full.appendChild(yt);}
  if(type==='downloads'){if(x.file_url){var dl=link(x.file_url,'СКАЧАТЬ С TEYRIX','action-button');dl.download='';full.appendChild(dl);}if(x.external_url){var ext=link(x.external_url,'СТОРОННИЙ РЕСУРС ↗','action-button secondary');ext.target='_blank';ext.rel='noopener';full.appendChild(ext);}}
  if(type==='games'&&x.external_url){var go=link(x.external_url,'ОТКРЫТЬ ПРОЕКТ ↗','action-button');go.target='_blank';go.rel='noopener';full.appendChild(go);}
  if(type==='articles'||type==='news'){var rating=el('div','content-rating');rating.setAttribute('data-rating-kind',type==='articles'?'article':'news');rating.setAttribute('data-rating-id',x.id);full.appendChild(rating);var s=document.createElement('script');s.src='/assets/ratings.js';document.body.appendChild(s);}
  root.appendChild(full);return;
 }
 var filterBar=el('section','catalog-filters');filterBar.innerHTML='<input type="search" class="catalog-search" placeholder="Поиск по материалам…" aria-label="Поиск по материалам"><select class="catalog-category" aria-label="Категория"><option value="">Все категории</option></select><small class="catalog-count"></small>';root.appendChild(filterBar);
 var categories=Array.from(new Set(items.map(function(x){return String(x.category||x.category_name||'').trim();}).filter(Boolean))).sort();
 var categorySelect=filterBar.querySelector('.catalog-category');categories.forEach(function(c){var o=document.createElement('option');o.value=c;o.textContent=c;categorySelect.appendChild(o);});
 var searchInput=filterBar.querySelector('.catalog-search'),categoryInput=categorySelect;
 function drawCatalog(){Array.prototype.slice.call(root.querySelectorAll('.content-preview')).forEach(function(n){n.remove();});
  var q=searchInput.value.toLowerCase().trim(),cat=categoryInput.value;
  var visible=items.filter(function(x){var hay=[x.title,x.excerpt,x.description,x.body,x.date,x.category,x.category_name].join(' ').toLowerCase();return (!q||hay.indexOf(q)!==-1)&&(!cat||String(x.category||x.category_name||'')===cat);});
  filterBar.querySelector('.catalog-count').textContent='НАЙДЕНО: '+visible.length+' ИЗ '+items.length;
  visible.forEach(function(x){
  var card=el('a','panel content-preview');card.href=location.pathname+'?id='+encodeURIComponent(x.id);
  if(x.image){var im=el('img','content-cover');im.src=x.image;im.alt=x.title;card.appendChild(im);}
  if(x.date)card.appendChild(el('small','admin-note',x.date));
  card.appendChild(el('h2','',x.title));
  var summary=x.excerpt||x.description||readText(x.body);card.appendChild(el('p','content-excerpt',summary.slice(0,220)+(summary.length>220?'…':'')));
  card.appendChild(el('span','action-button secondary','ЧИТАТЬ / ОТКРЫТЬ →'));root.appendChild(card);
 });}
 searchInput.addEventListener('input',drawCatalog);categoryInput.addEventListener('change',drawCatalog);drawCatalog();
}).catch(function(e){root.textContent=e.message||'Не удалось загрузить материалы.';});
})();