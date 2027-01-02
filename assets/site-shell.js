(function(){
'use strict';
var header=document.querySelector('.topbar');var favIcon=document.querySelector('link[rel="icon"]');if(!favIcon){favIcon=document.createElement('link');favIcon.rel='icon';favIcon.type='image/svg+xml';favIcon.href='/assets/teyrix-mark.svg';document.head.appendChild(favIcon);}if(!header)return;
var base=[['/','Главная'],['/search.php','Поиск'],['/academy.php','Академия'],['/community.php','Сообщество'],['/forum.php','Форум'],['/downloads.php','Загрузки'],['/games.php','Игры'],['/tools.php','Инструменты'],['/programs.php','Наши программы'],['/news.php','Новости'],['/articles.php','Статьи'],['/profile.php','Профиль'],['/favorites.php','Избранное'],['/contact.php','Написать нам'],['/messages.php','Сообщения'],['/notifications.php','Уведомления'],['/radio.php','Радио']];
var path=location.pathname;
function esc(s){return String(s||'').replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function itemLink(url,label,active){return '<a class="side-link'+(active?' active':'')+'" href="'+esc(url)+'"><b>›</b><span>'+esc(label)+'</span></a>';}
function build(programs,custom){
 var groups={};(custom||[]).forEach(function(n){var k=n.parent||'';(groups[k]||(groups[k]=[])).push(n);});
 var lessonChildren=groups['Уроки']||[];var lesson='<details class="side-group"'+(path==='/lessons.php'||lessonChildren.some(function(ch){return path===ch.url;})?' open':'')+'><summary class="side-link"><b>▤</b><span>Уроки</span><i>⌄</i></summary><div class="side-submenu">'+itemLink('/lessons.php','Все направления',path==='/lessons.php'&&!location.search);
 (programs||[]).forEach(function(p){if(p.slug)lesson+=itemLink('/lessons.php?program='+encodeURIComponent(p.slug),p.title,path==='/lessons.php'&&new URLSearchParams(location.search).get('program')===p.slug);});
 lesson+=lessonChildren.map(function(ch){return itemLink(ch.url,ch.label,path===ch.url);}).join('')+'</div></details>';
 var links=base.filter(function(x){return x[0]!=='/'&&x[0]!=='/radio.php';}).map(function(x){var children=groups[x[1]]||[];if(children.length){return '<details class="side-group"'+(children.some(function(ch){return path===ch.url;})?' open':'')+'><summary class="side-link"><b>＋</b><span>'+esc(x[1])+'</span><i>⌄</i></summary><div class="side-submenu">'+itemLink(x[0],'Открыть '+x[1],path===x[0])+children.map(function(ch){return itemLink(ch.url,ch.label,path===ch.url);}).join('')+'</div></details>';}return itemLink(x[0],x[1],x[0]==='/'?(path==='/'||path==='/index.html'):path===x[0]);}).join('');
 (custom||[]).filter(function(n){return !n.parent;}).forEach(function(n){var children=groups[n.label]||[];if(children.length){links+='<details class="side-group"><summary class="side-link"><b>＋</b><span>'+esc(n.label)+'</span><i>⌄</i></summary><div class="side-submenu">'+itemLink(n.url,'Открыть '+n.label,path===n.url)+children.map(function(ch){return itemLink(ch.url,ch.label,path===ch.url);}).join('')+'</div></details>';}else links+=itemLink(n.url,n.label,path===n.url);});
return '<div class="side-label">НАВИГАЦИЯ / TEYRIX</div>'+itemLink('/','Главная',path==='/'||path==='/index.html')+lesson+links+itemLink('/radio.php','Радио',path==='/radio.php')+'<div class="sidebar-bottom"><span class="live-dot"></span> СИСТЕМА В СЕТИ</div>';
}
header.innerHTML='<a class="brand" href="/" aria-label="TEYRIX — главная"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><button class="mobile-menu" type="button" aria-label="Открыть меню" aria-expanded="false">☰</button><nav class="page-nav" aria-label="Основная навигация">'+base.filter(function(x){return x[0]!=='/';}).map(function(x){return '<a href="'+x[0]+'">'+x[1].toUpperCase()+'</a>';}).join('')+'</nav>'+'<a class="site-auth-action" id="site-auth-action" href="/profile.php">ВОЙТИ</a>';
var authAction=document.getElementById('site-auth-action');if(authAction){fetch('/api/v1/auth.php',{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json();}).then(function(d){if(d.authenticated&&d.user){authAction.textContent='ВЫХОД';authAction.href='#logout';authAction.setAttribute('aria-label','Выйти из аккаунта');authAction.addEventListener('click',function(e){e.preventDefault();fetch('/api/v1/auth.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'logout'})}).then(function(r){if(!r.ok)throw new Error('Не удалось выйти');location.reload();}).catch(function(){alert('Не удалось завершить сеанс. Попробуйте ещё раз.');});});}}).catch(function(){});}
var main=document.querySelector('main'),side=document.querySelector('.sidebar');
if(!side&&main){var layout=document.createElement('div');layout.className='layout internal-layout';side=document.createElement('aside');side.className='sidebar';side.id='sidebar';main.parentNode.insertBefore(layout,main);layout.appendChild(side);layout.appendChild(main);}
function install(programs,custom){if(side)side.innerHTML=build(programs,custom);var btn=header.querySelector('.mobile-menu');if(btn&&side){btn.addEventListener('click',function(){var open=side.classList.toggle('open');btn.setAttribute('aria-expanded',String(open));});side.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){side.classList.remove('open');btn.setAttribute('aria-expanded','false');});});}
}
fetch('/api/v1/content.php?type=navigation').then(function(r){return r.json();}).then(function(d){install(d.programs||[],d.items||[]);}).catch(function(){install([],[]);});
if(!document.querySelector('.site-explore')){var footer=document.querySelector('.footer,.page-footer');if(footer){var explore=document.createElement('section');explore.className='site-explore';explore.innerHTML='<div class="page-kicker">TEYRIX / EXPLORE</div><h2>Продолжить изучение платформы</h2><div class="site-explore-grid">'+[['/lessons.php','Уроки','Практические инструкции и обучение.'],['/tools.php','Инструменты','Полезные инструменты для работы с файлами.'],['/programs.php','Программы','Каталог программ и загрузок.'],['/community.php','Сообщество','Работы, идеи и обсуждения участников.']].map(function(x){return '<a class="site-explore-card" href="'+x[0]+'"><b>'+x[1]+'</b><span>'+x[2]+'</span><i>ОТКРЫТЬ →</i></a>';}).join('')+'</div>';footer.parentNode.insertBefore(explore,footer);}}

/* Favorites: one-click save for content cards and detail pages. */
window.TEYRIXFavoriteMap=window.TEYRIXFavoriteMap||{};
function favoriteButton(host,url,title,image){
 if(!host||host.querySelector('.teyrix-favorite'))return;
 var b=document.createElement('button');b.type='button';b.className='teyrix-favorite action-button secondary';
 b.textContent=window.TEYRIXFavoriteMap[url]?'★ В избранном':'☆ В избранное';
 if(window.TEYRIXFavoriteMap[url])b.classList.add('is-saved');
 b.setAttribute('aria-label','Добавить в избранное');
 b.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();b.disabled=true;
 fetch('/api/v1/platform.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'toggle_favorite',url:url,title:title,image:image||''})})
 .then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Войдите в аккаунт');return d;});})
 .then(function(d){b.textContent=d.saved?'★ В избранном':'☆ В избранное';window.TEYRIXFavoriteMap[url]=!!d.saved;b.classList.toggle('is-saved',!!d.saved);})
 .catch(function(err){alert(err.message);}).finally(function(){b.disabled=false;});});host.appendChild(b);
}
function scanFavorites(){document.querySelectorAll('.content-preview,.content-full,.course-card,.search-result,.program-row,.program-detail-main,.lesson-card,.news-card,.game-card,.article-card,.forum-topic').forEach(function(card){
 var a=card.matches('a[href]')?card:card.querySelector('a[href]'),href=card.getAttribute('data-favorite-url')||(a?a.getAttribute('href'):location.pathname+location.search);
 if(!href||href.indexOf('/api/')===0||href==='#')return;var title=(card.querySelector('h1,h2,h3')||{}).textContent||document.title,im=card.querySelector('img');favoriteButton(card,href,title,im?im.src:'');
});}
scanFavorites();fetch('/api/v1/platform.php?action=favorites',{credentials:'same-origin'}).then(function(r){if(!r.ok)return null;return r.json();}).then(function(d){if(!d||!d.items)return;var saved={};d.items.forEach(function(x){saved[x.url]=true;});window.TEYRIXFavoriteMap=saved;scanFavorites();document.querySelectorAll('.teyrix-favorite').forEach(function(b){var host=b.parentNode,a=host.matches&&host.matches('a[href]')?host:host.querySelector('a[href]'),url=host.getAttribute('data-favorite-url')||(a?a.getAttribute('href'):location.pathname+location.search);if(saved[url]){b.textContent='★ В избранном';b.classList.add('is-saved');}});}).catch(function(){});
new MutationObserver(scanFavorites).observe(document.body,{childList:true,subtree:true});
/* Persistent radio navigation: load internal pages without destroying the audio context. */
function runPageScripts(doc,baseUrl){
 var scripts=Array.prototype.slice.call(doc.body.querySelectorAll('script'));
 return scripts.reduce(function(chain,old){return chain.then(function(){
  var src=old.getAttribute('src')||'';
  if(src.indexOf('/assets/site-shell.js')!==-1||src.indexOf('/assets/radio.js')!==-1||old.type==='application/ld+json')return;
  return new Promise(function(resolve){var s=document.createElement('script');Array.prototype.slice.call(old.attributes).forEach(function(a){s.setAttribute(a.name,a.value);});if(src){s.async=false;s.onload=resolve;s.onerror=resolve;s.src=new URL(src,baseUrl).href;document.body.appendChild(s);}else{s.text=old.textContent;document.body.appendChild(s);resolve();}});
 });},Promise.resolve());
}
function navigatePage(url,addHistory){
 var target=new URL(url,location.href);if(target.origin!==location.origin)return Promise.resolve(false);
 return fetch(target.href,{credentials:'same-origin',cache:'no-store',headers:{'X-TEYRIX-NAV':'1'}}).then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.text();}).then(function(html){
  var doc=new DOMParser().parseFromString(html,'text/html'),nextMain=doc.querySelector('main'),oldMain=document.querySelector('.internal-layout > main')||document.querySelector('main');
  if(!nextMain||!oldMain){location.href=target.href;return false;}
  oldMain.replaceWith(nextMain);
  var oldFooter=document.querySelector('.footer,.page-footer'),newFooter=doc.querySelector('.footer,.page-footer');
  if(oldFooter&&newFooter)oldFooter.replaceWith(newFooter);else if(oldFooter&&!newFooter)oldFooter.remove();else if(!oldFooter&&newFooter)document.body.appendChild(newFooter);
  document.title=doc.title||document.title;
  document.querySelectorAll('[data-teyrix-page-style]').forEach(function(n){n.remove();});
  Array.prototype.slice.call(doc.head.querySelectorAll('style,link[rel="stylesheet"]')).forEach(function(n){var href=n.getAttribute('href')||'';if(href.indexOf('/assets/site.css')!==-1)return;var c=n.cloneNode(true);c.setAttribute('data-teyrix-page-style','1');document.head.appendChild(c);});
  path=target.pathname;
  if(addHistory)history.pushState({teyrix:true},'',target.pathname+target.search+target.hash);
  fetch('/api/v1/content.php?type=navigation',{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json();}).then(function(d){install(d.programs||[],d.items||[]);}).catch(function(){install([],[]);});
  return runPageScripts(doc,target.href).then(function(){if(window.TEYRIXRadio)window.TEYRIXRadio.render();window.scrollTo(0,0);return true;});
 }).catch(function(){location.href=target.href;return false;});
}
document.addEventListener('click',function(e){
 var a=e.target.closest&&e.target.closest('a[href]');if(!a||e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target||a.hasAttribute('download'))return;
 var u;try{u=new URL(a.href,location.href);}catch(_){return;}
 if(u.origin!==location.origin||u.pathname.indexOf('/api/')===0||u.hash&&u.pathname===location.pathname)return;
 if(a.classList.contains('brand')||a.closest('.brand')){e.preventDefault();location.assign('/');return;}
 if(a.getAttribute('href')==='#logout')return;
 e.preventDefault();navigatePage(u.href,true);
});
window.addEventListener('popstate',function(){navigatePage(location.href,false);});

var radioScript=document.createElement('script');radioScript.src='/assets/radio.js?v=20270102-2';radioScript.defer=true;document.body.appendChild(radioScript);
})();