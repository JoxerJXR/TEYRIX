<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$dir = dirname(__DIR__, 2) . '/data';
if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
function read_json_file($path, $fallback) {
    if (!is_file($path)) return $fallback;
    $value = json_decode(file_get_contents($path), true);
    return is_array($value) ? $value : $fallback;
}
function save_json_file($path, $value) {
    return file_put_contents($path, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}
function api_out($value, $status) {
    http_response_code($status);
    echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$lessonsFile = $dir . '/lessons.json';
$newsFile = $dir . '/news.json';
$programsFile = $dir . '/programs.json';
$usersFile = $dir . '/admin.json';
$lessons = read_json_file($lessonsFile, array());
$news = read_json_file($newsFile, array());
$programs = read_json_file($programsFile, array());
if (!is_file($programsFile)) {
    $programs = array(
        array('id'=>'base-photoshop','slug'=>'photoshop','title'=>'Adobe Photoshop','description'=>'Редактирование изображений, фотомонтаж, графический дизайн и цифровая живопись.','body'=>'Adobe Photoshop — профессиональный редактор растровой графики. Здесь появятся подробное описание, инструкции и скриншоты.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
        array('id'=>'base-cinema4d','slug'=>'cinema4d','title'=>'Cinema 4D','description'=>'3D-моделирование, материалы, освещение, анимация и визуализация.','body'=>'Cinema 4D — программа для трёхмерной графики и motion design. Здесь появятся подробное описание, инструкции и скриншоты.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
        array('id'=>'base-aftereffects','slug'=>'aftereffects','title'=>'Adobe After Effects','description'=>'Создание визуальных эффектов, анимации и motion graphics.','body'=>'Adobe After Effects — программа для композитинга и анимационной графики. Здесь появятся подробное описание, инструкции и скриншоты.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
        array('id'=>'base-premiere','slug'=>'premiere','title'=>'Adobe Premiere Pro','description'=>'Монтаж видео, работа со звуком, цветокоррекция и экспорт.','body'=>'Adobe Premiere Pro — профессиональная программа для видеомонтажа. Здесь появятся подробное описание, инструкции и скриншоты.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
        array('id'=>'base-blender','slug'=>'blender','title'=>'Blender','description'=>'Бесплатный пакет для 3D-моделирования, анимации и рендеринга.','body'=>'Blender — универсальный пакет для создания трёхмерной графики. Здесь появятся подробное описание, инструкции и скриншоты.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true)
    );
    save_json_file($programsFile, $programs);
}
$users = read_json_file($usersFile, array());
$type = isset($_GET['type']) ? $_GET['type'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($type === 'auth') api_out(array('authenticated' => !empty($_SESSION['teyrix_admin']), 'configured' => !empty($users['password_hash'])), 200);
    if ($type === 'manage') {
        if (empty($_SESSION['teyrix_admin'])) api_out(array('error' => 'Требуется вход администратора.'), 401);
        api_out(array('programs' => $programs, 'lessons' => $lessons, 'news' => $news), 200);
    }
    if ($type === 'manage') {
        if (empty($_SESSION['teyrix_admin'])) api_out(array('error' => 'Требуется вход администратора.'), 401);
        api_out(array('programs' => $programs, 'lessons' => $lessons, 'news' => $news), 200);
    }
    if ($type === 'summary') {
        $publishedNews = array_values(array_filter($news, function($n) { return !empty($n['published']); }));
        usort($publishedNews, function($a, $b) { return strcmp(isset($b['created_at']) ? $b['created_at'] : '', isset($a['created_at']) ? $a['created_at'] : ''); });
        api_out(array('lesson_count' => count(array_filter($lessons, function($l) { return !empty($l['published']); })), 'latest_news' => count($publishedNews) ? $publishedNews[0] : null), 200);
    }
    if ($type === 'lessons') {
        $slug = isset($_GET['program']) ? $_GET['program'] : '';
        $items = array_values(array_filter($lessons, function($l) use ($slug) { return !empty($l['published']) && (!$slug || (isset($l['program']) ? $l['program'] : '') === $slug); }));
        api_out(array('items' => $items), 200);
    }
    if ($type === 'news') {
        $id = isset($_GET['id']) ? $_GET['id'] : '';
        $items = array_values(array_filter($news, function($n) use ($id) { return !empty($n['published']) && (!$id || (isset($n['id']) ? $n['id'] : '') === $id); }));
        usort($items, function($a, $b) { return strcmp(isset($b['created_at']) ? $b['created_at'] : '', isset($a['created_at']) ? $a['created_at'] : ''); });
        api_out(array('items' => $items), 200);
    }
    if ($type === 'programs') {
        $slug = isset($_GET['slug']) ? $_GET['slug'] : '';
        $items = array_values(array_filter($programs, function($p) use ($slug) { return !empty($p['published']) && (!$slug || (isset($p['slug']) ? $p['slug'] : '') === $slug); }));
        api_out(array('items' => $items), 200);
    }
    api_out(array('error' => 'Unknown request'), 404);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_out(array('error' => 'Method not allowed'), 405);
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = array();
$action = isset($input['action']) ? $input['action'] : '';
if ($action === 'setup') {
    if (!empty($users['password_hash'])) api_out(array('error' => 'Доступ администратора уже создан. Войдите по своему паролю.'), 409);
    $pass = isset($input['password']) ? (string)$input['password'] : '';
    if (strlen($pass) < 12) api_out(array('error' => 'Пароль должен содержать минимум 12 символов.'), 422);
    if (!save_json_file($usersFile, array('password_hash' => password_hash($pass, PASSWORD_DEFAULT)))) api_out(array('error' => 'Не удалось сохранить пароль. Проверьте права на папку data.'), 500);
    session_regenerate_id(true);
    $_SESSION['teyrix_admin'] = true;
    api_out(array('success' => true), 200);
}
if ($action === 'login') {
    $pass = isset($input['password']) ? (string)$input['password'] : '';
    if (empty($users['password_hash']) || !password_verify($pass, $users['password_hash'])) api_out(array('error' => 'Неверный пароль администратора.'), 403);
    session_regenerate_id(true);
    $_SESSION['teyrix_admin'] = true;
    api_out(array('success' => true), 200);
}
if ($action === 'logout') {
    $_SESSION = array();
    session_destroy();
    api_out(array('success' => true), 200);
}
if (empty($_SESSION['teyrix_admin'])) api_out(array('error' => 'Требуется вход администратора.'), 401);
if ($action === 'delete' || $action === 'update') {
    $kind = isset($input['kind']) ? $input['kind'] : '';
    $id = isset($input['id']) ? (string)$input['id'] : '';
    $map = array('program' => array(&$programs, $programsFile), 'lesson' => array(&$lessons, $lessonsFile), 'news' => array(&$news, $newsFile));
    if (!isset($map[$kind]) || $id === '') api_out(array('error' => 'Неизвестный материал.'), 422);
    $items =& $map[$kind][0];
    $found = false;
    foreach ($items as $index => $existing) {
        if (isset($existing['id']) && (string)$existing['id'] === $id) {
            $found = true;
            if ($action === 'delete') {
                array_splice($items, $index, 1);
            } else {
                $title = trim(isset($input['title']) ? (string)$input['title'] : '');
                if ($title === '') api_out(array('error' => 'Укажите название.'), 422);
                $items[$index]['title'] = $title;
                $items[$index]['body'] = trim(isset($input['body']) ? (string)$input['body'] : '');
                $items[$index]['image'] = trim(isset($input['image']) ? (string)$input['image'] : '');
                if ($kind === 'program') {
                    $slug = strtolower(trim(isset($input['slug']) ? (string)$input['slug'] : ''));
                    if (!preg_match('/^[a-z0-9-]+$/', $slug)) api_out(array('error' => 'Некорректный код программы.'), 422);
                    foreach ($items as $otherIndex => $other) if ($otherIndex !== $index && isset($other['slug']) && $other['slug'] === $slug) api_out(array('error' => 'Такой код уже используется.'), 409);
                    $items[$index]['slug'] = $slug;
                    $items[$index]['description'] = trim(isset($input['description']) ? (string)$input['description'] : '');
                    $items[$index]['screenshots'] = trim(isset($input['screenshots']) ? (string)$input['screenshots'] : '');
                    $items[$index]['file_url'] = trim(isset($input['file_url']) ? (string)$input['file_url'] : '');
                    $items[$index]['external_url'] = trim(isset($input['external_url']) ? (string)$input['external_url'] : '');
                } else {
                    $items[$index]['youtube'] = trim(isset($input['youtube']) ? (string)$input['youtube'] : '');
                    if ($kind === 'lesson') $items[$index]['program'] = isset($input['program']) ? (string)$input['program'] : 'photoshop';
                    $items[$index]['excerpt'] = function_exists('mb_substr') ? mb_substr(strip_tags($items[$index]['body']), 0, 180, 'UTF-8') : substr(strip_tags($items[$index]['body']), 0, 180);
                }
            }
            break;
        }
    }
    if (!$found) api_out(array('error' => 'Материал не найден.'), 404);
    if (!save_json_file($map[$kind][1], $items)) api_out(array('error' => 'Не удалось сохранить изменения. Проверьте права на папку data.'), 500);
    api_out(array('success' => true), 200);
}
if ($action === 'delete' || $action === 'update') {
    $kind = isset($input['kind']) ? $input['kind'] : '';
    $id = isset($input['id']) ? (string)$input['id'] : '';
    if (!in_array($kind, array('program','lesson','news'), true) || $id === '') api_out(array('error'=>'Некорректный материал.'),422);
    if ($kind === 'program') { $items =& $programs; $file=$programsFile; }
    elseif ($kind === 'lesson') { $items =& $lessons; $file=$lessonsFile; }
    else { $items =& $news; $file=$newsFile; }
    $found=false;
    foreach ($items as $i=>$old) {
        if (isset($old['id']) && (string)$old['id']===$id) {
            $found=true;
            if ($action==='delete') array_splice($items,$i,1);
            else {
                $title=trim(isset($input['title'])?(string)$input['title']:'');
                if ($title==='') api_out(array('error'=>'Укажите название.'),422);
                $items[$i]['title']=$title;
                $items[$i]['body']=trim(isset($input['body'])?(string)$input['body']:'');
                $items[$i]['image']=trim(isset($input['image'])?(string)$input['image']:'');
                if ($kind==='program') {
                    $slug=strtolower(trim(isset($input['slug'])?(string)$input['slug']:''));
                    if (!preg_match('/^[a-z0-9-]+$/',$slug)) api_out(array('error'=>'Некорректный код программы.'),422);
                    foreach($items as $j=>$other) if($j!==$i && isset($other['slug']) && $other['slug']===$slug) api_out(array('error'=>'Этот код уже используется.'),409);
                    $items[$i]['slug']=$slug;
                    $items[$i]['description']=trim(isset($input['description'])?(string)$input['description']:'');
                    $items[$i]['screenshots']=trim(isset($input['screenshots'])?(string)$input['screenshots']:'');
                    $items[$i]['file_url']=trim(isset($input['file_url'])?(string)$input['file_url']:'');
                    $items[$i]['external_url']=trim(isset($input['external_url'])?(string)$input['external_url']:'');
                } else {
                    $items[$i]['youtube']=trim(isset($input['youtube'])?(string)$input['youtube']:'');
                    if($kind==='lesson') $items[$i]['program']=isset($input['program'])?(string)$input['program']:'photoshop';
                    $items[$i]['excerpt']=function_exists('mb_substr')?mb_substr(strip_tags($items[$i]['body']),0,180,'UTF-8'):substr(strip_tags($items[$i]['body']),0,180);
                }
            }
            break;
        }
    }
    if(!$found) api_out(array('error'=>'Материал не найден.'),404);
    if(!save_json_file($file,$items)) api_out(array('error'=>'Не удалось сохранить данные. Проверьте права на data.'),500);
    api_out(array('success'=>true),200);
}
if ($action === 'create') {
    $kind=isset($input['kind'])?$input['kind']:'';
    $title=trim(isset($input['title'])?(string)$input['title']:'');
    $body=trim(isset($input['body'])?(string)$input['body']:'');
    if($title==='') api_out(array('error'=>'Укажите название.'),422);
    $item=array('id'=>bin2hex(random_bytes(6)),'title'=>$title,'body'=>$body,'created_at'=>gmdate('c'),'date'=>date('d.m.Y'),'published'=>true,'image'=>trim(isset($input['image'])?(string)$input['image']:''));
    if($kind==='program'){
        $slug=strtolower(trim(isset($input['slug'])?(string)$input['slug']:''));
        if(!preg_match('/^[a-z0-9-]+$/',$slug)) api_out(array('error'=>'Некорректный код программы.'),422);
        foreach($programs as $old) if(isset($old['slug']) && $old['slug']===$slug) api_out(array('error'=>'Программа уже существует. Выбери её для редактирования.'),409);
        $item=array_merge($item,array('slug'=>$slug,'description'=>trim(isset($input['description'])?(string)$input['description']:''),'screenshots'=>trim(isset($input['screenshots'])?(string)$input['screenshots']:''),'file_url'=>trim(isset($input['file_url'])?(string)$input['file_url']:''),'external_url'=>trim(isset($input['external_url'])?(string)$input['external_url']:'')));
        $programs[]=$item; if(!save_json_file($programsFile,$programs)) api_out(array('error'=>'Не удалось сохранить программу.'),500);
    } elseif($kind==='lesson' || $kind==='news'){
        if($body==='') api_out(array('error'=>'Заполните текст публикации.'),422);
        $item['excerpt']=function_exists('mb_substr')?mb_substr(strip_tags($body),0,180,'UTF-8'):substr(strip_tags($body),0,180);
        $item['youtube']=trim(isset($input['youtube'])?(string)$input['youtube']:'');
        if($kind==='lesson'){$item['program']=isset($input['program'])?(string)$input['program']:'photoshop';$lessons[]=$item;$ok=save_json_file($lessonsFile,$lessons);}
        else{$news[]=$item;$ok=save_json_file($newsFile,$news);}
        if(!$ok) api_out(array('error'=>'Не удалось сохранить публикацию.'),500);
    } else api_out(array('error'=>'Неизвестный тип материала.'),422);
    api_out(array('success'=>true,'item'=>$item),200);
}
api_out(array('error' => 'Unknown action'), 400);
