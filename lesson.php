<?php
$id=isset($_GET['id'])?trim((string)$_GET['id']):'';
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#090a0d">
<title>Урок — TEYRIX.RU</title>
<link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<header class="topbar">
<a class="brand" href="/"><img class="brand-wordmark" src="https://raw.githubusercontent.com/JoxerJXR/JXR_Virtual-world1/main/text_teyrix.png" alt="TEYRIX.RU"></a>
<nav class="page-nav">
<a href="/lessons.php">УРОКИ</a>
<a href="/academy.php">АКАДЕМИЯ</a>
<a href="/community.php">СООБЩЕСТВО</a>
<a href="/profile.php">ПРОФИЛЬ</a>
</nav>
</header>
<main class="subpage">
<a class="page-back" href="/lessons.php">← КО ВСЕМ УРОКАМ</a>
<div class="page-kicker">TEYRIX / KNOWLEDGE BASE</div>
<h1>Урок</h1>
<p class="subpage-intro">Полный материал урока, проверка знаний, практическое задание и прогресс обучения.</p>
<div id="lesson-list" class="cards"><p class="panel">Загружаем урок…</p></div>
<section class="lesson-community panel" id="lesson-community"><div class="page-kicker">TEYRIX / STUDENT WORKS</div><h2>Работы учеников и обсуждение</h2><p class="subpage-intro">Новые публикации отображаются сверху. Оставляй комментарии и делись результатами практики.</p><form id="work-form" class="admin-form"><label class="tool-label">Твоё имя<input name="author" maxlength="60" required></label><label class="tool-label">Название работы<input name="title" maxlength="120" required></label><label class="tool-label">Описание<textarea name="body" maxlength="5000" required></textarea></label><label class="tool-label">Изображения работы (до трёх файлов)<input name="images" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple></label><small class="admin-note">Каждое изображение — до 8 МБ.</small><button class="action-button" type="submit">ОПУБЛИКОВАТЬ</button><p id="work-status" class="tool-status" aria-live="polite"></p></form><section id="leaders" class="showcase-leaders"></section><div id="showcase-list" class="showcase-list">Загружаем работы…</div></section>
</main>
<footer class="page-footer">© TEYRIX.RU</footer>
<script>window.TEYRIX_PROGRAM_SLUG='';window.TEYRIX_LESSON_ID=<?php echo json_encode($id,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;</script>
<script src="/assets/academy.js"></script>
<script src="/assets/showcase.js"></script>
<script src="/assets/site-shell.js"></script>
</body>
</html>
