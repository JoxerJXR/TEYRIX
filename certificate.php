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
:root{color-scheme:dark}
.cert-page{max-width:1180px;margin:0 auto;padding:24px 16px 48px}
.cert-sheet{position:relative;isolation:isolate;box-sizing:border-box;width:100%;aspect-ratio:297/210;background:radial-gradient(ellipse at 50% 42%,#252a31 0%,#171b21 48%,#0b0d11 100%);color:#f3f4f6;border:2px solid #555b64;padding:4.2% 5%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;overflow:hidden;font-family:Manrope,Arial,Helvetica,sans-serif;box-shadow:inset 0 0 0 7px #101318,inset 0 0 0 8px #ed252d, inset 0 0 55px #000}
.cert-sheet:before{content:"";position:absolute;inset:2.1%;z-index:-1;border:1px solid #555b64;background:linear-gradient(135deg,transparent 0 48%,#ed252d12 48.1% 48.4%,transparent 48.5%),repeating-linear-gradient(0deg,transparent 0 31px,#ffffff08 32px),repeating-linear-gradient(90deg,transparent 0 31px,#ffffff08 32px);clip-path:polygon(0 0,100% 0,100% 100%,0 100%);pointer-events:none}
.cert-sheet:after{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(circle at 50% 48%,transparent 0 34%,#0007 100%),linear-gradient(115deg,transparent 0 14%,#ed252d12 14.1% 14.25%,transparent 14.35% 85%,#ed252d12 85.1% 85.25%,transparent 85.35%);pointer-events:none}
.cert-sheet>*{position:relative;z-index:1}
.cert-brand{font:800 clamp(18px,3vw,34px) Oswald,Manrope,sans-serif;letter-spacing:.28em;color:#f5f6f7;position:absolute;top:5.2%;left:0;right:0;text-shadow:0 0 18px #ed252d55}
.cert-brand span{color:#ed252d}
.cert-brand:after{content:"DIGITAL SKILLS • CREATIVE TECHNOLOGY • COMMUNITY";display:block;margin-top:3px;font:600 clamp(5px,.72vw,9px) Manrope,sans-serif;letter-spacing:.28em;color:#9299a3}
.cert-rule{width:30%;height:2px;background:linear-gradient(90deg,transparent,#ed252d 20%,#ff5960 50%,#ed252d 80%,transparent);margin:2.1% auto 1.8%;box-shadow:0 0 16px #ed252d88}
.cert-heading{font:800 clamp(27px,5vw,60px)/1 Oswald,Manrope,sans-serif;letter-spacing:.2em;margin:5.2% 0 1.3%;color:#fff;text-transform:uppercase;text-shadow:0 3px 22px #000}
.cert-lead{font:700 clamp(9px,1.15vw,14px) Oswald,Manrope,sans-serif;letter-spacing:.22em;text-transform:uppercase;color:#aeb5bf}
.cert-name{font:800 clamp(23px,4vw,48px) Manrope,Arial,sans-serif;color:#fff;margin:1.4% 0 1.2%;max-width:88%;overflow-wrap:anywhere;text-shadow:0 0 24px #ed252d55}
.cert-copy{font-size:clamp(9px,1.15vw,14px);color:#b9c0ca;margin:.5% 0}
.cert-course{font:700 clamp(16px,2.25vw,27px) Oswald,Manrope,sans-serif;color:#ff454d;max-width:78%;margin:1% 0 1.5%;overflow-wrap:anywhere;text-transform:uppercase;letter-spacing:.05em}
.cert-number{font:700 clamp(8px,1vw,12px) Oswald,Manrope,sans-serif;letter-spacing:.16em;color:#aab1bb;margin-top:.7%;padding:6px 15px;border:1px solid #555b64;background:#101318b8}
.cert-bottom{width:100%;display:grid;grid-template-columns:1fr auto 1fr;align-items:end;gap:3%;margin-top:auto}
.cert-sign{border-top:1px solid #ed252d;padding-top:7px;text-align:left;font:700 clamp(8px,1vw,12px) Oswald,Manrope,sans-serif;letter-spacing:.08em;color:#e3e6eb}
.cert-sign:last-child{text-align:right}
.cert-seal{width:clamp(50px,8vw,88px);height:clamp(50px,8vw,88px);border:2px solid #ed252d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#ff525a;font:800 clamp(8px,1vw,12px) Oswald,sans-serif;line-height:1.25;transform:rotate(-9deg);box-shadow:inset 0 0 0 4px #ed252d22,0 0 20px #ed252d30;text-shadow:0 0 8px #ed252d55;background:radial-gradient(circle,#24272d,#101318)}
.cert-qr{position:absolute;right:5.2%;top:16%;width:clamp(42px,7vw,76px);height:clamp(42px,7vw,76px);background:#fff;border:2px solid #ed252d;padding:3px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 18px #ed252d44}
.cert-qr img,.cert-qr canvas{width:100%!important;height:100%!important;object-fit:contain}
.cert-corner{position:absolute;width:8%;height:12%;border-color:#ed252d;border-style:solid;opacity:.9;z-index:2!important;pointer-events:none}
.cert-corner.tl{top:3.3%;left:3.3%;border-width:2px 0 0 2px}.cert-corner.tr{top:3.3%;right:3.3%;border-width:2px 2px 0 0}.cert-corner.bl{bottom:3.3%;left:3.3%;border-width:0 0 2px 2px}.cert-corner.br{bottom:3.3%;right:3.3%;border-width:0 2px 2px 0}
.cert-actions{text-align:center;margin:22px auto 0}
.cert-actions .action-button{margin:4px}
#cert-status{min-height:20px}
@media(max-width:600px){.cert-page{padding:10px 4px 28px}.cert-sheet{padding:5% 4%}.cert-qr{right:5%;top:5%}.cert-bottom{gap:2%}.cert-brand{letter-spacing:.16em}}
@page{size:A4 landscape;margin:0}
@media print{
 html,body{width:297mm!important;height:210mm!important;margin:0!important;padding:0!important;background:#0b0d11!important;overflow:hidden!important}
 body{print-color-adjust:exact!important;-webkit-print-color-adjust:exact!important}
 .topbar,.page-footer,.sidebar,.site-explore,.cert-actions{display:none!important}
 .cert-page{width:297mm!important;height:210mm!important;max-width:none!important;margin:0!important;padding:0!important}
 .cert-sheet{width:297mm!important;height:210mm!important;aspect-ratio:auto!important;margin:0!important;border-width:1mm!important;box-sizing:border-box!important;break-inside:avoid!important;page-break-inside:avoid!important}
 .cert-brand{font-size:19pt;top:10mm}.cert-brand:after{font-size:6pt}.cert-heading{font-size:39pt;margin-top:18mm}.cert-lead,.cert-copy{font-size:10pt}.cert-name{font-size:29pt}.cert-course{font-size:17pt}.cert-number{font-size:8pt}.cert-sign{font-size:9pt}.cert-rule{margin-top:5mm}
 .cert-qr{width:19mm!important;height:19mm!important}.cert-seal{width:23mm!important;height:23mm!important;font-size:7pt}
}</style>
</head>
<body>
<header class="topbar"></header>
<main class="cert-page">
<section class="cert-sheet" id="certificate" aria-label="Сертификат TEYRIX">
<div class="cert-corner tl"></div><div class="cert-corner tr"></div><div class="cert-corner bl"></div><div class="cert-corner br"></div>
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