(function(){
'use strict';
var file=document.getElementById('compress-file');
var quality=document.getElementById('compress-quality');
var qv=document.getElementById('quality-value');
var compress=document.getElementById('compress-button');
var status=document.getElementById('compress-status');
var download=document.getElementById('compressed-download');
if(quality){quality.addEventListener('input',function(){qv.textContent=quality.value+'%';download.hidden=true;});}
if(file){file.addEventListener('change',function(){download.hidden=true;status.textContent=file.files&&file.files[0]?'Выбран файл: '+file.files[0].name:'';});}
if(compress)compress.addEventListener('click',function(){
 var f=file.files&&file.files[0];if(!f){status.textContent='Сначала выберите изображение.';return;}
 if(!/^image\/(jpeg|png|webp)$/.test(f.type)){status.textContent='Поддерживаются JPG, PNG и WebP.';return;}
 if(!window.createImageBitmap){status.textContent='Браузер не поддерживает обработку изображений.';return;}
 status.textContent='Обрабатываем изображение…';compress.disabled=true;download.hidden=true;
 createImageBitmap(f).then(function(img){
  var canvas=document.createElement('canvas');canvas.width=img.width;canvas.height=img.height;
  var ctx=canvas.getContext('2d');ctx.drawImage(img,0,0);img.close&&img.close();
  canvas.toBlob(function(blob){
   compress.disabled=false;
   if(!blob){status.textContent='Не удалось сжать файл.';return;}
   if(download.dataset.url)URL.revokeObjectURL(download.dataset.url);
   var out=URL.createObjectURL(blob);download.href=out;download.dataset.url=out;
   download.download=(f.name.replace(/\.[^.]+$/,'')||'image')+'-teyrix.webp';
   download.hidden=false;
   var saved=f.size?Math.round((1-blob.size/f.size)*100):0;
   status.textContent='Готово: '+(f.size/1024).toFixed(1)+' КБ → '+(blob.size/1024).toFixed(1)+' КБ ('+(saved>=0?'уменьшение на '+saved+'%':'увеличение размера')+'). Качество: '+quality.value+'%.';
  },'image/webp',Number(quality.value)/100);
 }).catch(function(){compress.disabled=false;status.textContent='Не удалось прочитать изображение.';});
});
function clean(s){return String(s||'').normalize('NFKD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-zA-Zа-яА-ЯёЁ0-9]/g,'').toLowerCase();}
var nickButton=document.getElementById('nick-button');
if(nickButton)nickButton.addEventListener('click',function(){
 var name=clean(document.getElementById('nick-name').value),surname=clean(document.getElementById('nick-surname').value);
 var birth=document.getElementById('nick-birth').value,stamp=birth?birth.replace(/-/g,'').slice(2):'';
 var out=document.getElementById('nick-results'),msg=document.getElementById('nick-status');out.innerHTML='';
 if(!name&&!surname&&!stamp){msg.textContent='Заполни хотя бы одно поле.';return;}
 var base=name||surname,parts=[];
 if(name&&surname)parts=[name+surname,name+'.'+surname,name+'_'+surname,name.slice(0,3)+surname,surname+name];
 if(name)parts=parts.concat([name,name+'_'+(stamp||'dev'),name+stamp,name.slice(0,3)+'_'+(stamp||'x')]);
 if(surname)parts=parts.concat([surname,surname+'_'+(stamp||'dev'),surname+stamp,surname.slice(0,3)+'_'+(stamp||'x')]);
 if(stamp)parts=parts.concat([base+stamp,'dev'+stamp,'x'+stamp]);
 var seen={};parts.forEach(function(v){v=v.replace(/^_+|_+$/g,'').replace(/_+/g,'_');if(!v||seen[v])return;seen[v]=true;
  var b=document.createElement('button');b.type='button';b.className='nick-option';b.textContent=v;b.title='Нажми, чтобы скопировать';
  b.addEventListener('click',function(){function done(){b.textContent='Скопировано: '+v;}if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(v).then(done).catch(function(){msg.textContent='Не удалось скопировать автоматически: '+v;});}else{msg.textContent='Скопируй никнейм вручную: '+v;}});out.appendChild(b);
 });
 msg.textContent=out.children.length?'Готово! Нажми на понравившийся вариант, чтобы скопировать.':'Не удалось сформировать варианты. Проверь введённые данные.';
});
})();