<?php
$token=isset($_GET['token'])?strtolower(trim((string)$_GET['token'])):'';
$token=preg_match('/^[a-f0-9]{64}$/',$token)?$token:'';
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090a0d">
<title>Восстановление пароля — TEYRIX.RU</title><link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<header class="topbar"></header>
<main class="subpage" style="max-width:680px;margin:48px auto;padding:24px">
<div class="page-kicker">TEYRIX / ACCOUNT SECURITY</div>
<section class="panel" style="padding:28px">
<h1>Новый пароль</h1>
<p class="subpage-intro">Ссылка действует один час и может быть использована только один раз.</p>
<form id="reset-form" class="admin-form">
<input type="hidden" name="token" value="<?php echo htmlspecialchars($token,ENT_QUOTES,'UTF-8'); ?>">
<label class="tool-label">Новый пароль<input name="password" type="password" minlength="8" required autocomplete="new-password" placeholder="Не менее 8 символов"></label>
<label class="tool-label">Повторите пароль<input name="confirm" type="password" minlength="8" required autocomplete="new-password" placeholder="Повторите новый пароль"></label>
<button type="submit">СОХРАНИТЬ НОВЫЙ ПАРОЛЬ</button>
<p class="admin-status" id="reset-status" aria-live="polite"><?php echo $token===''?'Ссылка восстановления недействительна. Запросите новую на странице профиля.':''; ?></p>
<a class="action-button secondary" href="/profile.php">ВЕРНУТЬСЯ КО ВХОДУ</a>
</form>
</section>
</main>
<footer class="page-footer">© TEYRIX.RU</footer>
<script>
(function(){
var form=document.getElementById('reset-form'),status=document.getElementById('reset-status');
form.addEventListener('submit',function(e){
 e.preventDefault();var fd=new FormData(form),password=fd.get('password'),confirm=fd.get('confirm'),token=fd.get('token');
 if(!token){status.textContent='Ссылка восстановления недействительна. Запросите новую.';return;}
 if(password!==confirm){status.textContent='Пароли не совпадают.';return;}
 status.textContent='Сохраняем новый пароль…';
 fetch('/api/v1/auth.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'reset_password',token:token,password:password})})
 .then(function(r){return r.json().then(function(d){if(!r.ok)throw new Error(d.error||'Не удалось изменить пароль.');return d;});})
 .then(function(d){status.textContent=d.message||'Пароль изменён.';form.querySelector('button[type="submit"]').disabled=true;})
 .catch(function(err){status.textContent=err.message;});
});
})();
</script>
<script src="/assets/site-shell.js"></script>
</body></html>
