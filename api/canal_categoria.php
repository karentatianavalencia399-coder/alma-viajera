<?php
/**
 * api/canal_categoria.php
 * ------------------------------------------------------------------
 * Busca videos REALES del canal "Zona Origen" que coincidan con una
 * categoría/término (ej: "historias", "música"), usando la propia
 * búsqueda interna de YouTube dentro del canal. No requiere API key:
 * lee la página pública de resultados y extrae los videos que
 * aparecen ahí.
 *
 * USO (GET):
 *   q  (string, requerido)  Término/categoría a buscar
 *
 * RESPUESTA JSON:
 *   {
 *     "success": true,
 *     "termino": "historias",
 *     "videos": [
 *        {"videoId":"XXXXXXXXXXX","titulo":"...", "thumb":"https://img.youtube.com/vi/XXXXXXXXXXX/mqdefault.jpg"},
 *        ...
 *     ]
 *   }
 * ------------------------------------------------------------------
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$canalHandle   = '@ZonaOrigen2026';
$cacheSegundos = 3600;

function responder($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$termino = trim($_GET['q'] ?? '');
if ($termino === '') {
    http_response_code(400);
    responder(['success' => false, 'error' => 'Falta el término de búsqueda (q).']);
}

$cacheDir = __DIR__ . '/../cache';
$cacheArchivo = $cacheDir . '/categoria_' . md5(mb_strtolower($termino)) . '.json';

if (is_file($cacheArchivo) && (time() - filemtime($cacheArchivo)) < $cacheSegundos) {
    $cache = json_decode(file_get_contents($cacheArchivo), true);
    if ($cache) {
        $cache['fuente'] = 'cache';
        responder($cache);
    }
}

$url = 'https://www.youtube.com/' . $canalHandle . '/search?query=' . urlencode($termino);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
    CURLOPT_HTTPHEADER     => ['Accept-Language: es-CO,es;q=0.9'],
]);
$html = curl_exec($ch);
$curlOk = ($html !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200);
curl_close($ch);

$resultado = [
    'success' => false,
    'termino' => $termino,
    'videos'  => [],
];

if ($curlOk) {
    // Cada resultado de búsqueda viene como un bloque "videoRenderer" con su videoId y título
    if (preg_match_all('/"videoRenderer":\{"videoId":"([a-zA-Z0-9_-]{11})".*?"title":\{"runs":\[\{"text":"([^"]*)"/s', $html, $matches, PREG_SET_ORDER)) {
        $vistos = [];
        foreach ($matches as $m) {
            $id = $m[1];
            if (isset($vistos[$id])) continue; // evitar duplicados
            $vistos[$id] = true;

            $resultado['videos'][] = [
                'videoId' => $id,
                'titulo'  => json_decode('"' . $m[2] . '"'),
                'thumb'   => 'https://img.youtube.com/vi/' . $id . '/mqdefault.jpg',
            ];
            if (count($resultado['videos']) >= 6) break;
        }
        $resultado['success'] = count($resultado['videos']) > 0;
    }
}

if ($resultado['success']) {
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
    if (is_dir($cacheDir)) @file_put_contents($cacheArchivo, json_encode($resultado, JSON_UNESCAPED_UNICODE));
}

responder($resultado);
