<?php
/**
 * api/asistente_ruta.php
 * ------------------------------------------------------------------
 * API del "Asistente de Rutas" de Yakü.
 *
 * Recibe la ubicación del usuario (lat/lng, normalmente obtenida por
 * geolocalización del navegador) y la ubicación de un destino
 * (un hotel, sitio turístico, evento, transporte o punto de
 * emergencia dentro de Girardot) y devuelve una ruta real calculada
 * por OSRM (Open Source Routing Machine, gratuito), junto con
 * instrucciones paso a paso en español.
 *
 * USO (GET o POST, ambos con los mismos parámetros):
 *   origen_lat     (float, requerido)  Latitud del usuario
 *   origen_lng     (float, requerido)  Longitud del usuario
 *   destino_lat    (float, requerido)  Latitud del destino
 *   destino_lng    (float, requerido)  Longitud del destino
 *   destino_nombre (string, opcional)  Nombre a mostrar en la respuesta
 *   perfil         (string, opcional)  driving | walking | cycling (default: driving)
 *
 * RESPUESTA JSON:
 *   {
 *     "success": true,
 *     "destino_nombre": "Hotel Bachue",
 *     "distancia_km": 3.42,
 *     "duracion_min": 9,
 *     "ruta": [[lat,lng], [lat,lng], ...],
 *     "pasos": [
 *        {"instruccion": "Gira a la derecha por Calle 18", "distancia_m": 120},
 *        ...
 *     ]
 *   }
 * ------------------------------------------------------------------
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// Acepta parámetros por GET o por POST (JSON o form-data)
$input = $_GET;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        $input = array_merge($input, $json);
    } else {
        $input = array_merge($input, $_POST);
    }
}

function responder($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Validación de parámetros ──────────────────────────────────────
$origen_lat  = isset($input['origen_lat'])  ? (float)$input['origen_lat']  : null;
$origen_lng  = isset($input['origen_lng'])  ? (float)$input['origen_lng']  : null;
$destino_lat = isset($input['destino_lat']) ? (float)$input['destino_lat'] : null;
$destino_lng = isset($input['destino_lng']) ? (float)$input['destino_lng'] : null;
$destino_nombre = isset($input['destino_nombre']) ? trim($input['destino_nombre']) : 'tu destino';

$perfilesValidos = ['driving', 'walking', 'cycling'];
$perfil = in_array($input['perfil'] ?? '', $perfilesValidos) ? $input['perfil'] : 'driving';

if ($origen_lat === null || $origen_lng === null || $destino_lat === null || $destino_lng === null) {
    responder([
        'success' => false,
        'error'   => 'Faltan coordenadas. Se requieren origen_lat, origen_lng, destino_lat y destino_lng.'
    ], 400);
}

// ── Llamada a OSRM (servidor público y gratuito) ──────────────────
$osrmUrl = sprintf(
    'https://router.project-osrm.org/route/v1/%s/%F,%F;%F,%F?overview=full&geometries=geojson&steps=true',
    $perfil, $origen_lng, $origen_lat, $destino_lng, $destino_lat
);

$ch = curl_init($osrmUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_USERAGENT      => 'Yaku-Asistente/1.0',
]);
$respuesta = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($respuesta === false) {
    responder([
        'success' => false,
        'error'   => 'No se pudo contactar el servicio de rutas. ' . $curlError
    ], 502);
}

$osrm = json_decode($respuesta, true);

if (!$osrm || ($osrm['code'] ?? '') !== 'Ok' || empty($osrm['routes'][0])) {
    responder([
        'success' => false,
        'error'   => 'No se encontró una ruta entre tu ubicación y ' . $destino_nombre . '.'
    ], 404);
}

$ruta  = $osrm['routes'][0];
$pasosOsrm = $ruta['legs'][0]['steps'] ?? [];

// ── Traducir instrucciones de OSRM a español ──────────────────────
function traducirPaso($paso) {
    $tipo     = $paso['maneuver']['type']     ?? 'continue';
    $modifier = $paso['maneuver']['modifier'] ?? '';
    $calle    = trim($paso['name'] ?? '');
    $porCalle = $calle !== '' ? ' por ' . $calle : '';

    $frases = [
        'depart'      => 'Inicia tu recorrido' . $porCalle,
        'arrive'      => 'Has llegado a tu destino',
        'turn'        => 'Gira' . traducirModificador($modifier) . $porCalle,
        'new name'    => 'Continúa' . $porCalle,
        'continue'    => 'Continúa derecho' . $porCalle,
        'merge'       => 'Incorpórate' . $porCalle,
        'on ramp'     => 'Toma la rampa' . $porCalle,
        'off ramp'    => 'Toma la salida' . $porCalle,
        'fork'        => 'Mantente' . traducirModificador($modifier) . ' en la bifurcación',
        'roundabout'  => 'Toma la rotonda y continúa' . $porCalle,
        'rotary'      => 'Toma la glorieta y continúa' . $porCalle,
        'end of road' => 'Al final de la vía, gira' . traducirModificador($modifier) . $porCalle,
    ];

    return $frases[$tipo] ?? ('Continúa' . $porCalle);
}

function traducirModificador($modifier) {
    $map = [
        'left'        => ' a la izquierda',
        'right'       => ' a la derecha',
        'slight left'  => ' levemente a la izquierda',
        'slight right' => ' levemente a la derecha',
        'sharp left'   => ' fuertemente a la izquierda',
        'sharp right'  => ' fuertemente a la derecha',
        'straight'    => ' y sigue recto',
        'uturn'       => ' en U (cambio de sentido)',
    ];
    return $map[$modifier] ?? '';
}

$pasosTraducidos = [];
foreach ($pasosOsrm as $p) {
    $pasosTraducidos[] = [
        'instruccion'  => traducirPaso($p),
        'distancia_m'  => round($p['distance'] ?? 0),
    ];
}

// ── Geometría de la ruta (GeoJSON [lng,lat] → Leaflet [lat,lng]) ──
$coordenadas = $ruta['geometry']['coordinates'] ?? [];
$rutaLatLng = array_map(function ($c) {
    return [$c[1], $c[0]];
}, $coordenadas);

responder([
    'success'        => true,
    'destino_nombre' => $destino_nombre,
    'perfil'         => $perfil,
    'distancia_km'   => round(($ruta['distance'] ?? 0) / 1000, 2),
    'duracion_min'   => round(($ruta['duration'] ?? 0) / 60),
    'ruta'           => $rutaLatLng,
    'pasos'          => $pasosTraducidos,
]);
