<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar hoteles desde el archivo JSON del administrador
$hoteles_file = '../hoteles.json'; // Ajusta la ruta según tu estructura de carpetas

function cargarHoteles($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

// Cargar hoteles
$hoteles = cargarHoteles($hoteles_file);

// Si no hay hoteles, mostrar mensaje
$no_hoteles = empty($hoteles);

// Función para formatear precio
function formatearPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para mostrar estrellas de calificación
function mostrarEstrellas($calificacion) {
    $estrellas = '';
    $estrellasCompletas = floor($calificacion);
    $mediaEstrella = ($calificacion - $estrellasCompletas) >= 0.5;
    
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $estrellasCompletas) {
            $estrellas .= '<i class="fas fa-star"></i>';
        } elseif ($i == $estrellasCompletas + 1 && $mediaEstrella) {
            $estrellas .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $estrellas .= '<i class="far fa-star"></i>';
        }
    }
    
    return $estrellas;
}

// Obtener categorías únicas para el filtro
$categorias = [];
foreach ($hoteles as $hotel) {
    if (!in_array($hotel['categoria'], $categorias)) {
        $categorias[] = $hotel['categoria'];
    }
}
sort($categorias);

// Obtener ciudades únicas para el filtro
$ciudades = [];
foreach ($hoteles as $hotel) {
    if (!in_array($hotel['ciudad'], $ciudades)) {
        $ciudades[] = $hotel['ciudad'];
    }
}
sort($ciudades);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Hoteles y Alojamiento</title>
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
        .hotel-container {
            max-width: 1400px;
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }
        
        .hotel-header {
            background: var(--gradient-secondary);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hotel-header::before {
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
        
        .hotel-header h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }
        
        .hotel-header p {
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
        
        .hotel-content {
            padding: 40px;
            background: #f8fafc;
            position: relative;
        }
        
        .hotel-content::before {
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
        
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .hotel-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
        }
        
        .hotel-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }
        
        .hotel-image {
            height: 220px;
            width: 100%;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hotel-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 1;
        }
        
        .hotel-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .hotel-card:hover .hotel-image img {
            transform: scale(1.1);
        }
        
        .hotel-badge {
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
        }
        
        .available {
            background: #28a745;
            color: white;
        }
        
        .unavailable {
            background: #dc3545;
            color: white;
        }
        
        .hotel-info {
            padding: 25px;
        }
        
        .hotel-header-info {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .hotel-title h3 {
            font-size: 1.4rem;
            color: #212529;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .hotel-location {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .hotel-price {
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
        
        .hotel-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .stars {
            color: #ffc107;
            font-size: 1.1rem;
        }
        
        .rating-number {
            background: var(--gradient-primary);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .hotel-description {
            color: #495057;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        .hotel-services {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .service-tag {
            background: #e9ecef;
            color: #495057;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .service-tag i {
            color: var(--primary-color);
        }
        
        .hotel-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn-hotel {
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
        
        .btn-reserve {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }
        
        .btn-reserve:hover {
            background: var(--gradient-accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
        }
        
        .btn-reserve.disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .btn-reserve.disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .no-hotels {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }
        
        .no-hotels i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .no-hotels h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .no-hotels p {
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
            .hotel-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .hotel-header h1 {
                font-size: 2.8rem;
            }
            
            .hotel-content {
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
            
            .hotel-header {
                padding: 40px 20px;
            }
            
            .hotel-header h1 {
                font-size: 2.2rem;
            }
            
            .hotel-header p {
                font-size: 1.1rem;
            }
            
            .hotel-content {
                padding: 20px;
            }
            
            .hotel-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .hotel-card {
                max-width: 100%;
            }
            
            .results-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .hotel-actions {
                flex-direction: column;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }
        
        @media (max-width: 480px) {
            .hotel-header-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .hotel-price {
                text-align: left;
            }
            
            .service-tag {
                font-size: 0.8rem;
                padding: 5px 10px;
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
        
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }
        }
        
        /* Aplicar animaciones iniciales */
        .hotel-card {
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
                <a href="" class="active">
                    <i class="fas fa-hotel"></i> Hoteles
                </a>
                <a href="sitios_turisticos.php">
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
    <div class="hotel-container">
        <div class="hotel-header">
            <h1>Hoteles y Alojamiento</h1>
            <p>Encuentra el lugar perfecto para tu estancia en Girardot. Desde lujosos hoteles 5 estrellas hasta acogedores hostales para mochileros.</p>
            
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
                    <label for="categoria"><i class="fas fa-star"></i> Categoría</label>
                    <select id="categoria">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria); ?>">
                                <?php 
                                if (is_numeric($categoria)) {
                                    echo $categoria . ' Estrellas';
                                } else {
                                    echo htmlspecialchars($categoria);
                                }
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="precio"><i class="fas fa-dollar-sign"></i> Precio máximo por noche</label>
                    <input type="range" id="precio" min="50000" max="1000000" step="50000" value="500000">
                    <span id="precio-valor">$500.000</span>
                </div>
                
                <button class="btn-search" id="buscar-hoteles">
                    <i class="fas fa-search"></i> Buscar Hoteles
                </button>
            </div>
        </div>
        
        <div class="hotel-content">
            <div class="results-info">
                <div class="results-count">
                    Mostrando <span><?php echo count($hoteles); ?> hoteles</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="precio-asc">Precio: Menor a Mayor</option>
                        <option value="precio-desc">Precio: Mayor a Menor</option>
                        <option value="calificacion">Mejor Calificados</option>
                        <option value="nombre">Nombre A-Z</option>
                    </select>
                </div>
            </div>
            
            <div class="guest-notice">
                <h4><i class="fas fa-info-circle"></i> Modo Invitado - Acceso Limitado</h4>
                <p>Estás explorando los hoteles en modo invitado. Para realizar reservas, consultar disponibilidad exacta y acceder a descuentos exclusivos, necesitas <a href="registro.php"><i class="fas fa-user-plus"></i> crear una cuenta</a> o <a href="login.php"><i class="fas fa-sign-in-alt"></i> iniciar sesión</a>.</p>
            </div>
            
            <div class="hotel-grid">
                <?php if ($no_hoteles): ?>
                    <div class="no-hotels">
                        <i class="fas fa-hotel"></i>
                        <h3>No hay hoteles disponibles</h3>
                        <p>Actualmente no hay hoteles registrados en el sistema. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($hoteles as $index => $hotel): ?>
                        <?php if ($hotel['activo']): // Solo mostrar hoteles activos ?>
                        <div class="hotel-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="hotel-image">
                                <!-- En un caso real, mostraría la imagen del hotel -->
                                <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #<?php echo dechex(rand(100, 255)); ?><?php echo dechex(rand(100, 255)); ?><?php echo dechex(rand(100, 255)); ?> 0%, #<?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?> 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                    <i class="fas fa-hotel"></i>
                                </div>
                                <div class="hotel-badge">
                                    <?php 
                                    if (is_numeric($hotel['categoria'])) {
                                        echo $hotel['categoria'] . ' Estrellas';
                                    } else {
                                        echo htmlspecialchars($hotel['categoria']);
                                    }
                                    ?>
                                </div>
                                <div class="availability-badge <?php echo isset($hotel['activo']) && $hotel['activo'] ? 'available' : 'unavailable'; ?>">
                                    <?php echo isset($hotel['activo']) && $hotel['activo'] ? 'Disponible' : 'No Disponible'; ?>
                                </div>
                            </div>
                            
                            <div class="hotel-info">
                                <div class="hotel-header-info">
                                    <div class="hotel-title">
                                        <h3><?php echo htmlspecialchars($hotel['nombre']); ?></h3>
                                        <div class="hotel-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?php echo htmlspecialchars($hotel['ciudad']); ?>, <?php echo htmlspecialchars($hotel['pais'] ?? ''); ?></span>
                                        </div>
                                    </div>
                                    <div class="hotel-price">
                                        <?php if (isset($hotel['precio_noche']) && $hotel['precio_noche'] > 0): ?>
                                            <div class="price-amount"><?php echo formatearPrecio($hotel['precio_noche']); ?></div>
                                        <?php else: ?>
                                            <div class="price-amount">Consultar</div>
                                        <?php endif; ?>
                                        <div class="price-label">por noche</div>
                                    </div>
                                </div>
                                
                                <div class="hotel-rating">
                                    <div class="stars"><?php echo mostrarEstrellas($hotel['calificacion'] ?? 4.0); ?></div>
                                    <div class="rating-number"><?php echo number_format($hotel['calificacion'] ?? 4.0, 1); ?></div>
                                </div>
                                
                                <p class="hotel-description"><?php echo htmlspecialchars($hotel['descripcion'] ?? ''); ?></p>
                                
                                <div class="hotel-services">
                                    <?php 
                                    $servicios = $hotel['servicios'] ?? [];
                                    foreach ($servicios as $servicio): 
                                    ?>
                                        <div class="service-tag">
                                            <i class="fas fa-check-circle"></i>
                                            <?php echo htmlspecialchars($servicio); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="hotel-actions">
                                    <a href="hotel-detalle.php?id=<?php echo $hotel['id']; ?>" class="btn-hotel btn-details">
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
                    <li><a href="hoteles.php" class="active"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="sitios.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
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
                <p>Actualmente estás explorando los hoteles como invitado. Para realizar reservas, consultar disponibilidad exacta y acceder a descuentos exclusivos, necesitas crear una cuenta.</p>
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
                <i class="fas fa-info-circle"></i> Los hoteles mostrados son administrados desde el panel de administración.
            </div>
        </div>
    </footer>
    
    <!-- Modal para reservas (solo se muestra en modo invitado) -->
    <div id="reservaModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 40px; max-width: 500px; width: 90%; text-align: center; box-shadow: var(--shadow-heavy);">
            <div style="font-size: 4rem; color: var(--accent-color); margin-bottom: 20px;">
                <i class="fas fa-user-lock"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px; font-size: 1.8rem;">Acceso Restringido</h3>
            <p style="color: #495057; line-height: 1.6; margin-bottom: 25px;">
                Para realizar reservas necesitas tener una cuenta en Alma Viajera. 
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
        // Configurar el slider de precio
        const precioSlider = document.getElementById('precio');
        const precioValor = document.getElementById('precio-valor');
        
        if (precioSlider) {
            precioSlider.addEventListener('input', function() {
                const valor = parseInt(this.value);
                precioValor.textContent = '$' + valor.toLocaleString('es-ES');
            });
        }
        
        // Filtrar hoteles
        document.getElementById('buscar-hoteles')?.addEventListener('click', function() {
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            const categoria = document.getElementById('categoria').value.toLowerCase();
            const precioMax = parseInt(document.getElementById('precio').value);
            
            const hoteles = document.querySelectorAll('.hotel-card');
            let hotelesVisibles = 0;
            
            hoteles.forEach(hotel => {
                const hotelUbicacion = hotel.querySelector('.hotel-location span').textContent.toLowerCase();
                const hotelCategoria = hotel.querySelector('.hotel-badge').textContent.toLowerCase();
                const hotelPrecioText = hotel.querySelector('.price-amount')?.textContent.replace(/[^0-9]/g, '') || '0';
                const hotelPrecio = parseInt(hotelPrecioText) || 0;
                
                let mostrar = true;
                
                if (ubicacion && !hotelUbicacion.includes(ubicacion)) {
                    mostrar = false;
                }
                
                if (categoria && !hotelCategoria.includes(categoria)) {
                    mostrar = false;
                }
                
                if (hotelPrecio > 0 && hotelPrecio > precioMax) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    hotel.style.display = 'block';
                    hotelesVisibles++;
                } else {
                    hotel.style.display = 'none';
                }
            });
            
            document.querySelector('.results-count span').textContent = hotelesVisibles + ' hoteles';
        });
        
        // Ordenar hoteles
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.hotel-grid');
            const hoteles = Array.from(document.querySelectorAll('.hotel-card'));
            
            hoteles.sort((a, b) => {
                if (orden === 'precio-asc') {
                    const precioA = parseInt(a.querySelector('.price-amount')?.textContent.replace(/[^0-9]/g, '') || '0');
                    const precioB = parseInt(b.querySelector('.price-amount')?.textContent.replace(/[^0-9]/g, '') || '0');
                    return precioA - precioB;
                } else if (orden === 'precio-desc') {
                    const precioA = parseInt(a.querySelector('.price-amount')?.textContent.replace(/[^0-9]/g, '') || '0');
                    const precioB = parseInt(b.querySelector('.price-amount')?.textContent.replace(/[^0-9]/g, '') || '0');
                    return precioB - precioA;
                } else if (orden === 'calificacion') {
                    const ratingA = parseFloat(a.querySelector('.rating-number')?.textContent || '0');
                    const ratingB = parseFloat(b.querySelector('.rating-number')?.textContent || '0');
                    return ratingB - ratingA;
                } else if (orden === 'nombre') {
                    const nombreA = a.querySelector('h3')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('h3')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                }
                return 0;
            });
            
            // Reordenar en el DOM
            hoteles.forEach((hotel, index) => {
                grid.appendChild(hotel);
                hotel.style.animationDelay = (index * 0.1) + 's';
                hotel.style.animation = 'fadeInUp 0.6s ease forwards';
            });
        });
        
        // Animación de entrada para tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const hotelCards = document.querySelectorAll('.hotel-card');
            
            hotelCards.forEach((card, index) => {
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