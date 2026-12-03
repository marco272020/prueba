<?php
declare(strict_types=1);

const ROLES_ADMIN = ['coordinador', 'vinculacion', 'administracion', 'emergencia'];

function ip(): string
{
    if (cfg('TRUST_PROXY') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $p = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $x = trim(end($p));   // el último lo agrega nuestro propio proxy
        if (filter_var($x, FILTER_VALIDATE_IP)) { return $x; }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'sistema';
}

// ----- Cifrado -----
/** Llave secreta: en .env (APP_KEY) o creada sola en storage/app.key. Guárdala aparte de los respaldos. */
function llave(): string
{
    static $k = null;
    if ($k !== null) { return $k; }
    $t = cfg('APP_KEY');
    if (strlen($t) < 32) {
        $f = RAIZ . '/storage/app.key';
        if (!is_file($f) && ($h = @fopen($f, 'x'))) {
            fwrite($h, bin2hex(random_bytes(32)));
            fclose($h);
            @chmod($f, 0600);
        }
        $t = trim((string) @file_get_contents($f));
        if (strlen($t) < 32) { throw new RuntimeException('No se pudo leer la llave de seguridad'); }
    }
    return $k = hash('sha256', $t, true);
}
function cifrar(string $t): string
{
    if ($t === '') { return ''; }
    $iv = random_bytes(12);
    $c = openssl_encrypt($t, 'aes-256-gcm', llave(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'v1:' . base64_encode($iv . $tag . $c);
}
function descifrar(?string $t): string
{
    if (!$t || !str_starts_with($t, 'v1:')) { return (string) $t; }
    $b = (string) base64_decode(substr($t, 3));
    $r = openssl_decrypt(substr($b, 28), 'aes-256-gcm', llave(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    return $r === false ? '' : $r;
}

// ----- Historial a prueba de cambios -----
function firmar_auditoria(array $a): string
{
    return hash_hmac('sha256', implode('|', [$a['id'], $a['usuario_id'] ?? '', $a['accion'], $a['detalle'], $a['fecha']]), llave());
}
/** Devuelve los números de los registros alterados. */
function auditoria_alterada(): array
{
    $mal = [];
    foreach (q('SELECT * FROM auditoria') as $a) {
        if (!hash_equals(firmar_auditoria($a), (string) $a['firma'])) { $mal[] = (int) $a['id']; }
    }
    return $mal;
}

/** Cuenta firmada de registros: si alguien borra uno, los números dejan de coincidir. */
function firma_total(int $n): string { return $n . ':' . hash_hmac('sha256', 'total|' . $n, llave()); }
function sumar_auditoria(): void
{
    $t = (string) valor("SELECT valor FROM sistema WHERE clave='auditoria' FOR UPDATE");
    $n = (int) $t;
    if ($t !== '' && !hash_equals(firma_total($n), $t)) { return; }   // alterado: no se vuelve a firmar
    q("REPLACE INTO sistema (clave, valor) VALUES ('auditoria', ?)", [firma_total($t === '' ? (int) valor('SELECT COUNT(*) FROM auditoria') : $n + 1)]);
}
function faltan_registros(): bool
{
    $t = (string) valor("SELECT valor FROM sistema WHERE clave='auditoria'");
    return !hash_equals(firma_total((int) valor('SELECT COUNT(*) FROM auditoria')), $t);
}

// ----- Alertas -----
/** Registra el evento y dice cuántos iguales hubo en los últimos minutos. */
function contar_evento(string $tipo, string $clave, int $minutos = 10): int
{
    q('INSERT INTO eventos_seguridad (tipo, clave, fecha) VALUES (?,?,?)', [$tipo, mb_substr($clave, 0, 150), date('Y-m-d H:i:s')]);
    return (int) valor('SELECT COUNT(*) FROM eventos_seguridad WHERE tipo=? AND clave=? AND fecha>?',
        [$tipo, mb_substr($clave, 0, 150), date('Y-m-d H:i:s', time() - $minutos * 60)]);
}

/** Guarda la anomalía y avisa por correo. Si se repite en 10 minutos, solo aumenta el contador. */
function alerta(string $tipo, string $gravedad, string $detalle, ?int $uid = null): void
{
    $ip = ip();
    $igual = fila('SELECT id FROM alertas WHERE tipo=? AND ip=? AND usuario_id<=>? AND atendida=0 AND fecha>? LIMIT 1',
        [$tipo, $ip, $uid, date('Y-m-d H:i:s', time() - 600)]);
    if ($igual) {
        q('UPDATE alertas SET veces=veces+1 WHERE id=?', [$igual['id']]);
        return;
    }
    $detalle = mb_substr(preg_replace('/[\x00-\x1F]+/', ' ', $detalle), 0, 400);
    q('INSERT INTO alertas (tipo, gravedad, detalle, usuario_id, ip, fecha) VALUES (?,?,?,?,?,?)', [$tipo, $gravedad, $detalle, $uid, $ip, date('Y-m-d H:i:s')]);
    if ($gravedad === 'baja') { return; }
    $para = array_column(filas("SELECT correo FROM usuarios WHERE rol IN ('coordinador','emergencia') AND activo=1"), 'correo');
    if (filter_var(cfg('ALERT_EMAIL'), FILTER_VALIDATE_EMAIL)) { $para[] = cfg('ALERT_EMAIL'); }
    foreach (array_unique($para) as $c) {
        correo($c, "Alerta de seguridad ($gravedad): $tipo", "$detalle\n\nFecha: " . date('d/m/Y H:i') . "\nOrigen: $ip\n\nRevisa el panel de seguridad. Si no lo reconoces, entra con la cuenta de emergencia y bloquea.");
    }
}

/** Detecta textos típicos de ataque. No los ejecuta: la base usa consultas preparadas. */
function vigilar_entrada(): void
{
    $malo = '/union\s+(all\s+)?select|<\s*script|\bor\s+1\s*=\s*1|\.\.[\/\\\\]|information_schema|\bsleep\s*\(|on(error|load)\s*=/i';
    foreach ([$_GET, $_POST] as $datos) {
        foreach ($datos as $k => $v) {
            if (preg_match('/^(clave|csrf|llave|t$)/', (string) $k)) { continue; }
            foreach ((array) $v as $x) {
                if (is_string($x) && preg_match($malo, $x)) {
                    alerta('Posible ataque', 'alta', "Texto sospechoso en el campo \"$k\": " . mb_substr($x, 0, 120), usuario()['id'] ?? null);
                    return;
                }
            }
        }
    }
}

function acceso_prohibido(string $pagina): void
{
    $u = usuario();
    $n = contar_evento('403', 'u' . $u['id']);
    $tope = (int) cfg('SUSPENDER_TRAS', '8');
    if ($n >= 3) { alerta('Intentos de entrar a zonas prohibidas', 'alta', "{$u['nombre']} ({$u['rol']}) intentó abrir: $pagina", (int) $u['id']); }
    // Coordinación y emergencia no se suspenden solas, para que siempre haya quien responda.
    if ($n >= $tope && !in_array($u['rol'], ['coordinador', 'emergencia'], true)) {
        q('UPDATE usuarios SET suspendido_hasta=?, sesion_v=sesion_v+1 WHERE id=?', [date('Y-m-d H:i:s', time() + 1800), $u['id']]);
        alerta('Cuenta suspendida automáticamente', 'critica', "{$u['nombre']} quedó suspendida 30 minutos por intentos repetidos.", (int) $u['id']);
    }
}

/** Avisa si una cuenta administrativa entra desde un equipo nuevo. */
function revisar_equipo(array $u): void
{
    if (!in_array($u['rol'], ROLES_ADMIN, true)) { return; }
    $h = hash_hmac('sha256', ip() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), llave());
    $antes = (int) valor('SELECT COUNT(*) FROM equipos WHERE usuario_id=?', [$u['id']]);
    $st = q('INSERT IGNORE INTO equipos (usuario_id, huella, fecha) VALUES (?,?,?)', [$u['id'], $h, date('Y-m-d H:i:s')]);
    if ($st->rowCount() && ($antes || $u['rol'] === 'emergencia')) {
        alerta('Entrada desde un equipo nuevo', 'media', "{$u['nombre']} ({$u['rol']}) entró desde un equipo no conocido.", (int) $u['id']);
        correo($u['correo'], 'Entraste desde un equipo nuevo', 'Si no fuiste tú, avisa a Coordinación de inmediato.');
    }
}

// ----- Bloqueo general -----
/** normal | lectura (nadie cambia nada) | total (solo entra emergencia) */
function modo(): string
{
    static $m = null;
    return $m ??= (string) (valor("SELECT valor FROM sistema WHERE clave='modo'") ?: 'normal');
}

// ----- Verificación en dos pasos (app de códigos, RFC 6238) -----
function b32(string $bin): string
{
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) { $bits .= sprintf('%08b', ord($c)); }
    return implode('', array_map(fn($x) => $a[bindec(str_pad($x, 5, '0'))], str_split($bits, 5)));
}
function de_b32(string $t): string
{
    $bits = '';
    foreach (str_split($t) as $c) { $bits .= sprintf('%05b', strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $c)); }
    return implode('', array_map(fn($x) => chr(bindec($x)), array_filter(str_split($bits, 8), fn($x) => strlen($x) === 8)));
}
function codigo_totp(string $secreto, int $paso): string
{
    $h = hash_hmac('sha1', pack('J', $paso), de_b32($secreto), true);
    $o = ord($h[19]) & 15;
    return str_pad((string) ((unpack('N', substr($h, $o, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT);
}
/** Devuelve el paso usado o null. Un código no sirve dos veces. */
function revisar_totp(string $secreto, string $codigo, int $ultimo = 0): ?int
{
    $ahora = intdiv(time(), 30);
    foreach ([$ahora, $ahora - 1, $ahora + 1] as $p) {
        if ($p > $ultimo && hash_equals(codigo_totp($secreto, $p), $codigo)) { return $p; }
    }
    return null;
}

function clave_fuerte(string $c): void
{
    if (strlen($c) < 10 || !preg_match('/\pL/u', $c) || !preg_match('/\d/', $c)) {
        throw new Aviso('Usa al menos 10 caracteres, con letras y números.');
    }
}
/** Pide de nuevo la contraseña antes de algo delicado. */
function confirmar_clave(): void
{
    $k = 'confirma' . yo();
    if ((int) valor('SELECT COUNT(*) FROM eventos_seguridad WHERE tipo=? AND clave=? AND fecha>?', ['confirma', $k, date('Y-m-d H:i:s', time() - 900)]) >= 5) {
        throw new Aviso('Demasiados intentos. Espera 15 minutos.');
    }
    if (!password_verify(is_string($_POST['clave_actual'] ?? null) ? $_POST['clave_actual'] : '', usuario()['clave'])) {
        if (contar_evento('confirma', $k, 15) >= 3) { alerta('Contraseña equivocada en una acción delicada', 'alta', usuario()['nombre'], yo()); }
        throw new Aviso('La contraseña no es correcta.');
    }
}
