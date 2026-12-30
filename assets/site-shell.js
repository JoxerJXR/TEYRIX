(function(){
'use strict';
var header=document.querySelector('.topbar');
if(!header)return;
var links=[['/','ГЛАВНАЯ'],['/lessons.php','УРОКИ'],['/academy.php','АКАДЕМИЯ'],['/programs.php','ПРОГРАММЫ'],['/tools.php','ИНСТРУМЕНТЫ'],['/news.php','НОВОСТИ'],['/articles.php','СТАТЬИ'],['/community.php','СООБЩЕСТВО'],['/downloads.php','DOWNLOADS'],['/games.php','ИГРЫ'],['/profile.php','ПРОФИЛЬ']];
var path=location.pathname;
header.innerHTML='<a class="brand" href="/" aria-label="TEYRIX — главная"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><button class="mobile-menu" type="button" aria-label="Открыть меню" aria-expanded="false">☰</button><nav class="page-nav" aria-label="Основная навигация">'+links.map(function(x){var active=(x[0]==='/'?path==='/':path===x[0]);return '<a href="'+x[0]+'"'+(active?' class="active" aria-current="page"':'')+'>'+x[1]+'</a>';}).join('')+'</nav>';
var btn=header.querySelector('.mobile-menu'),nav=header.querySelector('.page-nav'),side=document.querySelector('.sidebar');
btn.addEventListener('click',function(){var open=header.classList.toggle('nav-open');btn.setAttribute('aria-expanded',String(open));if(side)side.classList.toggle('open',open);});
nav.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){header.classList.remove('nav-open');btn.setAttribute('aria-expanded','false');if(side)side.classList.remove('open');});});
if(!document.querySelector('.site-explore')){
 var footer=document.querySelector('.footer,.page-footer');
 if(footer){var explore=document.createElement('section');explore.className='site-explore';explore.innerHTML='<div class="page-kicker">TEYRIX / EXPLORE</div><h2>Продолжить изучение платформы</h2><div class="site-explore-grid">'+[['/lessons.php','Уроки','Практические инструкции и обучение.'],['/tools.php','Инструменты','Полезные инструменты для работы с файлами.'],['/programs.php','Программы','Каталог программ и загрузок.'],['/community.php','Сообщество','Работы, идеи и обсуждения участников.']].map(function(x){return '<a class="site-explore-card" href="'+x[0]+'"><b>'+x[1]+'</b><span>'+x[2]+'</span><i>ОТКРЫТЬ →</i></a>';}).join('')+'</div>';footer.parentNode.insertBefore(explore,footer);}
}
})();