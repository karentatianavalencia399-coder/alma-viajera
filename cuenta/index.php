<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol']) || $_SESSION['rol'] != 'usuario') {
    header('Location: ../login.php');
    exit();
}

// Cargar datos del usuario
$usuarios_file = '../usuarios.json';
$usuario_actual = $_SESSION['usuario'];

function cargarUsuarios($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

// Cargar reseñas del usuario
$resenas_file = '../resenas.json';
function cargarResenas($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

$usuarios = cargarUsuarios($usuarios_file);
$usuario_data = $usuarios[$usuario_actual] ?? null;
$todas_resenas = cargarResenas($resenas_file);

// Filtrar reseñas del usuario actual
$mis_resenas = array_filter($todas_resenas, function($resena) use ($usuario_actual) {
    return $resena['usuario'] === $usuario_actual;
});

// Si no se encuentra el usuario, cerrar sesión
if (!$usuario_data) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

// Procesar actualización de perfil
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_perfil') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validaciones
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
    foreach ($usuarios as $username => $user) {
        if ($username !== $usuario_actual && $user['email'] === $email) {
            $errores[] = 'Este email ya está registrado por otro usuario';
            break;
        }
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
        // Actualizar datos
        $usuarios[$usuario_actual]['nombre'] = $nombre;
        $usuarios[$usuario_actual]['email'] = $email;
        
        if (!empty($password)) {
            $usuarios[$usuario_actual]['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        
        if (file_put_contents($usuarios_file, json_encode($usuarios, JSON_PRETTY_PRINT))) {
            $mensaje = 'Perfil actualizado correctamente';
            $tipo_mensaje = 'exito';
            // Actualizar datos en sesión para mostrarlos inmediatamente
            $usuario_data = $usuarios[$usuario_actual];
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_resena') {
    $resena_id = $_POST['resena_id'];
    
    if (isset($todas_resenas[$resena_id]) && $todas_resenas[$resena_id]['usuario'] === $usuario_actual) {
        unset($todas_resenas[$resena_id]);
        // Reindexar el array
        $todas_resenas = array_values($todas_resenas);
        
        if (file_put_contents($resenas_file, json_encode($todas_resenas, JSON_PRETTY_PRINT))) {
            $mensaje = 'Reseña eliminada correctamente';
            $tipo_mensaje = 'exito';
            // Recargar mis reseñas
            $mis_resenas = array_filter($todas_resenas, function($resena) use ($usuario_actual) {
                return $resena['usuario'] === $usuario_actual;
            });
        } else {
            $mensaje = 'Error al eliminar la reseña';
            $tipo_mensaje = 'error';
        }
    }
}

// Actualizar último acceso
$usuarios[$usuario_actual]['ultimo_acceso'] = date('Y-m-d H:i:s');
file_put_contents($usuarios_file, json_encode($usuarios, JSON_PRETTY_PRINT));

// Calcular estadísticas de reseñas
$total_resenas = count($mis_resenas);
$calificacion_promedio = 0;
if ($total_resenas > 0) {
    $suma_calificaciones = array_sum(array_column($mis_resenas, 'calificacion'));
    $calificacion_promedio = round($suma_calificaciones / $total_resenas, 1);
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

        .nav-links a i {
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }

        .nav-links a span {
            position: relative;
            z-index: 1;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(13, 110, 253, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(13, 110, 253, 0);
            }
        }

        .user-menu {
            display: flex;
            align-items: center;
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

        /* Header Dropdown Menus */
        .dropdown {
            position: relative;
            display: inline-block;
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

        .review-item-info .review-date {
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

        .review-likes-info {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--accent-color);
            font-size: 0.85rem;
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
            margin-bottom: 20px;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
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

        /* Mensajes de notificación */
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

        /* Funciones Rápidas */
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

        /* Main Content Grid */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Turismo Section */
        .turismo-section {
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

        .destino-info {
            flex: 1;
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

        .destino-status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            background: #d4edda;
            color: #155724;
        }

        /* Transporte Section */
        .transporte-section {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: var(--shadow-md);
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

        .transporte-info {
            flex: 1;
        }

        .transporte-info h4 {
            font-size: 0.95rem;
            margin-bottom: 2px;
        }

        .transporte-info p {
            font-size: 0.8rem;
            color: var(--gray-text);
        }

        .transporte-precio {
            font-weight: 600;
            color: var(--success-color);
            font-size: 0.9rem;
        }

        /* Profile Info */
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

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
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

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }

        @keyframes shimmer {
            0% {
                background-position: -1000px 0;
            }
            100% {
                background-position: 1000px 0;
            }
        }

        /* Loading animation for cards */
        .loading-shimmer {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 1000px 100%;
            animation: shimmer 2s infinite;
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

        /* Tooltips personalizados */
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

        /* Estados de carga */
        .loading {
            position: relative;
            pointer-events: none;
            opacity: 0.7;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 30px;
            height: 30px;
            margin: -15px 0 0 -15px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 992px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .header-container {
                flex-wrap: wrap;
            }
            
            .nav-links {
                order: 3;
                width: 100%;
                justify-content: center;
                margin-top: 15px;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
            }

            .welcome-content {
                flex-direction: column;
                text-align: center;
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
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
                    <i class="fas fa-home"></i>
                    <span>Inicio</span>
                </a>
                <a href="../buscar_hoteles.php">
                    <i class="fas fa-hotel"></i>
                    <span>Hoteles</span>
                </a>
                <a href="../turismo.php">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Turismo</span>
                </a>
                <a href="../transporte.php">
                    <i class="fas fa-route"></i>
                    <span>Transporte</span>
                </a>
                <a href="../eventos.php">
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
                    <div class="dropdown-content">
                        <div class="dropdown-item" onclick="openEditModal()">
                            <div class="dropdown-icon">
                                <i class="fas fa-user-edit"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Editar Perfil</h4>
                                <p>Actualiza tu información personal</p>
                            </div>
                        </div>
                        <div class="dropdown-item" onclick="window.location.href='configuracion.php'">
                            <div class="dropdown-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Configuración</h4>
                                <p>Preferencias y ajustes de cuenta</p>
                            </div>
                        </div>
                        <div class="dropdown-item" onclick="toggleInfoPanel()">
                            <div class="dropdown-icon info-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Información</h4>
                                <p>Conoce más sobre Alma Viajera</p>
                            </div>
                        </div>
                        <!-- OPCIÓN DE CERRAR SESIÓN DENTRO DEL PERFIL -->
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

    <!-- Info Panel (se muestra al hacer clic en Información) -->
    <div class="info-panel" id="infoPanel">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-info-circle" style="color: var(--primary-color);"></i>
                Sobre Alma Viajera
            </h2>
            <i class="fas fa-times" style="font-size: 1.5rem; cursor: pointer; color: var(--gray-text);" onclick="toggleInfoPanel()"></i>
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
                    <p>Tus reservas están protegidas y tu información personal es tratada con los más altos estándares de seguridad.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="account-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-content">
                <div class="welcome-text">
                    <h1>¡Bienvenido de nuevo, <span><?php echo htmlspecialchars($usuario_data['nombre']); ?></span>!</h1>
                    <p>
                        <i class="fas fa-calendar-check"></i>
                        Miembro desde <?php echo date('d/m/Y', strtotime($usuario_data['fecha_registro'])); ?>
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
                    <a href="../turismo.php" class="btn-primary">
                        <i class="fas fa-map-marked-alt"></i> Explorar lugares
                    </a>
                </div>
            else: ?>
                <div class="mis-resenas-grid">
                    <?php foreach ($mis_resenas as $index => $resena): ?>
                        <?php
                        $categoria_clase = '';
                        $icono_categoria = '';
                        switch ($resena['categoria']) {
                            case 'hotel':
                                $categoria_clase = 'Hotel';
                                $icono_categoria = 'fa-hotel';
                                break;
                            case 'turismo':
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
                        ?>
                        <div class="mi-review-card" id="review-<?php echo $index; ?>">
                            <div class="review-category-badge">
                                <i class="fas <?php echo $icono_categoria; ?>"></i>
                                <?php echo $categoria_clase; ?>
                            </div>
                            
                            <div class="mi-review-header">
                                <div class="review-item-info">
                                    <h4><?php echo htmlspecialchars($resena['item_nombre']); ?></h4>
                                    <div class="review-date">
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo date('d/m/Y', strtotime($resena['fecha'])); ?>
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
                                <div class="review-likes-info">
                                    <i class="fas fa-heart"></i>
                                    <span><?php echo $resena['likes'] ?? 0; ?> personas encontraron útil esta reseña</span>
                                </div>
                                
                                <div class="review-actions">
                                    <button class="review-action-btn edit" onclick="editarResena(<?php echo $index; ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('¿Estás seguro de eliminar esta reseña?');">
                                        <input type="hidden" name="accion" value="eliminar_resena">
                                        <input type="hidden" name="resena_id" value="<?php echo $index; ?>">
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

        <!-- Funciones Rápidas (Centrado) -->
        <div class="quick-actions">
            <h2>
                <i class="fas fa-bolt" style="color: var(--primary-color);"></i>
                Funciones Rápidas
            </h2>
            <div class="actions-grid">
                <a href="../buscar_hoteles.php" class="action-btn">
                    <i class="fas fa-hotel"></i>
                    <h3>Buscar Hoteles</h3>
                    <p>Encuentra el alojamiento perfecto</p>
                </a>
                <a href="../turismo.php" class="action-btn">
                    <i class="fas fa-umbrella-beach"></i>
                    <h3>Turismo</h3>
                    <p>Descubre lugares increíbles</p>
                </a>
                <a href="../transporte.php" class="action-btn">
                    <i class="fas fa-bus"></i>
                    <h3>Transporte</h3>
                    <p>Viaja con comodidad y seguridad</p>
                </a>
                <a href="../eventos.php" class="action-btn">
                    <i class="fas fa-calendar-week"></i>
                    <h3>Eventos</h3>
                    <p>Actividades y eventos locales</p>
                </a>
            </div>
        </div>

        <!-- Main Grid - Turismo y Transporte -->
        <div class="main-grid">
            <!-- Turismo Section -->
            <div class="turismo-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-umbrella-beach" style="color: #28a745;"></i>
                        Destinos Turísticos
                    </h2>
                    <a href="../turismo.php" class="view-all">Ver todos <i class="fas fa-arrow-right"></i></a>
                </div>

                <!-- Destino 1 -->
                <div class="destino-item">
                    <div class="destino-img">
                        <i class="fas fa-water"></i>
                    </div>
                    <div class="destino-info">
                        <h3>Piscilago</h3>
                        <p><i class="fas fa-map-marker-alt"></i> Vía Melgar, Girardot</p>
                        <div class="destino-precio">
                            <i class="fas fa-tag"></i>
                            <span>Desde $45,000 entrada</span>
                            <span class="destino-status">Disponible</span>
                        </div>
                    </div>
                </div>

                <!-- Destino 2 -->
                <div class="destino-item">
                    <div class="destino-img">
                        <i class="fas fa-mountain"></i>
                    </div>
                    <div class="destino-info">
                        <h3>Peñón de Guatapé</h3>
                        <p><i class="fas fa-map-marker-alt"></i> Guatapé, Antioquia</p>
                        <div class="destino-precio">
                            <i class="fas fa-tag"></i>
                            <span>Tour desde $120,000</span>
                            <span class="destino-status">Recomendado</span>
                        </div>
                    </div>
                </div>

                <!-- Destino 3 -->
                <div class="destino-item">
                    <div class="destino-img">
                        <i class="fas fa-tree"></i>
                    </div>
                    <div class="destino-info">
                        <h3>Parque Tayrona</h3>
                        <p><i class="fas fa-map-marker-alt"></i> Santa Marta, Magdalena</p>
                        <div class="destino-precio">
                            <i class="fas fa-tag"></i>
                            <span>Desde $65,000 entrada</span>
                            <span class="destino-status">Ecoturismo</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transporte Section -->
            <div class="transporte-section">
                <div class="section-header">
                    <h2>
                        <i class="fas fa-bus" style="color: var(--primary-color);"></i>
                        Opciones de Transporte
                    </h2>
                    <a href="../transporte.php" class="view-all">Ver todas</a>
                </div>

                <div class="transporte-item">
                    <div class="transporte-icon">
                        <i class="fas fa-bus"></i>
                    </div>
                    <div class="transporte-info">
                        <h4>Terminal de Transportes</h4>
                        <p>Rutas: Bogotá - Girardot - Melgar</p>
                    </div>
                    <div class="transporte-precio">$35,000</div>
                </div>

                <div class="transporte-item">
                    <div class="transporte-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="transporte-info">
                        <h4>Alquiler de Autos</h4>
                        <p>Renta Diaria • Seguro incluido</p>
                    </div>
                    <div class="transporte-precio">$180,000/día</div>
                </div>

                <div class="transporte-item">
                    <div class="transporte-icon">
                        <i class="fas fa-taxi"></i>
                    </div>
                    <div class="transporte-info">
                        <h4>Taxis Aeropuerto</h4>
                        <p>Aeropuerto El Dorado • 24/7</p>
                    </div>
                    <div class="transporte-precio">$50,000</div>
                </div>

                <div class="transporte-item">
                    <div class="transporte-icon">
                        <i class="fas fa-bicycle"></i>
                    </div>
                    <div class="transporte-info">
                        <h4>City Tours</h4>
                        <p>Bicicletas y tours guiados</p>
                    </div>
                    <div class="transporte-precio">$25,000/hora</div>
                </div>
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
                    <div class="field-value"><?php echo date('d/m/Y', strtotime($usuario_data['fecha_registro'])); ?></div>
                </div>
                <div class="profile-field">
                    <label>Último Acceso</label>
                    <div class="field-value"><?php echo date('d/m/Y H:i', strtotime($usuario_data['ultimo_acceso'])); ?></div>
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
            <form method="POST" action="" id="editResenaForm">
                <input type="hidden" name="accion" value="actualizar_resena">
                <input type="hidden" name="resena_id" id="edit_resena_id">
                <div class="form-group">
                    <label for="edit_resena_calificacion">Calificación</label>
                    <select id="edit_resena_calificacion" name="calificacion" class="form-control" required>
                        <option value="5">5 Estrellas - Excelente</option>
                        <option value="4">4 Estrellas - Muy Bueno</option>
                        <option value="3">3 Estrellas - Bueno</option>
                        <option value="2">2 Estrellas - Regular</option>
                        <option value="1">1 Estrella - Malo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_resena_comentario">Comentario</label>
                    <textarea id="edit_resena_comentario" name="comentario" rows="4" class="form-control" required></textarea>
                </div>
                <button type="submit" class="save-btn">
                    <i class="fas fa-save"></i> Actualizar Reseña
                </button>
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
                    <li><a href="../buscar_hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="../turismo.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="../eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="../transporte.php"><i class="fas fa-route"></i> Transporte</a></li>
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
                <p>Disfruta de todos los beneficios de ser miembro: reservas, descuentos exclusivos y experiencias personalizadas en Girardot.</p>
                <a href="#" onclick="openEditModal()" style="margin-top: 10px; padding: 10px 20px; background: var(--gradient-primary); color: white; border-radius: 8px; text-decoration: none; display: inline-block;">
                    <i class="fas fa-user-edit"></i> Gestionar Perfil
                </a>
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
        // Función para cerrar sesión
        function cerrarSesion() {
            if (confirm('¿Estás seguro de que deseas cerrar sesión?')) {
                window.location.href = '../logout.php';
            }
        }

        // Funciones para el modal de edición de perfil
        function openEditModal() {
            document.getElementById('editProfileModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editProfileModal').classList.remove('active');
        }

        // Funciones para el modal de edición de reseña
        function openEditResenaModal() {
            document.getElementById('editResenaModal').classList.add('active');
        }

        function closeEditResenaModal() {
            document.getElementById('editResenaModal').classList.remove('active');
        }

        // Función para editar reseña
        function editarResena(resenaId) {
            // Aquí puedes implementar la lógica para cargar los datos de la reseña
            // y mostrarlos en el modal de edición
            document.getElementById('edit_resena_id').value = resenaId;
            
            // Ejemplo: cargar datos de la reseña (esto debería venir de PHP)
            <?php foreach ($mis_resenas as $index => $resena): ?>
                if (resenaId === <?php echo $index; ?>) {
                    document.getElementById('edit_resena_calificacion').value = '<?php echo $resena['calificacion']; ?>';
                    document.getElementById('edit_resena_comentario').value = '<?php echo addslashes($resena['comentario']); ?>';
                }
            <?php endforeach; ?>
            
            openEditResenaModal();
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
        }

        // Toggle Info Panel
        function toggleInfoPanel() {
            const panel = document.getElementById('infoPanel');
            panel.classList.toggle('active');
            
            // Cerrar el dropdown después de hacer clic
            const dropdown = document.querySelector('.dropdown-content');
            if (dropdown) {
                dropdown.style.display = 'none';
                setTimeout(() => {
                    dropdown.style.display = '';
                }, 200);
            }
        }

        // Validar formulario de perfil antes de enviar
        function validarFormulario(event) {
            event.preventDefault();
            
            const nombre = document.getElementById('edit_nombre').value.trim();
            const email = document.getElementById('edit_email').value.trim();
            const password = document.getElementById('edit_password').value;
            const confirmPassword = document.getElementById('edit_confirm_password').value;

            // Validaciones básicas
            if (nombre === '' || email === '') {
                alert('Por favor, completa todos los campos obligatorios');
                return false;
            }

            // Validar email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Por favor, ingresa un email válido');
                return false;
            }

            // Validar contraseña si se quiere cambiar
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

            // Si todo está bien, enviar el formulario
            event.target.submit();
            return true;
        }

        // Animaciones al hacer scroll
        window.addEventListener('scroll', function() {
            const elements = document.querySelectorAll('.action-btn, .destino-item, .transporte-item, .mi-review-card, .profile-field');
            
            elements.forEach(element => {
                const position = element.getBoundingClientRect();
                
                if (position.top < window.innerHeight - 100) {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }
            });
        });

        // Cerrar info panel al hacer clic fuera
        document.addEventListener('click', function(event) {
            const panel = document.getElementById('infoPanel');
            const infoBadge = document.querySelector('.dropdown-item[onclick="toggleInfoPanel()"]');
            const dropdown = document.querySelector('.dropdown-content');
            
            if (panel.classList.contains('active') && 
                !panel.contains(event.target) && 
                (!infoBadge || !infoBadge.contains(event.target)) &&
                (!dropdown || !dropdown.contains(event.target))) {
                panel.classList.remove('active');
            }
        });

        // Inicializar elementos con opacidad 0 para animación de scroll
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.action-btn, .destino-item, .transporte-item, .mi-review-card, .profile-field');
            elements.forEach(element => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            });
            
            // Trigger scroll event para mostrar elementos visibles inicialmente
            setTimeout(() => {
                window.dispatchEvent(new Event('scroll'));
            }, 100);

            // Marcar el enlace activo en el header basado en la URL actual
            const currentPage = window.location.pathname.split('/').pop();
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                if (href === currentPage) {
                    link.classList.add('active');
                }
            });
        });

        // Tooltips personalizados para botones de acción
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
    </script>
</body>
</html>