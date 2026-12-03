<?php
// En el hosting, cron lo ejecuta cada minuto: php cron/enviar_correos.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/nucleo.php';

$candado = fopen(RAIZ . '/storage/correos.lock', 'c');
if (!flock($candado, LOCK_EX | LOCK_NB)) { exit; }   // ya hay otro envío en curso

$smtp = cfg('MAIL_MODE', 'archivo') === 'smtp';
require RAIZ . '/app/smtp.php';

foreach (filas("SELECT * FROM cola_correos WHERE estado='pendiente' ORDER BY id LIMIT 50") as $c) {
    try {
        if ($smtp) {
            enviar_smtp($c['para'], $c['asunto'], $c['cuerpo']);
        } else {
            // Modo de prueba: el correo se guarda como archivo y no sale a internet.
            file_put_contents(RAIZ . "/storage/correos/{$c['id']}.txt", "Para: {$c['para']}\nAsunto: {$c['asunto']}\n\n{$c['cuerpo']}\n");
        }
        q("UPDATE cola_correos SET estado='enviado' WHERE id=?", [$c['id']]);
    } catch (Throwable $e) {
        error_log((string) $e);
        q("UPDATE cola_correos SET intentos=intentos+1, estado=IF(intentos>=3,'error','pendiente') WHERE id=?", [$c['id']]);
    }
}
