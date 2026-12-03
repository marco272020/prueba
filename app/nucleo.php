<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/..';
const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes'];

date_default_timezone_set('America/Mexico_City');

/** Error que sí se le puede mostrar al usuario. */
class Aviso extends RuntimeException {}

require __DIR__ . '/nucleo/config.php';
require __DIR__ . '/nucleo/base_datos.php';
require __DIR__ . '/nucleo/utilidades.php';
require __DIR__ . '/nucleo/sesion.php';
require __DIR__ . '/nucleo/servicios.php';
require __DIR__ . '/nucleo/escuela.php';
require __DIR__ . '/nucleo/componentes.php';
require __DIR__ . '/nucleo/seguridad.php';
require __DIR__ . '/nucleo/documentos.php';
