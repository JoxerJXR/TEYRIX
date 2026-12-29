<?php
session_start();
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090a0d"><title>Администрирование — TEYRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body>
<header class="topbar"><a class="brand" href="/"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><a href="/">НА ГЛАВНУЮ ↗</a></header>
<main class="admin-wrap"><div class="page-kicker">TEYRIX / CONTROL PANEL</div><h1>Панель администратора</h1>
<p class="admin-note">Первый запуск: создай отдельный пароль TEYRIX не короче 12 символов. Не используй пароль от SpaceWeb.</p>
<form id="auth-form" class="admin-form"><h2 id="auth-title">Проверка доступа</h2><input id="admin-password" type="password" minlength="12" autocomplete="current-password" placeholder="Пароль администратора" required><button id="auth-submit" type="submit">Войти / создать доступ</button><p id="auth-status" class="admin-status" aria-live="polite"></p></form>
<section id="workspace" class="admin-hidden">
<div class="panel"><h2>Добавить / обновить программу в каталоге</h2>
<form id="program-form" class="admin-form">
<input name="title" placeholder="Название программы (например, Photoshop)" required>
<input name="slug" placeholder="Код: photoshop (латиница, без пробелов)" required>
<input name="image" type="url" placeholder="Ссылка на картинку программы">
<textarea name="description" placeholder="Краткое описание для списка программ" required></textarea>
<textarea name="body" placeholder="Полное описание программы"></textarea>
<textarea name="screenshots" placeholder="Скриншоты: по одной прямой ссылке на строку"></textarea>
<input name="file_url" type="text" placeholder="Файл на TEYRIX (путь, например /downloads/setup.exe)">
<input name="external_url" type="url" placeholder="Ссылка на сторонний ресурс">
<button type="submit">Сохранить программу</button><p class="admin-status" aria-live="polite"></p>
</form></div>
<div class="panel"><h2>Добавить урок или новость</h2>
<form id="publish-form" class="admin-form">
<select name="kind"><option value="lesson">Урок</option><option value="news">Новость</option></select>
<select name="program"><option value="photoshop">Photoshop</option><option value="cinema4d">Cinema 4D</option><option value="aftereffects">After Effects</option><option value="premiere">Premiere Pro</option><option value="blender">Blender</option></select>
<input name="title" placeholder="Заголовок" required><textarea name="body" placeholder="Текст публикации" required></textarea>
<input name="image" type="url" placeholder="Ссылка на изображение"><input name="youtube" type="url" placeholder="Ссылка на YouTube">
<button type="submit">Опубликовать</button><p class="admin-status" aria-live="polite"></p>
</form></div><button id="logout" class="action-button" type="button">Выйти из панели</button>
</section></main>
<script>
(function(){
var api='/api/v1/content.php', form=document.getElementById('auth-form'), ws=document.getElementById('workspace'), status=document.getElementById('auth-status'), configured=false;
function post(data){return fetch(api,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify(data)}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка сервера');return d;});});}
fetch(api+'?type=auth',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){configured=!!d.configured;if(d.authenticated){form.classList.add('admin-hidden');ws.classList.remove('admin-hidden');}else{document.getElementById('auth-title').textContent=configured?'Вход администратора':'Первичная настройка доступа';document.getElementById('admin-password').setAttribute('autocomplete',configured?'current-password':'new-password');}}).catch(function(){status.textContent='Не удалось связаться с сервером. Проверь PHP и адрес API.';});
form.addEventListener('submit',function(e){e.preventDefault();status.textContent='Проверяем доступ…';var pass=document.getElementById('admin-password').value;post({action:configured?'login':'setup',password:pass}).then(function(){form.classList.add('admin-hidden');ws.classList.remove('admin-hidden');}).catch(function(err){status.textContent=err.message;});});
function bind(formId,kind){var f=document.getElementById(formId);f.addEventListener('submit',function(e){e.preventDefault();var data={};new FormData(f).forEach(function(v,k){data[k]=v;});data.action='create';data.kind=kind||data.kind;var out=f.querySelector('.admin-status');out.textContent='Сохраняем…';post(data).then(function(){out.textContent='Сохранено и опубликовано.';f.reset();}).catch(function(err){out.textContent=err.message;});});}
bind('program-form','program');bind('publish-form');
document.getElementById('logout').addEventListener('click',function(){post({action:'logout'}).then(function(){location.reload();}).catch(function(e){alert(e.message);});});
})();
</script></body></html>