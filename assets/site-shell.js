(function(){
'use strict';
var header=document.querySelector('.topbar');if(!header)return;
var base=[['/','Главная'],['/academy.php','Академия'],['/community.php','Сообщество'],['/downloads.php','Downloads'],['/games.php','Игры'],['/tools.php','Инструменты'],['/programs.php','Наши программы'],['/news.php','Новости'],['/articles.php','Статьи'],['/profile.php','Профиль']];
var path=location.pathname;
function esc(s){return String(s||'').replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function itemLink(url,label,active){return '<a class="side-link'+(active?' active':'')+'" href="'+esc(url)+'"><b>›</b><span>'+esc(label)+'</span></a>';}
function build(programs,custom){
 var lesson='<details class="side-group"'+(path==='/lessons.php'?' open':'')+'><summary class="side-link"><b>▤</b><span>Уроки</span><i>⌄</i></summary><div class="side-submenu">'+itemLink('/lessons.php','Все направления',path==='/lessons.php'&&!location.search);
 (programs||[]).forEach(function(p){if(p.slug)lesson+=itemLink('/lessons.php?program='+encodeURIComponent(p.slug),p.title,path==='/lessons.php'&&new URLSearchParams(location.search).get('program')===p.slug);});
 lesson+='</div></details>';
 var links=base.map(function(x){return itemLink(x[0],x[1],x[0]==='/'?(path==='/'||path==='/index.html'):path===x[0]);}).join('');
 var groups={};(custom||[]).forEach(function(n){var k=n.parent||'';(groups[k]||(groups[k]=[])).push(n);});
 (custom||[]).filter(function(n){return !n.parent;}).forEach(function(n){var children=groups[n.label]||[];if(children.length){links+='<details class="side-group"><summary class="side-link"><b>＋</b><span>'+esc(n.label)+'</span><i>⌄</i></summary><div class="side-submenu">'+itemLink(n.url,'Открыть '+n.label,path===n.url)+children.map(function(ch){return itemLink(ch.url,ch.label,path===ch.url);}).join('')+'</div></details>';}else links+=itemLink(n.url,n.label,path===n.url);});
 return '<div class="side-label">НАВИГАЦИЯ / TEYRIX</div>'+itemLink('/','Главная',path==='/'||path==='/index.html')+lesson+links+'<div class="sidebar-bottom"><span class="live-dot"></span> СИСТЕМА В СЕТИ</div>';
}
header.innerHTML='<a class="brand" href="/" aria-label="TEYRIX — главная"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><button class="mobile-menu" type="button" aria-label="Открыть меню" aria-expanded="false">☰</button><nav class="page-nav" aria-label="Основная навигация">'+base.map(function(x){return '<a href="'+x[0]+'">'+x[1].toUpperCase()+'</a>';}).join('')+'</nav>';
var main=document.querySelector('main'),side=document.querySelector('.sidebar');
if(!side&&main){var layout=document.createElement('div');layout.className='layout internal-layout';side=document.createElement('aside');side.className='sidebar';side.id='sidebar';main.parentNode.insertBefore(layout,main);layout.appendChild(side);layout.appendChild(main);}
function install(programs,custom){if(side)side.innerHTML=build(programs,custom);var btn=header.querySelector('.mobile-menu');if(btn&&side){btn.addEventListener('click',function(){var open=side.classList.toggle('open');btn.setAttribute('aria-expanded',String(open));});side.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){side.classList.remove('open');btn.setAttribute('aria-expanded','false');});});}}
fetch('/api/v1/content.php?type=navigation').then(function(r){return r.json();}).then(function(d){install(d.programs||[],d.items||[]);}).catch(function(){install([],[]);});
if(!document.querySelector('.site-explore')){var footer=document.querySelector('.footer,.page-footer');if(footer){var explore=document.createElement('section');explore.className='site-explore';explore.innerHTML='<div class="page-kicker">TEYRIX / EXPLORE</div><h2>Продолжить изучение платформы</h2><div class="site-explore-grid">'+[['/lessons.php','Уроки','Практические инструкции и обучение.'],['/tools.php','Инструменты','Полезные инструменты для работы с файлами.'],['/programs.php','Программы','Каталог программ и загрузок.'],['/community.php','Сообщество','Работы, идеи и обсуждения участников.']].map(function(x){return '<a class="site-explore-card" href="'+x[0]+'"><b>'+x[1]+'</b><span>'+x[2]+'</span><i>ОТКРЫТЬ →</i></a>';}).join('')+'</div>';footer.parentNode.insertBefore(explore,footer);}}
})();