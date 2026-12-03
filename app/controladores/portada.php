<?php
$convocatorias = filas("SELECT * FROM avisos WHERE abierto=1 AND tipo IN ('beca','programa','evento') AND (cierra IS NULL OR cierra>=?) ORDER BY id DESC LIMIT 6", [date('Y-m-d')]);
$carreras = filas('SELECT nombre FROM carreras ORDER BY nombre');
