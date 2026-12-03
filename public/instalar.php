<?php
// Instalador para hosting. Solo funciona con INSTALL_KEY en .env y con la base vacía.
declare(strict_types=1);
require __DIR__ . '/../app/nucleo.php';
require __DIR__ . '/../app/actualizar_bd.php';
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
$msg = '';
$listo = false;
if (strlen(cfg('INSTALL_KEY')) < 16) { http_response_code(404); exit('No disponible.'); }
try {
    if (valor('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')) { http_response_code(404); exit('No disponible.'); }
    if (es_post()) {
        if (!hash_equals(cfg('INSTALL_KEY'), (string) ($_POST['llave'] ?? ''))) { sleep(2); throw new Aviso('La llave no coincide con la de .env.'); }
        $n = texto('nombre', 120);
        $c = mb_strtolower(texto('correo', 150));
        $k = texto('clave', 72);
        if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { throw new Aviso('Ese correo no es válido.'); }
        if (strlen($k) < 12) { throw new Aviso('Usa una contraseña de 12 caracteres o más.'); }
        $ec = mb_strtolower(texto('correo_emergencia', 150));
        $ek = texto('clave_emergencia', 72);
        if (!filter_var($ec, FILTER_VALIDATE_EMAIL) || $ec === $c) { throw new Aviso('Usa otro correo válido para la cuenta de emergencia.'); }
        if (strlen($ek) < 12 || $ek === $k) { throw new Aviso('La contraseña de emergencia debe ser distinta y de 12 caracteres o más.'); }
        $p = texto('periodo', 60);
        foreach (['entregas', 'correos', 'respaldos'] as $d) {
            if (!is_dir(RAIZ . "/storage/$d") || !is_writable(RAIZ . "/storage/$d")) { throw new Aviso("No se puede escribir en storage/$d."); }
        }
        foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(RAIZ . '/database/esquema.sql'))))) as $sql) { db()->exec($sql); }
        actualizar_bd();
        q('INSERT INTO periodos (nombre, activo) VALUES (?,1)', [$p]);
        for ($h = 7; $h < 15; $h++) { q('INSERT INTO bloques (inicio, fin) VALUES (?,?)', ["$h:00", ($h + 1) . ':00']); }
        q("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (?,?,?,'coordinador')", [$n, $c, password_hash($k, PASSWORD_DEFAULT)]);
        q("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES ('Emergencia',?,?,'emergencia')", [$ec, password_hash($ek, PASSWORD_DEFAULT)]);
        $listo = true;
    }
} catch (Aviso $e) {
    $msg = $e->getMessage();
} catch (Throwable $e) {
    error_log((string) $e);
    $msg = 'No se pudo instalar. Revisa los datos de la base en .env.';
}
require RAIZ . '/app/vistas/instalar.html';
