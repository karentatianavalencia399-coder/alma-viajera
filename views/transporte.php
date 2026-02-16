<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar opciones de transporte desde el archivo JSON del administrador
$transporte_file = '../transporte.json'; // Ajusta la ruta según tu estructura de carpetas

function cargarTransporte($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

// Cargar opciones de transporte
$transportes = cargarTransporte($transporte_file);

// Si no hay opciones de transporte, mostrar mensaje
$no_transportes = empty($transportes);

// Función para formatear precio
function formatearPrecio($precio) {
    if ($precio == 0) {
        return 'Consultar';
    }
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para formatear duración
function formatearDuracion($minutos) {
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    
    if ($horas > 0 && $mins > 0) {
        return $horas . 'h ' . $mins . 'm';
    } elseif ($horas > 0) {
        return $horas . ' horas';
    } else {
        return $mins . ' minutos';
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

// Obtener ciudades de origen únicas para el filtro
$origenes = [];
foreach ($transportes as $transporte) {
    if (!in_array($transporte['origen'], $origenes)) {
        $origenes[] = $transporte['origen'];
    }
}
sort($origenes);

// Obtener ciudades de destino únicas para el filtro
$destinos = [];
foreach ($transportes as $transporte) {
    if (!in_array($transporte['destino'], $destinos)) {
        $destinos[] = $transporte['destino'];
    }
}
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
        .transporte-container {
            max-width: 1400px;
            margin: 30px auto;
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
            padding: 60px 40px;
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
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }
        
        .transporte-header p {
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
            min-width: 180px;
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
        
        .transporte-content {
            padding: 40px;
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
        
        .transporte-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .transporte-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
        }
        
        .transporte-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }
        
        .transporte-header-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid var(--primary-color);
        }
        
        .transporte-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-transporte);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .transporte-type {
            background: rgba(13, 110, 253, 0.1);
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .transporte-body {
            padding: 25px;
        }
        
        .route-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            position: relative;
        }
        
        .route-point {
            text-align: center;
            flex: 1;
        }
        
        .route-point .city {
            font-size: 1.3rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 5px;
        }
        
        .route-point .label {
            font-size: 0.85rem;
            color: #6c757d;
            text-transform: uppercase;
        }
        
        .route-line {
            flex: 0 0 80px;
            position: relative;
            height: 2px;
            background: #dee2e6;
        }
        
        .route-line i {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: var(--primary-color);
            background: white;
            padding: 5px;
            border-radius: 50%;
            font-size: 1rem;
        }
        
        .transporte-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 15px;
        }
        
        .detail-item {
            text-align: center;
        }
        
        .detail-item i {
            color: var(--primary-color);
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .detail-item .value {
            font-weight: 700;
            color: #212529;
            font-size: 1.1rem;
        }
        
        .detail-item .label {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .company-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding: 10px;
            background: #e9ecef;
            border-radius: 10px;
        }
        
        .company-logo {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        
        .company-details {
            flex: 1;
        }
        
        .company-name {
            font-weight: 700;
            color: #212529;
            margin-bottom: 3px;
        }
        
        .company-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ffc107;
            font-size: 0.9rem;
        }
        
        .company-rating span {
            color: #6c757d;
            margin-left: 5px;
        }
        
        .schedule-info {
            margin-bottom: 20px;
        }
        
        .schedule-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 8px 0;
            border-bottom: 1px dashed #dee2e6;
        }
        
        .schedule-item:last-child {
            border-bottom: none;
        }
        
        .schedule-time {
            font-weight: 700;
            color: var(--primary-color);
            min-width: 100px;
        }
        
        .schedule-days {
            color: #495057;
            font-size: 0.95rem;
        }
        
        .schedule-badge {
            background: #28a745;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .transporte-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 2px solid #e9ecef;
        }
        
        .transporte-price {
            text-align: left;
        }
        
        .price-amount {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1;
        }
        
        .price-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .btn-transporte {
            padding: 12px 25px;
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
            background: var(--gradient-transporte);
            color: white;
            border: none;
        }
        
        .btn-transporte:hover {
            background: var(--gradient-accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
        }
        
        .btn-details {
            padding: 12px 25px;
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
            background: var(--light-blue);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-details:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }
        
        .btn-disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .no-transportes {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }
        
        .no-transportes i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .no-transportes h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .no-transportes p {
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
            .transporte-grid {
                grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .transporte-header h1 {
                font-size: 2.8rem;
            }
            
            .transporte-content {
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
            
            .transporte-header {
                padding: 40px 20px;
            }
            
            .transporte-header h1 {
                font-size: 2.2rem;
            }
            
            .transporte-header p {
                font-size: 1.1rem;
            }
            
            .transporte-content {
                padding: 20px;
            }
            
            .transporte-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .transporte-card {
                max-width: 100%;
            }
            
            .results-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .route-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .route-line {
                transform: rotate(90deg);
                width: 80px;
                margin: 10px 0;
            }
            
            .transporte-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .transporte-footer {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }
        
        @media (max-width: 480px) {
            .transporte-header-card {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .schedule-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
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
        .transporte-card {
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
                    <label for="tipo"><i class="fas fa-bus"></i> Tipo de Transporte</label>
                    <select id="tipo">
                        <option value="">Todos los tipos</option>
                        <?php foreach ($tipos as $tipo): ?>
                            <option value="<?php echo htmlspecialchars($tipo); ?>"><?php echo htmlspecialchars($tipo); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="origen"><i class="fas fa-map-marker-alt"></i> Origen</label>
                    <select id="origen">
                        <option value="">Todos los orígenes</option>
                        <?php foreach ($origenes as $origen): ?>
                            <option value="<?php echo htmlspecialchars($origen); ?>"><?php echo htmlspecialchars($origen); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="destino"><i class="fas fa-flag-checkered"></i> Destino</label>
                    <select id="destino">
                        <option value="">Todos los destinos</option>
                        <?php foreach ($destinos as $destino): ?>
                            <option value="<?php echo htmlspecialchars($destino); ?>"><?php echo htmlspecialchars($destino); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="fecha"><i class="fas fa-calendar"></i> Fecha de Viaje</label>
                    <input type="date" id="fecha">
                </div>
                
                <button class="btn-search" id="buscar-transporte">
                    <i class="fas fa-search"></i> Buscar Transporte
                </button>
            </div>
        </div>
        
        <div class="transporte-content">
            <div class="results-info">
                <div class="results-count">
                    Mostrando <span><?php echo count($transportes); ?> opciones de transporte</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="precio-asc">Precio: Menor a Mayor</option>
                        <option value="precio-desc">Precio: Mayor a Menor</option>
                        <option value="duracion">Duración</option>
                        <option value="salida">Hora de salida</option>
                    </select>
                </div>
            </div>
            
            <div class="guest-notice">
                <h4><i class="fas fa-info-circle"></i> Modo Invitado - Acceso Limitado</h4>
                <p>Estás explorando las opciones de transporte en modo invitado. Para realizar reservas y comprar pasajes, necesitas <a href="registro.php"><i class="fas fa-user-plus"></i> crear una cuenta</a> o <a href="login.php"><i class="fas fa-sign-in-alt"></i> iniciar sesión</a>.</p>
            </div>
            
            <div class="transporte-grid">
                <?php if ($no_transportes): ?>
                    <div class="no-transportes">
                        <i class="fas fa-bus"></i>
                        <h3>No hay opciones de transporte disponibles</h3>
                        <p>Actualmente no hay opciones de transporte registradas en el sistema. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($transportes as $index => $transporte): ?>
                        <?php if ($transporte['activo']): // Solo mostrar transportes activos ?>
                        <div class="transporte-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="transporte-header-card">
                                <div class="transporte-icon">
                                    <?php 
                                    $icono = 'fa-bus';
                                    if ($transporte['tipo'] == 'Taxi' || $transporte['tipo'] == 'Taxi Ejecutivo') {
                                        $icono = 'fa-taxi';
                                    } elseif ($transporte['tipo'] == 'Alquiler de Carros') {
                                        $icono = 'fa-car';
                                    } elseif ($transporte['tipo'] == 'Moto' || $transporte['tipo'] == 'Moto Taxi') {
                                        $icono = 'fa-motorcycle';
                                    } elseif ($transporte['tipo'] == 'Lancha' || $transporte['tipo'] == 'Bote') {
                                        $icono = 'fa-ship';
                                    } elseif ($transporte['tipo'] == 'Bicicleta') {
                                        $icono = 'fa-bicycle';
                                    }
                                    ?>
                                    <i class="fas <?php echo $icono; ?>"></i>
                                </div>
                                <div class="transporte-type">
                                    <i class="fas fa-tag"></i>
                                    <?php echo htmlspecialchars($transporte['tipo']); ?>
                                </div>
                            </div>
                            
                            <div class="transporte-body">
                                <div class="route-info">
                                    <div class="route-point">
                                        <div class="city"><?php echo htmlspecialchars($transporte['origen']); ?></div>
                                        <div class="label">Origen</div>
                                    </div>
                                    <div class="route-line">
                                        <i class="fas fa-arrow-right"></i>
                                    </div>
                                    <div class="route-point">
                                        <div class="city"><?php echo htmlspecialchars($transporte['destino']); ?></div>
                                        <div class="label">Destino</div>
                                    </div>
                                </div>
                                
                                <div class="transporte-details">
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <div class="value"><?php echo formatearDuracion($transporte['duracion']); ?></div>
                                        <div class="label">Duración</div>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-chair"></i>
                                        <div class="value"><?php echo $transporte['capacidad']; ?></div>
                                        <div class="label">Capacidad</div>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-check"></i>
                                        <div class="value"><?php echo $transporte['frecuencia']; ?></div>
                                        <div class="label">Frecuencia</div>
                                    </div>
                                </div>
                                
                                <?php if (isset($transporte['empresa']) && !empty($transporte['empresa'])): ?>
                                <div class="company-info">
                                    <div class="company-logo">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <div class="company-details">
                                        <div class="company-name"><?php echo htmlspecialchars($transporte['empresa']); ?></div>
                                        <?php if (isset($transporte['calificacion'])): ?>
                                        <div class="company-rating">
                                            <?php 
                                            $calificacion = $transporte['calificacion'];
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $calificacion) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } elseif ($i - 0.5 <= $calificacion) {
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                            ?>
                                            <span>(<?php echo number_format($calificacion, 1); ?>)</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (isset($transporte['horarios']) && !empty($transporte['horarios'])): ?>
                                <div class="schedule-info">
                                    <?php foreach (array_slice($transporte['horarios'], 0, 2) as $horario): ?>
                                    <div class="schedule-item">
                                        <div class="schedule-time">
                                            <i class="far fa-clock"></i> <?php echo htmlspecialchars($horario['salida']); ?>
                                        </div>
                                        <div class="schedule-days">
                                            <?php echo htmlspecialchars($horario['dias']); ?>
                                        </div>
                                        <?php if (isset($horario['disponible']) && $horario['disponible']): ?>
                                        <div class="schedule-badge">Disponible</div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                    <?php if (count($transporte['horarios']) > 2): ?>
                                    <div style="text-align: center; margin-top: 10px; color: #6c757d; font-size: 0.9rem;">
                                        +<?php echo count($transporte['horarios']) - 2; ?> horarios más
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="transporte-footer">
                                <div class="transporte-price">
                                    <?php if (isset($transporte['precio']) && $transporte['precio'] > 0): ?>
                                        <div class="price-amount"><?php echo formatearPrecio($transporte['precio']); ?></div>
                                        <div class="price-label">por persona/trayecto</div>
                                    <?php else: ?>
                                        <div class="price-amount">Consultar</div>
                                        <div class="price-label">precio variable</div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <a href="transporte-detalle.php?id=<?php echo $transporte['id']; ?>" class="btn-details">
                                        <i class="fas fa-info-circle"></i> Detalles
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
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php" class="active"><i class="fas fa-route"></i> Transporte</a></li>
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
                <p>Actualmente estás explorando las opciones de transporte como invitado. Para realizar reservas y comprar pasajes, necesitas crear una cuenta.</p>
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
                <i class="fas fa-info-circle"></i> Las opciones de transporte mostradas son administradas desde el panel de administración.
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
                Para realizar reservas de transporte necesitas tener una cuenta en Alma Viajera. 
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
        // Filtrar opciones de transporte
        document.getElementById('buscar-transporte')?.addEventListener('click', function() {
            const tipo = document.getElementById('tipo').value.toLowerCase();
            const origen = document.getElementById('origen').value.toLowerCase();
            const destino = document.getElementById('destino').value.toLowerCase();
            
            const transportes = document.querySelectorAll('.transporte-card');
            let transportesVisibles = 0;
            
            transportes.forEach(transporte => {
                const transporteTipo = transporte.querySelector('.transporte-type').textContent.toLowerCase();
                const transporteOrigen = transporte.querySelector('.route-point:first-child .city').textContent.toLowerCase();
                const transporteDestino = transporte.querySelector('.route-point:last-child .city').textContent.toLowerCase();
                
                let mostrar = true;
                
                if (tipo && !transporteTipo.includes(tipo)) {
                    mostrar = false;
                }
                
                if (origen && !transporteOrigen.includes(origen)) {
                    mostrar = false;
                }
                
                if (destino && !transporteDestino.includes(destino)) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    transporte.style.display = 'block';
                    transportesVisibles++;
                } else {
                    transporte.style.display = 'none';
                }
            });
            
            document.querySelector('.results-count span').textContent = transportesVisibles + ' opciones de transporte';
        });
        
        // Ordenar opciones de transporte
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.transporte-grid');
            const transportes = Array.from(document.querySelectorAll('.transporte-card'));
            
            transportes.sort((a, b) => {
                if (orden === 'precio-asc' || orden === 'precio-desc') {
                    const precioA = a.querySelector('.price-amount')?.textContent;
                    const precioB = b.querySelector('.price-amount')?.textContent;
                    
                    const valorA = precioA === 'Consultar' ? 999999999 : parseInt(precioA.replace(/[^0-9]/g, '') || '0');
                    const valorB = precioB === 'Consultar' ? 999999999 : parseInt(precioB.replace(/[^0-9]/g, '') || '0');
                    
                    return orden === 'precio-asc' ? valorA - valorB : valorB - valorA;
                } else if (orden === 'duracion') {
                    const duracionA = a.querySelector('.detail-item .value').textContent;
                    const duracionB = b.querySelector('.detail-item .value').textContent;
                    
                    const convertirADuracion = (dur) => {
                        if (dur.includes('h') && dur.includes('m')) {
                            const partes = dur.split(' ');
                            const horas = parseInt(partes[0]) || 0;
                            const minutos = parseInt(partes[2]) || 0;
                            return horas * 60 + minutos;
                        } else if (dur.includes('h')) {
                            return parseInt(dur) * 60;
                        } else {
                            return parseInt(dur) || 0;
                        }
                    };
                    
                    const minsA = convertirADuracion(duracionA);
                    const minsB = convertirADuracion(duracionB);
                    
                    return minsA - minsB;
                } else if (orden === 'salida') {
                    // Asumimos que el primer horario es el de salida más temprano
                    const horarioA = a.querySelector('.schedule-time')?.textContent.replace(/[^0-9:]/g, '') || '00:00';
                    const horarioB = b.querySelector('.schedule-time')?.textContent.replace(/[^0-9:]/g, '') || '00:00';
                    
                    return horarioA.localeCompare(horarioB);
                }
                return 0;
            });
            
            // Reordenar en el DOM
            transportes.forEach((transporte, index) => {
                grid.appendChild(transporte);
                transporte.style.animationDelay = (index * 0.1) + 's';
                transporte.style.animation = 'fadeInUp 0.6s ease forwards';
            });
        });
        
        // Animación de entrada para tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const transporteCards = document.querySelectorAll('.transporte-card');
            
            transporteCards.forEach((card, index) => {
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