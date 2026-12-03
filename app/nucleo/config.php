<?php
declare(strict_types=1);

function cfg(string $clave, string $defecto = ''): string
{
    static $datos = null;
    if ($datos === null) {
        $archivo = RAIZ . '/.env';
        $datos = is_file($archivo) ? (parse_ini_file($archivo, false, INI_SCANNER_RAW) ?: []) : [];
    }
    return (string) ($datos[$clave] ?? $defecto);
}
