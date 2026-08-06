<?php
/**
 * api/canal_video.php
 * ------------------------------------------------------------------
 * Devuelve el ID del video más reciente del canal de YouTube del
 * podcast "Zona Origen" para incrustarlo en el panel flotante.
 *
 * No usa la API oficial de YouTube (no requiere API key): obtiene la
 * página pública del canal y extrae el primer videoId que aparece.
 * El resultado se guarda en caché por 1 hora para no golpear YouTube
 * en cada carga de página y responder más rápido.
 *
 * Si en algún momento se cambia de canal o se prefiere fijar un
 * video específico, basta con editar $canalUrl / $videoForzado abajo.
 * ------------------------------------------------------------------
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ── Configuración ──────────────────────────────────────────────────
$canalHandle   = '@ZonaOrigen2026';
$canalUrl      = 'https://www.youtube.com/' . $canalHandle . '/videos';
$videoForzado  = null; // Pega aquí la URL completa del video (o solo el ID) para fijarlo como episodio principal
$cacheArchivo  = __DIR__ . '/../cache/canal_video_cache.json';
$cacheSegundos = 3600; // 1 hora

function responder($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Acepta youtube.com/watch?v=ID, youtu.be/ID, youtube.com/embed/ID o el ID solo */
function extraerVideoId($valor) {
    if (!$valor) return null;
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $valor)) return $valor;
    if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $valor, $m)) return $m[1];
    if (preg_match('#youtu\.be/([a-zA-Z0-9_-]{11})#', $valor, $m)) return $m[1];
    if (preg_match('#/embed/([a-zA-Z0-9_-]{11})#', $valor, $m)) return $m[1];
    if (preg_match('#/shorts/([a-zA-Z0-9_-]{11})#', $valor, $m)) return $m[1];
    return null;
}

$videoForzadoId = extraerVideoId($videoForzado);

// ── Video fijado manualmente (si se configuró) ────────────────────
if ($videoForzadoId) {
    responder([
        'success'      => true,
        'videoId'      => $videoForzadoId,
        'titulo'       => null,
        'canalNombre'  => 'Zona Origen',
        'fuente'       => 'forzado',
    ]);
}

// ── Revisar caché ──────────────────────────────────────────────────
if (is_file($cacheArchivo)) {
    $cache = json_decode(file_get_contents($cacheArchivo), true);
    if ($cache && (time() - ($cache['ts'] ?? 0)) < $cacheSegundos) {
        unset($cache['ts']);
        $cache['fuente'] = 'cache';
        responder($cache);
    }
}

// ── Descargar la página pública del canal ─────────────────────────
$ch = curl_init($canalUrl);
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
    'success'     => false,
    'videoId'     => null,
    'titulo'      => null,
    'canalNombre' => 'Zona Origen',
    'fuente'      => 'sin_datos',
];

if ($curlOk) {
    // Buscamos el primer bloque "videoRenderer" con su videoId y título juntos,
    // así evitamos que el título de otro video se cruce con este videoId.
    if (preg_match('/"videoRenderer":\{"videoId":"([a-zA-Z0-9_-]{11})".*?"title":\{"runs":\[\{"text":"([^"]*)"/s', $html, $mv)) {
        $resultado['success'] = true;
        $resultado['videoId'] = $mv[1];
        $resultado['titulo']  = json_decode('"' . $mv[2] . '"'); // decodifica \u00e1 etc.
        $resultado['fuente']  = 'youtube';
    } elseif (preg_match('/"videoId":"([a-zA-Z0-9_-]{11})"/', $html, $m)) {
        $resultado['success'] = true;
        $resultado['videoId'] = $m[1];
        $resultado['fuente']  = 'youtube';
    }
    // Nombre real del canal (og:title) si se puede leer
    if (preg_match('/<meta property="og:title" content="([^"]+)"/', $html, $mt)) {
        $resultado['canalNombre'] = html_entity_decode($mt[1], ENT_QUOTES, 'UTF-8');
    }
}

// ── Guardar en caché (si se pudo escribir) ────────────────────────
if ($resultado['success']) {
    $dirCache = dirname($cacheArchivo);
    if (!is_dir($dirCache)) {
        @mkdir($dirCache, 0775, true);
    }
    if (is_dir($dirCache)) {
        $paraGuardar = $resultado;
        $paraGuardar['ts'] = time();
        @file_put_contents($cacheArchivo, json_encode($paraGuardar, JSON_UNESCAPED_UNICODE));
    }
}

responder($resultado);
