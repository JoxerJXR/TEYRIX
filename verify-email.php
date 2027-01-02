<?php
require_once __DIR__ . '/api/v1/db.php';
$pdo = teyrix_db();
$token = isset($_GET['token']) ? strtolower(trim((string)$_GET['token'])) : '';
$ok = false;
$message = 'Ссылка подтверждения недействительна или уже использована.';
if ($pdo && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $hash = hash('sha256', $token);
        $q = $pdo->prepare('SELECT id, username FROM users WHERE email_verification_token=? AND email_verification_expires>=NOW() AND email_verified=0 LIMIT 1');
        $q->execute(array($hash));
        $user = $q->fetch();
        if ($user) {
            $u = $pdo->prepare('UPDATE users SET email_verified=1,email_verification_token=NULL,email_verification_expires=NULL WHERE id=? AND email_verified=0');
            $u->execute(array($user['id']));
            if ($u->rowCount()) {
                $ok = true;
                $message = 'Адрес электронной почты подтверждён. Теперь можно войти в TEYRIX.';
                $file = __DIR__ . '/data/users.json';
                if (is_file($file)) {
                    $users = json_decode(file_get_contents($file), true);
                    if (is_array($users)) {
                        foreach ($users as &$item) if (isset($item['id']) && $item['id'] === $user['id']) $item['email_verified'] = 1;
                        unset($item);
                        file_put_contents($file, json_encode($users, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
                    }
                }
            } else {
                $message = 'Этот адрес электронной почты уже подтверждён.';
            }
        } else {
            $q = $pdo->prepare('SELECT id FROM users WHERE email_verification_token=? AND email_verified=0 LIMIT 1');
            $q->execute(array($hash));
            if ($q->fetch()) $message = 'Срок действия ссылки истёк. Запросите повторную регистрацию или обратитесь в поддержку TEYRIX.';
        }
    } catch (Exception $e) {
        error_log('TEYRIX email verification: ' . $e->getMessage());
        $message = 'Не удалось подтвердить адрес. Попробуйте позже.';
    }
} elseif (!$pdo) {
    $message = 'Сервис временно недоступен. Попробуйте открыть ссылку позже.';
}
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#090a0d"><title>Подтверждение почты — TEYRIX</title><link rel="stylesheet" href="/assets/site.css"></head>
<body><header class="topbar"></header><main class="subpage" style="max-width:760px;margin:50px auto;padding:24px"><section class="panel" style="padding:32px;text-align:center"><div class="page-kicker">TEYRIX / ACCOUNT</div><h1><?php echo $ok ? 'ПОЧТА ПОДТВЕРЖДЕНА' : 'ПОДТВЕРЖДЕНИЕ ПОЧТЫ'; ?></h1><p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p><a class="action-button" href="/profile.php">ПЕРЕЙТИ В ПРОФИЛЬ</a></section></main><footer class="page-footer">© TEYRIX.RU</footer><script src="/assets/site-shell.js"></script></body></html>
