<?php
// Uso: php instalar.php              -> con datos ficticios (solo para probar)
//      php instalar.php --produccion -> sin datos ficticios, con un solo coordinador
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit('Solo desde la terminal.'); }
require __DIR__ . '/app/nucleo.php';
const CLAVE_DEMO = 'Demo2026!';   // solo datos ficticios

$bd = cfg('DB_NAME', 'plataforma_escolar');
if (!preg_match('/^\w+$/', $bd)) { exit("DB_NAME no válido\n"); }
$s = new PDO('mysql:host=' . cfg('DB_HOST', '127.0.0.1') . ';port=' . cfg('DB_PORT', '3306'), cfg('DB_USER', 'root'), cfg('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
try { $s->exec("CREATE DATABASE IF NOT EXISTS `$bd` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); } catch (PDOException) { /* en hosting la base se crea desde cPanel */ }
if (valor("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")) { exit("La base ya tiene tablas. No se cambió nada.\n"); }

foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(__DIR__ . '/database/esquema.sql'))))) as $sql) { db()->exec($sql); }
q("INSERT INTO periodos (nombre, activo) VALUES ('Enero-Junio 2027', 1)");
for ($h = 7; $h < 15; $h++) { q('INSERT INTO bloques (inicio, fin) VALUES (?,?)', ["$h:00", ($h + 1) . ':00']); }
$alta = function (string $n, string $c, string $rol, string $clave, ?string $mat = null, ?int $g = null, int $cuota = 0): int {
    q('INSERT INTO usuarios (nombre, correo, clave, rol, matricula, grupo_id, cuota_tutorias) VALUES (?,?,?,?,?,?,?)', [$n, $c, password_hash($clave, PASSWORD_DEFAULT), $rol, $mat, $g, $cuota]);
    return (int) db()->lastInsertId();
};
if (in_array('--produccion', $argv, true)) {
    $c = bin2hex(random_bytes(8));
    $alta('Coordinador', 'coordinador@ejemplo.test', 'coordinador', $c);
    exit("Listo. Entra con coordinador@ejemplo.test y la contraseña $c. Cámbialas en Mi perfil.\n");
}
foreach (['Matemáticas', 'Programación', 'Inglés', 'Física'] as $x) { q('INSERT INTO materias (nombre) VALUES (?)', [$x]); }
foreach (['1A', '1B'] as $x) { q('INSERT INTO grupos (nombre) VALUES (?)', [$x]); }
foreach (['Aula 101', 'Aula 102', 'Laboratorio'] as $x) { q('INSERT INTO aulas (nombre) VALUES (?)', [$x]); }
$alta('Coordinación Demo', 'coordinador@ejemplo.test', 'coordinador', CLAVE_DEMO);
$vin = $alta('Vinculación Demo', 'vinculacion@ejemplo.test', 'vinculacion', CLAVE_DEMO);
$alta('Administración Demo', 'administracion@ejemplo.test', 'administracion', CLAVE_DEMO);
$d1 = $alta('Docente Uno', 'docente@ejemplo.test', 'docente', CLAVE_DEMO, null, null, 4);
$d2 = $alta('Docente Dos', 'docente2@ejemplo.test', 'docente', CLAVE_DEMO, null, null, 3);
$al = [];
for ($i = 1; $i <= 4; $i++) {
    $al[$i] = $alta("Alumno $i", $i === 1 ? 'alumno@ejemplo.test' : "alumno$i@ejemplo.test", 'alumno', CLAVE_DEMO, "2027000$i", $i <= 2 ? 1 : 2);
    q('INSERT INTO servicio_social (alumno_id) VALUES (?)', [$al[$i]]);
    q('INSERT INTO carteras (usuario_id, saldo) VALUES (?,500)', [$al[$i]]);
}
foreach ([$d1, $d2] as $d) { for ($dia = 1; $dia <= 5; $dia++) { for ($b = 1; $b <= 5; $b++) { q('INSERT INTO disponibilidad VALUES (1,?,?,?)', [$d, $dia, $b]); } } }
q('INSERT INTO horarios (periodo_id,dia,bloque_id,docente_id,materia_id,grupo_id,aula_id) VALUES (1,1,1,?,1,1,1),(1,3,1,?,1,1,1),(1,2,2,?,2,1,3),(1,1,1,?,3,2,2)', [$d1, $d1, $d1, $d2]);
q("INSERT INTO actividades (docente_id,materia_id,grupo_id,titulo,descripcion,rubrica,limite) VALUES (?,1,1,'Ejercicios de álgebra','Resuelve los 10 ejercicios.','Un punto por ejercicio.',?)", [$d1, date('Y-m-d 23:59:00', time() + 7 * 86400)]);
q("INSERT INTO avisos (autor_id,tipo,titulo,contenido) VALUES (?,'beca','Beca de prueba','Este es un aviso ficticio.')", [$vin]);
q("INSERT INTO eventos (titulo,tipo,inicio,fin) VALUES ('Examen de prueba','examen',?,?)", [date('Y-m-d', time() + 5 * 86400), date('Y-m-d', time() + 5 * 86400)]);
q("INSERT INTO tiendas (alumno_id,nombre,descripcion,estado) VALUES (?,'Snacks Demo','Botanas','activa'),(?,'Papelería Demo','Útiles','pendiente')", [$al[2], $al[3]]);
q("INSERT INTO productos (tienda_id,nombre,precio,existencias) VALUES (1,'Galletas',15.50,10),(1,'Agua',12,20),(2,'Cuaderno',35,5)");
echo "Listo. Cuentas de prueba en LEEME.md\n";
