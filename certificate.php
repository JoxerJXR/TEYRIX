<?php
require_once __DIR__.'/api/v1/security.php';
teyrix_security_bootstrap();
if(empty($_SESSION['teyrix_user']['id'])){header('Location: /profile.php');exit;}
$id=isset($_GET['id'])?preg_replace('/[^a-f0-9]/','',strtolower($_GET['id'])):'';
if(strlen($id)!==32){http_response_code(404);exit('Сертификат не найден.');}
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#101318">
<title>Сертификат TEYRIX</title>
<link rel="stylesheet" href="/assets/site.css?v=20270102-cert-simple">
<style>
:root{color-scheme:light}
.cert-page{max-width:1180px;margin:0 auto;padding:24px 16px 48px}
.cert-sheet{position:relative;box-sizing:border-box;width:100%;aspect-ratio:297/210;background:linear-gradient(145deg,#fff 0%,#f0f0ef 100%);color:#202126;border:10px solid #17181b;outline:3px solid #ed252d;outline-offset:-17px;padding:4.2% 5%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;overflow:hidden;font-family:Manrope,Arial,Helvetica,sans-serif;box-shadow:inset 0 0 0 1px #777}
.cert-sheet:before{content:"";position:absolute;inset:2.4%;border:1px solid #252629;pointer-events:none}
.cert-sheet:after{content:"";position:absolute;left:0;right:0;top:0;height:13%;background:linear-gradient(100deg,#111317,#292a2e 55%,#111317);border-bottom:4px solid #ed252d;z-index:0}
.cert-sheet>*{position:relative;z-index:1}
.cert-brand{font:700 clamp(14px,2.2vw,27px) Oswald,Manrope,sans-serif;letter-spacing:.2em;color:#f4f2ee;position:absolute;top:3.3%;left:0;right:0}
.cert-brand span{color:#ed252d}
.cert-rule{width:24%;height:4px;background:linear-gradient(90deg,#8b1118,#ed252d,#ff666b);margin:2.1% auto 2.2%;box-shadow:0 0 12px #ed252d45}
.cert-heading{font:700 clamp(25px,5vw,58px)/1.1 Oswald,Manrope,sans-serif;letter-spacing:.14em;margin:5.5% 0 1.5%;color:#17181b;text-transform:uppercase}
.cert-lead{font:600 clamp(10px,1.25vw,15px) Oswald,Manrope,sans-serif;letter-spacing:.16em;text-transform:uppercase;color:#68696d}
.cert-name{font:700 clamp(22px,3.8vw,46px) Manrope,Arial,sans-serif;color:#c51f2b;margin:1.8% 0 1.3%;max-width:90%;overflow-wrap:anywhere}
.cert-copy{font-size:clamp(10px,1.3vw,16px);color:#55585e;margin:.5% 0}
.cert-course{font:600 clamp(15px,2.1vw,25px) Oswald,Manrope,sans-serif;color:#202126;max-width:85%;margin:1% 0 2%;overflow-wrap:anywhere}
.cert-bottom{width:100%;display:grid;grid-template-columns:1fr auto 1fr;align-items:end;gap:3%;margin-top:auto}
.cert-sign{border-top:2px solid #ed252d;padding-top:7px;text-align:left;font:600 clamp(9px,1.05vw,13px) Oswald,Manrope,sans-serif;letter-spacing:.04em;color:#35373c}
.cert-sign:last-child{text-align:right}
.cert-seal{width:clamp(48px,8vw,88px);height:clamp(48px,8vw,88px);border:3px solid #ed252d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#b51f2d;font:700 clamp(8px,1vw,12px) Oswald,sans-serif;line-height:1.2;transform:rotate(-8deg);box-shadow:inset 0 0 0 3px #ed252d22}
.cert-qr{position:absolute;right:5.2%;top:15.5%;width:clamp(42px,7vw,76px);height:clamp(42px,7vw,76px);background:#fff;border:2px solid #ed252d;padding:3px;display:flex;align-items:center;justify-content:center}
.cert-qr img,.cert-qr canvas{width:100%!important;height:100%!important;object-fit:contain}
.cert-number{font:600 clamp(8px,1vw,12px) Oswald,Manrope,sans-serif;letter-spacing:.08em;color:#666970;margin-top:1%;}
.cert-actions{text-align:center;margin:22px auto 0}
.cert-actions .action-button{margin:4px}
#cert-status{min-height:20px}
@media(max-width:600px){.cert-page{padding:10px 4px 28px}.cert-sheet{border-width:6px;outline-offset:-11px;padding:5% 4%}.cert-qr{right:5%;top:5%}.cert-bottom{gap:2%}}
@page{size:A4 landscape;margin:0}
@media print{
 html,body{width:297mm!important;height:210mm!important;margin:0!important;padding:0!important;background:#fff!important;overflow:hidden!important}
 body{print-color-adjust:exact!important;-webkit-print-color-adjust:exact!important}
 .topbar,.page-footer,.sidebar,.site-explore,.cert-actions{display:none!important}
 .cert-page{width:297mm!important;height:210mm!important;max-width:none!important;margin:0!important;padding:0!important}
 .cert-sheet{width:297mm!important;height:210mm!important;aspect-ratio:auto!important;margin:0!important;border-width:2.5mm!important;outline-width:.8mm!important;outline-offset:-4.3mm!important;box-sizing:border-box!important;break-inside:avoid!important;page-break-inside:avoid!important}
 .cert-sheet:after{height:27mm!important}.cert-brand{font-size:18pt;top:6mm}.cert-heading{font-size:36pt;margin-top:18mm}.cert-lead,.cert-copy{font-size:10pt}.cert-name{font-size:27pt}.cert-course{font-size:16pt}.cert-number{font-size:8pt}.cert-sign{font-size:9pt}.cert-rule{margin-top:5mm}
 .cert-qr{width:19mm!important;height:19mm!important}
 .cert-seal{width:22mm!important;height:22mm!important;font-size:7pt}
}
</style>
</head>
<body>
<header class="topbar"></header>
<main class="cert-page">
<section class="cert-sheet" id="certificate" aria-label="Сертификат TEYRIX">
<div class="cert-brand">TEYRIX<span>.RU</span></div>
<div class="cert-rule"></div>
<div class="cert-heading">СЕРТИФИКАТ</div>
<div class="cert-lead">Настоящим подтверждается, что</div>
<div class="cert-name" id="cert-name">Загружаем имя…</div>
<div class="cert-copy">успешно завершил(а) обучение по уроку</div>
<div class="cert-course" id="cert-course">Загружаем название урока…</div>
<div class="cert-number" id="cert-number">Номер сертификата: —</div>
<div class="cert-qr" id="cert-qr" aria-label="QR-код проверки"></div>
<div class="cert-bottom">
<div class="cert-sign">Администрация TEYRIX</div>
<div class="cert-seal">TEYRIX<br>ПОДТВЕРЖДЕНО</div>
<div class="cert-sign" id="cert-date">Дата выдачи: —</div>
</div>
</section>
<div class="cert-actions">
<p id="cert-status" aria-live="polite"></p>
<button class="action-button" id="print-certificate" type="button" disabled>СКАЧАТЬ PDF / ПЕЧАТЬ</button>
<a class="action-button secondary" href="/my-certificates.php">МОИ СЕРТИФИКАТЫ</a>
<p class="admin-note">Для сохранения PDF выберите «Сохранить как PDF» в окне печати.</p>
</div>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function(){
 var id=<?php echo json_encode($id); ?>,button=document.getElementById('print-certificate'),status=document.getElementById('cert-status');
 function readJson(response){return response.text().then(function(raw){var data;try{data=raw?JSON.parse(raw):null;}catch(e){throw new Error('Сервер вернул некорректный ответ (HTTP '+response.status+').');}if(!data||typeof data!=='object')throw new Error('Пустой ответ сервера.');if(!response.ok)throw new Error(data.error||'Сертификат не найден.');return data;});}
 button.addEventListener('click',function(){status.textContent='Откройте настройки печати и выберите формат A4, альбомную ориентацию. Для файла выберите «Сохранить как PDF».';window.print();});
 fetch('/api/v1/certificate.php?id='+encodeURIComponent(id),{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}})
 .then(readJson).then(function(d){
  document.getElementById('cert-name').textContent=d.recipient_name||'—';
  document.getElementById('cert-course').textContent=d.lesson_title||'—';
  var date=new Date(String(d.issued_at||'').replace(' ','T'));
  var serial='TX-'+(isNaN(date.getTime())?'—':date.getFullYear())+'-'+String(d.public_id||'').toUpperCase();
  document.getElementById('cert-number').textContent='Номер сертификата: '+serial;
  document.getElementById('cert-date').textContent='Дата выдачи: '+(isNaN(date.getTime())?'—':date.toLocaleDateString('ru-RU'));
  if(window.QRCode&&d.verify_url){new QRCode(document.getElementById('cert-qr'),{text:d.verify_url,width:220,height:220,colorDark:'#111111',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});}
  else{document.getElementById('cert-qr').style.display='none';}
  button.disabled=false;
 }).catch(function(e){status.textContent=e.message||'Не удалось загрузить сертификат.';document.getElementById('cert-course').textContent='Не удалось загрузить данные сертификата';});
})();
</script>
<script src="/assets/site-shell.js?v=20270102-cert-simple"></script>
</body></html>