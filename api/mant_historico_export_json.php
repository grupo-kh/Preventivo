<?php
/**
 * Export COMPLETO de todas las tareas preventivas completadas
 * (tabla mant_completions) en formato JSON NATIVO de la aplicación.
 *
 * Pensado para migrar/reimportar los datos en otra instancia de la misma
 * app (p. ej. el despliegue del servidor). JSON conserva tipos y estructura
 * exactos — es el formato más estable/preciso para este uso.
 *
 * Estructura:
 *   {
 *     "_export": { tipo, version, generado, total, origen },  // informativo
 *     "items":   [ ... registros de MaintenanceCompletionStore ... ]
 *   }
 * El lector de la app (jsonLoadAll) usa únicamente "items"; el resto se ignora.
 *
 * Descarga directa al navegador. Lectura para auditoría → ambos roles.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../lib/Auth.php';
require_once __DIR__ . '/../lib/MaintenanceCompletionStore.php';

Auth::requireLoginApi();

try {
    $items = MaintenanceCompletionStore::loadAll();

    $payload = [
        '_export' => [
            'tipo'     => 'mant_completadas',
            'version'  => 1,
            'generado' => date('c'),
            'total'    => count($items),
            'origen'   => (string)($_SERVER['HTTP_HOST'] ?? ''),
        ],
        'items' => array_values($items),
    ];

    $json  = json_encode(
        $payload,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    $fname = 'mant_completadas_' . date('Ymd_His') . '.json';

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Cache-Control: no-store');
    header('Content-Length: ' . strlen($json));
    echo $json;
} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Error al exportar: ' . $e->getMessage()]);
}
