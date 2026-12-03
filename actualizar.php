<?php
// Uso: php actualizar.php  -> agrega lo nuevo a una base existente, sin borrar datos.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit('Solo desde la terminal.'); }
require __DIR__ . '/app/nucleo.php';
require __DIR__ . '/app/actualizar_bd.php';
actualizar_bd();
foreach ($argv as $a) {
    if (!preg_match('/^--emergencia=(.+)$/', $a, $m)) { continue; }
    $c = mb_strtolower($m[1]);
    if (!filter_var($c, FILTER_VALIDATE_EMAIL)) { exit("Ese correo no es válido.\n"); }
    $x = bin2hex(random_bytes(8));
    q("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES ('Emergencia',?,?,'emergencia')", [$c, password_hash($x, PASSWORD_DEFAULT)]);
    echo "Cuenta de emergencia: $c, contraseña $x. Guárdala en papel.\n";
}
// Solo en la base de demostración: cuenta de emergencia y carreras ficticias.
$demo = fila("SELECT clave FROM usuarios WHERE correo='coordinador@ejemplo.test'");
if ($demo && in_array('--demo', $argv, true)) {
    if (!valor("SELECT 1 FROM usuarios WHERE rol='emergencia'")) {
        q("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES ('Emergencia Demo','emergencia@ejemplo.test',?,'emergencia')", [$demo['clave']]);
    }
    q("UPDATE materias SET nombre='Cálculo' WHERE nombre='Matemáticas'");
    if (!valor('SELECT 1 FROM carreras')) {
        foreach (['Ingeniería en Software', 'Administración de Empresas', 'Derecho', 'Psicología'] as $c) { q('INSERT INTO carreras (nombre) VALUES (?)', [$c]); }
        q("UPDATE usuarios SET carrera_id=1+(id MOD 2), semestre=1 WHERE rol='alumno'");
    }
}
echo "Base actualizada.\n";
