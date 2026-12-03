<?php
/** Minimal authenticated SMTP mailer (STARTTLS; suitable for Gmail App Passwords). */
function ark_send_mail(string $to, string $subject, string $html): bool {
    $host = defined('SMTP_HOST') ? SMTP_HOST : '';
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
    $user = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
    $pass = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    $from = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : $user;
    if (!$host || !$user || !$pass || !$from || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $s = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$s) { error_log("ARK SMTP connection failed: $errstr ($errno)"); return false; }
    stream_set_timeout($s, 15);
    $read = function() use ($s) { $out=''; while (($line=fgets($s, 515)) !== false) { $out.=$line; if (isset($line[3]) && $line[3] === ' ') break; } return $out; };
    $cmd = function(string $line, array $codes) use ($s,$read) { fwrite($s,$line."\r\n"); $r=$read(); $code=(int)substr($r,0,3); if (!in_array($code,$codes,true)) throw new RuntimeException('SMTP rejected command: '.trim($r)); return $r; };
    try {
        if ((int)substr($read(),0,3)!==220) throw new RuntimeException('SMTP greeting failed');
        $cmd('EHLO ark-form-center.local',[250]); $cmd('STARTTLS',[220]);
        if (!stream_socket_enable_crypto($s,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP TLS negotiation failed');
        $cmd('EHLO ark-form-center.local',[250]); $cmd('AUTH LOGIN',[334]); $cmd(base64_encode($user),[334]); $cmd(base64_encode($pass),[235]);
        $cmd('MAIL FROM:<'.$from.'>',[250]); $cmd('RCPT TO:<'.$to.'>',[250,251]); $cmd('DATA',[354]);
        $encodedSubject = '=?UTF-8?B?'.base64_encode($subject).'?=';
        $body = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
        $body .= 'From: ARK Form Center <'.$from.">\r\nTo: <{$to}>\r\nSubject: {$encodedSubject}\r\n\r\n".$html;
        $body = preg_replace('/\r?\n\./', "\r\n..", $body);
        fwrite($s, $body."\r\n.\r\n"); $r=$read(); if ((int)substr($r,0,3)!==250) throw new RuntimeException('SMTP message rejected');
        $cmd('QUIT',[221]); fclose($s); return true;
    } catch (Throwable $e) { error_log('ARK SMTP error: '.$e->getMessage()); fclose($s); return false; }
}
