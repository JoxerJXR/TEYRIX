(function(){
var root=document.getElementById('lesson-list'),slug=window.TEYRIX_PROGRAM_SLUG||'',completed={},logged=false,ratingsStarted=false;if(root&&!slug)root.hidden=true;
function el(tag,cls,text){var n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;}
function link(url,label,cls){var a=el('a',cls,label);a.href=url;return a;}
function startRatings(){if(ratingsStarted)return;ratingsStarted=true;var s=document.createElement('script');s.src='/assets/ratings.js';document.body.appendChild(s);}
function loadProgress(){return fetch('/api/v1/learning.php?type=progress',{credentials:'same-origin'}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'');return d;});}).then(function(d){logged=true;completed=d.completed||{};}).catch(function(){logged=false;completed={};});}
function practiceBlock(item,card){
 if(card.querySelector('.practice-submit'))return;
 var wrap=el('section','practice-submit panel');wrap.appendChild(el('h3','','Практическое задание'));
 var status=el('p','tool-status','Прикрепи результат своей работы. Сертификат будет выдан только после проверки администрацией.');wrap.appendChild(status);
 var history=el('div','practice-history');wrap.appendChild(history);
 var form=el('form','admin-form'),label=el('label','tool-label','Файлы работы (до 25 МБ каждый)');var files=el('input');files.type='file';files.multiple=true;files.accept='.jpg,.jpeg,.png,.webp,.gif,.pdf,.zip,.7z,.rar,.txt,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.mp4,.webm';label.appendChild(files);form.appendChild(label);
 var note=el('textarea');note.name='work_text';note.placeholder='Кратко опиши выполненное задание…';form.appendChild(note);
 var send=el('button','action-button','СДАТЬ ПРАКТИЧЕСКОЕ ЗАДАНИЕ');send.type='submit';form.appendChild(send);form.appendChild(status);wrap.appendChild(form);card.appendChild(wrap);
 function loadHistory(){fetch('/api/v1/practice.php',{credentials:'same-origin'}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка');return d;});}).then(function(d){history.innerHTML='';(d.items||[]).filter(function(s){return s.lesson_id===item.id;}).reverse().forEach(function(s){var row=el('div','practice-attempt');row.appendChild(el('b','', 'Попытка №'+s.version_no+' · '+(s.status==='pending'?'На проверке':s.status==='revision_requested'?'Нужна доработка':'Принято')));if(s.admin_comment)row.appendChild(el('p','', 'Комментарий администрации: '+s.admin_comment));var fs=[];try{fs=JSON.parse(s.files_json||'[]');}catch(e){}fs.forEach(function(x){row.appendChild(link(x.url,x.name||'Открыть файл','practice-file'));});history.appendChild(row);if(s.status==='pending'){send.disabled=true;send.textContent='РАБОТА ОТПРАВЛЕНА НА ПРОВЕРКУ';}else if(s.status==='approved'){send.disabled=true;send.textContent='СЕРТИФИКАТ ВЫДАН';}else{send.disabled=false;send.textContent='ОТПРАВИТЬ ДОРАБОТАННУЮ РАБОТУ';}});}).catch(function(e){status.textContent=e.message;});}
 form.addEventListener('submit',function(e){e.preventDefault();if(!logged){location.href='/profile.php';return;}send.disabled=true;status.textContent='Загружаем файлы…';var list=Array.prototype.slice.call(files.files);var chain=Promise.resolve([]);list.forEach(function(file){chain=chain.then(function(acc){var fd=new FormData();fd.append('file',file);return fetch('/api/v1/upload-practice.php',{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка загрузки');acc.push({url:d.url,name:d.name});return acc;});});});});chain.then(function(uploaded){status.textContent='Отправляем на проверку…';return fetch('/api/v1/practice.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({lesson_id:item.id,files:uploaded,work_text:note.value})});}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Не удалось отправить работу');return d;});}).then(function(){form.reset();status.textContent='Работа отправлена администрации TEYRIX.';loadHistory();}).catch(function(e){status.textContent=e.message;send.disabled=false;});});
 loadHistory();
}
function quizBlock(item,card){var quiz=item.quiz;if(typeof quiz==='string'){try{quiz=JSON.parse(quiz);}catch(e){quiz=[];}}if(!Array.isArray(quiz)||!quiz.length)return;
var wrap=el('section','lesson-quiz panel');wrap.appendChild(el('h3','','Проверка знаний'));var form=el('form','quiz-form');
quiz.forEach(function(q,i){var group=el('fieldset','quiz-question');group.appendChild(el('legend','',q.question||('Вопрос '+(i+1))));(q.options||[]).forEach(function(opt,j){var label=el('label','quiz-option');var radio=document.createElement('input');radio.type='radio';radio.name='q'+i;radio.value=String(j);radio.required=true;label.appendChild(radio);label.appendChild(document.createTextNode(' '+opt));group.appendChild(label);});form.appendChild(group);});
var submit=el('button','action-button','ПРОВЕРИТЬ ОТВЕТЫ');submit.type='submit';form.appendChild(submit);var result=el('p','tool-status');form.appendChild(result);
form.addEventListener('submit',function(e){e.preventDefault();if(!logged){result.textContent='Для прохождения теста войди в аккаунт. ';result.appendChild(link('/profile.php','Войти / зарегистрироваться'));return;}var answers=[];quiz.forEach(function(q,i){var checked=form.querySelector('input[name="q'+i+'"]:checked');answers[i]=checked?Number(checked.value):-1;});submit.disabled=true;result.textContent='Проверяем…';fetch('/api/v1/learning.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'test',lesson_id:item.id,answers:answers})}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка теста');return d;});}).then(function(d){result.textContent='Результат: '+d.result.correct+' из '+d.result.total+' ('+d.result.score+'%). '+(d.result.passed?'Тест пройден!':'Нужно набрать не менее 70%.');if(d.result.passed){completed[item.id]=true;result.appendChild(document.createTextNode(' Практическое задание теперь доступно ниже.'));var btn=card.querySelector('.complete-lesson');if(btn)btn.textContent='УРОК ПРОЙДЕН ✓';practiceBlock(item,card);}submit.disabled=false;}).catch(function(err){result.textContent=err.message;submit.disabled=false;});});
wrap.appendChild(form);card.appendChild(wrap);
}
function render(items){
 root.innerHTML='';
 if(!items.length){root.innerHTML='<article class="panel demo-placeholder"><img class="demo-image" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/logo_teyrix.png" alt="Пример урока"><h2>Пример урока</h2><p>Здесь будет краткое описание урока. Нажми на карточку, чтобы открыть полный материал.</p></article>';return;}
 items.forEach(function(x){
  var card=el('article','lesson-card panel lesson-preview');
  var im=el('img','lesson-cover');im.src=x.image||'https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/logo_teyrix.png';im.alt=x.title;card.appendChild(im);
  card.appendChild(el('h2','',x.title));
  var plain=document.createElement('div');plain.innerHTML=x.excerpt||x.body||'';var summary=(plain.textContent||plain.innerText||'').replace(/\\s+/g,' ').trim();
  card.appendChild(el('p','lesson-excerpt',summary.slice(0,240)+(summary.length>240?'…':'')));
  var open=el('button','action-button lesson-open','ОТКРЫТЬ ПОЛНЫЙ УРОК');open.type='button';card.appendChild(open);
  var expanded=false;
  function openLesson(){
   if(expanded){return;}expanded=true;card.classList.remove('lesson-preview');card.classList.add('lesson-expanded');open.remove();
   var body=el('div','rich-content');body.innerHTML=x.body||'';card.appendChild(body);
   if(x.youtube)card.appendChild(link(x.youtube,'Открыть видео на YouTube ↗','lesson-video'));
   var rating=el('div','content-rating');rating.setAttribute('data-rating-kind','lesson');rating.setAttribute('data-rating-id',x.id);card.appendChild(rating);
   var complete=el('button','action-button complete-lesson',completed[x.id]?'УРОК ПРОЙДЕН ✓':'ОТМЕТИТЬ КАК ПРОЙДЕННЫЙ');complete.type='button';complete.addEventListener('click',function(){if(!logged){alert('Войди или зарегистрируйся, чтобы сохранять прогресс.');location.href='/profile.php';return;}complete.disabled=true;fetch('/api/v1/learning.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'complete',lesson_id:x.id})}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка');return d;});}).then(function(){completed[x.id]=true;complete.textContent='УРОК ПРОЙДЕН ✓';complete.disabled=false;practiceBlock(x,card);}).catch(function(e){alert(e.message);complete.disabled=false;});});card.appendChild(complete);
   if(completed[x.id])practiceBlock(x,card);
   card.appendChild(link('/showcase.php?lesson='+encodeURIComponent(x.id),'РАБОТЫ УЧЕНИКОВ / SHOWCASE ↗','action-button'));
   var leaders=el('div','lesson-leaders','Загружаем рейтинг работ…');card.appendChild(leaders);
   fetch('/api/v1/showcase.php?lesson='+encodeURIComponent(x.id)).then(function(r){return r.json();}).then(function(v){if(v.frozen){leaders.classList.add('frozen-leaders');leaders.innerHTML='<b>ПОСТОЯННЫЕ ЛИДЕРЫ SHOWCASE</b><div>♥ '+(v.frozen.likes?String(v.frozen.likes.title)+' — '+String(v.frozen.likes.author):'Пока нет победителя')+'</div><div>✎ '+(v.frozen.comments?String(v.frozen.comments.title)+' — '+String(v.frozen.comments.author):'Пока нет победителя')+'</div>';}else if(v.weekly_leaders){leaders.textContent='Лидеры прошлой недели: '+((v.weekly_leaders.likes&&v.weekly_leaders.likes.title)||'—')+' / '+((v.weekly_leaders.comments&&v.weekly_leaders.comments.title)||'—');}else leaders.textContent='Стань первым лидером TEYRIX SHOWCASE!';}).catch(function(){leaders.textContent='';});
   quizBlock(x,card);startRatings();
  }
  open.addEventListener('click',openLesson);
  card.addEventListener('click',function(e){if(e.target===card||e.target===im||e.target.tagName==='H2'||e.target.classList.contains('lesson-excerpt'))openLesson();});
  root.appendChild(card);
 });
}
Promise.all([loadProgress(),fetch('/api/v1/content.php?type=lessons'+(slug?'&program='+encodeURIComponent(slug):'')).then(function(r){return r.json();})]).then(function(v){render(v[1].items||[]);if(!logged){var note=el('p','admin-note','Войди в аккаунт, чтобы сохранять прогресс, проходить тесты и получать сертификаты. ');note.appendChild(link('/profile.php','Войти / зарегистрироваться ↗'));root.before(note);}}).catch(function(){root.textContent='Не удалось загрузить уроки.';});
})();