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
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Resena.php';

// Inicializar modelos
$usuarioModel = new Usuario();
$eventoModel = new Evento();
$resenaModel = new Resena();

$usuario_actual = $_SESSION['usuario'];
$user_id = $_SESSION['user_id'];

// Obtener datos del usuario desde la BD
$usuario_data = $usuarioModel->getById($user_id);

if (!$usuario_data) {
    session_destroy();
    header('Location: ../perfil/login.php');
    exit();
}

// Cargar eventos desde la BD
$todos_eventos = $eventoModel->getAll();

// Función para formatear fecha
function formatearFecha($fecha) {
    if (!$fecha) return 'Fecha por confirmar';
    
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    $timestamp = strtotime($fecha);
    $diaSemana = $dias[date('w', $timestamp)];
    $dia = date('d', $timestamp);
    $mes = $meses[date('n', $timestamp) - 1];
    $anio = date('Y', $timestamp);
    
    return "$diaSemana $dia de $mes de $anio";
}

// Función para obtener la imagen del evento
function obtenerImagenEvento($evento) {
    if (isset($evento['imagen']) && !empty($evento['imagen'])) {
        return '../uploads/eventos/' . $evento['imagen'];
    }
    return null;
}

// Función para obtener calificación promedio de un evento
function obtenerCalificacionEvento($evento_id, $resenaModel) {
    $reseñas = $resenaModel->getByReferencia('evento', $evento_id);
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

// Función para obtener reseñas de un evento
function obtenerReseñasEvento($evento_id, $resenaModel) {
    return $resenaModel->getByReferencia('evento', $evento_id);
}

// Función para generar un color basado en el nombre del evento
function generarColorEvento($nombre) {
    $colors = [
        ['#9c27b0', '#7b1fa2'], // Morado
        ['#0d6efd', '#0b5ed7'], // Azul
        ['#0dcaf0', '#0bb2d4'], // Cian
        ['#198754', '#157347'], // Verde
        ['#ff6b6b', '#ee5a52'], // Rojo
        ['#fd7e14', '#dc6b12'], // Naranja
        ['#20c997', '#1aa87b'], // Verde menta
        ['#6f42c1', '#5a32a3'], // Púrpura
    ];
    
    $index = crc32($nombre) % count($colors);
    return $colors[$index];
}

// Procesar reseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_resena') {
    $evento_id = intval($_POST['evento_id']);
    $calificacion = intval($_POST['calificacion']);
    $comentario = trim($_POST['comentario']);
    
    $errores = [];
    
    if ($calificacion < 1 || $calificacion > 5) {
        $errores[] = 'La calificación debe ser entre 1 y 5 estrellas';
    }
    
    if (empty($comentario)) {
        $errores[] = 'El comentario es obligatorio';
    }
    
    if (empty($errores)) {
        $nueva_resena = [
            'usuario_id' => $user_id,
            'tipo' => 'evento',
            'referencia_id' => $evento_id,
            'calificacion' => $calificacion,
            'comentario' => $comentario
        ];
        
        if ($resenaModel->create($nueva_resena)) {
            header('Location: eventos.php?resena=exito');
            exit();
        } else {
            $mensaje = 'Error al guardar la reseña. Por favor intenta de nuevo.';
            $tipo_mensaje = 'error';
        }
    } else {
        $mensaje = implode('<br>', $errores);
        $tipo_mensaje = 'error';
    }
}

// Verificar si hay mensaje por URL
if (isset($_GET['resena']) && $_GET['resena'] === 'exito') {
    $mensaje = '¡Gracias por tu reseña! Será visible después de la aprobación del administrador.';
    $tipo_mensaje = 'exito';
}

// Procesar búsqueda y filtros
$eventos_filtrados = $todos_eventos;
$busqueda_realizada = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['accion']) || isset($_GET['buscar'])) {
    $busqueda_realizada = true;
    
    $ubicacion = $_POST['ubicacion'] ?? $_GET['ubicacion'] ?? '';
    $fecha = $_POST['fecha'] ?? $_GET['fecha'] ?? '';
    
    $eventos_filtrados = array_filter($todos_eventos, function($evento) use ($ubicacion, $fecha) {
        if (!empty($ubicacion)) {
            $ciudad_match = stripos($evento['ciudad'] ?? '', $ubicacion) !== false;
            $nombre_match = stripos($evento['titulo'] ?? $evento['nombre'] ?? '', $ubicacion) !== false;
            $lugar_match = stripos($evento['ubicacion'] ?? '', $ubicacion) !== false;
            if (!$ciudad_match && !$nombre_match && !$lugar_match) {
                return false;
            }
        }
        
        if (!empty($fecha)) {
            $fecha_evento = $evento['fecha_evento'] ?? '';
            if ($fecha_evento != $fecha) {
                return false;
            }
        }
        
        return true;
    });
    
    if (empty($eventos_filtrados)) {
        $mensaje = 'No se encontraron eventos con los criterios de búsqueda.';
        $tipo_mensaje = 'info';
    }
}

// Obtener ciudades únicas para el filtro
$ciudades = [];
foreach ($todos_eventos as $evento) {
    if (!in_array($evento['ciudad'], $ciudades)) {
        $ciudades[] = $evento['ciudad'];
    }
}
sort($ciudades);

// Calcular estadísticas
$hoy = time();
$eventos_hoy = array_filter($todos_eventos, function($e) use ($hoy) {
    $fecha_evento = strtotime($e['fecha_evento'] ?? '');
    return $fecha_evento && $fecha_evento >= $hoy && $fecha_evento < ($hoy + 86400);
});

// Próximos eventos
$proximos_eventos = array_filter($todos_eventos, function($e) {
    $fecha_evento = strtotime($e['fecha_evento'] ?? '');
    $hoy = time();
    return $fecha_evento && $fecha_evento > $hoy && $fecha_evento < ($hoy + 30 * 86400);
});
usort($proximos_eventos, function($a, $b) {
    return strtotime($a['fecha_evento'] ?? '') - strtotime($b['fecha_evento'] ?? '');
});

// Función para obtener el estado del evento
function obtenerEstadoEvento($evento) {
    $fecha_inicio = strtotime($evento['fecha_evento'] ?? '');
    $hoy = time();
    
    if (!$fecha_inicio) return 'disponible';
    
    if ($hoy < $fecha_inicio) {
        $diferencia = $fecha_inicio - $hoy;
        if ($diferencia < 86400) {
            return 'hoy';
        } elseif ($diferencia < 604800) {
            return 'proximamente';
        } else {
            return 'disponible';
        }
    } elseif ($hoy >= $fecha_inicio && $hoy < ($fecha_inicio + 86400)) {
        return 'hoy';
    } elseif ($hoy >= $fecha_inicio && $hoy < ($fecha_inicio + 86400 * 7)) {
        return 'en_curso';
    } else {
        return 'finalizado';
    }
}

function obtenerClaseEstado($estado) {
    switch ($estado) {
        case 'hoy':
            return 'estado-hoy';
        case 'proximamente':
            return 'estado-proximo';
        case 'en_curso':
            return 'estado-curso';
        case 'finalizado':
            return 'estado-finalizado';
        default:
            return 'estado-disponible';
    }
}

function obtenerTextoEstado($estado) {
    switch ($estado) {
        case 'hoy':
            return '¡HOY!';
        case 'proximamente':
            return 'PRÓXIMAMENTE';
        case 'en_curso':
            return 'EN CURSO';
        case 'finalizado':
            return 'FINALIZADO';
        default:
            return 'DISPONIBLE';
    }
}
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
            --gradient-footer: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            --gradient-event: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.2);
            --transition-smooth: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            
            /* Estados para eventos */
            --event-hoy: #dc3545;
            --event-proximo: #ffc107;
            --event-curso: #28a745;
            --event-disponible: #17a2b8;
            --event-finalizado: #6c757d;
            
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
        .eventos-container {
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

        /* Search Filters */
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

        /* Mensajes */
        .mensaje {
            margin: 20px 40px;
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

        /* Eventos Content */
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

        /* Eventos Grid - MISMA TARJETA QUE EN EVENTOS ORIGINAL */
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
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .evento-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }

        .evento-image {
            height: 220px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .evento-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .evento-image .default-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%);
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
            text-transform: capitalize;
        }

        .evento-estado-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .estado-hoy {
            background: #dc3545;
            color: white;
            animation: pulse 2s infinite;
        }
        .estado-proximo {
            background: #ffc107;
            color: #333;
        }
        .estado-curso {
            background: #28a745;
            color: white;
        }
        .estado-disponible {
            background: #17a2b8;
            color: white;
        }
        .estado-finalizado {
            background: #6c757d;
            color: white;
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

        .evento-info {
            padding: 25px;
        }

        .evento-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .evento-title h3 {
            font-size: 1.4rem;
            color: #212529;
            font-weight: 600;
            line-height: 1.4;
        }

        .evento-actions {
            display: flex;
            gap: 15px;
            margin-top: 15px;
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
            border: none;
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
        }

        .btn-review:hover {
            background: var(--gradient-primary);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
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
            background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%);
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

        /* Animations */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
            }
        }

        /* Media Queries */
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
            
            .modal-body {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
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
            
            .results-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .evento-actions {
                flex-direction: column;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .modal-content {
                padding: 20px;
            }
            
            .modal-header h2 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .evento-date-badge {
                font-size: 0.8rem;
                padding: 8px;
                min-width: 60px;
            }
            
            .evento-date-badge .day {
                font-size: 1.2rem;
            }
            
            .modal-image {
                height: 180px;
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
                <a href="../index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="buscar_hoteles.php">
                    <i class="fas fa-hotel"></i> Hoteles
                </a>
                <a href="turismo.php">
                    <i class="fas fa-map-marked-alt"></i> Sitios Turísticos
                </a>
                <a href="eventos.php" class="active">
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
    <div class="eventos-container">
        <!-- Hero Section -->
        <div class="eventos-header">
            <h1>Eventos y Actividades</h1>
            <p>Descubre los mejores eventos, festivales y actividades culturales en Girardot. Música, gastronomía, deportes y mucho más.</p>
            
            <!-- Stats integradas -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="numero"><?php echo count($todos_eventos); ?></div>
                    <div class="label">Eventos Disponibles</div>
                </div>
                <div class="stat-card">
                    <div class="numero"><?php echo count($eventos_hoy); ?></div>
                    <div class="label">Eventos HOY</div>
                </div>
                <div class="stat-card">
                    <div class="numero"><?php echo count($proximos_eventos); ?></div>
                    <div class="label">Próximos Eventos</div>
                </div>
            </div>

            <!-- Search Filters -->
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
                    <label for="fecha"><i class="fas fa-calendar-alt"></i> Fecha</label>
                    <input type="date" id="fecha">
                </div>
                
                <button class="btn-search" id="buscar-eventos">
                    <i class="fas fa-search"></i> Buscar Eventos
                </button>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <i class="fas <?php echo $tipo_mensaje === 'exito' ? 'fa-check-circle' : ($tipo_mensaje === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'); ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- Resultados -->
        <div class="eventos-content">
            <div class="results-info">
                <div class="results-count">
                    <?php 
                    $eventos_a_mostrar = $busqueda_realizada ? $eventos_filtrados : $todos_eventos;
                    ?>
                    Mostrando <span><?php echo count($eventos_a_mostrar); ?> eventos</span> disponibles
                </div>
                <div class="sort-options">
                    <label for="ordenar">Ordenar por:</label>
                    <select id="ordenar">
                        <option value="nombre">Nombre A-Z</option>
                        <option value="fecha-asc">Fecha: Próximos</option>
                        <option value="fecha-desc">Fecha: Más lejanos</option>
                    </select>
                </div>
            </div>
            
            <!-- Eventos Grid - MISMA TARJETA QUE EN EVENTOS ORIGINAL -->
            <div class="eventos-grid">
                <?php if (empty($eventos_a_mostrar)): ?>
                    <div class="no-eventos">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No hay eventos disponibles</h3>
                        <p>Actualmente no hay eventos registrados en el sistema con los criterios de búsqueda.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($eventos_a_mostrar as $index => $evento): 
                        $calificacion = obtenerCalificacionEvento($evento['id'], $resenaModel);
                        $reseñasEvento = obtenerReseñasEvento($evento['id'], $resenaModel);
                        $imagen = obtenerImagenEvento($evento);
                        $colorEvento = generarColorEvento($evento['titulo'] ?? 'Evento');
                        $tipo_evento = isset($evento['categoria']) ? $evento['categoria'] : 'Evento';
                        $estado = obtenerEstadoEvento($evento);
                        $clase_estado = obtenerClaseEstado($estado);
                        $texto_estado = obtenerTextoEstado($estado);
                    ?>
                        <div class="evento-card" style="animation-delay: <?php echo $index * 0.1; ?>s;" data-id="<?php echo $evento['id']; ?>">
                            <div class="evento-image">
                                <?php if ($imagen): ?>
                                    <img src="<?php echo $imagen; ?>" alt="<?php echo htmlspecialchars($evento['titulo']); ?>" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'default-image\' style=\'background: linear-gradient(135deg, <?php echo $colorEvento[0]; ?> 0%, <?php echo $colorEvento[1]; ?> 100%);\'><i class=\'fas fa-calendar-alt\'></i></div>';">
                                <?php else: ?>
                                    <div class="default-image" style="background: linear-gradient(135deg, <?php echo $colorEvento[0]; ?> 0%, <?php echo $colorEvento[1]; ?> 100%);">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="evento-badge">
                                    <?php echo htmlspecialchars($tipo_evento); ?>
                                </div>
                                <div class="evento-estado-badge <?php echo $clase_estado; ?>">
                                    <?php echo $texto_estado; ?>
                                </div>
                                <?php if ($evento['fecha_evento']): 
                                    $fecha_evento = strtotime($evento['fecha_evento']);
                                    $dia = date('d', $fecha_evento);
                                    $mes = date('M', $fecha_evento);
                                ?>
                                <div class="evento-date-badge">
                                    <div class="day"><?php echo $dia; ?></div>
                                    <div class="month"><?php echo $mes; ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="evento-info">
                                <div class="evento-title">
                                    <h3><?php echo htmlspecialchars($evento['titulo']); ?></h3>
                                </div>
                                
                                <div class="evento-actions">
                                    <button class="btn-evento btn-details" onclick='verDetallesEvento(<?php echo json_encode($evento); ?>, <?php echo json_encode($calificacion); ?>, <?php echo json_encode($reseñasEvento); ?>)'>
                                        <i class="fas fa-info-circle"></i> Ver Detalles
                                    </button>
                                    <button class="btn-evento btn-review" onclick="abrirModalReseña(<?php echo $evento['id']; ?>, '<?php echo htmlspecialchars($evento['titulo'], ENT_QUOTES); ?>')">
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

    <!-- Modal de Detalles del Evento -->
    <div id="modalDetallesEvento" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-alt"></i> <span id="detalle-nombre"></span></h2>
                <span class="modal-close" onclick="cerrarModalDetalles()">&times;</span>
            </div>
            
            <div class="modal-body">
                <div class="modal-left">
                    <div class="modal-image" id="detalle-imagen"></div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="modal-info-text">
                            <strong>Ubicación</strong>
                            <span id="detalle-ubicacion"></span>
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
                        <div class="modal-info-icon"><i class="fas fa-calendar-alt"></i></div>
                        <div class="modal-info-text">
                            <strong>Fecha inicio</strong>
                            <span id="detalle-fecha-inicio"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="modal-info-text">
                            <strong>Fecha fin</strong>
                            <span id="detalle-fecha-fin"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-clock"></i></div>
                        <div class="modal-info-text">
                            <strong>Hora</strong>
                            <span id="detalle-hora"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-user-tie"></i></div>
                        <div class="modal-info-text">
                            <strong>Organizador</strong>
                            <span id="detalle-organizador"></span>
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
                            <strong>Costo</strong>
                            <span id="detalle-costo"></span>
                        </div>
                    </div>
                    
                    <div class="modal-info-item">
                        <div class="modal-info-icon"><i class="fas fa-users"></i></div>
                        <div class="modal-info-text">
                            <strong>Capacidad</strong>
                            <span id="detalle-capacidad"></span>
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
                    
                    <?php if (isset($evento['artistas']) && !empty($evento['artistas'])): ?>
                    <div class="modal-section-title">
                        <i class="fas fa-music"></i> Artistas / Invitados
                    </div>
                    <div class="modal-description" id="detalle-artistas"></div>
                    <?php endif; ?>
                    
                    <?php if (isset($evento['patrocinadores']) && !empty($evento['patrocinadores'])): ?>
                    <div class="modal-section-title">
                        <i class="fas fa-handshake"></i> Patrocinadores
                    </div>
                    <div class="modal-description" id="detalle-patrocinadores"></div>
                    <?php endif; ?>
                    
                    <div class="modal-section-title">
                        <i class="fas fa-star"></i> Reseñas de Asistentes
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
            
            <form id="formReseña" method="POST" action="eventos.php">
                <input type="hidden" name="accion" value="guardar_resena">
                <input type="hidden" name="evento_id" id="reseña_evento_id" value="">
                
                <div class="form-group">
                    <label>Evento</label>
                    <input type="text" id="reseña_evento_nombre" class="form-control" readonly style="background: #f8f9fa;">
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
                    <textarea id="comentario" name="comentario" placeholder="Comparte tu experiencia en este evento..." required></textarea>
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
                    <li><a href="../index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="buscar_hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="turismo.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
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
                <h3>Mi Cuenta</h3>
                <p>Estás conectado como: <strong><?php echo htmlspecialchars($usuario_data['nombre']); ?></strong></p>
                <p>Disfruta de todos los beneficios de ser miembro: reseñas, descuentos exclusivos y experiencias personalizadas en Girardot.</p>
            </div>
        </div>
        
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
        // Variable global para almacenar el ID del evento actual
        let currentEventoId = null;
        let currentEventoTitulo = '';

        // Función para ver detalles del evento
        function verDetallesEvento(evento, calificacion, reseñas) {
            console.log('Ver detalles del evento:', evento);
            
            if (!evento) {
                console.error('No se recibieron datos del evento');
                return;
            }
            
            currentEventoId = evento.id;
            currentEventoTitulo = evento.titulo;
            
            // Configurar imagen con manejador de error
            const imagenContainer = document.getElementById('detalle-imagen');
            if (evento.imagen) {
                imagenContainer.innerHTML = `<img src="../uploads/eventos/${evento.imagen}" alt="${evento.titulo}" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'default-image\'><i class=\'fas fa-calendar-alt\'></i></div>';">`;
            } else {
                imagenContainer.innerHTML = '<div class="default-image"><i class="fas fa-calendar-alt"></i></div>';
            }
            
            // Formatear fechas
            const fechaInicio = evento.fecha_evento ? new Date(evento.fecha_evento).toLocaleDateString('es-ES', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }) : 'Por confirmar';
            
            const fechaFin = evento.fecha_fin ? new Date(evento.fecha_fin).toLocaleDateString('es-ES', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }) : 'No especificada';
            
            // Formatear hora
            const formatearHora = (hora) => {
                if (!hora) return 'No especificada';
                return new Date('1970-01-01T' + hora).toLocaleTimeString('es-ES', { 
                    hour: '2-digit', 
                    minute: '2-digit',
                    hour12: true 
                });
            };
            
            const horaInicio = evento.hora_inicio ? formatearHora(evento.hora_inicio) : 'No especificada';
            const horaFin = evento.hora_fin ? formatearHora(evento.hora_fin) : '';
            const horaMostrar = horaFin ? `${horaInicio} - ${horaFin}` : horaInicio;
            
            // Llenar datos básicos
            document.getElementById('detalle-nombre').textContent = evento.titulo || 'Evento sin nombre';
            document.getElementById('detalle-ubicacion').textContent = evento.ubicacion || 'No especificada';
            document.getElementById('detalle-ciudad').textContent = evento.ciudad || 'No especificada';
            document.getElementById('detalle-categoria').textContent = evento.categoria || 'Evento';
            document.getElementById('detalle-fecha-inicio').textContent = fechaInicio;
            document.getElementById('detalle-fecha-fin').textContent = fechaFin;
            document.getElementById('detalle-hora').textContent = horaMostrar;
            document.getElementById('detalle-organizador').textContent = evento.organizador || 'No especificado';
            document.getElementById('detalle-telefono').textContent = evento.telefono || 'No disponible';
            document.getElementById('detalle-email').textContent = evento.email || 'No disponible';
            
            // Sitio web
            const webElement = document.getElementById('detalle-web');
            if (evento.sitio_web) {
                webElement.innerHTML = '<a href="' + evento.sitio_web + '" target="_blank" style="color: var(--primary-color);">' + evento.sitio_web + '</a>';
            } else {
                webElement.innerHTML = 'No disponible';
            }
            
            // Costo
            const costoElement = document.getElementById('detalle-costo');
            if (evento.costo && parseFloat(evento.costo) > 0) {
                costoElement.textContent = '$' + new Intl.NumberFormat('es-CO').format(evento.costo) + ' COP';
            } else if (evento.costo && parseFloat(evento.costo) == 0) {
                costoElement.textContent = 'Gratis';
            } else {
                costoElement.textContent = 'No especificado';
            }
            
            // Capacidad
            const capacidadElement = document.getElementById('detalle-capacidad');
            capacidadElement.textContent = evento.capacidad ? evento.capacidad + ' personas' : 'No especificada';
            
            // Calificación
            const calificacionElement = document.getElementById('detalle-calificacion');
            if (calificacion && calificacion.promedio > 0) {
                calificacionElement.innerHTML = calificacion.promedio + ' estrellas (' + calificacion.total + ' reseñas)';
            } else {
                calificacionElement.innerHTML = 'Sin reseñas aún';
            }
            
            // Descripción
            document.getElementById('detalle-descripcion').textContent = evento.descripcion || 'No hay descripción disponible para este evento.';
            
            // Artistas
            const artistasElement = document.getElementById('detalle-artistas');
            if (artistasElement && evento.artistas) {
                artistasElement.textContent = evento.artistas;
            }
            
            // Patrocinadores
            const patrocinadoresElement = document.getElementById('detalle-patrocinadores');
            if (patrocinadoresElement && evento.patrocinadores) {
                patrocinadoresElement.textContent = evento.patrocinadores;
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
                        <p>No hay reseñas disponibles para este evento.</p>
                        <p style="font-size: 0.9rem;">¡Sé el primero en escribir una reseña!</p>
                    </div>
                `;
            }
            
            // Mostrar el modal
            document.getElementById('modalDetallesEvento').style.display = 'flex';
        }

        // Función para cerrar modal de detalles
        function cerrarModalDetalles() {
            document.getElementById('modalDetallesEvento').style.display = 'none';
        }

        // Función para abrir modal de reseña
        function abrirModalReseña(eventoId, eventoTitulo) {
            console.log('Abrir reseña para:', eventoId, eventoTitulo);
            
            currentEventoId = eventoId;
            currentEventoTitulo = eventoTitulo;
            
            document.getElementById('reseña_evento_id').value = eventoId;
            document.getElementById('reseña_evento_nombre').value = eventoTitulo;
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
            if (currentEventoId) {
                cerrarModalDetalles();
                abrirModalReseña(currentEventoId, currentEventoTitulo);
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

        // Filtrar eventos
        document.getElementById('buscar-eventos')?.addEventListener('click', function() {
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            const fecha = document.getElementById('fecha').value;
            
            const eventos = document.querySelectorAll('.evento-card');
            let eventosVisibles = 0;
            
            eventos.forEach(evento => {
                // Aquí se implementaría la lógica de filtrado
                evento.style.display = 'block';
                eventosVisibles++;
            });
            
            const resultsCount = document.querySelector('.results-count span');
            if (resultsCount) {
                resultsCount.textContent = eventosVisibles + ' eventos';
            }
        });

        // Ordenar eventos
        document.getElementById('ordenar')?.addEventListener('change', function() {
            const orden = this.value;
            const grid = document.querySelector('.eventos-grid');
            const eventos = Array.from(document.querySelectorAll('.evento-card'));
            
            eventos.sort((a, b) => {
                if (orden === 'nombre') {
                    const nombreA = a.querySelector('h3')?.textContent.toLowerCase() || '';
                    const nombreB = b.querySelector('h3')?.textContent.toLowerCase() || '';
                    return nombreA.localeCompare(nombreB);
                } else if (orden === 'fecha-asc' || orden === 'fecha-desc') {
                    // Obtener fechas de los atributos data
                    const fechaA = a.dataset.fecha || '';
                    const fechaB = b.dataset.fecha || '';
                    
                    if (orden === 'fecha-asc') {
                        return fechaA.localeCompare(fechaB);
                    } else {
                        return fechaB.localeCompare(fechaA);
                    }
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

        // Cerrar modales con la tecla Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modalDetalles = document.getElementById('modalDetallesEvento');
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
            const modalDetalles = document.getElementById('modalDetallesEvento');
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