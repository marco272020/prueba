<?php
declare(strict_types=1);
require __DIR__ . '/../app/nucleo.php';
require __DIR__ . '/../app/rutas.php';
require __DIR__ . '/../app/ayudas.php';

$depurar = cfg('APP_DEBUG') === '1';
ini_set('display_errors', $depurar ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/storage/errores.log');

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    || cfg('TRUST_PROXY') === '1' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_name('escuela');
ini_set('session.use_strict_mode', '1');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' data: https://cdn.jsdelivr.net; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
if ($https) { header('Strict-Transport-Security: max-age=31536000'); }

// En producción, siempre HTTPS.
if (!$https && str_starts_with(cfg('APP_URL'), 'https://')) {
    header('Location: ' . rtrim(cfg('APP_URL'), '/') . '/index.php', true, 301);
    exit;
}
// Sesión abandonada por 2 horas: se cierra.
if (!empty($_SESSION['uid']) && time() - ($_SESSION['visto'] ?? time()) > 7200) { $_SESSION = ['csrf' => bin2hex(random_bytes(32))]; }
$_SESSION['visto'] = time();

$publicas = ['portada' => 'Bienvenida', 'verificar' => 'Verificación', 'login' => 'Iniciar sesión', 'olvide' => 'Recuperar contraseña', 'nueva_clave' => 'Nueva contraseña'];
$pagina = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';

function mostrar(string $pagina, string $titulo, string $contenido): never
{
    require RAIZ . '/app/vistas/plantilla.html';
    exit;
}

function mensaje_duplicado(string $m): string
{
    foreach (['choque_docente' => 'Ese docente ya tiene clase a esa hora.', 'choque_aula' => 'Esa aula ya está ocupada a esa hora.',
        'choque_grupo' => 'Ese grupo ya tiene clase a esa hora.', 'choque_tutor' => 'Alguien ya apartó esa hora.',
        'choque_alumno' => 'Ya tienes una tutoría a esa hora.', 'correo' => 'Ese correo ya está registrado.',
        'matricula' => 'Esa matrícula ya está registrada.'] as $k => $t) {
        if (str_contains($m, "'" . $k . "'") || str_contains($m, '.' . $k . "'")) { return $t; }
    }
    return 'Ese registro ya existe.';
}

try {
    vigilar_entrada();
    if (es_post() && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { throw new Aviso('Los archivos pesan demasiado. Sube menos a la vez.'); }
    if (es_post()) { revisar_csrf(); }
    // Bloqueo de emergencia.
    $esEmergencia = (usuario()['rol'] ?? '') === 'emergencia';
    if (modo() === 'total' && usuario() && !$esEmergencia) {
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
        $_SESSION['flash'][] = ['danger', 'El portal está cerrado temporalmente por seguridad.'];
        header('Location: ' . url('login'));
        exit;
    }
    if (modo() !== 'normal' && es_post() && !$esEmergencia && !in_array($pagina, ['login', 'verificar', 'salir'], true)) {
        throw new Aviso('El portal está en solo lectura por seguridad. No se guardó ningún cambio.');
    }

    if ($pagina === 'salir' && es_post()) {
        $_SESSION = [];
        session_regenerate_id(true);
        ir('login', 'Sesión cerrada.');
    }
    if ($pagina === '') { ir(usuario() ? inicio_de() : 'portada'); }

    if (isset($publicas[$pagina])) {
        if (usuario()) { ir(inicio_de()); }
        $titulo = $publicas[$pagina];
    } else {
        // Los documentos de convocatorias abiertas se pueden bajar sin cuenta.
        $visita = !usuario() && $pagina === 'documento' && !es_post();
        if (!usuario() && !$visita) { ir('login'); }
        if (!isset(rutas()[$pagina])) { http_response_code(404); mostrar($pagina, 'Página no encontrada', '<p>Esa página no existe.</p>'); }
        if (!$visita && !puede($pagina)) { acceso_prohibido($pagina); http_response_code(403); mostrar($pagina, 'Acceso denegado', '<p>Tu perfil no puede entrar aquí.</p>'); }
        $titulo = rutas()[$pagina]['titulo'];
        $exige = cfg('REQUIRE_2FA', str_starts_with(cfg('APP_URL'), 'https://') ? '1' : '0') === '1';
        if ($exige && !$visita && $pagina !== 'perfil' && in_array(usuario()['rol'], ROLES_ADMIN, true) && !usuario()['totp']) {
            ir('perfil', 'Antes de seguir, activa la verificación en dos pasos.');
        }
    }
    ob_start();
    $accion = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
    require RAIZ . '/app/controladores/' . $pagina . '.php';   // prepara los datos
    require RAIZ . '/app/vistas/' . $pagina . '.html';         // muestra el diseño
    mostrar($pagina, $titulo, (string) ob_get_clean());
} catch (Throwable $err) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    $duplicado = $err instanceof PDOException && ($err->errorInfo[1] ?? 0) === 1062;
    $ajeno = $err instanceof PDOException && ($err->errorInfo[1] ?? 0) === 1452;
    if ($err instanceof Aviso || $duplicado || $ajeno) {
        $msg = $ajeno ? 'Elegiste algo que ya no existe. Revisa las opciones.' : ($duplicado ? mensaje_duplicado($err->getMessage()) : $err->getMessage());
        if (es_post()) {
            $_SESSION['flash'][] = ['danger', $msg];
            $extra = $_GET;
            unset($extra['p']);
            header('Location: ' . url($pagina ?: 'login', $extra));
            exit;
        }
        mostrar($pagina, 'Aviso', '<div class="alert alert-warning">' . e($msg) . '</div>');
    }
    error_log((string) $err);
    http_response_code(500);
    echo $depurar ? '<pre>' . e($err) . '</pre>' : 'Ocurrió un error. Inténtalo más tarde.';
}
