<?php
// preventivo/index.php — entrada directa al dashboard de mantenimiento preventivo.
// La home (views/mantenimiento.php) exige login vía Auth::requireLogin(),
// que redirige al login si no hay sesión.
$dest = is_file(__DIR__ . '/views/mantenimiento.php')
    ? 'views/mantenimiento.php'
    : 'views/mant_semana.php';
header('Location: ' . $dest);
exit;
