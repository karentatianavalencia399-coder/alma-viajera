<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/SitioTuristico.php';
require_once __DIR__ . '/../models/Resena.php';

// Inicializar modelos
$sitioModel = new SitioTuristico();
$resenaModel = new Resena();

// Cargar sitios turísticos desde la base de datos
$sitios = $sitioModel->getAll();

// Si no hay sitios, mostrar mensaje
$no_sitios = empty($sitios);

// Función para formatear precio
function formatearPrecio($precio) {
    if ($precio == 0) {
        return 'Gratis';
    }
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para obtener la URL de la imagen del sitio
function obtenerImagenSitio($sitio) {
    if (isset($sitio['imagen']) && !empty($sitio['imagen']) && $sitio['imagen'] != 'sitio_default.jpg') {
        return '../uploads/sitios/' . $sitio['imagen'];
    }
    return null;
}

// Función para obtener calificación promedio de un sitio
function obtenerCalificacionSitio($sitio_id, $resenaModel) {
    $reseñas = $resenaModel->getByReferencia('sitio', $sitio_id);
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

// Función para obtener reseñas de un sitio
function obtenerReseñasSitio($sitio_id, $resenaModel) {
    return $resenaModel->getByReferencia('sitio', $sitio_id);
}

// Obtener ciudades únicas para el filtro
$ciudades = [];
foreach ($sitios as $sitio) {
    if (!in_array($sitio['ciudad'], $ciudades)) {
        $ciudades[] = $sitio['ciudad'];
    }
}
sort($ciudades);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Sitios Turísticos</title>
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
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.2);
            --transition-smooth: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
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
        .sitio-container {
            max-width: 1400px;
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }

        .sitio-header {
            background: var(--gradient-secondary);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .sitio-header::before {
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

        .sitio-header h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }

        .sitio-header p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 700px;
            margin: 0 auto 25px;
            line-height: 1.6;
        }

        .search-filters {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 20px;
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 200px;
        }

        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }

        .filter-group select,
        .filter-group input {
            padding: 12px 15px;
            border-radius: 10px;
            border: none;
            background: white;
            font-size: 1rem;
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
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 23px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-search:hover {
            background: var(--light-blue);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .sitio-content {
            padding: 40px;
            background: #f8fafc;
            position: relative;
        }

        .sitio-content::before {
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
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }

        .results-count {
            font-size: 1.2rem;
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

        .sort-options select {
            padding: 10px 15px;
            border-radius: 8px;
            border: 2px solid #dee2e6;
            background: white;
            font-size: 0.95rem;
        }

        .sitio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .sitio-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .sitio-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }

        .sitio-image {
            height: 200px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .sitio-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .sitio-image .default-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        }

        .sitio-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 1;
            pointer-events: none;
        }

        .sitio-card:hover .sitio-image img {
            transform: scale(1.1);
        }

        .sitio-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--gradient-accent);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .availability-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            background: #28a745;
            color: white;
        }

        .sitio-info {
            padding: 20px;
        }

        .sitio-title {
            margin-bottom: 10px;
            text-align: center;
        }

        .sitio-title h3 {
            font-size: 1.3rem;
            color: #212529;
            font-weight: 600;
        }

        .sitio-price-badge {
            position: absolute;
            top: 220px;
            right: 20px;
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 1.1rem;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(220, 53, 69, 0.3);
            display: flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.2;
        }

        .price-small {
            font-size: 0.7rem;
            font-weight: 400;
            opacity: 0.9;
        }

        .sitio-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-details {
            flex: 1;
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-details:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .btn-review {
            flex: 1;
            background: var(--gradient-secondary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-review:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .no-sitios {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }

        .no-sitios i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }

        .no-sitios h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }

        .no-sitios p {
            color: #6c757d;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.6;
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
            height: 250px;
            border-radius: 15px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .modal-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .modal-image .default-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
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
            font-size: 1.1rem;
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

        .modal-services {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .modal-service-tag {
            background: var(--light-blue);
            color: var(--primary-color);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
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

        .modal-btn-secondary {
            background: var(--gradient-secondary);
            color: white;
        }

        .modal-btn-secondary:hover {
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
            padding: 60px 0 30px;
            margin-top: 50px;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .footer-section h3 {
            font-size: 1.4rem;
            margin-bottom: 25px;
            color: var(--secondary-color);
            font-family: 'Montserrat', sans-serif;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .footer-section p {
            color: #b0b7c3;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #b0b7c3;
            text-decoration: none;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-links a:hover {
            color: var(--secondary-color);
            transform: translateX(5px);
        }

        .footer-social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            font-size: 1.2rem;
            transition: var(--transition-smooth);
        }

        .footer-social a:hover {
            background: var(--secondary-color);
            transform: translateY(-5px);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #b0b7c3;
        }

        .contact-item i {
            color: var(--secondary-color);
            font-size: 1.2rem;
            width: 25px;
        }

        .footer-bottom {
            max-width: 1400px;
            margin: 50px auto 0;
            padding: 25px 30px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: #b0b7c3;
            font-size: 0.9rem;
        }

        .copyright {
            margin-bottom: 10px;
        }

        /* Animations */
        @keyframes containerEntrance {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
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
                text-shadow: 2px 2px 8px rgba(255, 255, 255, 0.3), 0 0 20px rgba(255, 255, 255, 0.2);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo-container">
                <a href="../index.php" style="text-decoration: none;">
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
                <a href="sitios_turisticos.php" class="active">
                    <i class="fas fa-map-marked-alt"></i> Sitios Turísticos
                </a>
                <a href="eventos.php">
                    <i class="fas fa-calendar-alt"></i> Eventos
                </a>
                <a href="transporte.php">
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
    <div class="sitio-container">
        <div class="sitio-header">
            <h1>Sitios Turísticos</h1>
            <p>Descubre los lugares más increíbles de Girardot y sus alrededores. Desde balnearios y parques hasta miradores con vistas espectaculares.</p>
            
            <div class="search-filters">
                <div class="filter-group">
                    <label for="ubicacion"><i class="fas fa-map-marker-alt"></i> Ubicación</label>
                    <select id="ubicacion">
                        <option value="">Todas las ubicaciones</option>
                        <?php foreach ($ciudades as $ciudad): ?>
                            <option value="<?php echo htmlspecialchars($ciudad); ?>"><?php echo htmlspecialchars($ciudad); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button class="btn-search" id="buscar-sitios">
                    <i class="fas fa-search"></i> Buscar Sitios
                </button>
            </div>
        </div>
        
        <div class="sitio-content">
            <div class="results-info">
                <div class="results-count">
                    Mostrando <span><?php echo count($sitios); ?> sitios turísticos</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="nombre">Nombre A-Z</option>
                        <option value="precio">Precio: Menor a Mayor</option>
                        <option value="precio_desc">Precio: Mayor a Menor</option>
                    </select>
                </div>
            </div>
            
            <div class="sitio-grid">
                <?php if ($no_sitios): ?>
                    <div class="no-sitios">
                        <i class="fas fa-map-marked-alt"></i>
                        <h3>No hay sitios turísticos disponibles</h3>
                        <p>Actualmente no hay sitios turísticos registrados en el sistema. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($sitios as $index => $sitio): 
                        $calificacion = obtenerCalificacionSitio($sitio['id'], $resenaModel);
                        $reseñasSitio = obtenerReseñasSitio($sitio['id'], $resenaModel);
                        $imagenSitio = obtenerImagenSitio($sitio);
                        
                        // Asegurar que todos los campos tengan valores por defecto
                        $sitio['tipo'] = $sitio['tipo'] ?? 'Sitio Turístico';
                        $sitio['direccion'] = $sitio['direccion'] ?? 'No especificada';
                        $sitio['telefono'] = $sitio['telefono'] ?? 'No disponible';
                        $sitio['email'] = $sitio['email'] ?? 'No disponible';
                        $sitio['sitio_web'] = $sitio['sitio_web'] ?? '';
                        $sitio['horario'] = $sitio['horario'] ?? 'Horario no especificado';
                        $sitio['servicios'] = $sitio['servicios'] ?? '';
                        $sitio['descripcion'] = $sitio['descripcion'] ?? 'No hay descripción disponible.';
                        $sitio['duracion_visita'] = $sitio['duracion_visita'] ?? 'No especificada';
                        $sitio['mejor_epoca'] = $sitio['mejor_epoca'] ?? 'Todo el año';
                        $sitio['accesibilidad'] = $sitio['accesibilidad'] ?? 'No especificada';
                        $sitio['estado'] = $sitio['estado'] ?? 'activo';
                    ?>
                        <div class="sitio-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="sitio-image">
                                <?php if ($imagenSitio): ?>
                                    <img src="<?php echo $imagenSitio; ?>" alt="<?php echo htmlspecialchars($sitio['nombre']); ?>" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'default-image\'><i class=\'fas fa-map-marked-alt\'></i></div>';">
                                <?php else: ?>
                                    <div class="default-image">
                                        <i class="fas fa-map-marked-alt"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="sitio-badge">
                                    <?php echo htmlspecialchars($sitio['tipo']); ?>
                                </div>
                                <div class="availability-badge">
                                    Abierto
                                </div>
                                
                                <!-- Precio en fondo rojo -->
                                <div class="sitio-price-badge">
                                    <?php echo formatearPrecio($sitio['costo_entrada'] ?? 0); ?>
                                    <span class="price-small">por persona</span>
                                </div>
                            </div>
                            
                            <div class="sitio-info">
                                <div class="sitio-title">
                                    <h3><?php echo htmlspecialchars($sitio['nombre']); ?></h3>
                                </div>
                                
                                <div class="sitio-actions">
                                    <button class="btn-details" onclick="verDetallesSitio(<?php echo $sitio['id']; ?>)">
                                        <i class="fas fa-info-circle"></i> Ver Detalles
                                    </button>
                                    <button class="btn-review" onclick="abrirModalReseña(<?php echo $sitio['id']; ?>, '<?php echo htmlspecialchars($sitio['nombre'], ENT_QUOTES); ?>')">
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

    <!-- Modal de Detalles del Sitio -->
    <div id="modalDetallesSitio" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-map-marked-alt"></i> <span id="detalle-nombre"></span></h2>
                <span class="modal-close" onclick="cerrarModalDetalles()">&times;</span>
            </div>
            
            <div class="modal-body">
                <div class="modal-left">
                    <div class="modal-image" id="detalle-imagen"></div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-city"></i></div>
                        <div class="modal-info-text">
                            <strong>Ciudad</strong>
                            <span id="detalle-ciudad"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-tag"></i></div>
                        <div class="modal-info-text">
                            <strong>Tipo</strong>
                            <span id="detalle-tipo"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-clock"></i></div>
                        <div class="modal-info-text">
                            <strong>Horario</strong>
                            <span id="detalle-horario"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-hourglass-half"></i></div>
                        <div class="modal-info-text">
                            <strong>Duración visita</strong>
                            <span id="detalle-duracion"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="modal-info-text">
                            <strong>Mejor época</strong>
                            <span id="detalle-epoca"></span>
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
                        <div class="modal-info-icon"><i class="fas fa-envelope"></i></div>
                        <div class="modal-info-text">
                            <strong>Email</strong>
                            <span id="detalle-email"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-globe"></i></div>
                        <div class="modal-info-text">
                            <strong>Sitio Web</strong>
                            <span id="detalle-web"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-dollar-sign"></i></div>
                        <div class="modal-info-text">
                            <strong>Costo entrada</strong>
                            <span id="detalle-precio"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-wheelchair"></i></div>
                        <div class="modal-info-text">
                            <strong>Accesibilidad</strong>
                            <span id="detalle-accesibilidad"></span>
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
                        <i class="fas fa-concierge-bell"></i> Servicios
                    </div>
                    <div class="modal-services" id="detalle-servicios"></div>
                    
                    <div class="modal-section-title">
                        <i class="fas fa-star"></i> Reseñas de Visitantes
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
            
            <form id="formReseña" method="POST" action="procesar_reseña.php">
                <input type="hidden" name="sitio_id" id="reseña_sitio_id" value="">
                <input type="hidden" name="tipo_referencia" value="sitio">
                
                <div class="form-group">
                    <label>Sitio Turístico</label>
                    <input type="text" id="reseña_sitio_nombre" class="form-control" readonly style="background: #f8f9fa;">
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
                    <textarea id="comentario" name="comentario" placeholder="Comparte tu experiencia en este sitio turístico..." required></textarea>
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
                    <li><a href="sitios_turisticos.php" class="active"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php"><i class="fas fa-route"></i> Transporte</a></li>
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
                <h3>Modo Invitado</h3>
                <p>Estás explorando los sitios turísticos como invitado. Para dejar reseñas y acceder a información exclusiva, crea tu cuenta gratuita.</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
        </div>
    </footer>
    
    <script>
        // Variable global para almacenar el ID del sitio actual
        let currentSitioId = null;
        let currentSitioNombre = '';

        // Función para ver detalles del sitio
        function verDetallesSitio(sitioId) {
            // Mostrar modal de registro en lugar de detalles
            document.getElementById('modalRegistro').style.display = 'flex';
        }

        // Función para cerrar modal de registro
        function cerrarModalRegistro() {
            document.getElementById('modalRegistro').style.display = 'none';
        }

        // Función para cerrar modal de detalles
        function cerrarModalDetalles() {
            document.getElementById('modalDetallesSitio').style.display = 'none';
        }

        // Función para abrir modal de reseña
        function abrirModalReseña(sitioId, sitioNombre) {
            // Mostrar modal de registro en lugar de reseña
            document.getElementById('modalRegistro').style.display = 'flex';
        }

        // Función para abrir modal de reseña desde detalles
        function abrirModalReseñaDesdeDetalles() {
            if (currentSitioId) {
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
            const sitioCards = document.querySelectorAll('.sitio-card');
            sitioCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100);
            });
        });

        // Filtrar sitios
        document.getElementById('buscar-sitios')?.addEventListener('click', function() {
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            
            const sitios = document.querySelectorAll('.sitio-card');
            let sitiosVisibles = 0;
            
            sitios.forEach(sitio => {
                const sitioUbicacion = sitio.querySelector('.sitio-location span')?.textContent.toLowerCase() || '';
                
                let mostrar = true;
                
                if (ubicacion && !sitioUbicacion.includes(ubicacion)) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    sitio.style.display = 'block';
                    sitiosVisibles++;
                } else {
                    sitio.style.display = 'none';
                }
            });
            
            document.querySelector('.results-count span').textContent = sitiosVisibles + ' sitios turísticos';
        });

        // Ordenar sitios
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.sitio-grid');
            const sitios = Array.from(document.querySelectorAll('.sitio-card'));
            
            sitios.sort((a, b) => {
                if (orden === 'nombre') {
                    const nombreA = a.querySelector('h3')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('h3')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                } else if (orden === 'precio') {
                    const precioA = parseFloat(a.querySelector('.sitio-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    const precioB = parseFloat(b.querySelector('.sitio-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    return precioA - precioB;
                } else if (orden === 'precio_desc') {
                    const precioA = parseFloat(a.querySelector('.sitio-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    const precioB = parseFloat(b.querySelector('.sitio-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    return precioB - precioA;
                }
                return 0;
            });
            
            // Reordenar en el DOM
            sitios.forEach((sitio, index) => {
                grid.appendChild(sitio);
                sitio.style.animationDelay = (index * 0.1) + 's';
                sitio.style.animation = 'fadeInUp 0.6s ease forwards';
            });
        });

        // Cerrar modales con la tecla Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modalDetalles = document.getElementById('modalDetallesSitio');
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
            const modalDetalles = document.getElementById('modalDetallesSitio');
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