<?php
/* Minimal SMTP sender for SpaceWeb SSL SMTP (PHP 7.1+). */
function teyrix_smtp_read($fp) {
    $data = '';
    while (($line = fgets($fp, 515)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $data;
}
function teyrix_smtp_expect($fp, $codes) {
    $reply = teyrix_smtp_read($fp);
    $code = (int)substr($reply, 0, 3);
    if (!in_array($code, $codes, true)) throw new RuntimeException('SMTP response ' . $code);
    return $reply;
}
function teyrix_smtp_command($fp, $command, $codes) {
    if (fwrite($fp, $command . "\r\n") === false) throw new RuntimeException('SMTP write failed');
    return teyrix_smtp_expect($fp, $codes);
}
function teyrix_send_mail($to, $subject, $html, $plain, $replyTo = '') {
    $file = dirname(__DIR__, 2) . '/data/mail-config.php';
    if (!is_file($file)) { error_log('TEYRIX SMTP: mail-config.php is missing'); return false; }
    $cfg = require $file;
    if (!is_array($cfg)) return false;
    $host = isset($cfg['smtp_host']) ? trim($cfg['smtp_host']) : '';
    $port = isset($cfg['smtp_port']) ? (int)$cfg['smtp_port'] : 465;
    $user = isset($cfg['smtp_username']) ? trim($cfg['smtp_username']) : '';
    $pass = isset($cfg['smtp_password']) ? (string)$cfg['smtp_password'] : '';
    $from = isset($cfg['from_email']) ? trim($cfg['from_email']) : $user;
    $fromName = isset($cfg['from_name']) ? trim($cfg['from_name']) : 'TEYRIX.RU';
    if ($host === '' || $user === '' || $pass === '' || !filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log('TEYRIX SMTP: mail configuration is incomplete'); return false;
    }
    $context = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host)));
    $errno = 0; $errstr = '';
    $fp = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) { error_log('TEYRIX SMTP: connection failed (' . $errno . ')'); return false; }
    stream_set_timeout($fp, 20);
    try {
        teyrix_smtp_expect($fp, array(220));
        $domain = isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST']) : 'teyrix.ru';
        teyrix_smtp_command($fp, 'EHLO ' . ($domain ?: 'teyrix.ru'), array(250));
        teyrix_smtp_command($fp, 'AUTH LOGIN', array(334));
        teyrix_smtp_command($fp, base64_encode($user), array(334));
        teyrix_smtp_command($fp, base64_encode($pass), array(235));
        teyrix_smtp_command($fp, 'MAIL FROM:<' . $from . '>', array(250));
        teyrix_smtp_command($fp, 'RCPT TO:<' . $to . '>', array(250, 251));
        teyrix_smtp_command($fp, 'DATA', array(354));
        $boundary = 'teyrix_' . bin2hex(random_bytes(12));
        $encodedSubject = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n") : '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $body = 'From: ' . $safeName . ' <' . $from . ">\r\n";
        $body .= 'To: <' . $to . ">\r\n";
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $body .= 'Reply-To: <' . $replyTo . ">\r\n";
        $body .= 'Subject: ' . $encodedSubject . "\r\n";
        $body .= "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"" . $boundary . "\"\r\n";
        $body .= "\r\n--" . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($plain));
        $body .= "--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html));
        $body .= "--" . $boundary . "--\r\n";
        $body = preg_replace('/(?m)^\./', '..', $body);
        if (fwrite($fp, $body . "\r\n.\r\n") === false) throw new RuntimeException('SMTP DATA failed');
        teyrix_smtp_expect($fp, array(250));
        teyrix_smtp_command($fp, 'QUIT', array(221));
        fclose($fp);
        return true;
    } catch (Exception $e) {
        error_log('TEYRIX SMTP error: ' . $e->getMessage());
        fclose($fp);
        return false;
    }
}
