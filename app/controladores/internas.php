<?php
require_once __DIR__ . '/_avisos.php';
$tipos = ['operativo' => 'Aviso operativo', 'mantenimiento' => 'Mantenimiento', 'torneo' => 'Torneo'];
['ed' => $ed, 'avisos' => $avisos] = editor_avisos('internas', $tipos, $accion);
