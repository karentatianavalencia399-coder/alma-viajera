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

// Inicializar modelos
$usuarioModel = new Usuario();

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

// --- NUEVO: Obtener todos los administradores de la BD ---
// Usamos el método getAll() y filtramos, o un método específico si existe
// Por simplicidad, asumimos que getAll() devuelve todos los usuarios
$todos_los_usuarios = $usuarioModel->getAll();
$administradores = array_filter($todos_los_usuarios, function($usuario) {
    return isset($usuario['rol']) && $usuario['rol'] === 'admin';
});
// Reindexar el array después del filtro (opcional)
$administradores = array_values($administradores);
// --- FIN NUEVO ---

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Información - Alma Viajera</title>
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

        /* Main Container */
        .info-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Hero Section */
        .info-hero {
            background: white;
            border-radius: 20px;
            padding: 50px;
            margin-bottom: 40px;
            text-align: center;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
            animation: slideDown 0.8s ease;
        }

        .info-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-primary);
        }

        .info-hero h1 {
            font-size: 3rem;
            color: var(--dark-text);
            margin-bottom: 20px;
            font-family: 'Montserrat', sans-serif;
        }

        .info-hero h1 span {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .info-hero p {
            font-size: 1.2rem;
            color: var(--gray-text);
            max-width: 800px;
            margin: 0 auto 30px;
            line-height: 1.8;
        }

        /* Secciones */
        .info-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
            animation: fadeInUp 0.8s ease;
        }

        .section-title {
            font-size: 2rem;
            color: var(--dark-text);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-family: 'Montserrat', sans-serif;
        }

        .section-title i {
            color: var(--primary-color);
            font-size: 2rem;
        }

        .section-title::after {
            content: '';
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, var(--primary-color), transparent);
            margin-left: 20px;
        }

        /* Grid de Misión/Visión */
        .mission-vision-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .mission-card, .vision-card {
            padding: 30px;
            border-radius: 15px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .mission-card {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
        }

        .vision-card {
            background: linear-gradient(135deg, #e8f5e8, #c8e6c9);
        }

        .mission-card:hover, .vision-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .mission-card h3, .vision-card h3 {
            font-size: 1.8rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mission-card h3 i {
            color: #0d6efd;
        }

        .vision-card h3 i {
            color: #28a745;
        }

        .mission-card p, .vision-card p {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #333;
        }

        /* Valores */
        .valores-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .valor-card {
            background: var(--light-bg);
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s;
            border-bottom: 4px solid transparent;
        }

        .valor-card:hover {
            transform: translateY(-5px);
            border-bottom-color: var(--primary-color);
            box-shadow: var(--shadow-md);
        }

        .valor-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
            transition: all 0.3s;
        }

        .valor-card:hover .valor-icon {
            transform: rotate(360deg);
        }

        .valor-card h3 {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: var(--dark-text);
        }

        .valor-card p {
            color: var(--gray-text);
            line-height: 1.6;
        }

        /* Equipo - Administradores (MODIFICADO) */
        .admin-section {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            border-radius: 20px;
            margin-top: 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s;
        }

        .admin-section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .admin-avatar {
            width: 150px;
            height: 150px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 4rem;
            border: 5px solid white;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s;
        }

        .admin-section:hover .admin-avatar {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.3);
        }

        .admin-name {
            font-size: 1.8rem;
            color: var(--dark-text);
            margin-bottom: 10px;
            font-family: 'Montserrat', sans-serif;
        }

        .admin-role {
            font-size: 1.2rem;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .admin-role i {
            color: #ffc107;
        }

        .admin-description {
            max-width: 600px;
            margin: 0 auto 20px;
            color: var(--gray-text);
            line-height: 1.8;
            padding: 0 15px;
        }

        .admin-contact {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .admin-contact a {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            font-size: 1.3rem;
            transition: all 0.3s;
            text-decoration: none;
            box-shadow: var(--shadow-sm);
        }

        .admin-contact a:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-5px) rotate(360deg);
            box-shadow: var(--shadow-md);
        }

        /* Grid para administradores */
        .admins-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        /* Mensaje cuando no hay administradores */
        .no-admins-message {
            text-align: center;
            padding: 50px;
            background: var(--light-bg);
            border-radius: 15px;
            color: var(--gray-text);
            font-size: 1.2rem;
        }

        .no-admins-message i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        /* Preguntas Frecuentes */
        .faq-grid {
            display: grid;
            gap: 20px;
            margin-top: 30px;
        }

        .faq-item {
            background: var(--light-bg);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .faq-item:hover {
            box-shadow: var(--shadow-md);
        }

        .faq-question {
            padding: 20px;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            font-weight: 600;
            color: var(--dark-text);
            transition: all 0.3s;
        }

        .faq-question:hover {
            background: var(--primary-color);
            color: white;
        }

        .faq-question i {
            transition: transform 0.3s;
        }

        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }

        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s;
            background: white;
        }

        .faq-item.active .faq-answer {
            padding: 20px;
            max-height: 200px;
        }

        .faq-answer p {
            color: var(--gray-text);
            line-height: 1.6;
        }

        /* Contacto */
        .contacto-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .contacto-info {
            padding: 30px;
            background: var(--light-bg);
            border-radius: 15px;
        }

        .contacto-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .contacto-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .contacto-text h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--dark-text);
        }

        .contacto-text p {
            color: var(--gray-text);
        }

        .contacto-mapa {
            border-radius: 15px;
            overflow: hidden;
            height: 300px;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-text);
        }

        .contacto-mapa iframe {
            width: 100%;
            height: 100%;
        }

        /* Botón Volver */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            background: var(--gradient-primary);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .back-button:hover {
            transform: translateX(-5px);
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
            .mission-vision-grid {
                grid-template-columns: 1fr;
            }
            
            .contacto-grid {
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
            .info-hero h1 {
                font-size: 2.2rem;
            }
            
            .info-hero p {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .user-info {
                flex-direction: column;
                text-align: center;
            }
            
            .nav-links {
                flex-wrap: wrap;
            }
            
            .valores-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-avatar {
                width: 120px;
                height: 120px;
                font-size: 3rem;
            }
            
            .admin-name {
                font-size: 1.5rem;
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
                        <!-- Opción Mi Cuenta (redirige a index.php) -->
                        <div class="dropdown-item" onclick="window.location.href='index.php'">
                            <div class="dropdown-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="dropdown-text">
                                <h4>Mi Cuenta</h4>
                                <p>Gestiona tu perfil y reseñas</p>
                            </div>
                        </div>
                        <!-- Opción Cerrar Sesión -->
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

    <!-- Main Container -->
    <div class="info-container">
        <!-- Botón Volver -->
        <a href="index.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Volver a Mi Cuenta
        </a>

        <!-- Hero Section -->
        <div class="info-hero">
            <h1>Sobre <span>Alma Viajera</span></h1>
            <p>Descubre la plataforma líder en turismo para Girardot y sus alrededores. Conectamos viajeros con las mejores experiencias, hoteles, transporte y eventos en la región.</p>
        </div>

        <!-- Misión y Visión -->
        <div class="mission-vision-grid">
            <div class="mission-card">
                <h3>
                    <i class="fas fa-bullseye"></i>
                    Nuestra Misión
                </h3>
                <p>Conectar a los viajeros con las mejores experiencias en Girardot, facilitando la planificación de sus viajes y descubriendo los tesoros escondidos de la región. Trabajamos con los mejores proveedores locales para garantizar experiencias auténticas y de calidad, apoyando el turismo sostenible en la región.</p>
            </div>
            
            <div class="vision-card">
                <h3>
                    <i class="fas fa-eye"></i>
                    Nuestra Visión
                </h3>
                <p>Ser la plataforma turística líder en Colombia para el año 2026, reconocida por conectar viajeros con experiencias auténticas y sostenibles, creando una comunidad global de exploradores apasionados por descubrir los tesoros escondidos de cada región.</p>
            </div>
        </div>

        <!-- Valores -->
        <div class="info-section">
            <h2 class="section-title">
                <i class="fas fa-heart"></i>
                Nuestros Valores
            </h2>
            
            <div class="valores-grid">
                <div class="valor-card">
                    <div class="valor-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <h3>Autenticidad</h3>
                    <p>Promovemos experiencias genuinas que reflejan la verdadera esencia de Girardot y su cultura local.</p>
                </div>
                
                <div class="valor-card">
                    <div class="valor-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3>Sostenibilidad</h3>
                    <p>Comprometidos con el turismo responsable que protege el medio ambiente y beneficia a las comunidades locales.</p>
                </div>
                
                <div class="valor-card">
                    <div class="valor-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Comunidad</h3>
                    <p>Fomentamos una comunidad de viajeros que comparten sus experiencias y recomendaciones.</p>
                </div>
                
                <div class="valor-card">
                    <div class="valor-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Seguridad</h3>
                    <p>Garantizamos la protección de tus datos y la calidad de los servicios ofrecidos en nuestra plataforma.</p>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- SECCIÓN DE ADMINISTRADORES (MODIFICADA) -->
        <!-- ============================================ -->
        <div class="info-section">
            <h2 class="section-title">
                <i class="fas fa-crown"></i>
                Nuestro Equipo Administrativo
            </h2>

            <?php if (!empty($administradores)): ?>
                <!-- Grid de Administradores -->
                <div class="admins-grid">
                    <?php foreach ($administradores as $admin): ?>
                        <div class="admin-section">
                            <div>
                                <div class="admin-avatar">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <div class="admin-name"><?php echo htmlspecialchars($admin['nombre']); ?></div>
                                <div class="admin-role">
                                    <i class="fas fa-shield-alt"></i> Administrador
                                </div>
                                <?php if (!empty($admin['email'])): ?>
                                    <p style="color: var(--gray-text); margin-bottom: 15px;">
                                        <i class="fas fa-envelope"></i> 
                                        <?php echo htmlspecialchars($admin['email']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <!-- Si la tabla de usuarios tiene campo 'bio' o descripción -->
                                <?php if (!empty($admin['bio'])): ?>
                                    <div class="admin-description">
                                        <?php echo nl2br(htmlspecialchars($admin['bio'])); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="admin-description">
                                        Miembro del equipo administrativo de Alma Viajera, 
                                        dedicado a ofrecer la mejor experiencia a nuestros viajeros.
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Contacto (opcional, con enlaces) -->
                            <div class="admin-contact">
                                <?php if (!empty($admin['email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($admin['email']); ?>" title="Enviar correo">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($admin['telefono'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($admin['telefono']); ?>" title="Llamar">
                                        <i class="fas fa-phone"></i>
                                    </a>
                                <?php endif; ?>
                                <!-- Iconos sociales por defecto (puedes personalizar según el admin) -->
                                <a href="#" title="Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="#" title="Twitter">
                                    <i class="fab fa-twitter"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Mensaje si no hay administradores registrados -->
                <div class="no-admins-message">
                    <i class="fas fa-users-cog"></i>
                    <h3 style="margin: 15px 0;">No hay administradores registrados</h3>
                    <p>Por el momento no hay información disponible sobre el equipo administrativo.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Preguntas Frecuentes -->
        <div class="info-section">
            <h2 class="section-title">
                <i class="fas fa-question-circle"></i>
                Preguntas Frecuentes
            </h2>
            
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>¿Cómo puedo reservar un hotel?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Para reservar un hotel, ve a la sección "Hoteles" en el menú principal, busca el hotel de tu preferencia y haz clic en "Reservar". Serás redirigido a una página con más detalles y opciones de reserva.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>¿Puedo escribir reseñas sobre los lugares que visito?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>¡Por supuesto! Puedes escribir reseñas sobre hoteles, sitios turísticos, transporte y eventos. Tus experiencias ayudan a otros viajeros a tomar mejores decisiones.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>¿Cómo contacto con el servicio al cliente?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Puedes contactarnos a través del correo info@almaviajera.com, por teléfono al +57 321 456 7890, o mediante nuestras redes sociales. Estamos disponibles de lunes a viernes de 8:00 AM a 6:00 PM.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>¿Es seguro realizar pagos en la plataforma?</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Sí, todos los pagos se procesan de manera segura utilizando encriptación SSL y cumplimos con los más altos estándares de seguridad para proteger tu información financiera.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contacto -->
        <div class="info-section">
            <h2 class="section-title">
                <i class="fas fa-address-card"></i>
                Contacto y Ubicación
            </h2>
            
            <div class="contacto-grid">
                <div class="contacto-info">
                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contacto-text">
                            <h4>Dirección</h4>
                            <p>Calle 10 #15-20, Centro<br>Girardot, Cundinamarca<br>Colombia</p>
                        </div>
                    </div>
                    
                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contacto-text">
                            <h4>Teléfono</h4>
                            <p>+57 321 456 7890<br>+57 601 234 5678</p>
                        </div>
                    </div>
                    
                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contacto-text">
                            <h4>Email</h4>
                            <p>info@almaviajera.com<br>soporte@almaviajera.com</p>
                        </div>
                    </div>
                    
                    <div class="contacto-item">
                        <div class="contacto-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contacto-text">
                            <h4>Horario de Atención</h4>
                            <p>Lunes a Viernes: 8:00 AM - 6:00 PM<br>Sábados: 9:00 AM - 1:00 PM</p>
                        </div>
                    </div>
                </div>
                
                <div class="contacto-mapa">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3976.7851706074214!2d-74.8014646852378!3d4.303229647032271!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8e3f27f5a8b5b5b5%3A0x5b5b5b5b5b5b5b5b!2sGirardot%2C%20Cundinamarca!5e0!3m2!1ses!2sco!4v1620000000000!5m2!1ses!2sco" 
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                </div>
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
                <a href="index.php" style="margin-top: 10px; padding: 10px 20px; background: var(--gradient-primary); color: white; border-radius: 8px; text-decoration: none; display: inline-block;">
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

    <script>
        let menuTimeout;

        document.addEventListener('DOMContentLoaded', function() {
            initDropdownBehavior();
        });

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

        function cerrarSesion() {
            window.location.href = '../perfil/logout.php';
        }

        function toggleFaq(element) {
            const faqItem = element.closest('.faq-item');
            faqItem.classList.toggle('active');
        }
    </script>
</body>
</html>