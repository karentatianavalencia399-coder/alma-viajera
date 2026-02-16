<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar eventos desde el archivo JSON del administrador
$eventos_file = '../eventos.json'; // Ajusta la ruta según tu estructura de carpetas

function cargarEventos($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

// Cargar eventos
$eventos = cargarEventos($eventos_file);

// Si no hay eventos, mostrar mensaje
$no_eventos = empty($eventos);

// Función para formatear precio
function formatearPrecio($precio) {
    if ($precio == 0) {
        return 'Gratis';
    }
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para formatear fecha
function formatearFecha($fecha) {
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    $timestamp = strtotime($fecha);
    $diaSemana = $dias[date('w', $timestamp)];
    $dia = date('d', $timestamp);
    $mes = $meses[date('n', $timestamp) - 1];
    $anio = date('Y', $timestamp);
    
    return "$diaSemana $dia de $mes de $anio";
}

// Obtener categorías únicas para el filtro
$categorias = [];
foreach ($eventos as $evento) {
    if (!in_array($evento['categoria'], $categorias)) {
        $categorias[] = $evento['categoria'];
    }
}
sort($categorias);

// Obtener ciudades únicas para el filtro
$ciudades = [];
foreach ($eventos as $evento) {
    if (!in_array($evento['ciudad'], $ciudades)) {
        $ciudades[] = $evento['ciudad'];
    }
}
sort($ciudades);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Eventos y Actividades</title>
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
            --gradient-event: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%);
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
        .eventos-container {
            max-width: 1400px;
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }
        
        .eventos-header {
            background: var(--gradient-event);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .eventos-header::before {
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
        
        .eventos-header h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }
        
        .eventos-header p {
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
        
        .eventos-content {
            padding: 40px;
            background: #f8fafc;
            position: relative;
        }
        
        .eventos-content::before {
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
        
        .eventos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .evento-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
        }
        
        .evento-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }
        
        .evento-image {
            height: 220px;
            width: 100%;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            position: relative;
            overflow: hidden;
        }
        
        .evento-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 1;
        }
        
        .evento-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .evento-card:hover .evento-image img {
            transform: scale(1.1);
        }
        
        .evento-badge {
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
        
        .evento-date-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 10px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            text-align: center;
            min-width: 70px;
            backdrop-filter: blur(5px);
        }
        
        .evento-date-badge .day {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
        }
        
        .evento-date-badge .month {
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        
        .availability-badge {
            position: absolute;
            bottom: 20px;
            right: 20px;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .available {
            background: #28a745;
            color: white;
        }
        
        .limited {
            background: #ffc107;
            color: #333;
        }
        
        .sold-out {
            background: #dc3545;
            color: white;
        }
        
        .evento-info {
            padding: 25px;
        }
        
        .evento-header-info {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .evento-title h3 {
            font-size: 1.4rem;
            color: #212529;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .evento-location {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .evento-price {
            text-align: right;
        }
        
        .price-amount {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1;
        }
        
        .price-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .evento-datetime {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .datetime-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #495057;
            font-size: 0.95rem;
        }
        
        .datetime-item i {
            color: var(--primary-color);
        }
        
        .evento-description {
            color: #495057;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        .evento-organizer {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding: 8px 12px;
            background: #e9ecef;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .evento-organizer i {
            color: var(--primary-color);
        }
        
        .evento-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .tag {
            background: #e9ecef;
            color: #495057;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .tag i {
            color: var(--primary-color);
        }
        
        .evento-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn-evento {
            flex: 1;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
        
        .btn-register {
            background: var(--gradient-event);
            color: white;
            border: none;
        }
        
        .btn-register:hover {
            background: var(--gradient-accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
        }
        
        .btn-register.disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .btn-register.disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .no-eventos {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }
        
        .no-eventos i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .no-eventos h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .no-eventos p {
            color: #6c757d;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .guest-notice {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-radius: 15px;
            padding: 25px;
            margin: 40px 0;
            border-left: 5px solid #ffc107;
        }
        
        .guest-notice h4 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .guest-notice p {
            color: #856404;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .guest-notice a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #0d6efd;
            font-weight: 600;
            text-decoration: none;
            padding: 8px 20px;
            background: white;
            border-radius: 8px;
            transition: var(--transition-smooth);
        }
        
        .guest-notice a:hover {
            background: var(--light-blue);
            transform: translateY(-2px);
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

        .footer-disclaimer {
            font-size: 0.85rem;
            color: #8a93a7;
            font-style: italic;
        }
        
        @media (max-width: 1200px) {
            .eventos-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .eventos-header h1 {
                font-size: 2.8rem;
            }
            
            .eventos-content {
                padding: 30px;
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
                gap: 20px;
                padding: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 0;
            }
            
            .eventos-header {
                padding: 40px 20px;
            }
            
            .eventos-header h1 {
                font-size: 2.2rem;
            }
            
            .eventos-header p {
                font-size: 1.1rem;
            }
            
            .eventos-content {
                padding: 20px;
            }
            
            .eventos-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .evento-card {
                max-width: 100%;
            }
            
            .results-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .evento-actions {
                flex-direction: column;
            }
            
            .evento-datetime {
                flex-direction: column;
                gap: 10px;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }
        
        @media (max-width: 480px) {
            .evento-header-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .evento-price {
                text-align: left;
            }
            
            .evento-date-badge {
                font-size: 0.8rem;
                padding: 8px;
                min-width: 60px;
            }
            
            .evento-date-badge .day {
                font-size: 1.2rem;
            }
        }
        
        /* Animaciones */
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
        
        /* Aplicar animaciones iniciales */
        .evento-card {
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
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
                <a href="sitios_turisticos.php">
                    <i class="fas fa-map-marked-alt"></i> Sitios Turísticos
                </a>
                <a href="eventos.php" class="active">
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
    <div class="eventos-container">
        <div class="eventos-header">
            <h1>Eventos y Actividades</h1>
            <p>Descubre los mejores eventos, festivales y actividades culturales en Girardot. Música, gastronomía, deportes y mucho más.</p>
            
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
                
                <div class="filter-group">
                    <label for="categoria"><i class="fas fa-tag"></i> Categoría</label>
                    <select id="categoria">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria); ?>"><?php echo htmlspecialchars($categoria); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="fecha"><i class="fas fa-calendar"></i> Fecha</label>
                    <input type="date" id="fecha">
                </div>
                
                <button class="btn-search" id="buscar-eventos">
                    <i class="fas fa-search"></i> Buscar Eventos
                </button>
            </div>
        </div>
        
        <div class="eventos-content">
            <div class="results-info">
                <div class="results-count">
                    Mostrando <span><?php echo count($eventos); ?> eventos</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="fecha-asc">Fecha: Próximos</option>
                        <option value="fecha-desc">Fecha: Más lejanos</option>
                        <option value="precio-asc">Precio: Menor a Mayor</option>
                        <option value="precio-desc">Precio: Mayor a Menor</option>
                        <option value="nombre">Nombre A-Z</option>
                    </select>
                </div>
            </div>
            
            <div class="guest-notice">
                <h4><i class="fas fa-info-circle"></i> Modo Invitado - Acceso Limitado</h4>
                <p>Estás explorando los eventos en modo invitado. Para registrarte en eventos, comprar entradas y acceder a descuentos exclusivos, necesitas <a href="registro.php"><i class="fas fa-user-plus"></i> crear una cuenta</a> o <a href="login.php"><i class="fas fa-sign-in-alt"></i> iniciar sesión</a>.</p>
            </div>
            
            <div class="eventos-grid">
                <?php if ($no_eventos): ?>
                    <div class="no-eventos">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No hay eventos disponibles</h3>
                        <p>Actualmente no hay eventos registrados en el sistema. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($eventos as $index => $evento): ?>
                        <?php if ($evento['activo']): // Solo mostrar eventos activos ?>
                        <div class="evento-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="evento-image">
                                <!-- En un caso real, mostraría la imagen del evento -->
                                <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #<?php echo dechex(rand(100, 255)); ?><?php echo dechex(rand(100, 255)); ?><?php echo dechex(rand(100, 255)); ?> 0%, #<?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?> 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="evento-badge">
                                    <?php echo htmlspecialchars($evento['categoria']); ?>
                                </div>
                                <?php 
                                $fecha_evento = strtotime($evento['fecha']);
                                $dia = date('d', $fecha_evento);
                                $mes = date('M', $fecha_evento);
                                ?>
                                <div class="evento-date-badge">
                                    <div class="day"><?php echo $dia; ?></div>
                                    <div class="month"><?php echo $mes; ?></div>
                                </div>
                                <?php 
                                $disponibilidad = $evento['disponibilidad'] ?? 'disponible';
                                $clase_disponibilidad = '';
                                $texto_disponibilidad = '';
                                
                                if ($disponibilidad == 'disponible') {
                                    $clase_disponibilidad = 'available';
                                    $texto_disponibilidad = 'Disponible';
                                } elseif ($disponibilidad == 'limitado') {
                                    $clase_disponibilidad = 'limited';
                                    $texto_disponibilidad = 'Cupos Limitados';
                                } else {
                                    $clase_disponibilidad = 'sold-out';
                                    $texto_disponibilidad = 'Agotado';
                                }
                                ?>
                                <div class="availability-badge <?php echo $clase_disponibilidad; ?>">
                                    <?php echo $texto_disponibilidad; ?>
                                </div>
                            </div>
                            
                            <div class="evento-info">
                                <div class="evento-header-info">
                                    <div class="evento-title">
                                        <h3><?php echo htmlspecialchars($evento['nombre']); ?></h3>
                                        <div class="evento-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?php echo htmlspecialchars($evento['ciudad']); ?>, <?php echo htmlspecialchars($evento['lugar']); ?></span>
                                        </div>
                                    </div>
                                    <div class="evento-price">
                                        <?php if (isset($evento['precio']) && $evento['precio'] > 0): ?>
                                            <div class="price-amount"><?php echo formatearPrecio($evento['precio']); ?></div>
                                            <div class="price-label">por persona</div>
                                        <?php else: ?>
                                            <div class="price-amount">Gratis</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="evento-datetime">
                                    <div class="datetime-item">
                                        <i class="fas fa-calendar-alt"></i>
                                        <span><?php echo formatearFecha($evento['fecha']); ?></span>
                                    </div>
                                    <div class="datetime-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo htmlspecialchars($evento['hora']); ?></span>
                                    </div>
                                </div>
                                
                                <?php if (isset($evento['organizador']) && !empty($evento['organizador'])): ?>
                                <div class="evento-organizer">
                                    <i class="fas fa-user-tie"></i>
                                    <span>Organizado por: <?php echo htmlspecialchars($evento['organizador']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <p class="evento-description"><?php echo htmlspecialchars($evento['descripcion'] ?? ''); ?></p>
                                
                                <?php if (isset($evento['etiquetas']) && !empty($evento['etiquetas'])): ?>
                                <div class="evento-tags">
                                    <?php foreach ($evento['etiquetas'] as $etiqueta): ?>
                                        <div class="tag">
                                            <i class="fas fa-tag"></i>
                                            <?php echo htmlspecialchars($etiqueta); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="evento-actions">
                                    <a href="evento-detalle.php?id=<?php echo $evento['id']; ?>" class="btn-evento btn-details">
                                        <i class="fas fa-info-circle"></i> Ver Detalles
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Alma Viajera</h3>
                <p>Tu compañero perfecto para explorar Girardot. Encuentra los mejores hoteles, descubre sitios increíbles, participa en eventos únicos y planifica tu transporte de manera fácil y rápida.</p>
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
                    <li><a href="sitios.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php" class="active"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php"><i class="fas fa-route"></i> Transporte</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Información de Contacto</h3>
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
                        <span>info@almaviajera.com</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <span>Lun - Vie: 8:00 AM - 6:00 PM</span>
                    </div>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Modo Invitado</h3>
                <p>Actualmente estás explorando los eventos como invitado. Para registrarte en eventos y comprar entradas, necesitas crear una cuenta.</p>
                <a href="registro.php" class="btn" style="margin-top: 10px; padding: 10px 20px; background: var(--gradient-primary); color: white; border-radius: 8px; text-decoration: none; display: inline-block;">
                    <i class="fas fa-user-plus"></i> Crear Cuenta Gratis
                </a>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
            <div class="footer-disclaimer">
                <i class="fas fa-info-circle"></i> Los eventos mostrados son administrados desde el panel de administración.
            </div>
        </div>
    </footer>
    
    <!-- Modal para registro (solo se muestra en modo invitado) -->
    <div id="registroModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 40px; max-width: 500px; width: 90%; text-align: center; box-shadow: var(--shadow-heavy);">
            <div style="font-size: 4rem; color: var(--accent-color); margin-bottom: 20px;">
                <i class="fas fa-user-lock"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px; font-size: 1.8rem;">Acceso Restringido</h3>
            <p style="color: #495057; line-height: 1.6; margin-bottom: 25px;">
                Para registrarte en eventos necesitas tener una cuenta en Alma Viajera. 
                Crea tu cuenta gratuita en menos de 2 minutos y desbloquea todas las funcionalidades.
            </p>
            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                <a href="registro.php" style="padding: 12px 30px; background: var(--gradient-primary); color: white; border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-plus"></i> Crear Cuenta
                </a>
                <a href="login.php" style="padding: 12px 30px; background: var(--light-blue); color: var(--primary-color); border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 2px solid var(--primary-color);">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </a>
            </div>
            <button onclick="cerrarModal()" style="margin-top: 25px; padding: 8px 20px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Continuar como Invitado
            </button>
        </div>
    </div>
    
    <script>
        // Filtrar eventos
        document.getElementById('buscar-eventos')?.addEventListener('click', function() {
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            const categoria = document.getElementById('categoria').value.toLowerCase();
            const fecha = document.getElementById('fecha').value;
            
            const eventos = document.querySelectorAll('.evento-card');
            let eventosVisibles = 0;
            
            eventos.forEach(evento => {
                const eventoUbicacion = evento.querySelector('.evento-location span').textContent.toLowerCase();
                const eventoCategoria = evento.querySelector('.evento-badge').textContent.toLowerCase();
                const eventoFechaElem = evento.querySelector('.datetime-item span');
                const eventoFecha = eventoFechaElem ? eventoFechaElem.textContent : '';
                
                let mostrar = true;
                
                if (ubicacion && !eventoUbicacion.includes(ubicacion)) {
                    mostrar = false;
                }
                
                if (categoria && !eventoCategoria.includes(categoria)) {
                    mostrar = false;
                }
                
                if (fecha && !eventoFecha.includes(fecha)) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    evento.style.display = 'block';
                    eventosVisibles++;
                } else {
                    evento.style.display = 'none';
                }
            });
            
            document.querySelector('.results-count span').textContent = eventosVisibles + ' eventos';
        });
        
        // Ordenar eventos
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.eventos-grid');
            const eventos = Array.from(document.querySelectorAll('.evento-card'));
            
            eventos.sort((a, b) => {
                if (orden === 'fecha-asc' || orden === 'fecha-desc') {
                    const fechaA = a.querySelector('.evento-datetime .datetime-item span').textContent;
                    const fechaB = b.querySelector('.evento-datetime .datetime-item span').textContent;
                    
                    // Convertir fecha a timestamp para comparar
                    const meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
                    
                    const parseFecha = (fechaStr) => {
                        const partes = fechaStr.toLowerCase().split(' ');
                        const dia = partes[1];
                        const mes = meses.indexOf(partes[3]);
                        const anio = partes[5];
                        return new Date(anio, mes, dia).getTime();
                    };
                    
                    const timeA = parseFecha(fechaA);
                    const timeB = parseFecha(fechaB);
                    
                    return orden === 'fecha-asc' ? timeA - timeB : timeB - timeA;
                } else if (orden === 'precio-asc' || orden === 'precio-desc') {
                    const precioA = a.querySelector('.price-amount')?.textContent;
                    const precioB = b.querySelector('.price-amount')?.textContent;
                    
                    const valorA = precioA === 'Gratis' ? 0 : parseInt(precioA.replace(/[^0-9]/g, '') || '0');
                    const valorB = precioB === 'Gratis' ? 0 : parseInt(precioB.replace(/[^0-9]/g, '') || '0');
                    
                    return orden === 'precio-asc' ? valorA - valorB : valorB - valorA;
                } else if (orden === 'nombre') {
                    const nombreA = a.querySelector('h3')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('h3')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                }
                return 0;
            });
            
            // Reordenar en el DOM
            eventos.forEach((evento, index) => {
                grid.appendChild(evento);
                evento.style.animationDelay = (index * 0.1) + 's';
                evento.style.animation = 'fadeInUp 0.6s ease forwards';
            });
        });
        
        // Animación de entrada para tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const eventoCards = document.querySelectorAll('.evento-card');
            
            eventoCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100);
            });
            
            // Cambiar enlace activo en el header
            const currentUrl = window.location.href;
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                if (link.href === currentUrl) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>