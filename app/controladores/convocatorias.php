<?php
require_once __DIR__ . '/_avisos.php';
$tipos = ['beca' => 'Beca', 'programa' => 'Programa externo', 'evento' => 'Evento institucional'];
['ed' => $ed, 'avisos' => $avisos] = editor_avisos('convocatorias', $tipos, $accion);
