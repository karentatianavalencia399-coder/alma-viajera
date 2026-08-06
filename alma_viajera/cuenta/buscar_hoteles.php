<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol']) || $_SESSION['rol'] != 'usuario') {
    header('Location: ../perfil/login.php');
    exit();
}

// Cargar modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Resena.php';

// Inicializar modelos
$usuarioModel = new Usuario();
$hotelModel = new Hotel();
$resenaModel = new Resena();

$usuario_actual = $_SESSION['usuario'];

// Obtener datos del usuario
$usuario_data = $usuarioModel->getById($_SESSION['user_id']);

// Si no se encuentra el usuario, cerrar sesión
if (!$usuario_data) {
    session_destroy();
    header('Location: ../perfil/login.php');
    exit();
}

// Cargar hoteles desde la base de datos
$todos_hoteles = $hotelModel->getAll();

// Función para formatear precio (copiada de hoteles.php)
function formatearPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para obtener la URL de la imagen del hotel (copiada de hoteles.php)
function obtenerImagenHotel($hotel) {
    if (isset($hotel['imagen']) && !empty($hotel['imagen']) && $hotel['imagen'] != 'hotel_default.jpg') {
        return '../uploads/hoteles/' . $hotel['imagen'];
    }
    return null; // Retorna null para usar la imagen por defecto con gradiente
}

// Función para obtener calificación promedio de un hotel
function obtenerCalificacionHotel($hotel_id, $resenaModel) {
    $reseñas = $resenaModel->getByReferencia('hotel', $hotel_id);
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

// Función para obtener reseñas de un hotel
function obtenerReseñasHotel($hotel_id, $resenaModel) {
    return $resenaModel->getByReferencia('hotel', $hotel_id);
}

// Cargar reseñas existentes
$reseñas = $resenaModel->getAll();

// Procesar envío de reseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_resena') {
    $hotel_id = intval($_POST['hotel_id']);
    $calificacion = intval($_POST['calificacion']);
    $comentario = trim($_POST['comentario']);
    
    $errores = [];
    
    if ($calificacion < 1 || $calificacion > 5) {
        $errores[] = 'La calificación debe ser entre 1 y 5 estrellas';
    }
    
    if (empty($comentario)) {
        $errores[] = 'El comentario es obligatorio';
    }
    
    // Buscar el hotel para obtener su nombre
    $hotel = $hotelModel->getById($hotel_id);
    
    if (empty($errores) && $hotel) {
        // Crear nueva reseña
        $nueva_resena = [
            'usuario_id' => $_SESSION['user_id'],
            'tipo' => 'hotel',
            'referencia_id' => $hotel_id,
            'calificacion' => $calificacion,
            'comentario' => $comentario
        ];
        
        if ($resenaModel->create($nueva_resena)) {
            $mensaje = '¡Gracias por tu reseña! Será visible después de la aprobación del administrador.';
            $tipo_mensaje = 'exito';
        } else {
            $mensaje = 'Error al guardar la reseña. Por favor intenta de nuevo.';
            $tipo_mensaje = 'error';
        }
    } else {
        $mensaje = implode('<br>', $errores);
        $tipo_mensaje = 'error';
    }
}

// Procesar búsqueda y filtros
$hoteles_filtrados = $todos_hoteles;
$busqueda_realizada = false;
$mensaje = $mensaje ?? '';
$tipo_mensaje = $tipo_mensaje ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['accion']) || isset($_GET['buscar'])) {
    $busqueda_realizada = true;
    
    $ubicacion = $_POST['ubicacion'] ?? $_GET['ubicacion'] ?? '';
    
    // Filtrar por ciudad o nombre
    $hoteles_filtrados = array_filter($todos_hoteles, function($hotel) use ($ubicacion) {
        if (!empty($ubicacion)) {
            $ciudad_match = stripos($hotel['ciudad'] ?? '', $ubicacion) !== false;
            $nombre_match = stripos($hotel['nombre'] ?? '', $ubicacion) !== false;
            if (!$ciudad_match && !$nombre_match) {
                return false;
            }
        }
        return true;
    });
    
    if (empty($hoteles_filtrados)) {
        $mensaje = 'No se encontraron hoteles con los criterios de búsqueda.';
        $tipo_mensaje = 'info';
    }
}

// Obtener todas las ciudades únicas de los hoteles para el filtro
$ciudades = [];
foreach ($todos_hoteles as $hotel) {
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
    <title>Hoteles - Alma Viajera</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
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
            --gradient-footer: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.2);
            --transition-smooth: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            
            /* Estados */
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            
            /* Escala de grises */
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
            
            /* Texto */
            --text-dark: #333;
            --text-light: #6c757d;
            --text-white: #ffffff;
            
            /* Bordes */
            --border-color: #e0e0e0;
            --border-radius-sm: 8px;
            --border-radius-md: 12px;
            --border-radius-lg: 16px;
            --border-radius-xl: 20px;
            --border-radius-circle: 50%;
            
            /* Espaciado */
            --spacing-xs: 5px;
            --spacing-sm: 10px;
            --spacing-md: 15px;
            --spacing-lg: 20px;
            --spacing-xl: 25px;
            --spacing-xxl: 30px;
            
            /* Tamaños */
            --container-max-width: 1400px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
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
                radial-gradient(circle at 20% 80%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255,255,255,0.1) 0%, transparent 50%);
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
            max-width: var(--container-max-width);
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

        /* User Menu */
        .user-menu {
            position: relative;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 20px;
            border-radius: 40px;
            background: var(--gray-100);
            border: 2px solid var(--primary-color);
            transition: var(--transition-smooth);
        }
        .user-info:hover {
            background: var(--gray-200);
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--border-radius-circle);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-white);
            font-size: 1.2rem;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 0.95rem;
        }

        .user-role {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        /* Dropdown */
        .dropdown {
            position: relative;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 60px;
            min-width: 280px;
            background: var(--text-white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-heavy);
            z-index: 1001;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            padding: var(--spacing-md) var(--spacing-lg);
            cursor: pointer;
            transition: var(--transition-smooth);
            border-bottom: 1px solid var(--border-color);
        }
        .dropdown-item:last-child {
            border-bottom: none;
        }
        .dropdown-item:hover {
            background: var(--gray-100);
            transform: translateX(5px);
        }

        .dropdown-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--border-radius-md);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-white);
            font-size: 1.2rem;
            transition: transform var(--transition-smooth);
        }
        .dropdown-item:hover .dropdown-icon {
            transform: rotate(360deg);
        }

        .dropdown-icon.info-icon {
            background: var(--gradient-secondary);
        }
        .dropdown-icon.logout-icon {
            background: var(--gradient-accent);
        }

        .dropdown-text h4 {
            margin: 0;
            font-size: 0.95rem;
            color: var(--text-dark);
        }
        .dropdown-text p {
            margin: 5px 0 0;
            font-size: 0.75rem;
            color: var(--text-light);
        }

        .logout-item:hover {
            background: #fff5f5;
        }
        .logout-text h4 {
            color: var(--danger-color);
        }

        /* Info Panel */
        .info-panel {
            position: fixed;
            top: 0;
            right: -100%;
            width: 100%;
            max-width: 500px;
            height: 100vh;
            background: var(--text-white);
            box-shadow: -5px 0 30px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: var(--spacing-xxl);
            overflow-y: auto;
            transition: right var(--transition-smooth);
        }
        .info-panel.active {
            right: 0;
        }

        .info-grid {
            display: grid;
            gap: var(--spacing-lg);
            margin-top: var(--spacing-lg);
        }

        .info-card {
            display: flex;
            gap: var(--spacing-md);
            padding: var(--spacing-lg);
            background: var(--gray-100);
            border-radius: var(--border-radius-lg);
            transition: transform var(--transition-smooth);
        }
        .info-card:hover {
            transform: translateY(-5px);
        }

        .info-card-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--border-radius-md);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-white);
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .info-card-content h3 {
            margin: 0 0 5px;
            font-size: 1.1rem;
        }
        .info-card-content p {
            margin: 0;
            color: var(--text-light);
            font-size: 0.95rem;
        }

        /* Main Container */
        .hotel-container {
            max-width: var(--container-max-width);
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }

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

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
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

        /* Hero Section */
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

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-lg);
            margin: 40px 0 0;
            position: relative;
            z-index: 10;
        }

        .stat-card {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius-xl);
            padding: var(--spacing-xl);
            text-align: center;
            box-shadow: var(--shadow-medium);
            transition: transform var(--transition-smooth);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-heavy);
        }

        .stat-card .numero {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: var(--spacing-xs);
        }
        .stat-card .label {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        /* Filtros Section */
        .filtros-section {
            background: white;
            border-radius: var(--border-radius-xl);
            padding: var(--spacing-xxl);
            margin: 0 40px 40px;
            box-shadow: var(--shadow-medium);
        }

        .filtros-section h2 {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            margin-bottom: var(--spacing-lg);
            font-size: 1.3rem;
            color: var(--primary-color);
        }

        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
            margin-bottom: var(--spacing-lg);
        }

        .filtro-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filtro-group label {
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--text-dark);
        }
        .filtro-group label i {
            color: var(--primary-color);
        }

        .filtro-group input,
        .filtro-group select {
            padding: 12px;
            border: 2px solid var(--gray-300);
            border-radius: var(--border-radius-sm);
            font-size: 0.95rem;
            transition: var(--transition-smooth);
            font-family: 'Poppins', sans-serif;
        }
        .filtro-group input:focus,
        .filtro-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }

        .filtros-actions {
            display: flex;
            gap: var(--spacing-md);
            justify-content: flex-end;
            margin-top: var(--spacing-lg);
        }

        .btn-buscar {
            background: var(--gradient-primary);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
            position: relative;
            overflow: hidden;
        }

        .btn-buscar::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-buscar:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.6);
        }

        .btn-buscar:hover::before {
            left: 100%;
        }

        .btn-buscar:hover i {
            transform: scale(1.1);
        }

        .btn-limpiar {
            background: var(--gradient-accent);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
            position: relative;
            overflow: hidden;
        }

        .btn-limpiar::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-limpiar:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.6);
        }

        .btn-limpiar:hover::before {
            left: 100%;
        }

        .btn-limpiar:hover i {
            transform: rotate(180deg);
        }

        /* Mensajes */
        .mensaje {
            margin: 0 40px 20px;
            padding: var(--spacing-md) var(--spacing-lg);
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            background: white;
        }

        .mensaje.exito {
            border-left: 4px solid var(--success-color);
            color: #155724;
        }
        .mensaje.error {
            border-left: 4px solid var(--danger-color);
            color: #721c24;
        }
        .mensaje.info {
            border-left: 4px solid var(--info-color);
            color: #0c5460;
        }

        /* Hotel Content */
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

        /* Hotel Grid - MISMA TARJETA QUE EN HOTELES.PHP */
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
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
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .hotel-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }

        .hotel-image {
            height: 200px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .hotel-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .hotel-image .default-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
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
            pointer-events: none;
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
            padding: 20px;
        }

        .hotel-title {
            margin-bottom: 10px;
        }

        .hotel-title h3 {
            font-size: 1.3rem;
            color: #212529;
            font-weight: 600;
        }

        .hotel-price-badge {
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

        .hotel-location {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #6c757d;
            font-size: 0.9rem;
            margin: 8px 0;
        }

        .hotel-location i {
            color: var(--primary-color);
            font-size: 0.8rem;
        }

        .hotel-actions {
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
            font-family: 'Poppins', sans-serif;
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

        /* Estrellas selector para el modal de reseña */
        .estrellas-seleccion {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: var(--spacing-lg) 0;
        }

        .estrella-selector {
            font-size: 2rem;
            cursor: pointer;
            color: #ffd700;
            transition: transform var(--transition-smooth);
        }
        .estrella-selector:hover {
            transform: scale(1.2);
        }

        /* Footer Styles */
        .main-footer {
            background: var(--gradient-footer);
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
            max-width: var(--container-max-width);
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
            max-width: var(--container-max-width);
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

        /* Responsive */
        @media (max-width: 1024px) {
            .hotel-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: var(--spacing-md);
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hotel-header h1 {
                font-size: 2.5rem;
            }
            
            .hotel-header p {
                font-size: 1.1rem;
            }
            
            .filtros-section {
                margin: 0 20px 30px;
                padding: var(--spacing-lg);
            }
            
            .filtros-actions {
                flex-direction: column;
            }
            
            .btn-buscar,
            .btn-limpiar {
                width: 100%;
                justify-content: center;
            }
            
            .hotel-content {
                padding: 20px;
            }
            
            .results-info {
                flex-direction: column;
                gap: var(--spacing-md);
                text-align: center;
            }
            
            .modal-body {
                grid-template-columns: 1fr;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .hotel-header h1 {
                font-size: 1.8rem;
            }
            
            .hotel-header p {
                font-size: 1rem;
            }
            
            .stat-card .numero {
                font-size: 2rem;
            }
            
            .hotel-grid {
                grid-template-columns: 1fr;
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
                <a href="../index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="buscar_hoteles.php" class="active">
                    <i class="fas fa-hotel"></i> Hoteles
                </a>
                <a href="turismo.php">
                    <i class="fas fa-map-marked-alt"></i> Turismo
                </a>
                <a href="eventos.php">
                    <i class="fas fa-calendar-alt"></i> Eventos
                </a>
                <a href="transporte.php">
                    <i class="fas fa-route"></i> Transporte
                </a>
            </nav>
            
            <div class="user-menu">
                <div class="dropdown">
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="user-details">
                            <span class="user-name"><?php echo htmlspecialchars($usuario_data['nombre']); ?></span>
                            <span class="user-role">
                                <i class="fas fa-star" style="color: gold;"></i> Miembro
                            </span>
                        </div>
                    </div>
                    <!-- Dropdown -->
                    <div class="dropdown-content">
                        <div class="dropdown-item" onclick="toggleInfoPanel()">
                            <div class="dropdown-icon info-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Información</h4>
                                <p>Conoce más sobre Alma Viajera</p>
                            </div>
                        </div>
                        <div class="dropdown-item logout-item" onclick="cerrarSesion()">
                            <div class="dropdown-icon logout-icon">
                                <i class="fas fa-sign-out-alt"></i>
                            </div>
                            <div class="dropdown-text logout-text">
                                <h4>Cerrar Sesión</h4>
                                <p>Salir de tu cuenta de forma segura</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Info Panel -->
    <div class="info-panel" id="infoPanel">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-info-circle" style="color: var(--primary-color);"></i>
                Sobre Alma Viajera
            </h2>
            <i class="fas fa-times" style="font-size: 1.5rem; cursor: pointer; color: var(--gray-600);" onclick="toggleInfoPanel()"></i>
        </div>
        
        <div class="info-grid">
            <div class="info-card">
                <div class="info-card-icon">
                    <i class="fas fa-globe-americas"></i>
                </div>
                <div class="info-card-content">
                    <h3>Nuestra Misión</h3>
                    <p>Conectar a los viajeros con las mejores experiencias en Girardot, facilitando la planificación de sus viajes y descubriendo los tesoros escondidos de la región.</p>
                </div>
            </div>
            
            <div class="info-card">
                <div class="info-card-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <div class="info-card-content">
                    <h3>Compromiso</h3>
                    <p>Trabajamos con los mejores proveedores locales para garantizar experiencias auténticas y de calidad, apoyando el turismo sostenible en la región.</p>
                </div>
            </div>
            
            <div class="info-card">
                <div class="info-card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="info-card-content">
                    <h3>Comunidad</h3>
                    <p>Más de 10,000 viajeros confían en nosotros para sus aventuras. Únete a nuestra comunidad y comparte tus experiencias.</p>
                </div>
            </div>
            
            <div class="info-card">
                <div class="info-card-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="info-card-content">
                    <h3>Seguridad</h3>
                    <p>Tus reseñas están protegidas y tu información personal es tratada con los más altos estándares de seguridad.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="hotel-container">
        <!-- Hero Section -->
        <div class="hotel-header">
            <h1>Hoteles y Alojamiento</h1>
            <p>Encuentra el lugar perfecto para tu estancia en Girardot. Desde lujosos hoteles hasta acogedores alojamientos para disfrutar tu viaje.</p>
            
            <!-- Stats integradas -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="numero"><?php echo count($todos_hoteles); ?></div>
                    <div class="label">Hoteles Disponibles</div>
                </div>
                <div class="stat-card">
                    <div class="numero"><?php echo count($ciudades); ?></div>
                    <div class="label">Ciudades</div>
                </div>
                <div class="stat-card">
                    <div class="numero"><?php echo count($reseñas); ?></div>
                    <div class="label">Reseñas</div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-section">
            <h2><i class="fas fa-sliders-h"></i> Filtros de Búsqueda</h2>
            
            <form method="POST" action="">
                <div class="filtros-grid">
                    <div class="filtro-group">
                        <label><i class="fas fa-map-marker-alt"></i> Ciudad o nombre del hotel</label>
                        <input type="text" name="ubicacion" placeholder="Ej: Girardot, Melgar, Hotel..." value="<?php echo htmlspecialchars($_POST['ubicacion'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="filtros-actions">
                    <button type="submit" name="buscar" class="btn-buscar">
                        <i class="fas fa-search"></i> Buscar Hoteles
                    </button>
                    <a href="buscar_hoteles.php" class="btn-limpiar">
                        <i class="fas fa-redo-alt"></i> Limpiar Filtros
                    </a>
                </div>
            </form>
        </div>

        <!-- Mensajes -->
        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <i class="fas <?php echo $tipo_mensaje === 'exito' ? 'fa-check-circle' : ($tipo_mensaje === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'); ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- Resultados -->
        <div class="hotel-content">
            <div class="results-info">
                <div class="results-count">
                    <?php 
                    $hoteles_a_mostrar = $busqueda_realizada ? $hoteles_filtrados : $todos_hoteles;
                    ?>
                    Mostrando <span><?php echo count($hoteles_a_mostrar); ?> hoteles</span> disponibles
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
            
            <!-- Hotel Grid - MISMA TARJETA QUE EN HOTELES.PHP -->
            <div class="hotel-grid">
                <?php if (empty($hoteles_a_mostrar)): ?>
                    <div class="no-hotels">
                        <i class="fas fa-hotel"></i>
                        <h3>No hay hoteles disponibles</h3>
                        <p>Actualmente no hay hoteles registrados en el sistema con los criterios de búsqueda.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($hoteles_a_mostrar as $index => $hotel): 
                        $calificacion = obtenerCalificacionHotel($hotel['id'], $resenaModel);
                        $reseñasHotel = obtenerReseñasHotel($hotel['id'], $resenaModel);
                        $imagenHotel = obtenerImagenHotel($hotel);
                        
                        // Asegurar que todos los campos tengan valores por defecto
                        $hotel['categoria'] = $hotel['categoria'] ?? 'No especificada';
                        $hotel['direccion'] = $hotel['direccion'] ?? 'No especificada';
                        $hotel['telefono'] = $hotel['telefono'] ?? 'No disponible';
                        $hotel['email'] = $hotel['email'] ?? 'No disponible';
                        $hotel['sitio_web'] = $hotel['sitio_web'] ?? '';
                        $hotel['habitaciones'] = $hotel['habitaciones'] ?? 0;
                        $hotel['servicios'] = $hotel['servicios'] ?? '';
                        $hotel['descripcion'] = $hotel['descripcion'] ?? 'No hay descripción disponible.';
                        $hotel['horario_checkin'] = $hotel['horario_checkin'] ?? '15:00';
                        $hotel['horario_checkout'] = $hotel['horario_checkout'] ?? '12:00';
                        $hotel['estado'] = $hotel['estado'] ?? 'activo';
                    ?>
                        <div class="hotel-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <div class="hotel-image">
                                <?php if ($imagenHotel): ?>
                                    <img src="<?php echo $imagenHotel; ?>" alt="<?php echo htmlspecialchars($hotel['nombre']); ?>" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'default-image\'><i class=\'fas fa-hotel\'></i></div>';">
                                <?php else: ?>
                                    <div class="default-image">
                                        <i class="fas fa-hotel"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="hotel-badge">
                                    <?php echo htmlspecialchars($hotel['categoria']); ?>
                                </div>
                                <div class="availability-badge <?php echo $hotel['estado'] === 'activo' ? 'available' : 'unavailable'; ?>">
                                    <?php echo $hotel['estado'] === 'activo' ? 'Disponible' : 'No disponible'; ?>
                                </div>
                                
                                <!-- Precio en fondo rojo -->
                                <div class="hotel-price-badge">
                                    <?php echo ($hotel['precio_noche'] ?? 0) > 0 ? formatearPrecio($hotel['precio_noche']) : 'Consultar'; ?>
                                    <span class="price-small">por noche</span>
                                </div>
                            </div>
                            
                            <div class="hotel-info">
                                <div class="hotel-title">
                                    <h3><?php echo htmlspecialchars($hotel['nombre']); ?></h3>
                                </div>
                                
                                <div class="hotel-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($hotel['ciudad']); ?></span>
                                </div>
                                
                                <div class="hotel-actions">
                                    <button class="btn-details" onclick='verDetallesHotel(<?php echo json_encode($hotel); ?>, <?php echo json_encode($calificacion); ?>, <?php echo json_encode($reseñasHotel); ?>)'>
                                        <i class="fas fa-info-circle"></i> Ver Detalles
                                    </button>
                                    <button class="btn-review" onclick="abrirModalReseña(<?php echo $hotel['id']; ?>, '<?php echo htmlspecialchars($hotel['nombre'], ENT_QUOTES); ?>')">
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

    <!-- Modal de Detalles del Hotel -->
    <div id="modalDetallesHotel" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-hotel"></i> <span id="detalle-nombre"></span></h2>
                <span class="modal-close" onclick="cerrarModalDetalles()">&times;</span>
            </div>
            
            <div class="modal-body">
                <div class="modal-left">
                    <div class="modal-image" id="detalle-imagen"></div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="modal-info-text">
                            <strong>Dirección</strong>
                            <span id="detalle-direccion"></span>
                        </div>
                    </div>
                    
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
                            <strong>Categoría</strong>
                            <span id="detalle-categoria"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-bed"></i></div>
                        <div class="modal-info-text">
                            <strong>Habitaciones</strong>
                            <span id="detalle-habitaciones"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-clock"></i></div>
                        <div class="modal-info-text">
                            <strong>Check-in / Check-out</strong>
                            <span id="detalle-horarios"></span>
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
                            <strong>Precio por noche</strong>
                            <span id="detalle-precio"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-star"></i></div>
                        <div class="modal-info-text">
                            <strong>Calificación</strong>
                            <span id="detalle-calificacion"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="modal-info-text">
                            <strong>Estado</strong>
                            <span id="detalle-estado"></span>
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
                        <i class="fas fa-star"></i> Reseñas de Clientes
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
            
            <form id="formReseña" method="POST" action="">
                <input type="hidden" name="accion" value="guardar_resena">
                <input type="hidden" name="hotel_id" id="reseña_hotel_id" value="">
                
                <div class="form-group">
                    <label>Hotel</label>
                    <input type="text" id="reseña_hotel_nombre" class="form-control" readonly style="background: #f8f9fa;">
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
                    <textarea id="comentario" name="comentario" placeholder="Comparte tu experiencia en este hotel..." required></textarea>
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
            <!-- Sección 1: Alma Viajera -->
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
            
            <!-- Sección 2: Enlaces Rápidos -->
            <div class="footer-section">
                <h3>Enlaces Rápidos</h3>
                <ul class="footer-links">
                    <li><a href="../index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="buscar_hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="turismo.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php"><i class="fas fa-route"></i> Transporte</a></li>
                </ul>
            </div>
            
            <!-- Sección 3: Información de Contacto -->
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
            
            <!-- Sección 4: Mi Cuenta -->
            <div class="footer-section">
                <h3>Mi Cuenta</h3>
                <p>Estás conectado como: <strong><?php echo htmlspecialchars($usuario_data['nombre']); ?></strong></p>
                <p>Disfruta de todos los beneficios de ser miembro: reseñas, descuentos exclusivos y experiencias personalizadas en Girardot.</p>
            </div>
        </div>
        
        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
            <div class="footer-disclaimer">
                <i class="fas fa-info-circle"></i> Plataforma de turismo y reservas para Girardot y sus alrededores.
            </div>
        </div>
    </footer>
    
    <script>
        // Variable global para almacenar el ID del hotel actual
        let currentHotelId = null;
        let currentHotelNombre = '';

        // Función para ver detalles del hotel
        function verDetallesHotel(hotel, calificacion, reseñas) {
            console.log('Ver detalles del hotel:', hotel);
            
            if (!hotel) {
                console.error('No se recibieron datos del hotel');
                return;
            }
            
            currentHotelId = hotel.id;
            currentHotelNombre = hotel.nombre;
            
            // Configurar imagen con manejador de error
            const imagenContainer = document.getElementById('detalle-imagen');
            if (hotel.imagen && hotel.imagen !== 'hotel_default.jpg') {
                imagenContainer.innerHTML = `<img src="../uploads/hoteles/${hotel.imagen}" alt="${hotel.nombre}" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'default-image\'><i class=\'fas fa-hotel\'></i></div>';">`;
            } else {
                imagenContainer.innerHTML = '<div class="default-image"><i class="fas fa-hotel"></i></div>';
            }
            
            // Llenar datos básicos
            document.getElementById('detalle-nombre').textContent = hotel.nombre || 'Hotel sin nombre';
            document.getElementById('detalle-direccion').textContent = hotel.direccion || 'No especificada';
            document.getElementById('detalle-ciudad').textContent = hotel.ciudad || 'No especificada';
            document.getElementById('detalle-categoria').textContent = hotel.categoria || 'No especificada';
            document.getElementById('detalle-habitaciones').textContent = hotel.habitaciones ? hotel.habitaciones + ' habitaciones' : 'No especificado';
            document.getElementById('detalle-horarios').textContent = (hotel.horario_checkin || '15:00') + ' - ' + (hotel.horario_checkout || '12:00');
            document.getElementById('detalle-telefono').textContent = hotel.telefono || 'No disponible';
            document.getElementById('detalle-email').textContent = hotel.email || 'No disponible';
            
            // Sitio web
            const webElement = document.getElementById('detalle-web');
            if (hotel.sitio_web) {
                webElement.innerHTML = '<a href="' + hotel.sitio_web + '" target="_blank" style="color: var(--primary-color);">' + hotel.sitio_web + '</a>';
            } else {
                webElement.innerHTML = 'No disponible';
            }
            
            // Precio
            const precioElement = document.getElementById('detalle-precio');
            if (hotel.precio_noche && hotel.precio_noche > 0) {
                precioElement.textContent = '$' + new Intl.NumberFormat('es-CO').format(hotel.precio_noche) + ' COP';
            } else {
                precioElement.textContent = 'Consultar disponibilidad';
            }
            
            // Calificación
            const calificacionElement = document.getElementById('detalle-calificacion');
            if (calificacion && calificacion.promedio > 0) {
                calificacionElement.innerHTML = calificacion.promedio + ' estrellas (' + calificacion.total + ' reseñas)';
            } else {
                calificacionElement.innerHTML = 'Sin reseñas aún';
            }
            
            // Estado
            const estadoElement = document.getElementById('detalle-estado');
            if (hotel.estado === 'activo') {
                estadoElement.innerHTML = '<span style="color: #28a745;">Disponible</span>';
            } else {
                estadoElement.innerHTML = '<span style="color: #dc3545;">No disponible</span>';
            }
            
            // Descripción
            document.getElementById('detalle-descripcion').textContent = hotel.descripcion || 'No hay descripción disponible para este hotel.';
            
            // Mostrar servicios
            const serviciosContainer = document.getElementById('detalle-servicios');
            serviciosContainer.innerHTML = '';
            
            if (hotel.servicios) {
                const serviciosArray = hotel.servicios.split(',').map(s => s.trim());
                serviciosArray.forEach(servicio => {
                    if (servicio) {
                        const tag = document.createElement('span');
                        tag.className = 'modal-service-tag';
                        tag.innerHTML = '<i class="fas fa-check-circle"></i> ' + servicio;
                        serviciosContainer.appendChild(tag);
                    }
                });
            } else {
                serviciosContainer.innerHTML = '<p style="color: #6c757d;">No hay servicios especificados.</p>';
            }
            
            // Mostrar reseñas
            const reseñasContainer = document.getElementById('detalle-reseñas');
            if (reseñas && reseñas.length > 0) {
                let html = '';
                reseñas.forEach(reseña => {
                    html += `
                        <div class="modal-review-item">
                            <div class="modal-review-header">
                                <span class="modal-review-user">${reseña.nombre_usuario || 'Usuario'}</span>
                                <div class="modal-review-stars">${'★'.repeat(reseña.calificacion)}${'☆'.repeat(5 - reseña.calificacion)}</div>
                            </div>
                            <div class="modal-review-comment">${reseña.comentario || ''}</div>
                            <div class="modal-review-date">${new Date(reseña.fecha).toLocaleDateString()}</div>
                        </div>
                    `;
                });
                reseñasContainer.innerHTML = html;
            } else {
                reseñasContainer.innerHTML = `
                    <div class="modal-no-reviews">
                        <i class="fas fa-star" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <p>No hay reseñas disponibles para este hotel.</p>
                        <p style="font-size: 0.9rem;">¡Sé el primero en escribir una reseña!</p>
                    </div>
                `;
            }
            
            // Mostrar el modal
            document.getElementById('modalDetallesHotel').style.display = 'flex';
        }

        // Función para cerrar modal de detalles
        function cerrarModalDetalles() {
            document.getElementById('modalDetallesHotel').style.display = 'none';
        }

        // Función para abrir modal de reseña
        function abrirModalReseña(hotelId, hotelNombre) {
            console.log('Abrir reseña para:', hotelId, hotelNombre);
            
            currentHotelId = hotelId;
            currentHotelNombre = hotelNombre;
            
            document.getElementById('reseña_hotel_id').value = hotelId;
            document.getElementById('reseña_hotel_nombre').value = hotelNombre;
            document.getElementById('calificacion_input').value = 5;
            
            // Resetear estrellas
            const estrellas = document.querySelectorAll('#rating-stars .rating-star');
            estrellas.forEach((star, index) => {
                if (index < 5) {
                    star.className = 'fas fa-star rating-star';
                }
            });
            
            document.getElementById('modalEscribirReseña').style.display = 'flex';
        }

        // Función para abrir modal de reseña desde detalles
        function abrirModalReseñaDesdeDetalles() {
            if (currentHotelId) {
                cerrarModalDetalles();
                abrirModalReseña(currentHotelId, currentHotelNombre);
            }
        }

        // Función para cerrar modal de reseña
        function cerrarModalReseña() {
            document.getElementById('modalEscribirReseña').style.display = 'none';
            document.getElementById('formReseña').reset();
        }

        // Función para toggle del panel de información
        function toggleInfoPanel() {
            const panel = document.getElementById('infoPanel');
            panel.classList.toggle('active');
        }

        // Función para cerrar sesión (SIN CONFIRMACIÓN)
        function cerrarSesion() {
            window.location.href = '../perfil/logout.php';
        }

        // Sistema de calificación con estrellas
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
        });

        // Filtrar hoteles
        document.getElementById('buscar-hoteles')?.addEventListener('click', function() {
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            
            const hoteles = document.querySelectorAll('.hotel-card');
            let hotelesVisibles = 0;
            
            hoteles.forEach(hotel => {
                const hotelUbicacion = hotel.querySelector('.hotel-location span')?.textContent.toLowerCase() || '';
                
                let mostrar = true;
                
                if (ubicacion && !hotelUbicacion.includes(ubicacion)) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    hotel.style.display = 'block';
                    hotelesVisibles++;
                } else {
                    hotel.style.display = 'none';
                }
            });
            
            const resultsCount = document.querySelector('.results-count span');
            if (resultsCount) {
                resultsCount.textContent = hotelesVisibles + ' hoteles';
            }
        });

        // Ordenar hoteles
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.hotel-grid');
            const hoteles = Array.from(document.querySelectorAll('.hotel-card'));
            
            hoteles.sort((a, b) => {
                if (orden === 'nombre') {
                    const nombreA = a.querySelector('h3')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('h3')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                } else if (orden === 'precio') {
                    const precioA = parseFloat(a.querySelector('.hotel-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    const precioB = parseFloat(b.querySelector('.hotel-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    return precioA - precioB;
                } else if (orden === 'precio_desc') {
                    const precioA = parseFloat(a.querySelector('.hotel-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    const precioB = parseFloat(b.querySelector('.hotel-price-badge')?.textContent.replace(/[^0-9]/g, '') || 0);
                    return precioB - precioA;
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

        // Cerrar modales con la tecla Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modalDetalles = document.getElementById('modalDetallesHotel');
                const modalReseña = document.getElementById('modalEscribirReseña');
                const infoPanel = document.getElementById('infoPanel');
                
                if (modalDetalles && modalDetalles.style.display === 'flex') {
                    cerrarModalDetalles();
                }
                if (modalReseña && modalReseña.style.display === 'flex') {
                    cerrarModalReseña();
                }
                if (infoPanel && infoPanel.classList.contains('active')) {
                    infoPanel.classList.remove('active');
                }
            }
        });

        // Cerrar modales al hacer clic fuera
        window.onclick = function(event) {
            const modalDetalles = document.getElementById('modalDetallesHotel');
            const modalReseña = document.getElementById('modalEscribirReseña');
            const infoPanel = document.getElementById('infoPanel');
            
            if (event.target === modalDetalles) {
                cerrarModalDetalles();
            }
            if (event.target === modalReseña) {
                cerrarModalReseña();
            }
            if (infoPanel && event.target === infoPanel) {
                infoPanel.classList.remove('active');
            }
        };
    </script>
</body>
</html>