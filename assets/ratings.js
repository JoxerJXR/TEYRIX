(function(){
function mount(root){
 var kind=root.getAttribute('data-rating-kind'),id=root.getAttribute('data-rating-id');if(!kind||!id)return;
 var api='/api/v1/rating.php?kind='+encodeURIComponent(kind)+'&id='+encodeURIComponent(id);
 function draw(d){root.innerHTML='<span class="rating-caption">Оценка пользователей: <b>'+d.average+'/10</b> · '+d.count+'</span><div class="rating-icons" role="group" aria-label="Оцените от 1 до 10">'+Array.from({length:10},function(_,i){return '<button type="button" aria-label="Оценка '+(i+1)+' из 10" data-score="'+(i+1)+'" class="'+(i<Math.round(d.average)?'lit':'')+'">🧑‍💻</button>';}).join('')+'</div><small>'+(d.mine?'Ваша оценка: '+d.mine+'/10':'Нажмите на значок, чтобы оценить')+'</small>';
 root.querySelectorAll('button').forEach(function(b){b.addEventListener('click',function(){b.disabled=true;fetch(api,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({score:Number(b.dataset.score)})}).then(function(r){return r.json().then(function(v){if(!r.ok)throw new Error(v.error||'Ошибка оценки');return v;});}).then(draw).catch(function(e){root.querySelector('small').textContent=e.message+' ';var a=document.createElement('a');a.href='/profile.php';a.textContent='Войти / зарегистрироваться';root.querySelector('small').appendChild(a);b.disabled=false;});});});}
 fetch(api,{credentials:'same-origin'}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка');return d;});}).then(draw).catch(function(e){root.innerHTML='<span class="rating-caption">'+e.message+' <a href="/profile.php">Войти / зарегистрироваться ↗</a></span>';});
}
document.querySelectorAll('[data-rating-kind][data-rating-id]').forEach(mount);
})();