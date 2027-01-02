<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090a0d">
<title>Написать нам — TEYRIX.RU</title><link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<header class="topbar"></header>
<main class="subpage" style="max-width:760px;margin:40px auto;padding:24px">
<a class="page-back" href="/">← НА ГЛАВНУЮ</a>
<div class="page-kicker">TEYRIX / CONTACT</div>
<h1>Написать нам</h1>
<p class="subpage-intro">Есть вопрос, предложение или нужна помощь? Отправь сообщение команде TEYRIX.</p>
<section class="panel" style="padding:28px">
<form id="contact-form" class="admin-form">
<label class="tool-label">Имя<input name="name" required minlength="2" maxlength="80" autocomplete="name" placeholder="Как к тебе обращаться"></label>
<label class="tool-label">Электронная почта<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="name@example.com"></label>
<label class="tool-label">Тема<input name="subject" required minlength="3" maxlength="120" placeholder="Тема сообщения"></label>
<label class="tool-label">Сообщение<textarea name="message" required minlength="10" maxlength="5000" rows="7" placeholder="Напиши свой вопрос или предложение…"></textarea></label>
<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true"><label>Не заполняй это поле<input name="website" tabindex="-1" autocomplete="off"></label></div>
<button type="submit">ОТПРАВИТЬ СООБЩЕНИЕ</button>
<p id="contact-status" class="admin-status" aria-live="polite"></p>
</form>
<p class="admin-note">Или напиши напрямую: <a href="mailto:teyrix@teyrix.ru">teyrix@teyrix.ru</a></p>
</section>
</main>
<footer class="page-footer">© TEYRIX.RU · <a href="mailto:teyrix@teyrix.ru">TEYRIX@TEYRIX.RU</a></footer>
<script>
(function(){
var form=document.getElementById('contact-form'),status=document.getElementById('contact-status'),button=form.querySelector('button[type="submit"]');
form.addEventListener('submit',function(e){
 e.preventDefault();var fd=new FormData(form),data={};fd.forEach(function(v,k){data[k]=v;});
 button.disabled=true;status.textContent='Отправляем сообщение…';
 fetch('/api/v1/contact.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)})
 .then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Не удалось отправить сообщение.');return d;});})
 .then(function(d){status.textContent=d.message||'Сообщение отправлено.';form.reset();})
 .catch(function(err){status.textContent=err.message;})
 .then(function(){button.disabled=false;});
});
})();
</script>
<script src="/assets/site-shell.js"></script>
</body></html>
