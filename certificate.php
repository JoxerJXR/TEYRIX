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
.cert-sheet{position:relative;box-sizing:border-box;width:100%;aspect-ratio:297/210;background:#fff;color:#20242b;border:10px solid #20242b;outline:3px solid #c92332;outline-offset:-17px;padding:4.2% 5%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;overflow:hidden;font-family:Arial,Helvetica,sans-serif}
.cert-brand{font-size:clamp(14px,2.2vw,27px);font-weight:900;letter-spacing:.18em;color:#20242b}
.cert-brand span{color:#c92332}
.cert-rule{width:24%;height:4px;background:#c92332;margin:1.6% auto 2.2%}
.cert-heading{font-size:clamp(25px,5vw,58px);font-weight:800;letter-spacing:.12em;margin:0 0 1.5%;color:#171a20}
.cert-lead{font-size:clamp(10px,1.35vw,16px);letter-spacing:.16em;text-transform:uppercase;color:#626873}
.cert-name{font-size:clamp(22px,3.8vw,46px);font-weight:700;color:#b51f2d;margin:1.8% 0 1.3%;max-width:90%;overflow-wrap:anywhere}
.cert-copy{font-size:clamp(10px,1.35vw,16px);color:#4b515b;margin:.5% 0}
.cert-course{font-size:clamp(15px,2.1vw,25px);font-weight:700;max-width:85%;margin:1% 0 2%;overflow-wrap:anywhere}
.cert-bottom{width:100%;display:grid;grid-template-columns:1fr auto 1fr;align-items:end;gap:3%;margin-top:auto}
.cert-sign{border-top:1px solid #777;padding-top:7px;text-align:left;font-size:clamp(9px,1.05vw,13px);color:#424852}
.cert-sign:last-child{text-align:right}
.cert-seal{width:clamp(48px,8vw,88px);height:clamp(48px,8vw,88px);border:3px solid #b51f2d;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#b51f2d;font-weight:800;font-size:clamp(8px,1vw,12px);line-height:1.2;transform:rotate(-8deg)}
.cert-qr{position:absolute;right:5.2%;top:6%;width:clamp(42px,7vw,76px);height:clamp(42px,7vw,76px);background:#fff;display:flex;align-items:center;justify-content:center}
.cert-qr img,.cert-qr canvas{width:100%!important;height:100%!important;object-fit:contain}
.cert-number{font-size:clamp(8px,1vw,12px);color:#606671;margin-top:1%}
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
 .cert-brand{font-size:18pt}.cert-heading{font-size:36pt}.cert-lead,.cert-copy{font-size:10pt}.cert-name{font-size:27pt}.cert-course{font-size:16pt}.cert-number{font-size:8pt}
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