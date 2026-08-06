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
require_once __DIR__ . '/../models/SitioTuristico.php';
require_once __DIR__ . '/../models/Transporte.php';
require_once __DIR__ . '/../models/Resena.php';

// Inicializar modelos
$usuarioModel = new Usuario();
$sitioModel = new SitioTuristico();
$transporteModel = new Transporte();
$resenaModel = new Resena();

$usuario_actual = $_SESSION['usuario'];
$user_id = $_SESSION['user_id'];

// Obtener datos del usuario desde la BD
$usuario_data = $usuarioModel->getById($user_id);

// Si no se encuentra el usuario, cerrar sesión
if (!$usuario_data) {
    session_destroy();
    header('Location: ../perfil/login.php');
    exit();
}

// ============================================
// DATOS DE EJEMPLO PARA MOSTRAR SIEMPRE (SOLO PARA DESTINOS Y TRANSPORTES)
// ============================================

// Sitios turísticos de ejemplo (solo se usan si no hay datos en BD)
$sitios_ejemplo = [
    [
        'nombre' => 'Peñalisa',
        'ciudad' => 'Girardot',
        'descripcion' => 'Balneario con piscinas, toboganes y áreas verdes',
        'horario' => '9:00 AM - 6:00 PM',
        'costo_entrada' => 25000,
        'imagen' => 'penalisa.jpg'
    ],
    [
        'nombre' => 'Malecón Turístico',
        'ciudad' => 'Girardot',
        'descripcion' => 'Paseo peatonal a orillas del río Magdalena',
        'horario' => '24 horas',
        'costo_entrada' => 0,
        'imagen' => 'malecon.jpg'
    ],
    [
        'nombre' => 'Catedral de Girardot',
        'ciudad' => 'Girardot',
        'descripcion' => 'Hermosa catedral en el centro de la ciudad',
        'horario' => '7:00 AM - 7:00 PM',
        'costo_entrada' => 0,
        'imagen' => 'catedral.jpg'
    ]
];

// Transportes de ejemplo (solo se usan si no hay datos en BD)
$transportes_ejemplo = [
    [
        'tipo' => 'taxi',
        'empresa' => 'Taxi Girardot',
        'telefono' => '321 456 7890',
        'descripcion' => 'Servicio 24 horas',
        'precio_aproximado' => 15000
    ],
    [
        'tipo' => 'bus',
        'empresa' => 'Transportes Rápido',
        'telefono' => '310 987 6543',
        'descripcion' => 'Rutas turísticas',
        'precio_aproximado' => 5000
    ],
    [
        'tipo' => 'tour',
        'empresa' => 'Girardot Tours',
        'telefono' => '315 555 5555',
        'descripcion' => 'Tours guiados',
        'precio_aproximado' => 80000
    ],
    [
        'tipo' => 'alquiler',
        'empresa' => 'Alquiler de Carros',
        'telefono' => '317 222 3333',
        'descripcion' => 'Vehículos por día',
        'precio_aproximado' => 120000
    ]
];

// ============================================
// CARGAR DATOS REALES (o usar ejemplos si no hay)
// ============================================

// Cargar sitios turísticos
$todos_sitios = $sitioModel->getAll();
if (empty($todos_sitios)) {
    // Si no hay sitios en la BD, usar ejemplos
    $sitios_para_mostrar = $sitios_ejemplo;
} else {
    $sitios_para_mostrar = array_slice($todos_sitios, 0, 3);
}

// Cargar transportes
$todos_transportes = $transporteModel->getAll();
if (empty($todos_transportes)) {
    // Si no hay transportes en la BD, usar ejemplos
    $transportes_para_mostrar = $transportes_ejemplo;
} else {
    $transportes_para_mostrar = array_slice($todos_transportes, 0, 4);
}

// ============================================
// CARGAR SOLO LAS RESEÑAS REALES DEL USUARIO (SIN EJEMPLOS)
// ============================================
$mis_resenas = $resenaModel->getByUsuario($user_id);

// Preparar datos de reseñas para JavaScript (solo las reales)
$resenas_js = [];
foreach ($mis_resenas as $resena) {
    // Obtener nombre del item según el tipo
    $item_nombre = '';
    if ($resena['tipo'] == 'hotel') {
        $item_nombre = 'Hotel #' . $resena['referencia_id'];
    } elseif ($resena['tipo'] == 'sitio') {
        $sitio = $sitioModel->getById($resena['referencia_id']);
        $item_nombre = $sitio ? $sitio['nombre'] : 'Sitio #' . $resena['referencia_id'];
    } elseif ($resena['tipo'] == 'transporte') {
        $transporte = $transporteModel->getById($resena['referencia_id']);
        $item_nombre = $transporte ? $transporte['empresa'] : 'Transporte #' . $resena['referencia_id'];
    } elseif ($resena['tipo'] == 'evento') {
        $item_nombre = 'Evento #' . $resena['referencia_id'];
    }
    
    $resenas_js[] = [
        'id' => $resena['id'],
        'calificacion' => $resena['calificacion'],
        'comentario' => $resena['comentario'],
        'tipo' => $resena['tipo'],
        'item_nombre' => $item_nombre,
        'fecha' => $resena['fecha']
    ];
}

// Procesar actualización de perfil
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_perfil') {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errores = [];
        
        if (empty($nombre)) {
            $errores[] = 'El nombre es obligatorio';
        }
        
        if (empty($email)) {
            $errores[] = 'El email es obligatorio';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El email no es válido';
        }
        
        // Verificar si el email ya está en uso por otro usuario
        if ($email !== $usuario_data['email'] && $usuarioModel->existeEmail($email, $user_id)) {
            $errores[] = 'Este email ya está registrado por otro usuario';
        }
        
        // Validar contraseña si se proporciona
        if (!empty($password)) {
            if (strlen($password) < 6) {
                $errores[] = 'La contraseña debe tener al menos 6 caracteres';
            } elseif ($password !== $confirm_password) {
                $errores[] = 'Las contraseñas no coinciden';
            }
        }
        
        if (empty($errores)) {
            $update_data = [
                'nombre' => $nombre,
                'email' => $email,
                'rol' => 'usuario',
                'estado' => 'activo'
            ];
            
            if ($usuarioModel->update($user_id, $update_data)) {
                if (!empty($password)) {
                    $usuarioModel->updatePassword($user_id, $password);
                }
                
                $mensaje = 'Perfil actualizado correctamente';
                $tipo_mensaje = 'exito';
                // Recargar datos del usuario
                $usuario_data = $usuarioModel->getById($user_id);
            } else {
                $mensaje = 'Error al guardar los cambios';
                $tipo_mensaje = 'error';
            }
        } else {
            $mensaje = implode('<br>', $errores);
            $tipo_mensaje = 'error';
        }
    }
    
    // Procesar eliminación de reseña
    elseif (isset($_POST['accion']) && $_POST['accion'] === 'eliminar_resena') {
        $resena_id = $_POST['resena_id'];
        
        // Verificar que la reseña pertenezca al usuario
        $resena = $resenaModel->getById($resena_id);
        if ($resena && $resena['usuario_id'] == $user_id) {
            if ($resenaModel->delete($resena_id)) {
                $mensaje = 'Reseña eliminada correctamente';
                $tipo_mensaje = 'exito';
                // Recargar reseñas
                $mis_resenas = $resenaModel->getByUsuario($user_id);
            } else {
                $mensaje = 'Error al eliminar la reseña';
                $tipo_mensaje = 'error';
            }
        }
    }
    
    // Procesar edición de reseña
    elseif (isset($_POST['accion']) && $_POST['accion'] === 'editar_resena') {
        $resena_id = $_POST['resena_id'];
        $calificacion = intval($_POST['calificacion']);
        $comentario = trim($_POST['comentario']);
        
        $errores = [];
        
        if ($calificacion < 1 || $calificacion > 5) {
            $errores[] = 'La calificación debe ser entre 1 y 5 estrellas';
        }
        
        if (empty($comentario)) {
            $errores[] = 'El comentario no puede estar vacío';
        } elseif (strlen($comentario) < 10) {
            $errores[] = 'El comentario debe tener al menos 10 caracteres';
        }
        
        if (empty($errores)) {
            // Verificar que la reseña pertenezca al usuario
            $resena = $resenaModel->getById($resena_id);
            if ($resena && $resena['usuario_id'] == $user_id) {
                $update_data = [
                    'calificacion' => $calificacion,
                    'comentario' => $comentario
                ];
                
                if ($resenaModel->update($resena_id, $update_data)) {
                    $mensaje = 'Reseña actualizada correctamente';
                    $tipo_mensaje = 'exito';
                    // Recargar reseñas
                    $mis_resenas = $resenaModel->getByUsuario($user_id);
                } else {
                    $mensaje = 'Error al actualizar la reseña';
                    $tipo_mensaje = 'error';
                }
            }
        } else {
            $mensaje = implode('<br>', $errores);
            $tipo_mensaje = 'error';
        }
    }
}

// Calcular estadísticas de reseñas
$total_resenas = count($mis_resenas);
$calificacion_promedio = 0;
if ($total_resenas > 0) {
    $suma_calificaciones = array_sum(array_column($mis_resenas, 'calificacion'));
    $calificacion_promedio = round($suma_calificaciones / $total_resenas, 1);
}

// Función helper para formatear fecha
function formatearFecha($fecha) {
    if (!$fecha) return 'Fecha no disponible';
    return date('d/m/Y', strtotime($fecha));
}

// ============================================
// DEBUG - Mostrar información (solo visible para administradores)
// ============================================
$debug_info = '';
if (isset($_GET['debug']) && $_GET['debug'] == 1) {
    $debug_info = '<div style="background:#f8d7da; padding:20px; margin:20px; border:2px solid red; border-radius:10px;">';
    $debug_info .= '<h3 style="color:#721c24;">🔍 DEBUG INFO</h3>';
    $debug_info .= '<p><strong>Usuario ID:</strong> ' . $user_id . '</p>';
    $debug_info .= '<p><strong>Usuario datos:</strong> ' . print_r($usuario_data, true) . '</p>';
    $debug_info .= '<p><strong>Sitios en BD:</strong> ' . count($todos_sitios) . '</p>';
    $debug_info .= '<p><strong>Transportes en BD:</strong> ' . count($todos_transportes) . '</p>';
    $debug_info .= '<p><strong>Mis reseñas (reales):</strong> ' . count($mis_resenas) . '</p>';
    $debug_info .= '<p><strong>Reseñas en BD:</strong> ' . count($resenaModel->getAll()) . '</p>';
    $debug_info .= '<p><strong>Usando datos de ejemplo para sitios:</strong> ' . (empty($todos_sitios) ? 'SÍ' : 'NO') . '</p>';
    $debug_info .= '<p><strong>Usando datos de ejemplo para transportes:</strong> ' . (empty($todos_transportes) ? 'SÍ' : 'NO') . '</p>';
    $debug_info .= '</div>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Cuenta - Alma Viajera</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== MI CUENTA CSS (todo el CSS que ya tenías se mantiene igual) ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #0d6efd;
            --secondary-color: #0dcaf0;
            --accent-color: #ff6b6b;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-bg: #f8f9fa;
            --dark-text: #333;
            --gray-text: #666;
            --border-color: #e9ecef;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 5px 15px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 30px rgba(0,0,0,0.15);
            --gradient-primary: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            --gradient-success: linear-gradient(135deg, #28a745 0%, #218838 100%);
            --gradient-warning: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
            --gradient-info: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            --gradient-danger: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: relative;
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
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--secondary-color);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 10px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo-container a {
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
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .nav-links a::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(13, 110, 253, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
            z-index: 0;
        }

        .nav-links a:hover::before {
            width: 200px;
            height: 200px;
        }

        .nav-links a:hover {
            color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }

        .nav-links a.active {
            background: var(--gradient-primary);
            color: white;
            animation: pulse 2s infinite;
        }

        .nav-links a i, .nav-links a span {
            position: relative;
            z-index: 1;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(13, 110, 253, 0); }
            100% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0); }
        }

        /* User Menu */
        .user-menu {
            display: flex;
            align-items: center;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 8px 20px;
            background: var(--light-bg);
            border-radius: 30px;
            border: 2px solid var(--primary-color);
            cursor: pointer;
            transition: all 0.3s;
        }

        .user-info:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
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
            font-size: 0.75rem;
            color: var(--gray-text);
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background: white;
            min-width: 240px;
            box-shadow: var(--shadow-lg);
            border-radius: 15px;
            z-index: 1001;
            top: 100%;
            right: 0;
            margin-top: 10px;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        /* Clase para mantener el menú visible */
        .dropdown-content.visible {
            display: block;
        }

        .dropdown-item {
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item:hover {
            background: var(--light-bg);
            transform: translateX(5px);
        }

        .dropdown-item.logout-item:hover {
            background: #fff5f5;
        }

        .dropdown-icon {
            width: 38px;
            height: 38px;
            background: var(--gradient-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .dropdown-item:hover .dropdown-icon {
            transform: rotate(360deg);
        }

        .dropdown-icon.info-icon {
            background: var(--gradient-info);
        }

        .dropdown-icon.logout-icon {
            background: var(--gradient-danger);
        }

        .dropdown-text h4 {
            font-size: 0.95rem;
            margin-bottom: 3px;
            color: var(--dark-text);
        }

        .dropdown-text p {
            font-size: 0.75rem;
            color: var(--gray-text);
            line-height: 1.2;
        }

        .logout-text h4 {
            color: var(--danger-color);
        }

        /* Info Panel */
        .info-panel {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin: 20px auto;
            max-width: 1400px;
            box-shadow: var(--shadow-md);
            display: none;
            animation: slideDown 0.5s ease;
        }

        .info-panel.active {
            display: block;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }

        .info-card {
            display: flex;
            gap: 20px;
            padding: 20px;
            background: var(--light-bg);
            border-radius: 15px;
            transition: all 0.3s;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .info-card-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .info-card-content h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: var(--dark-text);
        }

        .info-card-content p {
            color: var(--gray-text);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Main Container */
        .account-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
            animation: slideDown 0.8s ease;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient-primary);
        }

        .welcome-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-text h1 {
            font-size: 2.2rem;
            color: var(--dark-text);
            margin-bottom: 10px;
        }

        .welcome-text h1 span {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-text p {
            color: var(--gray-text);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Mensajes */
        .mensaje {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.5s ease;
        }

        .mensaje.exito {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensaje.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .mensaje i {
            font-size: 1.2rem;
        }

        /* Mis Reseñas Section */
        .mis-resenas-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-md);
            animation: fadeInUp 0.8s ease;
        }

        .mis-resenas-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .mis-resenas-header h2 {
            color: var(--dark-text);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .mis-resenas-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .stat-badge {
            background: var(--light-bg);
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
            min-width: 120px;
            transition: all 0.3s;
        }

        .stat-badge:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-badge .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-badge .label {
            font-size: 0.85rem;
            color: var(--gray-text);
        }

        .mis-resenas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .mi-review-card {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s;
            position: relative;
            border-left: 4px solid var(--primary-color);
        }

        .mi-review-card:hover {
            transform: translateY(-5px) translateX(5px);
            box-shadow: var(--shadow-lg);
        }

        .review-category-badge {
            position: absolute;
            top: -10px;
            right: 20px;
            background: var(--gradient-primary);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }

        .mi-review-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .review-item-info h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--dark-text);
            padding-right: 30px;
        }

        .review-date {
            font-size: 0.75rem;
            color: var(--gray-text);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .mi-review-rating {
            color: #ffc107;
            font-size: 0.9rem;
        }

        .mi-review-text {
            font-size: 0.95rem;
            color: var(--dark-text);
            line-height: 1.6;
            margin: 15px 0;
            padding: 10px;
            background: white;
            border-radius: 10px;
            font-style: italic;
        }

        .mi-review-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed var(--border-color);
            flex-wrap: wrap;
            gap: 10px;
        }

        .review-actions {
            display: flex;
            gap: 10px;
        }

        .review-action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .review-action-btn.edit {
            background: var(--primary-color);
            color: white;
        }

        .review-action-btn.edit:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
        }

        .review-action-btn.delete {
            background: var(--danger-color);
            color: white;
        }

        .review-action-btn.delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .no-reviews {
            text-align: center;
            padding: 50px;
            background: var(--light-bg);
            border-radius: 15px;
            color: var(--gray-text);
        }

        .no-reviews i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .no-reviews p {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-md);
            text-align: center;
        }

        .quick-actions h2 {
            color: var(--dark-text);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .action-btn {
            background: var(--light-bg);
            border: 2px solid transparent;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: var(--dark-text);
            display: block;
        }

        .action-btn:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .action-btn i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
            transition: all 0.3s;
        }

        .action-btn:hover i {
            transform: scale(1.2);
        }

        .action-btn h3 {
            font-size: 1rem;
            margin-bottom: 5px;
        }

        .action-btn p {
            font-size: 0.8rem;
            color: var(--gray-text);
        }

        /* Main Grid */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .turismo-section, .transporte-section {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: var(--shadow-md);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h2 {
            color: var(--dark-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s;
        }

        .view-all:hover {
            transform: translateX(5px);
        }

        .destino-item {
            display: flex;
            gap: 20px;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .destino-item:hover {
            border-color: var(--primary-color);
            box-shadow: var(--shadow-sm);
            transform: translateX(5px);
        }

        .destino-img {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            background: linear-gradient(135deg, #28a745, #20c997);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .destino-info h3 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .destino-info p {
            color: var(--gray-text);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .destino-precio {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: var(--primary-color);
            font-weight: 600;
        }

        .destino-contacto {
            font-size: 0.85rem;
            color: var(--gray-text);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .transporte-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }

        .transporte-item:hover {
            border-color: var(--primary-color);
            transform: translateX(5px);
        }

        .transporte-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all 0.3s;
        }

        .transporte-item:hover .transporte-icon {
            transform: rotate(360deg);
        }

        .transporte-info h4 {
            font-size: 0.95rem;
            margin-bottom: 2px;
        }

        .transporte-info p {
            font-size: 0.8rem;
            color: var(--gray-text);
            margin-bottom: 2px;
        }

        .transporte-destinos {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .destinos-mas {
            background: var(--primary-color);
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.7rem;
        }

        /* Profile Section */
        .profile-section {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .edit-profile {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .edit-profile:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .profile-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .profile-field {
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            transition: all 0.3s;
        }

        .profile-field:hover {
            border-color: var(--primary-color);
            box-shadow: var(--shadow-sm);
        }

        .profile-field label {
            font-size: 0.8rem;
            color: var(--gray-text);
            display: block;
            margin-bottom: 5px;
        }

        .profile-field .field-value {
            font-weight: 600;
            color: var(--dark-text);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px) scale(0.9);
                opacity: 0;
            }
            to {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            color: var(--dark-text);
            font-size: 1.5rem;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray-text);
            transition: all 0.3s;
        }

        .close-modal:hover {
            color: var(--danger-color);
            transform: rotate(90deg);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: var(--dark-text);
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Rating Stars */
        .rating-stars {
            display: flex;
            gap: 10px;
            justify-content: center;
            font-size: 2rem;
            margin: 15px 0;
        }

        .rating-stars i {
            cursor: pointer;
            color: #ffc107;
            transition: all 0.3s;
        }

        .rating-stars i:hover {
            transform: scale(1.2);
        }

        .rating-stars i.far {
            color: var(--gray-text);
        }

        .rating-stars i.fas {
            color: #ffc107;
        }

        .save-btn {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .save-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Footer */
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
            transition: width 0.3s;
        }

        .footer-section:hover h3::after {
            width: 100px;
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
            transition: all 0.3s;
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
            transition: all 0.3s;
        }

        .footer-social a:hover {
            background: var(--secondary-color);
            transform: translateY(-5px) rotate(360deg);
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
            transition: all 0.3s;
        }

        .contact-item:hover {
            color: white;
            transform: translateX(5px);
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

        /* Tooltips */
        .tooltip {
            position: absolute;
            background: #333;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            white-space: nowrap;
            z-index: 1000;
            margin-bottom: 5px;
            animation: fadeInUp 0.3s ease;
        }

        .tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: #333 transparent transparent transparent;
        }

        /* Animations */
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
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 992px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .header-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                order: 3;
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            .welcome-content {
                flex-direction: column;
                text-align: center;
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .footer-container {
                grid-template-columns: 1fr;
            }
            
            .mis-resenas-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .mis-resenas-header {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .actions-grid {
                grid-template-columns: 1fr;
            }

            .user-info {
                flex-direction: column;
                text-align: center;
            }
            
            .nav-links {
                flex-wrap: wrap;
            }
            
            .stat-badge {
                min-width: 100%;
            }
            
            .review-actions {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo-container">
                <a href="../index.php">
                    <div class="logo-text">Alma Viajera</div>
                </a>
            </div>
            
            <nav class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i>
                    <span>Inicio</span>
                </a>
                <a href="buscar_hoteles.php">
                    <i class="fas fa-hotel"></i>
                    <span>Hoteles</span>
                </a>
                <a href="turismo.php">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Turismo</span>
                </a>
                <a href="transporte.php">
                    <i class="fas fa-route"></i>
                    <span>Transporte</span>
                </a>
                <a href="eventos.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Eventos</span>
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
                    <div class="dropdown-content" id="dropdownMenu">
                        <div class="dropdown-item" onclick="openEditModal()">
                            <div class="dropdown-icon">
                                <i class="fas fa-user-edit"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Editar Perfil</h4>
                                <p>Actualiza tu información personal</p>
                            </div>
                        </div>
                        <a href="informacion.php" style="text-decoration: none; color: inherit;">
                            <div class="dropdown-item">
                                <div class="dropdown-icon info-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="dropdown-text">
                                    <h4>Información</h4>
                                    <p>Conoce más sobre Alma Viajera</p>
                                </div>
                            </div>
                        </a>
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

    <!-- DEBUG PANEL (solo visible con ?debug=1) -->
    <?php echo $debug_info; ?>

    <!-- Main Container -->
    <div class="account-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="welcome-text">
                    <h1>¡Bienvenido de nuevo, <span><?php echo htmlspecialchars($usuario_data['nombre']); ?></span>!</h1>
                    <p>
                        <i class="fas fa-calendar-check"></i>
                        Miembro desde <?php echo formatearFecha($usuario_data['fecha_registro']); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Mostrar mensajes -->
        <?php if ($mensaje): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <i class="fas <?php echo $tipo_mensaje === 'exito' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- Mis Reseñas Section -->
        <div class="mis-resenas-section">
            <div class="mis-resenas-header">
                <h2>
                    <i class="fas fa-star" style="color: #ffc107;"></i>
                    Mis Reseñas
                </h2>
                <div class="mis-resenas-stats">
                    <div class="stat-badge">
                        <div class="number"><?php echo $total_resenas; ?></div>
                        <div class="label">Total Reseñas</div>
                    </div>
                    <?php if ($total_resenas > 0): ?>
                    <div class="stat-badge">
                        <div class="number"><?php echo $calificacion_promedio; ?></div>
                        <div class="label">Calificación Promedio</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($mis_resenas)): ?>
                <div class="no-reviews">
                    <i class="fas fa-pen"></i>
                    <p>¡Aún no has escrito ninguna reseña!</p>
                    <p>Comparte tu experiencia con otros viajeros</p>
                </div>
            <?php else: ?>
                <div class="mis-resenas-grid">
                    <?php foreach ($mis_resenas as $resena): ?>
                        <?php
                        $categoria_clase = '';
                        $icono_categoria = '';
                        switch ($resena['tipo']) {
                            case 'hotel':
                                $categoria_clase = 'Hotel';
                                $icono_categoria = 'fa-hotel';
                                break;
                            case 'sitio':
                                $categoria_clase = 'Turismo';
                                $icono_categoria = 'fa-umbrella-beach';
                                break;
                            case 'transporte':
                                $categoria_clase = 'Transporte';
                                $icono_categoria = 'fa-bus';
                                break;
                            case 'evento':
                                $categoria_clase = 'Evento';
                                $icono_categoria = 'fa-calendar-alt';
                                break;
                        }
                        
                        // Obtener nombre del item
                        $item_nombre = '';
                        if ($resena['tipo'] == 'hotel') {
                            $item_nombre = 'Hotel #' . $resena['referencia_id'];
                        } elseif ($resena['tipo'] == 'sitio') {
                            $sitio = $sitioModel->getById($resena['referencia_id']);
                            $item_nombre = $sitio ? $sitio['nombre'] : 'Sitio #' . $resena['referencia_id'];
                        } elseif ($resena['tipo'] == 'transporte') {
                            $transporte = $transporteModel->getById($resena['referencia_id']);
                            $item_nombre = $transporte ? $transporte['empresa'] : 'Transporte #' . $resena['referencia_id'];
                        } elseif ($resena['tipo'] == 'evento') {
                            $item_nombre = 'Evento #' . $resena['referencia_id'];
                        }
                        ?>
                        <div class="mi-review-card" id="review-<?php echo $resena['id']; ?>">
                            <div class="review-category-badge">
                                <i class="fas <?php echo $icono_categoria; ?>"></i>
                                <?php echo $categoria_clase; ?>
                            </div>
                            
                            <div class="mi-review-header">
                                <div class="review-item-info">
                                    <h4><?php echo htmlspecialchars($item_nombre); ?></h4>
                                    <div class="review-date">
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo formatearFecha($resena['fecha']); ?>
                                    </div>
                                </div>
                                <div class="mi-review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $resena['calificacion']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <p class="mi-review-text">"<?php echo htmlspecialchars($resena['comentario']); ?>"</p>
                            
                            <div class="mi-review-footer">
                                <div class="review-actions">
                                    <button class="review-action-btn edit" onclick="editarResena(<?php echo $resena['id']; ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('¿Estás seguro de eliminar esta reseña?');">
                                        <input type="hidden" name="accion" value="eliminar_resena">
                                        <input type="hidden" name="resena_id" value="<?php echo $resena['id']; ?>">
                                        <button type="submit" class="review-action-btn delete">
                                            <i class="fas fa-trash-alt"></i> Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Funciones Rápidas -->
        <div class="quick-actions">
            <h2>
                <i class="fas fa-bolt" style="color: var(--primary-color);"></i>
                Funciones Rápidas
            </h2>
            <div class="actions-grid">
                <a href="buscar_hoteles.php" class="action-btn">
                    <i class="fas fa-hotel"></i>
                    <h3>Buscar Hoteles</h3>
                    <p>Encuentra el alojamiento perfecto</p>
                </a>
                <a href="turismo.php" class="action-btn">
                    <i class="fas fa-umbrella-beach"></i>
                    <h3>Turismo</h3>
                    <p>Descubre lugares increíbles</p>
                </a>
                <a href="transporte.php" class="action-btn">
                    <i class="fas fa-bus"></i>
                    <h3>Transporte</h3>
                    <p>Viaja con comodidad y seguridad</p>
                </a>
                <a href="eventos.php" class="action-btn">
                    <i class="fas fa-calendar-week"></i>
                    <h3>Eventos</h3>
                    <p>Actividades y eventos locales</p>
                </a>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- Turismo Section -->
            <div class="turismo-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-umbrella-beach" style="color: #28a745;"></i>
                        Destinos Turísticos
                    </h2>
                    <a href="turismo.php" class="view-all">Ver todos <i class="fas fa-arrow-right"></i></a>
                </div>

                <?php foreach ($sitios_para_mostrar as $sitio): ?>
                    <div class="destino-item">
                        <div class="destino-img">
                            <i class="fas fa-map-marked-alt"></i>
                        </div>
                        <div class="destino-info">
                            <h3><?php echo htmlspecialchars($sitio['nombre']); ?></h3>
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($sitio['ciudad'] ?? 'Girardot'); ?></p>
                            <div class="destino-precio">
                                <i class="fas fa-tag"></i>
                                <span><?php echo ($sitio['costo_entrada'] ?? 0) > 0 ? '$' . number_format($sitio['costo_entrada'], 0) : 'Gratis'; ?></span>
                            </div>
                            <?php if (!empty($sitio['horario'])): ?>
                                <div class="destino-contacto">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo htmlspecialchars($sitio['horario']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Transporte Section -->
            <div class="transporte-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-bus" style="color: var(--primary-color);"></i>
                        Opciones de Transporte
                    </h2>
                    <a href="transporte.php" class="view-all">Ver todas <i class="fas fa-arrow-right"></i></a>
                </div>

                <?php foreach ($transportes_para_mostrar as $transporte): ?>
                    <div class="transporte-item">
                        <div class="transporte-icon">
                            <?php
                            $icono_transporte = 'fa-bus';
                            $tipo = $transporte['tipo'] ?? '';
                            if ($tipo == 'taxi') $icono_transporte = 'fa-taxi';
                            elseif ($tipo == 'bus') $icono_transporte = 'fa-bus';
                            elseif ($tipo == 'tour') $icono_transporte = 'fa-map-signs';
                            elseif ($tipo == 'alquiler') $icono_transporte = 'fa-car';
                            ?>
                            <i class="fas <?php echo $icono_transporte; ?>"></i>
                        </div>
                        <div class="transporte-info">
                            <h4><?php echo htmlspecialchars($transporte['empresa'] ?? $transporte['nombre'] ?? 'Transporte'); ?></h4>
                            <p>
                                <i class="fas fa-tag"></i> <?php echo ucfirst($transporte['tipo'] ?? 'general'); ?>
                            </p>
                            <?php if (!empty($transporte['telefono'])): ?>
                                <p class="transporte-contacto">
                                    <i class="fas fa-phone"></i>
                                    <?php echo htmlspecialchars($transporte['telefono']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Profile Information -->
        <div class="profile-section">
            <div class="profile-header">
                <h2>
                    <i class="fas fa-user-circle" style="color: var(--primary-color);"></i>
                    Información Personal
                </h2>
                <button class="edit-profile" onclick="openEditModal()">
                    <i class="fas fa-edit"></i> Editar Perfil
                </button>
            </div>

            <div class="profile-info">
                <div class="profile-field">
                    <label>Nombre Completo</label>
                    <div class="field-value"><?php echo htmlspecialchars($usuario_data['nombre']); ?></div>
                </div>
                <div class="profile-field">
                    <label>Nombre de Usuario</label>
                    <div class="field-value"><?php echo htmlspecialchars($usuario_actual); ?></div>
                </div>
                <div class="profile-field">
                    <label>Correo Electrónico</label>
                    <div class="field-value"><?php echo htmlspecialchars($usuario_data['email']); ?></div>
                </div>
                <div class="profile-field">
                    <label>Fecha de Registro</label>
                    <div class="field-value"><?php echo formatearFecha($usuario_data['fecha_registro']); ?></div>
                </div>
                <div class="profile-field">
                    <label>Tipo de Cuenta</label>
                    <div class="field-value">
                        <i class="fas fa-user" style="color: var(--primary-color);"></i> 
                        Usuario Estándar
                    </div>
                </div>
                <div class="profile-field">
                    <label>Total Reseñas</label>
                    <div class="field-value">
                        <i class="fas fa-star" style="color: #ffc107;"></i>
                        <?php echo $total_resenas; ?> reseñas
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Perfil -->
    <div class="modal" id="editProfileModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Perfil</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="POST" action="" onsubmit="return validarFormulario(event)">
                <input type="hidden" name="accion" value="actualizar_perfil">
                <div class="form-group">
                    <label for="edit_nombre">Nombre Completo</label>
                    <input type="text" id="edit_nombre" name="nombre" value="<?php echo htmlspecialchars($usuario_data['nombre']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Correo Electrónico</label>
                    <input type="email" id="edit_email" name="email" value="<?php echo htmlspecialchars($usuario_data['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_password">Nueva Contraseña (dejar en blanco para no cambiar)</label>
                    <input type="password" id="edit_password" name="password" placeholder="Mínimo 6 caracteres">
                </div>
                <div class="form-group">
                    <label for="edit_confirm_password">Confirmar Nueva Contraseña</label>
                    <input type="password" id="edit_confirm_password" name="confirm_password" placeholder="Repite la nueva contraseña">
                </div>
                <button type="submit" class="save-btn">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Editar Reseña -->
    <div class="modal" id="editResenaModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Reseña</h2>
                <span class="close-modal" onclick="closeEditResenaModal()">&times;</span>
            </div>
            <form method="POST" action="" onsubmit="return validarResena(event)">
                <input type="hidden" name="accion" value="editar_resena">
                <input type="hidden" id="edit_resena_id" name="resena_id">
                
                <div class="form-group">
                    <label>Calificación</label>
                    <div class="rating-stars" id="edit-rating-stars">
                        <i class="far fa-star" data-rating="1"></i>
                        <i class="far fa-star" data-rating="2"></i>
                        <i class="far fa-star" data-rating="3"></i>
                        <i class="far fa-star" data-rating="4"></i>
                        <i class="far fa-star" data-rating="5"></i>
                    </div>
                    <input type="hidden" id="edit_resena_calificacion" name="calificacion" value="5" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_resena_comentario">Tu Comentario</label>
                    <textarea id="edit_resena_comentario" name="comentario" placeholder="Comparte tu experiencia..." required></textarea>
                </div>
                
                <button type="submit" class="save-btn">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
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
                    <li><a href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="buscar_hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="turismo.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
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
                <h3>Mi Cuenta</h3>
                <p>Estás conectado como: <strong><?php echo htmlspecialchars($usuario_data['nombre']); ?></strong></p>
                <p>Disfruta de todos los beneficios de ser miembro: reseñas, descuentos exclusivos y experiencias personalizadas en Girardot.</p>
                <a href="#" onclick="openEditModal()" style="margin-top: 10px; padding: 10px 20px; background: var(--gradient-primary); color: white; border-radius: 8px; text-decoration: none; display: inline-block;">
                    <i class="fas fa-user-edit"></i> Gestionar Perfil
                </a>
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

    <!-- Datos de reseñas para JavaScript -->
    <script>
        const misResenasData = <?php echo json_encode($resenas_js); ?>;
    </script>
    
    <script>
        // ===== MI CUENTA JAVASCRIPT =====
        let misResenas = [];
        let menuTimeout;

        function inicializarDatosResenas(resenasData) {
            misResenas = resenasData;
            console.log('Reseñas cargadas:', misResenas);
        }

        // Inicializar cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM cargado');
            if (typeof misResenasData !== 'undefined') {
                inicializarDatosResenas(misResenasData);
            }
            initScrollAnimation();
            setActiveNavLink();
            initTooltips();
            initDropdownBehavior();
            
            window.addEventListener('scroll', handleScrollAnimation);
            document.addEventListener('click', handleClickOutsideInfoPanel);
        });

        // Nuevo comportamiento para el menú desplegable
        function initDropdownBehavior() {
            const dropdown = document.querySelector('.dropdown');
            const dropdownContent = document.getElementById('dropdownMenu');
            
            if (dropdown && dropdownContent) {
                dropdown.addEventListener('mouseenter', function() {
                    clearTimeout(menuTimeout);
                    dropdownContent.classList.add('visible');
                });
                
                dropdown.addEventListener('mouseleave', function() {
                    menuTimeout = setTimeout(() => {
                        if (!dropdownContent.matches(':hover')) {
                            dropdownContent.classList.remove('visible');
                        }
                    }, 3000);
                });
                
                dropdownContent.addEventListener('mouseenter', function() {
                    clearTimeout(menuTimeout);
                });
                
                dropdownContent.addEventListener('mouseleave', function() {
                    menuTimeout = setTimeout(() => {
                        dropdownContent.classList.remove('visible');
                    }, 3000);
                });
            }
        }

        // Funciones para cerrar sesión (SIN CONFIRMACIÓN)
        function cerrarSesion() {
            window.location.href = '../perfil/logout.php';
        }

        // Funciones para modales de perfil
        function openEditModal() {
            document.getElementById('editProfileModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editProfileModal').classList.remove('active');
        }

        // Funciones para modal de reseña
        function openEditResenaModal() {
            document.getElementById('editResenaModal').classList.add('active');
        }

        function closeEditResenaModal() {
            document.getElementById('editResenaModal').classList.remove('active');
        }

        // Sistema de estrellas para calificación
        function initRatingStars(containerId, inputId, initialRating = 5) {
            const stars = document.querySelectorAll(`#${containerId} i`);
            const input = document.getElementById(inputId);
            
            stars.forEach(star => {
                star.addEventListener('mouseenter', function() {
                    const rating = this.dataset.rating;
                    stars.forEach(s => {
                        if (s.dataset.rating <= rating) {
                            s.className = 'fas fa-star';
                        } else {
                            s.className = 'far fa-star';
                        }
                    });
                });

                star.addEventListener('mouseleave', function() {
                    const currentRating = input.value;
                    stars.forEach(s => {
                        if (s.dataset.rating <= currentRating) {
                            s.className = 'fas fa-star';
                        } else {
                            s.className = 'far fa-star';
                        }
                    });
                });

                star.addEventListener('click', function() {
                    const rating = this.dataset.rating;
                    input.value = rating;
                    stars.forEach(s => {
                        if (s.dataset.rating <= rating) {
                            s.className = 'fas fa-star';
                        } else {
                            s.className = 'far fa-star';
                        }
                    });
                });
            });

            input.value = initialRating;
            stars.forEach(s => {
                if (s.dataset.rating <= initialRating) {
                    s.className = 'fas fa-star';
                } else {
                    s.className = 'far fa-star';
                }
            });
        }

        // Editar reseña
        function editarResena(resenaId) {
            document.getElementById('edit_resena_id').value = resenaId;
            
            const resena = misResenas.find(r => r.id == resenaId);
            if (resena) {
                document.getElementById('edit_resena_comentario').value = resena.comentario;
                initRatingStars('edit-rating-stars', 'edit_resena_calificacion', resena.calificacion);
            }
            
            openEditResenaModal();
        }

        // Validar formulario de reseña
        function validarResena(event) {
            event.preventDefault();
            
            const calificacion = document.getElementById('edit_resena_calificacion').value;
            const comentario = document.getElementById('edit_resena_comentario').value.trim();
            
            if (calificacion < 1 || calificacion > 5) {
                alert('Por favor, selecciona una calificación válida');
                return false;
            }
            
            if (comentario === '') {
                alert('El comentario no puede estar vacío');
                return false;
            }
            
            if (comentario.length < 10) {
                alert('El comentario debe tener al menos 10 caracteres');
                return false;
            }
            
            event.target.submit();
            return true;
        }

        // Validar formulario de perfil
        function validarFormulario(event) {
            event.preventDefault();
            
            const nombre = document.getElementById('edit_nombre').value.trim();
            const email = document.getElementById('edit_email').value.trim();
            const password = document.getElementById('edit_password').value;
            const confirmPassword = document.getElementById('edit_confirm_password').value;

            if (nombre === '' || email === '') {
                alert('Por favor, completa todos los campos obligatorios');
                return false;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Por favor, ingresa un email válido');
                return false;
            }

            if (password !== '') {
                if (password.length < 6) {
                    alert('La contraseña debe tener al menos 6 caracteres');
                    return false;
                }
                if (password !== confirmPassword) {
                    alert('Las contraseñas no coinciden');
                    return false;
                }
            }

            event.target.submit();
            return true;
        }

        // Toggle Info Panel
        function toggleInfoPanel() {
            window.location.href = 'informacion.php';
        }

        // Cerrar modales al hacer clic fuera
        window.onclick = function(event) {
            const profileModal = document.getElementById('editProfileModal');
            const resenaModal = document.getElementById('editResenaModal');
            
            if (event.target == profileModal) {
                closeEditModal();
            }
            if (event.target == resenaModal) {
                closeEditResenaModal();
            }
        };

        // Animaciones al hacer scroll
        function handleScrollAnimation() {
            const elements = document.querySelectorAll('.action-btn, .destino-item, .transporte-item, .mi-review-card, .profile-field');
            
            elements.forEach(element => {
                const position = element.getBoundingClientRect();
                
                if (position.top < window.innerHeight - 100) {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }
            });
        }

        function handleClickOutsideInfoPanel(event) {
            const panel = document.getElementById('infoPanel');
            const infoBadge = document.querySelector('.dropdown-item[onclick="toggleInfoPanel()"]');
            
            if (panel && panel.classList.contains('active') && 
                !panel.contains(event.target) && 
                (!infoBadge || !infoBadge.contains(event.target))) {
                panel.classList.remove('active');
            }
        }

        function initScrollAnimation() {
            const elements = document.querySelectorAll('.action-btn, .destino-item, .transporte-item, .mi-review-card, .profile-field');
            elements.forEach(element => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            });
            
            setTimeout(() => {
                window.dispatchEvent(new Event('scroll'));
            }, 100);
        }

        function setActiveNavLink() {
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href === 'index.php') {
                    link.classList.add('active');
                }
            });
        }

        function initTooltips() {
            const actionButtons = document.querySelectorAll('.review-action-btn');
            actionButtons.forEach(button => {
                button.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'tooltip';
                    tooltip.textContent = this.classList.contains('edit') ? 'Editar reseña' : 'Eliminar reseña';
                    this.appendChild(tooltip);
                });
                
                button.addEventListener('mouseleave', function() {
                    const tooltip = this.querySelector('.tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });
            });
        }
    </script>
</body>
</html>