<?php
// Cron, una vez al día: php cron/respaldo.php
// Guarda la base en storage/respaldos y conserva los últimos 14. Los archivos de storage/entregas se copian aparte.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/nucleo.php';

$dir = RAIZ . '/storage/respaldos';
$destino = $dir . '/' . date('Y-m-d_His') . '.sql';
$f = fopen($destino . '.parcial', 'w');
$poner = function (string $t) use ($f): void {
    if (fwrite($f, $t) !== strlen($t)) { throw new RuntimeException('No hay espacio para el respaldo'); }
};
db()->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
db()->beginTransaction();   // una sola foto de toda la base
$poner("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
foreach (filas("SELECT table_name AS t FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'") as $x) {
    $t = $x['t'];
    $poner("DROP TABLE IF EXISTS `$t`;\n" . db()->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n");
    foreach (db()->query("SELECT * FROM `$t`", PDO::FETCH_NUM) as $fila) {
        $poner("INSERT INTO `$t` VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string) $v), $fila)) . ");\n");
    }
}
db()->commit();
$poner("SET FOREIGN_KEY_CHECKS=1;\n");
fclose($f);
rename($destino . '.parcial', $destino);
@chmod($destino, 0600);
foreach (array_slice(array_reverse(glob("$dir/*.sql")), 14) as $viejo) { unlink($viejo); }
echo basename($destino), "\n";
