<?php
if (es_post()) {
    $correo = mb_strtolower(texto('correo', 150));
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $desde = date('Y-m-d H:i:s', time() - 900);
    if (valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND correo=?', [$desde, $correo]) >= 5
        || valor('SELECT COUNT(*) FROM intentos_login WHERE fecha>? AND ip=?', [$desde, $ip]) >= 30) {
        throw new Aviso('Demasiados intentos. Espera 15 minutos.');
    }
    $u = fila('SELECT * FROM usuarios WHERE correo=? AND activo=1', [$correo]);
    // Se compara aunque el usuario no exista, para no revelar qué correos están registrados.
    $ok = password_verify($clave, $u['clave'] ?? '$2y$10$abcdefghijklmnopqrstuuJ7Wn1zW8cP0mZ7sJ2m1p6Qk5yX0b3aG');
    if (!$u || !$ok) {
        q('INSERT INTO intentos_login (correo, ip) VALUES (?,?)', [$correo, $ip]);
        throw new Aviso('Correo o contraseña incorrectos.');
    }
    q('DELETE FROM intentos_login WHERE correo=?', [$correo]);
    iniciar_sesion($u);
    header('Location: index.php');
    exit;
}
