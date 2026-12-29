<?php
/** Minimal SMTP client for Gmail STARTTLS (587), AUTH LOGIN and multipart email. */
function studenthub_smtp_send(string $to, string $subject, string $html, string $plain): void {
    $cfg = require __DIR__ . '/../config/mail.php';
    foreach (['host','username','password','from_email'] as $key) {
        if (empty($cfg[$key])) throw new RuntimeException('Email is not configured. Ask the administrator to configure Gmail SMTP.');
    }
    $host = $cfg['host']; $port = (int)$cfg['port'];
    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('Could not connect to the email server. Check your internet connection and SMTP settings.');
    stream_set_timeout($socket, 15);
    $read = static function(array $expected) use ($socket): string {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) throw new RuntimeException('The email server closed the connection.');
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) throw new RuntimeException('Email server rejected the request (SMTP ' . $code . ').');
        return $response;
    };
    $write = static function(string $command) use ($socket): void {
        if (fwrite($socket, $command . "\r\n") === false) throw new RuntimeException('Could not send email data.');
    };
    try {
        $read([220]); $write('EHLO localhost'); $read([250]);
        if (($cfg['encryption'] ?? 'tls') === 'tls') {
            $write('STARTTLS'); $read([220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Could not establish a secure email connection.');
            $write('EHLO localhost'); $read([250]);
        }
        $write('AUTH LOGIN'); $read([334]); $write(base64_encode($cfg['username'])); $read([334]); $write(base64_encode($cfg['password'])); $read([235]);
        $from = $cfg['from_email'];
        $write('MAIL FROM:<' . $from . '>'); $read([250]);
        $write('RCPT TO:<' . $to . '>'); $read([250,251]);
        $write('DATA'); $read([354]);
        $boundary = 'sh_' . bin2hex(random_bytes(12));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromName = '=?UTF-8?B?' . base64_encode($cfg['from_name']) . '?=';
        $body = "From: {$fromName} <{$from}>\r\nTo: <{$to}>\r\nSubject: {$encodedSubject}\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n";
        $body .= "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($plain));
        $body .= "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html));
        $body .= "--{$boundary}--\r\n";
        $body = preg_replace('/\r?\n/', "\r\n", $body);
        $write(str_replace(["\r\n.", "\n."], ["\r\n..", "\r\n.."], rtrim($body, "\r\n")) . "\r\n.");
        $read([250]); $write('QUIT'); $read([221]);
    } finally { fclose($socket); }
}
