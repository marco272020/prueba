<?php
// Cron, cada hora: php cron/vigilar.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit; }
require __DIR__ . '/../app/nucleo.php';
if ($mal = auditoria_alterada()) {
    alerta('El historial fue modificado', 'critica', 'Registros alterados: ' . implode(', ', array_slice($mal, 0, 20)));
}
if (faltan_registros()) { alerta('Se borraron registros del historial', 'critica', 'La cantidad de registros no coincide con la firmada.'); }
$n = (int) valor("SELECT COUNT(*) FROM usuarios WHERE rol='coordinador' AND activo=1");
$antes = valor("SELECT valor FROM sistema WHERE clave='coordinadores'");
if ($antes !== false && $n > (int) $antes) { alerta('Apareció una cuenta de coordinador nueva', 'critica', "Antes: $antes. Ahora: $n."); }
q("REPLACE INTO sistema (clave, valor) VALUES ('coordinadores', ?)", [$n]);
q('DELETE FROM eventos_seguridad WHERE fecha<?', [date('Y-m-d H:i:s', time() - 86400)]);
q('DELETE FROM intentos_login WHERE fecha<?', [date('Y-m-d H:i:s', time() - 86400)]);
echo "Revisión terminada.\n";
