<?php
declare(strict_types=1);

function insignia(string $estado): string
{
    $c = ['activa' => 'success', 'validado' => 'success', 'validada' => 'success', 'entregado' => 'success', 'enviado' => 'success',
        'aprobado' => 'success', 'titulado' => 'success', 'terminado' => 'success', 'listo' => 'info', 'confirmada' => 'info',
        'rechazada' => 'danger', 'rechazado' => 'danger', 'cancelado' => 'danger', 'cancelada' => 'danger', 'error' => 'danger'];
    return '<span class="badge text-bg-' . ($c[$estado] ?? 'warning') . '">' . e(ucfirst(str_replace('_', ' ', $estado))) . '</span>';
}

/** Tabla que en celular se convierte en tarjetas. Las celdas ya deben venir escapadas. */
function tabla(array $titulos, array $filas, string $vacio = 'Todavía no hay registros.'): void
{
    if (!$filas) { echo '<p class="text-secondary">' . e($vacio) . '</p>'; return; }
    echo '<table class="table tabla-movil align-middle"><thead><tr>';
    foreach ($titulos as $t) { echo '<th>' . e($t) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($filas as $f) {
        echo '<tr>';
        foreach (array_values($f) as $i => $c) { echo '<td data-t="' . e($titulos[$i] ?? '') . '">' . $c . '</td>'; }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

function campo(string $nombre, string $etiqueta, string $tipo = 'text', mixed $valor = '', string $extra = 'required'): string
{
    return '<div class="mb-3"><label class="form-label">' . e($etiqueta)
        . ($tipo === 'textarea'
            ? "</label><textarea class=\"form-control\" aria-label=\"" . e($etiqueta) . "\" name=\"$nombre\" rows=\"3\" $extra>" . e($valor) . '</textarea>'
            : "</label><input class=\"form-control\" aria-label=\"" . e($etiqueta) . "\" type=\"$tipo\" name=\"$nombre\" value=\"" . e($valor) . "\" $extra>")
        . '</div>';
}

function lista(string $nombre, string $etiqueta, array $opciones, mixed $elegida = '', string $extra = 'required'): string
{
    $h = '<div class="mb-3"><label class="form-label">' . e($etiqueta)
        . "</label><select class=\"form-select\" aria-label=\"" . e($etiqueta) . "\" name=\"$nombre\" $extra>";
    foreach ($opciones as $v => $t) {
        $h .= '<option value="' . e($v) . '"' . ((string) $v === (string) $elegida ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h . '</select></div>';
}
function opciones(string $sql, array $p = []): array { return array_column(filas($sql, $p), 'nombre', 'id'); }

/** Botón que envía una acción por POST. */
function boton(string $accion, string $texto, array $datos = [], string $color = 'primary', string $confirmar = ''): string
{
    $h = '<form method="post" class="d-inline"' . ($confirmar ? ' data-confirmar="' . e($confirmar) . '"' : '') . '>' . csrf()
        . '<input type="hidden" name="accion" value="' . e($accion) . '">';
    foreach ($datos as $k => $v) { $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; }
    return $h . '<button class="btn btn-sm btn-' . $color . '">' . e($texto) . '</button></form> ';
}

/** Cuadrícula semanal en PC; lista por día en celular. $celda($dia,$bloque) devuelve HTML. */
function cuadricula(callable $celda): void
{
    $bs = bloques();
    echo '<div class="semana">';
    echo '<div class="semana-cab d-none d-lg-block"></div>';
    foreach (DIAS as $d) { echo '<div class="semana-cab d-none d-lg-block">' . $d . '</div>'; }
    foreach ($bs as $b) {
        echo '<div class="semana-hora d-none d-lg-flex">' . hora($b['inicio']) . '</div>';
        foreach (DIAS as $n => $d) {
            echo '<div class="semana-celda" style="--orden:' . ($n * 100 + $b['id']) . '"><span class="d-lg-none small text-secondary">'
                . $d . ' ' . hora($b['inicio']) . '</span>' . $celda($n, (int) $b['id']) . '</div>';
        }
    }
    echo '</div>';
}

function horario_html(array $clases, bool $docente = false): void
{
    cuadricula(function (int $d, int $b) use ($clases, $docente): string {
        $c = $clases[$d][$b] ?? null;
        return $c ? '<div class="clase"><strong>' . e($c['materia']) . '</strong><br>'
            . e($docente ? $c['grupo'] : $c['docente']) . ' · ' . e($c['aula']) . '</div>' : '<span class="vacia">—</span>';
    });
}
