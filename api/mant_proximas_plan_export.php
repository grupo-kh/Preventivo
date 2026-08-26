<?php
/**
 * Export de las REVISIONES PRÓXIMAS (plan de mantenimiento) del rango
 * desde-hasta a CSV o XLSX, con todos los campos almacenados de mant_plan,
 * para reimportar en otra instancia (p. ej. el servidor) y que cuadre.
 *
 * Filtros (mismos que el grid de mant_proximas.php):
 *   - fecha_desde, fecha_hasta : rango sobre proxima_revision (obligatorio)
 *   - cod_maquina_mant         : (opc) una máquina
 *   - periodicidad             : (opc) una periodicidad
 *   - formato                  : 'csv' | 'xlsx'
 *
 * Solo tareas activas (fecha_pausado IS NULL, alta_baja='ALTA', activa='A'),
 * igual que el grid. Descarga directa. Lectura para auditoría → ambos roles.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/Db.php';

Auth::requireLoginApi();

try {
    $hoy    = date('Y-m-d');
    $fdesde = (string)getParam('fecha_desde', date('Y-m-d', strtotime('-90 days')));
    $fhasta = (string)getParam('fecha_hasta', date('Y-m-d', strtotime('+30 days')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fdesde)) jsonError('fecha_desde inválida');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fhasta)) jsonError('fecha_hasta inválida');

    $cm  = trim((string)getParam('cod_maquina_mant', ''));
    $pe  = trim((string)getParam('periodicidad', ''));
    $fmt = strtolower((string)getParam('formato', 'csv'));
    if (!in_array($fmt, ['csv', 'xlsx'], true)) jsonError("formato debe ser 'csv' o 'xlsx'");

    $where = "fecha_pausado IS NULL AND COALESCE(alta_baja,'ALTA')='ALTA' AND COALESCE(activa,'A')='A'"
           . " AND proxima_revision BETWEEN :fdesde AND :fhasta";
    $bind  = [':fdesde' => $fdesde, ':fhasta' => $fhasta];
    if ($cm !== '') { $where .= " AND cod_maquina_mant = :cm"; $bind[':cm'] = $cm; }
    if ($pe !== '') { $where .= " AND periodicidad = :pe";     $bind[':pe'] = $pe; }

    $rows = Db::pgFetchAll("
        SELECT orden, tarea, cod_maquina_mant, desc_maquina, grupo, desc_grupo,
               periodicidad, desc_tarea, activa,
               to_char(ultima_revision,  'YYYY-MM-DD') AS ultima_revision,
               to_char(proxima_revision, 'YYYY-MM-DD') AS proxima_revision,
               alta_baja, tipo_realizacion, tipo_mantenimiento,
               to_char(fecha_pausado,    'YYYY-MM-DD') AS fecha_pausado,
               to_char(fecha_bloqueo_ini,'YYYY-MM-DD') AS fecha_bloqueo_ini,
               to_char(fecha_bloqueo_fin,'YYYY-MM-DD') AS fecha_bloqueo_fin,
               tiempo_estimado, is_user_added, created_by, ip_interna
          FROM mant_plan
         WHERE $where
         ORDER BY proxima_revision, desc_maquina, tarea
    ", $bind);

    $base = 'mant_proximas_' . $fdesde . '_' . $fhasta;

    if ($fmt === 'csv') {
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $base . '.csv"');
        header('Cache-Control: no-store');
        $fp = fopen('php://output', 'w');
        fwrite($fp, "\xEF\xBB\xBF"); // BOM UTF-8 → tildes correctas en Excel
        if ($rows) {
            fputcsv($fp, array_keys($rows[0]), ';', '"', '\\');
            foreach ($rows as $r) fputcsv($fp, array_values($r), ';', '"', '\\');
        } else {
            fputcsv($fp, ['Sin revisiones para el rango seleccionado'], ';', '"', '\\');
        }
        fclose($fp);
        exit;
    }

    // ─── XLSX ───
    require_once __DIR__ . '/../vendor/autoload.php';
    ini_set('memory_limit', '512M');
    $sheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $ws    = $sheet->getActiveSheet();
    $ws->setTitle('Próximas');
    if ($rows) {
        $headers = array_keys($rows[0]);
        $col = 1;
        foreach ($headers as $h) $ws->setCellValue([$col++, 1], $h);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $ws->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $ws->getStyle("A1:{$lastCol}1")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('DCE7F4');
        $ws->freezePane('A2');
        $row = 2;
        foreach ($rows as $r) {
            $col = 1;
            foreach ($r as $v) $ws->setCellValue([$col++, $row], $v);
            $row++;
        }
        for ($i = 1; $i <= count($headers); $i++) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $ws->getColumnDimension($letter)->setAutoSize(true);
        }
        $ws->setAutoFilter("A1:{$lastCol}" . ($row - 1));
    } else {
        $ws->setCellValue('A1', 'Sin revisiones para el rango seleccionado');
    }
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $base . '.xlsx"');
    header('Cache-Control: no-store');
    $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sheet, 'Xlsx');
    $writer->save('php://output');
    exit;

} catch (Throwable $e) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Error al exportar: ' . $e->getMessage()]);
    }
}
