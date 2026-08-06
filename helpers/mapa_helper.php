<?php
/**
 * helpers/mapa_helper.php
 * ------------------------------------------------------------------
 * Funciones compartidas entre las vistas del mapa (index.php,
 * emergencias.php) y la API del asistente de rutas / chat, para que
 * las coordenadas "de respaldo" (cuando un registro no tiene
 * latitud/longitud real) se calculen siempre de la MISMA forma en
 * todo el sitio.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/SitioTuristico.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Emergencia.php';
require_once __DIR__ . '/../models/Transporte.php';

/** Construye el listado completo de puntos del mapa (misma lógica que views/index.php) */
function obtenerPuntosMapa() {
    $puntos = [];

    foreach ((new Hotel())->getAll(['estado' => 'activo']) as $h) {
        $lat = $h['latitud']  ?? null;
        $lng = $h['longitud'] ?? null;
        $puntos[] = [
            'id'     => (int)$h['id'],
            'tipo'   => 'hotel',
            'nombre' => $h['nombre'],
            'dir'    => $h['direccion'] ?? '',
            'cat'    => $h['categoria'] ?? '',
            'lat'    => $lat ? (float)$lat : (4.3025 + (crc32($h['nombre']) % 100) / 5000),
            'lng'    => $lng ? (float)$lng : (-74.7987 + (crc32($h['nombre'] . 'x') % 100) / 5000),
            'url'    => 'hotel_detalle.php?id=' . (int)$h['id'],
            'extra'  => ($h['precio_noche'] ?? 0) > 0 ? 'Desde $' . number_format($h['precio_noche'], 0, ',', '.') . ' / noche' : '',
        ];
    }

    foreach ((new SitioTuristico())->getAll(['estado' => 'activo']) as $s) {
        $puntos[] = [
            'id'     => (int)$s['id'],
            'tipo'   => 'sitio',
            'nombre' => $s['nombre'],
            'dir'    => $s['ciudad'] ?? 'Girardot',
            'cat'    => $s['tipo'] ?? '',
            'lat'    => 4.3025 + (crc32($s['nombre']) % 150) / 5000,
            'lng'    => -74.7987 + (crc32($s['nombre'] . 'y') % 150) / 5000,
            'url'    => 'sitio_detalle.php?id=' . (int)$s['id'],
            'extra'  => ($s['costo_entrada'] ?? 0) > 0 ? 'Entrada $' . number_format($s['costo_entrada'], 0, ',', '.') : 'Entrada gratis',
        ];
    }

    foreach ((new Evento())->getAll(['estado' => 'activo']) as $ev) {
        $puntos[] = [
            'id'     => (int)$ev['id'],
            'tipo'   => 'evento',
            'nombre' => $ev['titulo'],
            'dir'    => trim(($ev['ubicacion'] ?? '') . ', ' . ($ev['ciudad'] ?? 'Girardot'), ', '),
            'cat'    => $ev['categoria'] ?? '',
            'lat'    => 4.3025 + (crc32($ev['titulo']) % 120) / 5000,
            'lng'    => -74.7987 + (crc32($ev['titulo'] . 'e') % 120) / 5000,
            'url'    => 'evento_detalle.php?id=' . (int)$ev['id'],
            'extra'  => !empty($ev['fecha_evento']) ? 'Fecha: ' . $ev['fecha_evento'] : '',
        ];
    }

    foreach ((new Transporte())->getAll(['estado' => 'activo']) as $t) {
        $puntos[] = [
            'id'     => (int)$t['id'],
            'tipo'   => 'transporte',
            'nombre' => $t['empresa'],
            'dir'    => trim(($t['origen'] ?? '') . ' → ' . ($t['destino'] ?? '')),
            'cat'    => $t['tipo'] ?? '',
            'lat'    => 4.3025 + (crc32($t['empresa'] . $t['id']) % 130) / 5000,
            'lng'    => -74.7987 + (crc32($t['empresa'] . $t['id'] . 't') % 130) / 5000,
            'url'    => 'transporte_detalle.php?id=' . (int)$t['id'],
            'extra'  => ($t['precio_aproximado'] ?? 0) > 0 ? 'Aprox. $' . number_format($t['precio_aproximado'], 0, ',', '.') : '',
            'frecuencia' => $t['frecuencia'] ?? '',
        ];
    }

    foreach ((new Emergencia())->getAll() as $em) {
        $cats = Emergencia::CATEGORIAS;
        $cat  = $cats[$em['categoria']] ?? ['label' => $em['categoria']];
        $puntos[] = [
            'id'     => (int)$em['id'],
            'tipo'   => 'emergencia',
            'subtipo'=> $em['categoria'],
            'nombre' => $em['nombre'],
            'dir'    => $em['direccion'] ?? '',
            'cat'    => $cat['label'],
            'lat'    => $em['latitud']  ? (float)$em['latitud']  : (4.3025 + (crc32($em['nombre']) % 80) / 5000),
            'lng'    => $em['longitud'] ? (float)$em['longitud'] : (-74.7987 + (crc32($em['nombre'] . 'z') % 80) / 5000),
            'extra'  => $em['telefono'] ?? '',
        ];
    }

    return $puntos;
}

/** Quita muletillas comunes de una frase ("quiero ir a", "cómo llego al", etc.) */
function limpiarFraseBusqueda($texto) {
    $muletillas = [
        'quiero ir a', 'quiero ir al', 'quiero llegar a', 'quiero llegar al',
        'como llego a', 'cómo llego a', 'como llego al', 'cómo llego al',
        'como llegar a', 'cómo llegar a', 'como llegar al', 'cómo llegar al',
        'llevame a', 'llévame a', 'llevame al', 'llévame al',
        'necesito ir a', 'necesito llegar a', 'necesito llegar al',
        'donde queda', 'dónde queda', 'donde esta', 'dónde está',
        'quiero ir', 'ir a', 'ir al', 'voy a', 'voy al', 'hacia el', 'hacia la', 'hacia',
    ];
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    usort($muletillas, function ($a, $b) { return mb_strlen($b) - mb_strlen($a); });
    foreach ($muletillas as $m) {
        $texto = str_ireplace($m, '', $texto);
    }
    return trim(preg_replace('/\s+/', ' ', $texto));
}

/**
 * Busca destinos (sitios, hoteles, eventos) que coincidan con el texto libre del usuario.
 * Devuelve los mejores resultados ordenados por relevancia.
 */
function buscarDestinos($textoUsuario, $limite = 5) {
    $consulta = limpiarFraseBusqueda($textoUsuario);
    if ($consulta === '') return [];

    $puntos = obtenerPuntosMapa();
    $resultados = [];

    foreach ($puntos as $p) {
        // El asistente de "cómo llegar" solo aplica a destinos con ubicación fija
        if ($p['tipo'] === 'transporte') continue;

        $nombre = mb_strtolower($p['nombre'], 'UTF-8');
        $cat    = mb_strtolower($p['cat'] ?? '', 'UTF-8');
        $dir    = mb_strtolower($p['dir'] ?? '', 'UTF-8');

        $puntaje = 0;
        if ($nombre === $consulta) $puntaje += 100;
        if (strpos($nombre, $consulta) !== false) $puntaje += 60;
        if (strpos($consulta, $nombre) !== false) $puntaje += 40;
        if ($cat !== '' && strpos($cat, $consulta) !== false) $puntaje += 50;
        if ($cat !== '' && strpos($consulta, $cat) !== false) $puntaje += 50;
        if ($dir !== '' && strpos($dir, $consulta) !== false) $puntaje += 15;

        // Coincidencia palabra por palabra
        foreach (preg_split('/\s+/', $consulta) as $palabra) {
            if (mb_strlen($palabra, 'UTF-8') < 3) continue;
            if (strpos($nombre, $palabra) !== false) $puntaje += 10;
            if (strpos($cat, $palabra) !== false) $puntaje += 8;
        }

        if ($puntaje > 0) {
            $p['_puntaje'] = $puntaje;
            $resultados[] = $p;
        }
    }

    usort($resultados, function ($a, $b) { return $b['_puntaje'] - $a['_puntaje']; });
    return array_slice($resultados, 0, $limite);
}

/** Devuelve las opciones de transporte activas, para sugerirlas al usuario */
function obtenerOpcionesTransporte() {
    $opciones = [];
    foreach ((new Transporte())->getAll(['estado' => 'activo']) as $t) {
        $opciones[] = [
            'tipo'        => $t['tipo'],
            'empresa'     => $t['empresa'],
            'precio'      => ($t['precio_aproximado'] ?? 0) > 0 ? (float)$t['precio_aproximado'] : null,
            'frecuencia'  => $t['frecuencia'] ?? '',
            'telefono'    => $t['telefono'] ?? '',
            'url'         => 'transporte_detalle.php?id=' . (int)$t['id'],
        ];
    }
    return $opciones;
}
