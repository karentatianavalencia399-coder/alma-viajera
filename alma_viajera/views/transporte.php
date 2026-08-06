<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Transporte.php';
require_once __DIR__ . '/../models/Resena.php';

// Inicializar modelos
$transporteModel = new Transporte();
$resenaModel = new Resena();

// Cargar transportes desde la base de datos
$transportes_db = $transporteModel->getAll();

// Transformar los datos de la base de datos al formato esperado por la página pública
$transportes = [];

foreach ($transportes_db as $transporte) {
    // Obtener calificaciones del transporte
    $calificacion = obtenerCalificacionTransporte($transporte['id'], $resenaModel);
    $reseñasTransporte = obtenerReseñasTransporte($transporte['id'], $resenaModel);
    
    // Transformar al formato esperado
    $transporte_transformado = [
        'id' => $transporte['id'],
        'nombre' => $transporte['empresa'],
        'tipo' => ucfirst($transporte['tipo']),
        'descripcion' => $transporte['descripcion'] ?? '',
        'origen' => 'Girardot', // Valor por defecto
        'destino' => 'Varios destinos', // Valor por defecto
        'duracion' => 60, // Valor por defecto (1 hora)
        'capacidad' => 10, // Valor por defecto
        'frecuencia' => 'Diario', // Valor por defecto
        'precio' => $transporte['precio_aproximado'] ?? 0,
        'tipo_precio' => 'por persona',
        'empresa' => $transporte['empresa'],
        'telefono' => $transporte['telefono'] ?? '',
        'email' => '',
        'calificacion' => $calificacion['promedio'] ?? 4.0,
        'total_reseñas' => $calificacion['total'] ?? 0,
        'activo' => true,
        'reseñas' => $reseñasTransporte,
        'horarios' => []
    ];
    
    // Crear horarios de ejemplo
    $horarios = [
        ['salida' => '08:00', 'dias' => 'Lun - Vie', 'disponible' => true],
        ['salida' => '10:00', 'dias' => 'Lun - Vie', 'disponible' => true],
        ['salida' => '14:00', 'dias' => 'Lun - Vie', 'disponible' => true],
        ['salida' => '16:00', 'dias' => 'Sáb - Dom', 'disponible' => true],
        ['salida' => '18:00', 'dias' => 'Sáb - Dom', 'disponible' => true]
    ];
    
    $transporte_transformado['horarios'] = $horarios;
    
    $transportes[] = $transporte_transformado;
}

// Si no hay opciones de transporte, mostrar mensaje
$no_transportes = empty($transportes);

// Función para obtener calificación promedio de un transporte
function obtenerCalificacionTransporte($transporte_id, $resenaModel) {
    $reseñas = $resenaModel->getByReferencia('transporte', $transporte_id);
    if (empty($reseñas)) {
        return ['promedio' => 0, 'total' => 0];
    }
    
    $suma = 0;
    foreach ($reseñas as $reseña) {
        $suma += $reseña['calificacion'];
    }
    
    return [
        'promedio' => round($suma / count($reseñas), 1),
        'total' => count($reseñas)
    ];
}

// Función para obtener reseñas de un transporte
function obtenerReseñasTransporte($transporte_id, $resenaModel) {
    return $resenaModel->getByReferencia('transporte', $transporte_id);
}

// Función para formatear precio (versión más compacta)
function formatearPrecio($precio, $tipo = '') {
    if ($precio == 0) {
        return 'Consultar';
    }
    $formateado = '$' . number_format($precio, 0, ',', '.');
    if (!empty($tipo)) {
        // Versión más compacta: solo el tipo abreviado
        $abreviado = '';
        switch($tipo) {
            case 'por persona': $abreviado = '/pers'; break;
            case 'por km': $abreviado = '/km'; break;
            case 'por hora': $abreviado = '/h'; break;
            case 'por viaje': $abreviado = '/viaje'; break;
            case 'por día': $abreviado = '/día'; break;
            default: $abreviado = '';
        }
        if ($abreviado) {
            $formateado .= '<small style="font-size:0.7rem; font-weight:normal;"> ' . $abreviado . '</small>';
        }
    }
    return $formateado;
}

// Función para formatear duración
function formatearDuracion($minutos) {
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    
    if ($horas > 0 && $mins > 0) {
        return $horas . 'h ' . $mins . 'm';
    } elseif ($horas > 0) {
        return $horas . 'h';
    } else {
        return $mins . 'm';
    }
}

// Obtener tipos de transporte únicos para el filtro
$tipos = [];
foreach ($transportes as $transporte) {
    if (!in_array($transporte['tipo'], $tipos)) {
        $tipos[] = $transporte['tipo'];
    }
}
sort($tipos);

// Obtener ciudades de origen únicas para el filtro (fijas para esta vista)
$origenes = ['Girardot'];

// Obtener ciudades de destino únicas para el filtro (simuladas)
$destinos = ['Terminal', 'Centro', 'Malecón', 'Peñalisa', 'Puerto', 'Laguna', 'Municipios cercanos'];
sort($destinos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Transporte y Viajes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #0dcaf0;
            --accent-color: #ff6b6b;
            --light-blue: #e3f2fd;
            --dark-blue: #0b5ed7;
            --gradient-primary: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            --gradient-secondary: linear-gradient(135deg, #0dcaf0 0%, #0bb2d4 100%);
            --gradient-accent: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            --gradient-transporte: linear-gradient(135deg, #20c997 0%, #198754 100%);
            --shadow-light: 0 3px 10px rgba(0, 0, 0, 0.05);
            --shadow-medium: 0 5px 20px rgba(0, 0, 0, 0.1);
            --shadow-heavy: 0 10px 30px rgba(0, 0, 0, 0.15);
            --transition-smooth: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            z-index: -1;
        }

        /* Header Styles */
        .main-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--secondary-color);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-link {
            text-decoration: none;
        }

        .logo-text {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 25px;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-links a:hover {
            background: var(--light-blue);
            color: var(--primary-color);
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: var(--gradient-primary);
            color: white;
        }

        .user-status {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 20px;
            background: var(--light-blue);
            border-radius: 25px;
            border: 2px solid var(--primary-color);
        }

        .user-status i {
            color: var(--primary-color);
            font-size: 1.2rem;
        }

        .user-status span {
            font-weight: 600;
            color: var(--primary-color);
        }

        /* Main Content */
        .transporte-container {
            max-width: 1300px;
            margin: 20px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }

        .transporte-header {
            background: var(--gradient-transporte);
            color: white;
            padding: 30px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .transporte-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
            opacity: 0.3;
        }

        .transporte-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }

        .transporte-header p {
            font-size: 1.1rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto 20px;
            line-height: 1.6;
        }

        .search-filters {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 15px 20px;
            border-radius: 20px;
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 150px;
        }

        .filter-group label {
            font-weight: 600;
            font-size: 0.8rem;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }

        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border-radius: 10px;
            border: none;
            background: white;
            font-size: 0.9rem;
            transition: var(--transition-smooth);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        .btn-search {
            background: white;
            color: var(--primary-color);
            border: none;
            padding: 8px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 19px;
            font-size: 0.9rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-search:hover {
            background: var(--light-blue);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .transporte-content {
            padding: 25px;
            background: #f8fafc;
            position: relative;
        }

        .transporte-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-primary);
        }

        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .results-count {
            font-size: 1rem;
            color: #495057;
        }

        .results-count span {
            font-weight: 700;
            color: var(--primary-color);
        }

        .sort-options {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .sort-options label {
            font-size: 0.9rem;
        }

        .sort-options select {
            padding: 6px 10px;
            border-radius: 8px;
            border: 2px solid #dee2e6;
            background: white;
            font-size: 0.85rem;
        }

        .transporte-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .transporte-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .transporte-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-medium);
        }

        .transporte-header-card {
            background: var(--gradient-transporte);
            padding: 20px 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-bottom: 3px solid var(--primary-color);
        }

        .transporte-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .transporte-body {
            padding: 20px;
            text-align: center;
        }

        .transporte-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 20px;
            line-height: 1.4;
        }

        .transporte-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-transporte {
            flex: 1;
            padding: 10px 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .btn-details {
            background: var(--light-blue);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        .btn-details:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }

        .btn-review {
            background: var(--gradient-accent);
            color: white;
            border: none;
        }

        .btn-review:hover {
            background: var(--gradient-primary);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
        }

        .no-transportes {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }

        .no-transportes i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 15px;
        }

        .no-transportes h3 {
            color: #495057;
            margin-bottom: 10px;
            font-size: 1.5rem;
        }

        .no-transportes p {
            color: #6c757d;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.6;
            font-size: 0.9rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 900px;
            width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-heavy);
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .modal-header h2 {
            color: var(--primary-color);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close {
            font-size: 2rem;
            color: #6c757d;
            cursor: pointer;
            transition: var(--transition-smooth);
        }

        .modal-close:hover {
            color: var(--accent-color);
            transform: rotate(90deg);
        }

        .modal-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .modal-left {
            background: var(--light-blue);
            border-radius: 15px;
            padding: 20px;
        }

        .modal-image {
            width: 100%;
            height: 200px;
            border-radius: 15px;
            margin-bottom: 20px;
            overflow: hidden;
            background: var(--gradient-transporte);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }

        .modal-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .modal-info-item {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow-light);
        }

        .modal-info-icon {
            width: 45px;
            height: 45px;
            background: var(--light-blue);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1.3rem;
        }

        .modal-info-text {
            flex: 1;
        }

        .modal-info-text strong {
            display: block;
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 3px;
        }

        .modal-info-text span {
            font-size: 1rem;
            color: #212529;
            font-weight: 600;
        }

        .modal-right {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--shadow-light);
        }

        .modal-section-title {
            color: var(--primary-color);
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-description {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            line-height: 1.7;
            color: #495057;
        }

        .modal-horarios {
            margin-bottom: 20px;
        }

        .modal-horario-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .modal-horario-time {
            font-weight: 700;
            color: var(--primary-color);
            min-width: 80px;
        }

        .modal-horario-days {
            color: #495057;
            flex: 1;
        }

        .modal-horario-badge {
            background: #28a745;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        .modal-reviews {
            margin-top: 20px;
        }

        .modal-review-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .modal-review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .modal-review-user {
            font-weight: 600;
            color: var(--primary-color);
        }

        .modal-review-stars {
            color: #ffc107;
        }

        .modal-review-comment {
            color: #495057;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .modal-review-date {
            text-align: right;
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 10px;
        }

        .modal-no-reviews {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 10px;
            color: #6c757d;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .modal-btn {
            flex: 1;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
        }

        .modal-btn-primary {
            background: var(--gradient-primary);
            color: white;
        }

        .modal-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .modal-btn-success {
            background: var(--gradient-accent);
            color: white;
        }

        .modal-btn-success:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        /* Modal de reseña */
        .review-modal {
            max-width: 600px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 600;
        }

        .form-group select,
        .form-group textarea,
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition-smooth);
        }

        .form-group select:focus,
        .form-group textarea:focus,
        .form-group input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .rating-input {
            display: flex;
            gap: 10px;
            justify-content: center;
            font-size: 2rem;
            color: #ffc107;
            margin-bottom: 20px;
        }

        .rating-star {
            cursor: pointer;
            transition: var(--transition-smooth);
        }

        .rating-star:hover {
            transform: scale(1.2);
        }

        /* Modal de Registro */
        .registro-modal-content {
            max-width: 450px;
            text-align: center;
        }

        .registro-icon {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .registro-titulo {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }

        .registro-descripcion {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .registro-botones {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
        }

        .registro-btn {
            flex: 1;
            padding: 14px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            text-decoration: none;
            font-size: 1rem;
            max-width: 180px;
        }

        .registro-btn-primary {
            background: var(--gradient-primary);
            color: white;
        }

        .registro-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .registro-btn-success {
            background: var(--gradient-accent);
            color: white;
        }

        .registro-btn-success:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .registro-close {
            position: absolute;
            top: 20px;
            right: 25px;
            font-size: 2rem;
            color: #6c757d;
            cursor: pointer;
            transition: var(--transition-smooth);
        }

        .registro-close:hover {
            color: var(--accent-color);
            transform: rotate(90deg);
        }

        /* Footer Styles */
        .main-footer {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 50px 0 25px;
            margin-top: 40px;
            position: relative;
            overflow: hidden;
        }

        .main-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-primary);
        }

        .footer-container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 30px;
        }

        .footer-section h3 {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: var(--secondary-color);
            font-family: 'Montserrat', sans-serif;
            position: relative;
            padding-bottom: 8px;
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 40px;
            height: 3px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .footer-section p {
            color: #b0b7c3;
            line-height: 1.6;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: #b0b7c3;
            text-decoration: none;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .footer-links a:hover {
            color: var(--secondary-color);
            transform: translateX(5px);
        }

        .footer-social {
            display: flex;
            gap: 12px;
            margin-top: 15px;
        }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            font-size: 1rem;
            transition: var(--transition-smooth);
        }

        .footer-social a:hover {
            background: var(--secondary-color);
            transform: translateY(-5px);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #b0b7c3;
            font-size: 0.9rem;
        }

        .contact-item i {
            color: var(--secondary-color);
            font-size: 1rem;
            width: 20px;
        }

        .footer-bottom {
            max-width: 1300px;
            margin: 30px auto 0;
            padding: 20px 25px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: #b0b7c3;
            font-size: 0.85rem;
        }

        .footer-disclaimer {
            font-size: 0.75rem;
            color: #8a93a7;
            font-style: italic;
        }

        /* Animations */
        @keyframes containerEntrance {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes titleGlow {
            from {
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            }
            to {
                text-shadow: 2px 2px 8px rgba(255, 255, 255, 0.3), 0 0 15px rgba(255, 255, 255, 0.2);
            }
        }

        /* Media Queries */
        @media (max-width: 1200px) {
            .transporte-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .transporte-header h1 {
                font-size: 2.2rem;
            }
            
            .transporte-content {
                padding: 20px;
            }
            
            .search-filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .btn-search {
                margin-top: 10px;
            }
            
            .header-container {
                flex-direction: column;
                gap: 15px;
                padding: 12px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
            
            .nav-links a {
                padding: 8px 15px;
                font-size: 0.9rem;
            }
            
            .modal-body {
                grid-template-columns: 1fr;
            }
            
            .registro-botones {
                flex-direction: column;
                align-items: center;
            }
            
            .registro-btn {
                max-width: 100%;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 0;
            }
            
            .transporte-header {
                padding: 25px 20px;
            }
            
            .transporte-header h1 {
                font-size: 1.8rem;
            }
            
            .transporte-header p {
                font-size: 1rem;
            }
            
            .transporte-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .transporte-card {
                max-width: 100%;
            }
            
            .results-info {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .transporte-actions {
                flex-direction: column;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .modal-content {
                padding: 20px;
            }
            
            .modal-header h2 {
                font-size: 1.5rem;
            }
            
            .modal-close {
                font-size: 1.5rem;
            }
            
            .registro-icon {
                font-size: 3rem;
            }
            
            .registro-titulo {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .transporte-header-card {
                padding: 15px;
            }
            
            .transporte-icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }
            
            .btn-search {
                width: 100%;
                justify-content: center;
            }
            
            .modal-image {
                height: 150px;
            }
            
            .modal-info-item {
                padding: 12px;
            }
            
            .modal-info-icon {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .modal-info-text span {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo-container">
                <a href="../index.php" class="logo-link">
                    <div class="logo-text">Alma Viajera</div>
                </a>
            </div>
            
            <nav class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="hoteles.php">
                    <i class="fas fa-hotel"></i> Hoteles
                </a>
                <a href="sitios_turisticos.php">
                    <i class="fas fa-map-marked-alt"></i> Sitios Turísticos
                </a>
                <a href="eventos.php">
                    <i class="fas fa-calendar-alt"></i> Eventos
                </a>
                <a href="transporte.php" class="active">
                    <i class="fas fa-route"></i> Transporte
                </a>
            </nav>
            
            <div class="user-status">
                <i class="fas fa-user-clock"></i>
                <span>Modo Invitado</span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="transporte-container">
        <div class="transporte-header">
            <h1>Transporte y Viajes</h1>
            <p>Planifica tus viajes con las mejores opciones de transporte. Buses, taxis, alquiler de vehículos y más para moverte por Girardot y sus alrededores.</p>
            
            <div class="search-filters">
                <div class="filter-group">
                    <label for="tipo"><i class="fas fa-bus"></i> Tipo</label>
                    <select id="tipo">
                        <option value="">Todos</option>
                        <?php foreach ($tipos as $tipo): ?>
                            <option value="<?php echo htmlspecialchars($tipo); ?>"><?php echo htmlspecialchars($tipo); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="origen"><i class="fas fa-map-marker-alt"></i> Origen</label>
                    <select id="origen">
                        <option value="">Todos</option>
                        <?php foreach ($origenes as $origen): ?>
                            <option value="<?php echo htmlspecialchars($origen); ?>"><?php echo htmlspecialchars($origen); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="destino"><i class="fas fa-flag-checkered"></i> Destino</label>
                    <select id="destino">
                        <option value="">Todos</option>
                        <?php foreach ($destinos as $destino): ?>
                            <option value="<?php echo htmlspecialchars($destino); ?>"><?php echo htmlspecialchars($destino); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button class="btn-search" id="buscar-transporte">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </div>
        </div>
        
        <div class="transporte-content">
            <div class="results-info">
                <div class="results-count">
                    <span><?php echo count($transportes); ?> opciones</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="precio-asc">Precio: Menor a Mayor</option>
                        <option value="precio-desc">Precio: Mayor a Menor</option>
                        <option value="nombre">Nombre A-Z</option>
                    </select>
                </div>
            </div>
            
            <div class="transporte-grid">
                <?php if ($no_transportes): ?>
                    <div class="no-transportes">
                        <i class="fas fa-bus"></i>
                        <h3>No hay opciones disponibles</h3>
                        <p>Actualmente no hay servicios de transporte registrados. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($transportes as $index => $transporte): ?>
                        <div class="transporte-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="transporte-header-card">
                                <div class="transporte-icon">
                                    <?php 
                                    $icono = 'fa-bus';
                                    if ($transporte['tipo'] == 'Taxi' || $transporte['tipo'] == 'Mototaxi') {
                                        $icono = 'fa-taxi';
                                    } elseif ($transporte['tipo'] == 'Alquiler') {
                                        $icono = 'fa-car';
                                    } elseif ($transporte['tipo'] == 'Van' || $transporte['tipo'] == 'Minibus') {
                                        $icono = 'fa-shuttle-van';
                                    } elseif ($transporte['tipo'] == 'Bus Turístico') {
                                        $icono = 'fa-bus-alt';
                                    }
                                    ?>
                                    <i class="fas <?php echo $icono; ?>"></i>
                                </div>
                            </div>
                            
                            <div class="transporte-body">
                                <div class="transporte-name">
                                    <?php echo htmlspecialchars($transporte['empresa']); ?>
                                </div>
                                
                                <div class="transporte-actions">
                                    <button class="btn-transporte btn-details" onclick="verDetallesTransporte(<?php echo $transporte['id']; ?>)">
                                        <i class="fas fa-info-circle"></i> Ver Detalles
                                    </button>
                                    <button class="btn-transporte btn-review" onclick="abrirModalReseña(<?php echo $transporte['id']; ?>, '<?php echo htmlspecialchars($transporte['empresa'], ENT_QUOTES); ?>')">
                                        <i class="fas fa-star"></i> Reseñar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Registro/Inicio de Sesión -->
    <div id="modalRegistro" class="modal">
        <div class="modal-content registro-modal-content">
            <span class="registro-close" onclick="cerrarModalRegistro()">&times;</span>
            <div class="registro-icon">
                <i class="fas fa-user-lock"></i>
            </div>
            <h2 class="registro-titulo">Acceso Requerido</h2>
            <p class="registro-descripcion">
                Para ver detalles completos y dejar reseñas, necesitas iniciar sesión o crear una cuenta gratuita.
            </p>
            <div class="registro-botones">
                <a href="../perfil/login.php" class="registro-btn registro-btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </a>
                <a href="../perfil/registro.php" class="registro-btn registro-btn-success">
                    <i class="fas fa-user-plus"></i> Registrarse
                </a>
            </div>
        </div>
    </div>

    <!-- Modal de Detalles del Transporte -->
    <div id="modalDetallesTransporte" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-route"></i> <span id="detalle-nombre"></span></h2>
                <span class="modal-close" onclick="cerrarModalDetalles()">&times;</span>
            </div>
            
            <div class="modal-body">
                <div class="modal-left">
                    <div class="modal-image" id="detalle-imagen">
                        <i class="fas fa-bus"></i>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-tag"></i></div>
                        <div class="modal-info-text">
                            <strong>Tipo</strong>
                            <span id="detalle-tipo"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="modal-info-text">
                            <strong>Ruta</strong>
                            <span id="detalle-ruta"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-building"></i></div>
                        <div class="modal-info-text">
                            <strong>Empresa</strong>
                            <span id="detalle-empresa"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-chair"></i></div>
                        <div class="modal-info-text">
                            <strong>Capacidad</strong>
                            <span id="detalle-capacidad"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="modal-info-text">
                            <strong>Frecuencia</strong>
                            <span id="detalle-frecuencia"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-dollar-sign"></i></div>
                        <div class="modal-info-text">
                            <strong>Precio</strong>
                            <span id="detalle-precio"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-phone"></i></div>
                        <div class="modal-info-text">
                            <strong>Teléfono</strong>
                            <span id="detalle-telefono"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-star"></i></div>
                        <div class="modal-info-text">
                            <strong>Calificación</strong>
                            <span id="detalle-calificacion"></span>
                        </div>
                    </div>
                </div>
                
                <div class="modal-right">
                    <div class="modal-section-title">
                        <i class="fas fa-align-left"></i> Descripción
                    </div>
                    <div class="modal-description" id="detalle-descripcion"></div>
                    
                    <div class="modal-section-title">
                        <i class="fas fa-clock"></i> Horarios Disponibles
                    </div>
                    <div class="modal-horarios" id="detalle-horarios"></div>
                    
                    <div class="modal-section-title">
                        <i class="fas fa-star"></i> Reseñas de Usuarios
                    </div>
                    <div class="modal-reviews" id="detalle-reseñas"></div>
                </div>
            </div>
            
            <div class="modal-actions">
                <button class="modal-btn modal-btn-primary" onclick="cerrarModalDetalles()">
                    <i class="fas fa-times"></i> Cerrar
                </button>
                <button class="modal-btn modal-btn-success" onclick="abrirModalReseñaDesdeDetalles()">
                    <i class="fas fa-star"></i> Escribir Reseña
                </button>
            </div>
        </div>
    </div>

    <!-- Modal para escribir reseña -->
    <div id="modalEscribirReseña" class="modal">
        <div class="modal-content review-modal">
            <div class="modal-header">
                <h2><i class="fas fa-star"></i> Escribir Reseña</h2>
                <span class="modal-close" onclick="cerrarModalReseña()">&times;</span>
            </div>
            
            <form id="formReseña" method="POST" action="procesar_reseña_transporte.php">
                <input type="hidden" name="transporte_id" id="reseña_transporte_id" value="">
                <input type="hidden" name="tipo_referencia" value="transporte">
                
                <div class="form-group">
                    <label>Servicio de Transporte</label>
                    <input type="text" id="reseña_transporte_nombre" class="form-control" readonly style="background: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label>Tu Calificación</label>
                    <div class="rating-input" id="rating-stars">
                        <i class="fas fa-star rating-star" data-rating="1"></i>
                        <i class="fas fa-star rating-star" data-rating="2"></i>
                        <i class="fas fa-star rating-star" data-rating="3"></i>
                        <i class="fas fa-star rating-star" data-rating="4"></i>
                        <i class="fas fa-star rating-star" data-rating="5"></i>
                    </div>
                    <input type="hidden" name="calificacion" id="calificacion_input" value="5">
                </div>
                
                <div class="form-group">
                    <label for="comentario">Tu Comentario</label>
                    <textarea id="comentario" name="comentario" placeholder="Comparte tu experiencia con este servicio de transporte..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="nombre">Tu Nombre (opcional)</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Si quieres aparecer con tu nombre">
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-primary" onclick="cerrarModalReseña()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="modal-btn modal-btn-success">
                        <i class="fas fa-paper-plane"></i> Enviar Reseña
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Alma Viajera</h3>
                <p>Tu guía turística para explorar Girardot y sus alrededores. Descubre los mejores sitios, planifica tus visitas y vive experiencias inolvidables.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Enlaces Rápidos</h3>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="sitios_turisticos.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php" class="active"><i class="fas fa-route"></i> Transporte</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contacto Turístico</h3>
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Girardot, Cundinamarca, Colombia</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span>+57 321 456 7890</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>turismo@almaviajera.com</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <span>Oficina de Turismo: 8:00 AM - 6:00 PM</span>
                    </div>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Información</h3>
                <p>Explora las mejores opciones de transporte para tus viajes en Girardot y sus alrededores.</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
        </div>
    </footer>
    
    <script>
        // Variable global para almacenar el ID del transporte actual
        let currentTransporteId = null;
        let currentTransporteNombre = '';

        // Función para ver detalles del transporte
        function verDetallesTransporte(transporteId) {
            // Mostrar modal de registro en lugar de detalles
            document.getElementById('modalRegistro').style.display = 'flex';
        }

        // Función para cerrar modal de registro
        function cerrarModalRegistro() {
            document.getElementById('modalRegistro').style.display = 'none';
        }

        // Función para cerrar modal de detalles
        function cerrarModalDetalles() {
            document.getElementById('modalDetallesTransporte').style.display = 'none';
        }

        // Función para abrir modal de reseña
        function abrirModalReseña(transporteId, transporteNombre) {
            // Mostrar modal de registro en lugar de reseña
            document.getElementById('modalRegistro').style.display = 'flex';
        }

        // Función para abrir modal de reseña desde detalles
        function abrirModalReseñaDesdeDetalles() {
            if (currentTransporteId) {
                cerrarModalDetalles();
                document.getElementById('modalRegistro').style.display = 'flex';
            }
        }

        // Función para cerrar modal de reseña
        function cerrarModalReseña() {
            document.getElementById('modalEscribirReseña').style.display = 'none';
            document.getElementById('formReseña').reset();
        }

        // Sistema de calificación con estrellas (solo para el modal de reseña)
        document.addEventListener('DOMContentLoaded', function() {
            const estrellas = document.querySelectorAll('.rating-star');
            let calificacionActual = 5;

            function actualizarEstrellas(rating) {
                estrellas.forEach((star, index) => {
                    if (index < rating) {
                        star.className = 'fas fa-star rating-star';
                    } else {
                        star.className = 'far fa-star rating-star';
                    }
                });
            }

            estrellas.forEach(star => {
                star.addEventListener('mouseenter', function() {
                    const rating = parseInt(this.dataset.rating);
                    actualizarEstrellas(rating);
                });

                star.addEventListener('mouseleave', function() {
                    actualizarEstrellas(calificacionActual);
                });

                star.addEventListener('click', function() {
                    calificacionActual = parseInt(this.dataset.rating);
                    document.getElementById('calificacion_input').value = calificacionActual;
                    actualizarEstrellas(calificacionActual);
                });
            });

            // Inicializar estrellas
            actualizarEstrellas(5);

            // Animación de entrada para tarjetas
            const transporteCards = document.querySelectorAll('.transporte-card');
            
            transporteCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 80);
            });
            
            const currentUrl = window.location.href;
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                if (link.href === currentUrl) {
                    link.classList.add('active');
                }
            });
        });

        // Filtrar opciones de transporte
        document.getElementById('buscar-transporte')?.addEventListener('click', function() {
            const tipo = document.getElementById('tipo').value.toLowerCase();
            const origen = document.getElementById('origen').value.toLowerCase();
            const destino = document.getElementById('destino').value.toLowerCase();
            
            const transportes = document.querySelectorAll('.transporte-card');
            let transportesVisibles = 0;
            
            transportes.forEach(transporte => {
                // Para filtrado, necesitamos acceder a los datos del transporte
                // Por ahora, mantenemos la funcionalidad básica
                let mostrar = true;
                
                if (mostrar) {
                    transporte.style.display = 'block';
                    transportesVisibles++;
                } else {
                    transporte.style.display = 'none';
                }
            });
            
            document.querySelector('.results-count span').textContent = transportesVisibles + ' opciones';
        });

        // Ordenar opciones de transporte
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.transporte-grid');
            const transportes = Array.from(document.querySelectorAll('.transporte-card'));
            
            transportes.sort((a, b) => {
                if (orden === 'nombre') {
                    const nombreA = a.querySelector('.transporte-name')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('.transporte-name')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                }
                return 0;
            });
            
            transportes.forEach((transporte, index) => {
                grid.appendChild(transporte);
                transporte.style.animationDelay = (index * 0.1) + 's';
                transporte.style.animation = 'fadeInUp 0.6s ease forwards';
            });
        });

        // Cerrar modales con la tecla Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modalDetalles = document.getElementById('modalDetallesTransporte');
                const modalReseña = document.getElementById('modalEscribirReseña');
                const modalRegistro = document.getElementById('modalRegistro');
                
                if (modalDetalles && modalDetalles.style.display === 'flex') {
                    cerrarModalDetalles();
                }
                if (modalReseña && modalReseña.style.display === 'flex') {
                    cerrarModalReseña();
                }
                if (modalRegistro && modalRegistro.style.display === 'flex') {
                    cerrarModalRegistro();
                }
            }
        });

        // Cerrar modales al hacer clic fuera
        window.onclick = function(event) {
            const modalDetalles = document.getElementById('modalDetallesTransporte');
            const modalReseña = document.getElementById('modalEscribirReseña');
            const modalRegistro = document.getElementById('modalRegistro');
            
            if (event.target === modalDetalles) {
                cerrarModalDetalles();
            }
            if (event.target === modalReseña) {
                cerrarModalReseña();
            }
            if (event.target === modalRegistro) {
                cerrarModalRegistro();
            }
        };
    </script>
</body>
</html>