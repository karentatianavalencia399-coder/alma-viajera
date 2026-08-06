<?php
/**
 * api/asistente_buscar.php
 * ------------------------------------------------------------------
 * Motor de búsqueda del "Asistente conversacional" de Yakü.
 *
 * El usuario escribe algo como "quiero ir al parque" y este endpoint
 * interpreta el texto (quitando muletillas), lo compara contra los
 * hoteles, sitios turísticos y eventos activos, y devuelve los
 * mejores candidatos junto con las opciones de transporte disponibles
 * en la ciudad para que el usuario elija cuál le sirve.
 *
 * NOTA: la coincidencia es por palabras clave (nombre, tipo, ciudad),
 * no es un modelo de lenguaje. Funciona bien para frases como
 * "el parque", "un hotel económico", "el museo", "el festival del río".
 *
 * USO (GET):
 *   mensaje  (string, requerido)  Texto libre del usuario
 *
 * RESPUESTA JSON:
 *   {
 *     "success": true,
 *     "consulta_interpretada": "parque",
 *     "coincidencias": [
 *        {"tipo":"sitio","id":8,"nombre":"Parque las olas","dir":"Girardot Cundinamarca","lat":..,"lng":..,"extra":"Entrada $30.000","url":"sitio_detalle.php?id=8"},
 *        ...
 *     ],
 *     "transporte": [
 *        {"tipo":"bus","empresa":"Transportes Rápido","precio":5000,"frecuencia":"Cada 20 minutos","url":"transporte_detalle.php?id=1"},
 *        ...
 *     ]
 *   }
 * ------------------------------------------------------------------
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../helpers/mapa_helper.php';

$mensaje = trim($_GET['mensaje'] ?? $_POST['mensaje'] ?? '');

if ($mensaje === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Escribe a dónde quieres ir.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$coincidencias = buscarDestinos($mensaje, 5);
$consultaInterpretada = limpiarFraseBusqueda($mensaje);

// Limpiamos el campo interno de puntaje antes de responder
$coincidencias = array_map(function ($c) {
    unset($c['_puntaje']);
    return $c;
}, $coincidencias);

echo json_encode([
    'success'                => true,
    'consulta_interpretada'  => $consultaInterpretada,
    'coincidencias'          => $coincidencias,
    'transporte'             => obtenerOpcionesTransporte(),
], JSON_UNESCAPED_UNICODE);
