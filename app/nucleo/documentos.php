<?php
declare(strict_types=1);

const MAX_ARCHIVOS = 3;
const MAX_PESO = 10 * 1024 * 1024;
const ACEPTA = '.pdf,.docx,.xlsx,.pptx,.jpg,.jpeg,.png,.zip';

/** Revisa los archivos de un campo. Devuelve una lista lista para guardar. */
function recibir_archivos(string $campo, bool $obligatorio = false): array
{
    $f = $_FILES[$campo] ?? null;
    $r = [];
    $office = fn(string $m) => ["application/vnd.openxmlformats-officedocument.$m", 'application/zip', 'application/octet-stream'];
    $tipos = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'zip' => ['application/zip'],
        'docx' => $office('wordprocessingml.document'), 'xlsx' => $office('spreadsheetml.sheet'), 'pptx' => $office('presentationml.presentation')];
    foreach ((array) ($f['error'] ?? []) as $i => $error) {
        if ($error === UPLOAD_ERR_NO_FILE) { continue; }
        $tmp = ((array) $f['tmp_name'])[$i];
        $nombre = mb_substr(basename(str_replace('\\', '/', (string) ((array) $f['name'])[$i])), 0, 150);
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ((array) $f['size'])[$i] > MAX_PESO) { throw new Aviso("$nombre pesa más de 10 MB."); }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { throw new Aviso("No se recibió $nombre. Inténtalo otra vez."); }
        $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $bien = isset($tipos[$ext]) && in_array($mime, $tipos[$ext], true);
        // Los archivos de Office por dentro son ZIP: deben empezar igual.
        if ($bien && in_array($ext, ['docx', 'xlsx', 'pptx'], true)) { $bien = file_get_contents($tmp, false, null, 0, 4) === "PK\x03\x04"; }
        if (!$bien) {
            alerta('Archivo sospechoso rechazado', 'media', usuario()['nombre'] . " intentó subir: $nombre", yo());
            throw new Aviso("No se aceptó $nombre. Usa PDF, Word, Excel, PowerPoint, JPG, PNG o ZIP.");
        }
        $r[] = ['tmp' => $tmp, 'nombre' => $nombre, 'ext' => $ext, 'peso' => (int) filesize($tmp)];
    }
    if ($obligatorio && !$r) { throw new Aviso('Elige un archivo.'); }
    if (count($r) > MAX_ARCHIVOS) { throw new Aviso('Puedes subir ' . MAX_ARCHIVOS . ' archivos a la vez.'); }
    return $r;
}

/** Guarda un archivo fuera de la carpeta pública, con un nombre imposible de adivinar. */
function guardar_archivo(array $a, string $carpeta): string
{
    $dir = RAIZ . '/storage/' . $carpeta;
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) { throw new Aviso('No se pudo guardar el archivo.'); }
    $n = bin2hex(random_bytes(16)) . '.' . $a['ext'];
    if (!move_uploaded_file($a['tmp'], "$dir/$n")) { throw new Aviso('No se pudo guardar el archivo.'); }
    return $n;
}

/** Une documentos a un aviso, una tarea, etc. Llamar al final de transaccion(). */
function adjuntar(string $tipo, int $ref, array $archivos, string $titulo = '', string $publico = 'todos', ?int $grupo = null): void
{
    $hechos = [];
    try {
        foreach ($archivos as $a) {
            $hechos[] = $n = guardar_archivo($a, 'documentos');
            q('INSERT INTO documentos (tipo, ref_id, usuario_id, titulo, archivo, nombre, peso, publico, grupo_id, fecha) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$tipo, $ref, yo(), $titulo, $n, $a['nombre'], $a['peso'], $publico, $grupo, date('Y-m-d H:i:s')]);
            auditar('Documento subido', "$tipo: {$a['nombre']}");
        }
    } catch (Throwable $e) {
        foreach ($hechos as $n) { @unlink(RAIZ . '/storage/documentos/' . $n); }
        throw $e;
    }
}

function puede_ver_documento(array $d): bool
{
    $u = usuario();
    $alumno = $u && $u['rol'] === 'alumno';
    $mio = $u && (int) $d['usuario_id'] === (int) $u['id'];
    switch ($d['tipo']) {
        case 'aviso':
            $a = fila('SELECT * FROM avisos WHERE id=?', [$d['ref_id']]);
            if (!$a) { return false; }
            $publica = in_array($a['tipo'], ['beca', 'programa', 'evento'], true);
            $vigente = $a['abierto'] && (!$a['cierra'] || $a['cierra'] >= date('Y-m-d'));
            if (!$u) { return $publica && $vigente && modo() !== 'total'; }
            return $vigente && ($publica || $alumno) || puede($publica ? 'convocatorias' : 'internas');
        case 'actividad':
            return $u && (bool) valor('SELECT 1 FROM actividades WHERE id=? AND (docente_id=? OR (grupo_id=? AND ?=1))', [$d['ref_id'], $u['id'], $u['grupo_id'] ?? 0, $alumno ? 1 : 0]);
        case 'servicio':
        case 'titulacion':
            return $mio && $alumno || $u && puede('servicio');
        case 'biblioteca':
            if (!$u || !puede('documentos')) { return false; }
            return $mio || $u['rol'] === 'coordinador' || $d['publico'] === 'todos'
                || $d['publico'] === 'alumnos' && $alumno || $d['publico'] === 'docentes' && $u['rol'] === 'docente'
                || $d['publico'] === 'grupo' && $alumno && (int) $d['grupo_id'] === (int) $u['grupo_id'];
    }
    return false;
}

function puede_quitar_documento(array $d): bool
{
    $u = usuario();
    if (!$u) { return false; }
    $mio = (int) $d['usuario_id'] === (int) $u['id'];
    return match ($d['tipo']) {
        'aviso' => puede(in_array(valor('SELECT tipo FROM avisos WHERE id=?', [$d['ref_id']]), ['beca', 'programa', 'evento'], true) ? 'convocatorias' : 'internas'),
        'actividad' => $mio && puede('actividades'),
        'biblioteca' => $mio && puede('documentos') || $u['rol'] === 'coordinador',
        // Mientras Vinculación no lo esté revisando.
        'titulacion' => $mio && in_array(valor('SELECT titulacion FROM servicio_social WHERE alumno_id=?', [$u['id']]), ['sin_iniciar', 'documentos'], true),
        default => false,
    };
}

function peso(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : max(1, (int) round($b / 1024)) . ' KB'; }

/** Muestra la lista de documentos de un aviso, una tarea, etc. */
function documentos_html(string $tipo, int $ref): string
{
    return lista_documentos(filas('SELECT * FROM documentos WHERE tipo=? AND ref_id=? ORDER BY id', [$tipo, $ref]));
}
function lista_documentos(array $docs): string
{
    $h = '';
    foreach ($docs as $d) {
        $ext = pathinfo($d['nombre'], PATHINFO_EXTENSION);
        $icono = ['pdf' => 'file-earmark-pdf', 'docx' => 'file-earmark-word', 'xlsx' => 'file-earmark-excel', 'pptx' => 'file-earmark-slides', 'zip' => 'file-earmark-zip'][strtolower($ext)] ?? 'file-earmark-image';
        $h .= '<li><a href="' . url('documento', ['id' => $d['id']]) . '"><i class="bi bi-' . $icono . '"></i><span><b>' . e($d['titulo'] ?: $d['nombre']) . '</b><small>'
            . e($d['titulo'] ? $d['nombre'] . ' · ' : '') . peso((int) $d['peso']) . '</small></span><i class="bi bi-download"></i></a>'
            . (puede_quitar_documento($d) ? '<form method="post" action="' . e(url('documento', ['id' => $d['id']])) . '" data-confirmar="¿Quitar este documento?">' . csrf()
                . '<button class="btn btn-sm btn-outline-danger" aria-label="Quitar ' . e($d['nombre']) . '"><i class="bi bi-trash"></i></button></form>' : '') . '</li>';
    }
    return $h ? '<ul class="documentos">' . $h . '</ul>' : '';
}

/** Zona para elegir o arrastrar archivos. El formulario necesita enctype="multipart/form-data". */
function campo_archivos(string $etiqueta = 'Documentos (opcional)', bool $obligatorio = false, string $nombre = 'archivos[]', bool $varios = true): string
{
    return '<div class="mb-3"><label class="form-label">' . e($etiqueta) . '</label><div class="subir" data-subir><i class="bi bi-cloud-arrow-up"></i><b>Toca para elegir o arrastra aquí</b>'
        . '<small>PDF, Word, Excel, PowerPoint, JPG, PNG o ZIP. ' . ($varios ? 'Hasta ' . MAX_ARCHIVOS . ' archivos de 10 MB.' : 'Un archivo de 10 MB.') . '</small>'
        . '<input type="file" name="' . $nombre . '" aria-label="' . e($etiqueta) . '" accept="' . ACEPTA . '"' . ($varios ? ' multiple' : '') . ($obligatorio ? ' required' : '') . '><div class="elegidos" aria-live="polite"></div></div></div>';
}

function enviar_archivo(string $ruta, string $nombre): never
{
    if (!is_file($ruta)) { http_response_code(404); throw new Aviso('No se encontró el archivo.'); }
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/octet-stream');
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($nombre));
    header('Content-Length: ' . filesize($ruta));
    readfile($ruta);
    exit;
}
