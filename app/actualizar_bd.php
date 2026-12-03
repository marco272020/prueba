<?php
declare(strict_types=1);

/** Agrega lo nuevo a la base sin borrar datos. Se puede correr varias veces. */
function actualizar_bd(): void
{
    foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r", '', file_get_contents(RAIZ . '/database/seguridad.sql'))))) as $sql) { db()->exec($sql); }
    $hay = fn(string $t, string $c) => (bool) valor('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?', [$t, $c]);
    foreach ([
        'es_tutor' => 'TINYINT NOT NULL DEFAULT 0', 'bloqueado' => 'TINYINT NOT NULL DEFAULT 0', 'suspendido_hasta' => 'DATETIME NULL',
        'sesion_v' => 'INT NOT NULL DEFAULT 0', 'totp' => 'VARCHAR(255) NULL', 'totp_paso' => 'BIGINT NOT NULL DEFAULT 0',
        'carrera_id' => 'INT NULL', 'semestre' => 'TINYINT NULL',
    ] as $c => $def) {
        if (!$hay('usuarios', $c)) { db()->exec("ALTER TABLE usuarios ADD COLUMN $c $def"); }
    }
    if (!str_contains((string) valor("SELECT column_type FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='usuarios' AND column_name='rol'"), 'emergencia')) {
        db()->exec("ALTER TABLE usuarios MODIFY rol ENUM('coordinador','vinculacion','administracion','docente','alumno','emergencia') NOT NULL");
    }
    db()->exec('ALTER TABLE usuarios MODIFY telefono VARCHAR(255) NULL');
    foreach (filas("SELECT id, telefono FROM usuarios WHERE telefono<>'' AND telefono NOT LIKE 'v1:%'") as $u) { q('UPDATE usuarios SET telefono=? WHERE id=?', [cifrar($u['telefono']), $u['id']]); }
    if (!$hay('materias', 'creditos')) { db()->exec('ALTER TABLE materias ADD COLUMN creditos TINYINT NOT NULL DEFAULT 6'); }
    if (!$hay('auditoria', 'firma')) {
        db()->exec('ALTER TABLE auditoria ADD COLUMN firma CHAR(64) NULL');
        foreach (filas('SELECT * FROM auditoria') as $a) { q('UPDATE auditoria SET firma=? WHERE id=?', [firmar_auditoria($a), $a['id']]); }
    }
    q("INSERT IGNORE INTO sistema (clave, valor) VALUES ('auditoria', ?)", [firma_total((int) valor('SELECT COUNT(*) FROM auditoria'))]);
    q("INSERT IGNORE INTO sistema (clave, valor) VALUES ('modo','normal')");
}
