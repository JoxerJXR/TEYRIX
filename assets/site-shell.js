(function(){
'use strict';
var header=document.querySelector('.topbar');
if(!header)return;
var links=[['/','Главная'],['/lessons.php','Уроки'],['/academy.php','Академия'],['/community.php','Сообщество'],['/downloads.php','Downloads'],['/games.php','Игры'],['/tools.php','Инструменты'],['/programs.php','Наши программы'],['/news.php','Новости'],['/articles.php','Статьи'],['/profile.php','Профиль']];
var path=location.pathname;
function linkMarkup(x){var active=(x[0]==='/'?path==='/'||path==='/index.html':path===x[0]);return '<a class="side-link'+(active?' active':'')+'" href="'+x[0]+'"'+(active?' aria-current="page"':'')+'><b>›</b> '+x[1]+'</a>';}
header.innerHTML='<a class="brand" href="/" aria-label="TEYRIX — главная"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><button class="mobile-menu" type="button" aria-label="Открыть меню" aria-expanded="false">☰</button><nav class="page-nav" aria-label="Основная навигация">'+links.map(function(x){return '<a href="'+x[0]+'"'+((x[0]==='/'?path==='/'||path==='/index.html':path===x[0])?' class="active" aria-current="page"':'')+'>'+x[1].toUpperCase()+'</a>';}).join('')+'</nav>';
var main=document.querySelector('main'),side=document.querySelector('.sidebar');
if(!side&&main){var layout=document.createElement('div');layout.className='layout internal-layout';side=document.createElement('aside');side.className='sidebar';side.id='sidebar';side.innerHTML='<div class="side-label">НАВИГАЦИЯ / TEYRIX</div>'+links.map(linkMarkup).join('')+'<div class="sidebar-bottom"><span class="live-dot"></span> СИСТЕМА В СЕТИ</div>';main.parentNode.insertBefore(layout,main);layout.appendChild(side);layout.appendChild(main);}
var btn=header.querySelector('.mobile-menu');
if(btn&&side){btn.addEventListener('click',function(){var open=side.classList.toggle('open');btn.setAttribute('aria-expanded',String(open));});side.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){side.classList.remove('open');btn.setAttribute('aria-expanded','false');});});}
if(!document.querySelector('.site-explore')){
 var footer=document.querySelector('.footer,.page-footer');
 if(footer){var explore=document.createElement('section');explore.className='site-explore';explore.innerHTML='<div class="page-kicker">TEYRIX / EXPLORE</div><h2>Продолжить изучение платформы</h2><div class="site-explore-grid">'+[['/lessons.php','Уроки','Практические инструкции и обучение.'],['/tools.php','Инструменты','Полезные инструменты для работы с файлами.'],['/programs.php','Программы','Каталог программ и загрузок.'],['/community.php','Сообщество','Работы, идеи и обсуждения участников.']].map(function(x){return '<a class="site-explore-card" href="'+x[0]+'"><b>'+x[1]+'</b><span>'+x[2]+'</span><i>ОТКРЫТЬ →</i></a>';}).join('')+'</div>';footer.parentNode.insertBefore(explore,footer);}
}
})();