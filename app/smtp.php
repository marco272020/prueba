<?php
declare(strict_types=1);

/** Envía un correo de texto. MAIL_SEGURIDAD: tls (puerto 587) o ssl (465). "ninguna" solo en esta misma computadora. */
function enviar_smtp(string $para, string $asunto, string $cuerpo): void
{
    $host = cfg('MAIL_HOST');
    $seg = cfg('MAIL_SEGURIDAD', 'tls');
    $de = cfg('MAIL_FROM');
    if (!in_array($seg, ['tls', 'ssl', 'ninguna'], true)) { throw new RuntimeException('MAIL_SEGURIDAD no válida'); }
    if ($seg === 'ninguna' && !in_array($host, ['127.0.0.1', 'localhost'], true)) { throw new RuntimeException('El correo debe ir cifrado'); }
    foreach ([$para, $de] as $x) {
        if (!filter_var($x, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Correo no válido'); }
    }
    $ctx = stream_context_create(['ssl' => ['peer_name' => $host]]);
    $s = stream_socket_client(($seg === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . cfg('MAIL_PORT', '587'), $n, $msg, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) { throw new RuntimeException("Sin conexión al correo: $msg"); }
    stream_set_timeout($s, 20);
    $leer = function (string $espera) use ($s): void {
        do {
            $l = fgets($s, 1024);
            if ($l === false) { throw new RuntimeException('El servidor de correo no respondió'); }
        } while (isset($l[3]) && $l[3] === '-');
        if (!str_starts_with($l, $espera)) { throw new RuntimeException('Correo rechazado: ' . trim($l)); }
    };
    $mandar = function (string $t, string $espera) use ($s, $leer): void {
        if (fwrite($s, $t . "\r\n") === false) { throw new RuntimeException('Se cortó la conexión'); }
        $leer($espera);
    };
    try {
        $dominio = substr(strrchr($de, '@'), 1);
        $leer('220');
        $mandar("EHLO $dominio", '250');
        if ($seg === 'tls') {
            $mandar('STARTTLS', '220');
            if (stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) { throw new RuntimeException('No se pudo cifrar'); }
            $mandar("EHLO $dominio", '250');
        }
        if (cfg('MAIL_USER') !== '') {
            $mandar('AUTH LOGIN', '334');
            $mandar(base64_encode(cfg('MAIL_USER')), '334');
            $mandar(base64_encode(cfg('MAIL_PASS')), '235');
        }
        $mandar("MAIL FROM:<$de>", '250');
        $mandar("RCPT TO:<$para>", '25');
        $mandar('DATA', '354');
        // Todo lo escrito por usuarios va en base64: así no puede agregar encabezados.
        $mandar(implode("\r\n", ['Date: ' . date('r'), "From: Plataforma Escolar <$de>", "To: <$para>",
            'Subject: ' . mb_encode_mimeheader(preg_replace('/[\r\n]+/', ' ', $asunto), 'UTF-8', 'B', "\r\n"),
            'Message-ID: <' . bin2hex(random_bytes(16)) . "@$dominio>", 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64', '', rtrim(chunk_split(base64_encode($cuerpo))), '.']), '250');
        fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}
