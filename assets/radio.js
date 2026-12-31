(function(){'use strict';
var stations=[
{name:'Record',genre:'Основной эфир',url:'https://radiorecord.hostingradio.ru/rr_main96.aacp'},
{name:'Russian Mix',genre:'Русские танцевальные хиты',url:'https://radiorecord.hostingradio.ru/rus96.aacp'},
{name:'Супердискотека 90-х',genre:'Хиты 90-х',url:'https://radiorecord.hostingradio.ru/sd9096.aacp'},
{name:'Russian Hits',genre:'Популярная музыка',url:'https://radiorecord.hostingradio.ru/russianhits64.aacp'},
{name:'Chill-Out',genre:'Спокойная музыка',url:'https://radiorecord.hostingradio.ru/chil96.aacp'},
{name:'Deep',genre:'Deep House',url:'https://radiorecord.hostingradio.ru/deep96.aacp'},
{name:'Pirate Station',genre:'Drum & Bass',url:'https://radiorecord.hostingradio.ru/ps96.aacp'},
{name:'Маятник Фуко',genre:'Электронная музыка',url:'https://radiorecord.hostingradio.ru/mf96.aacp'},
{name:'Рекорд 00-х',genre:'Танцевальные хиты 2000-х',url:'https://radiorecord.hostingradio.ru/200096.aacp'},
{name:'Megamix',genre:'Мэшапы и ремиксы',url:'https://radiorecord.hostingradio.ru/mix96.aacp'},
{name:'Trancemission',genre:'Trance',url:'https://radiorecord.hostingradio.ru/tm96.aacp'},
{name:'Chill House',genre:'Chill House',url:'https://radiorecord.hostingradio.ru/chillhouse96.aacp'},
{name:'Big Hits',genre:'Большие хиты',url:'https://radiorecord.hostingradio.ru/bighits96.aacp'},
{name:'Record Gold',genre:'Золотая коллекция',url:'https://radiorecord.hostingradio.ru/gold96.aacp'},
{name:'Rock',genre:'Рок-музыка',url:'https://radiorecord.hostingradio.ru/rock96.aacp'},
{name:'Phonk',genre:'Phonk',url:'https://radiorecord.hostingradio.ru/phonk96.aacp'}
];
var audio=new Audio(),current=-1,player=null;
function buildPlayer(){if(player)return;player=document.createElement('div');player.className='teyrix-radio-player';player.hidden=true;player.innerHTML='<div class="radio-now"><strong id="radio-current-title">Радио TEYRIX</strong><small id="radio-current-state">Эфир остановлен</small></div><button type="button" id="radio-prev" aria-label="Предыдущая станция">◀</button><button type="button" id="radio-toggle">Ⅱ</button><button type="button" id="radio-next" aria-label="Следующая станция">▶</button><label class="radio-volume" title="Громкость">♫ <input id="radio-volume" type="range" min="0" max="1" step=".05" value=".7"></label><button type="button" class="radio-stop" id="radio-stop">СТОП</button>';document.body.appendChild(player);
player.querySelector('#radio-prev').addEventListener('click',function(){play((current-1+stations.length)%stations.length);});
player.querySelector('#radio-next').addEventListener('click',function(){play((current+1)%stations.length);});
player.querySelector('#radio-toggle').addEventListener('click',function(){if(audio.paused){audio.play().then(state).catch(failed);}else{audio.pause();state();}});
player.querySelector('#radio-stop').addEventListener('click',stop);
player.querySelector('#radio-volume').addEventListener('input',function(e){audio.volume=Number(e.target.value);});
audio.volume=.7;audio.addEventListener('playing',state);audio.addEventListener('pause',state);audio.addEventListener('error',failed);
}
function state(){if(!player)return;player.hidden=false;player.querySelector('#radio-toggle').textContent=audio.paused?'▶':'Ⅱ';player.querySelector('#radio-current-state').textContent=audio.paused?'Пауза':'Сейчас в эфире';}
function failed(){if(player){player.hidden=false;player.querySelector('#radio-current-state').textContent='Поток недоступен. Попробуй другую станцию.';}}
function play(index){current=index;var s=stations[index];buildPlayer();player.hidden=false;player.querySelector('#radio-current-title').textContent=s.name;player.querySelector('#radio-current-state').textContent='Подключение к эфиру…';audio.pause();audio.src=s.url;audio.load();audio.play().then(state).catch(failed);document.querySelectorAll('[data-radio-index]').forEach(function(b){b.classList.toggle('is-playing',Number(b.dataset.radioIndex)===index);});}
function stop(){audio.pause();audio.removeAttribute('src');audio.load();if(player)player.hidden=true;document.querySelectorAll('[data-radio-index]').forEach(function(b){b.classList.remove('is-playing');});current=-1;}
window.TEYRIXRadio={play:play,stop:stop,stations:stations};
var root=document.getElementById('radio-stations');if(root){root.innerHTML='';stations.forEach(function(s,i){var card=document.createElement('article');card.className='radio-station';var info=document.createElement('div'),name=document.createElement('strong'),genre=document.createElement('small'),button=document.createElement('button');name.textContent=s.name;genre.textContent=s.genre;button.type='button';button.textContent='СЛУШАТЬ ▶';button.dataset.radioIndex=i;button.addEventListener('click',function(){play(i);});info.appendChild(name);info.appendChild(genre);card.appendChild(info);card.appendChild(button);root.appendChild(card);});}
})();