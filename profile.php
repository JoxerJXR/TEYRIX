<?php
session_start();
$isAdmin=!empty($_SESSION['teyrix_admin']);
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090a0d"><title>Профиль — TEYRIX.RU</title><link rel="stylesheet" href="/assets/site.css"></head><body>
<header class="topbar"><a class="brand" href="/"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a><nav class="page-nav"><a href="/lessons.php">УРОКИ</a><a href="/tools.php">ИНСТРУМЕНТЫ</a><a href="/programs.php">ПРОГРАММЫ</a></nav></header>
<main class="subpage"><div class="page-kicker">TEYRIX / USER ACCOUNT</div><h1>Личный кабинет</h1><p class="subpage-intro">Создай бесплатный аккаунт TEYRIX, чтобы оценивать материалы и участвовать в сообществе.</p>
<section class="panel account-panel" id="account-panel">
<div id="account-auth"><div class="admin-toolbar"><button type="button" class="action-button" id="show-login">ВОЙТИ</button><button type="button" class="action-button secondary" id="show-register">РЕГИСТРАЦИЯ</button></div>
<form id="login-form" class="admin-form"><h2>Вход в аккаунт</h2><input name="login" placeholder="Логин или электронная почта" required autocomplete="username"><input name="password" type="password" placeholder="Пароль" required autocomplete="current-password"><button type="submit">ВОЙТИ</button><p class="admin-status" id="login-status" aria-live="polite"></p></form>
<form id="register-form" class="admin-form admin-hidden"><h2>Создать аккаунт</h2><input name="username" placeholder="Логин (3–32 символа)" required minlength="3" maxlength="32" autocomplete="username"><input name="email" type="email" placeholder="Электронная почта" required autocomplete="email"><input name="password" type="password" placeholder="Пароль (не менее 8 символов)" required minlength="8" autocomplete="new-password"><button type="submit">ЗАРЕГИСТРИРОВАТЬСЯ</button><p class="admin-status" id="register-status" aria-live="polite"></p></form></div>
<div id="account-user" class="admin-hidden"><h2 id="welcome-user">Добро пожаловать!</h2><p id="user-meta" class="admin-note"></p><p>Теперь ты можешь оценивать уроки, программы и новости, а также участвовать в TEYRIX SHOWCASE.</p><button id="logout-user" class="action-button secondary" type="button">ВЫЙТИ</button></div>
</section>
<?php if($isAdmin): ?><p class="admin-note"><a href="/jxr/">Открыть панель администратора ↗</a></p><?php endif; ?>
</main><footer class="page-footer">© TEYRIX.RU</footer>
<script>
(function(){
var api='/api/v1/auth.php',auth=document.getElementById('account-auth'),userBox=document.getElementById('account-user'),loginForm=document.getElementById('login-form'),registerForm=document.getElementById('register-form');
function req(data){return fetch(api,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify(data)}).then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Ошибка сервера');return d;});});}
function showUser(u){auth.classList.add('admin-hidden');userBox.classList.remove('admin-hidden');document.getElementById('welcome-user').textContent='Добро пожаловать, '+u.username+'!';document.getElementById('user-meta').textContent='Аккаунт создан: '+new Date(u.created_at).toLocaleDateString('ru-RU')+' · '+u.email;}
document.getElementById('show-login').addEventListener('click',function(){loginForm.classList.remove('admin-hidden');registerForm.classList.add('admin-hidden');});
document.getElementById('show-register').addEventListener('click',function(){registerForm.classList.remove('admin-hidden');loginForm.classList.add('admin-hidden');});
loginForm.addEventListener('submit',function(e){e.preventDefault();var f=new FormData(loginForm);document.getElementById('login-status').textContent='Входим…';req({action:'login',login:f.get('login'),password:f.get('password')}).then(function(d){showUser(d.user);}).catch(function(e){document.getElementById('login-status').textContent=e.message;});});
registerForm.addEventListener('submit',function(e){e.preventDefault();var f=new FormData(registerForm);document.getElementById('register-status').textContent='Создаём аккаунт…';req({action:'register',username:f.get('username'),email:f.get('email'),password:f.get('password')}).then(function(d){showUser(d.user);}).catch(function(e){document.getElementById('register-status').textContent=e.message;});});
document.getElementById('logout-user').addEventListener('click',function(){req({action:'logout'}).then(function(){location.reload();}).catch(function(e){alert(e.message);});});
fetch(api,{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){if(d.authenticated&&d.user)showUser(d.user);}).catch(function(){});
})();
</script><script src="/assets/site-shell.js"></script></body></html>