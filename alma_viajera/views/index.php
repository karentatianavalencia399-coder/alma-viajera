<?php
session_start();
date_default_timezone_set('America/Mexico_City');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Acceso Invitado</title>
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

        .logo {
            height: 60px;
            width: auto;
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
        .guest-container {
            max-width: 1400px;
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }

        .guest-header {
            background: var(--gradient-secondary);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .guest-header::before {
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

        .guest-header h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }

        .guest-header p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 700px;
            margin: 0 auto 25px;
            line-height: 1.6;
        }

        .guest-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            padding: 12px 30px;
            border-radius: 30px;
            margin-top: 20px;
            font-weight: 600;
            font-size: 1.1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: pulse 2s infinite;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .guest-content {
            padding: 60px;
            background: #f8fafc;
            position: relative;
        }

        .guest-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-primary);
        }

        .guest-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 40px;
            margin-bottom: 70px;
        }

        .info-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            border: none;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient-primary);
        }

        .info-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-medium);
        }

        .info-card h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-size: 1.8rem;
            font-weight: 600;
            position: relative;
            padding-left: 45px;
        }

        .info-card h3::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 35px;
            height: 35px;
            background: var(--gradient-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        .info-card:nth-child(1) h3::before {
            content: '\f059';
        }

        .info-card:nth-child(2) h3::before {
            content: '\f005';
        }

        .info-card p {
            color: #555;
            line-height: 1.8;
            font-size: 1.05rem;
            padding-left: 45px;
        }

        .info-card ul {
            list-style: none;
            padding-left: 45px;
        }

        .info-card li {
            margin-bottom: 12px;
            color: #555;
            position: relative;
            padding-left: 30px;
            font-size: 1.05rem;
        }

        .info-card li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .section-title {
            text-align: center;
            margin: 60px 0 40px;
            position: relative;
        }

        .section-title h2 {
            font-size: 2.5rem;
            color: var(--primary-color);
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            display: inline-block;
            padding: 0 20px;
            background: white;
            position: relative;
            z-index: 1;
        }

        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--secondary-color), transparent);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 70px;
        }

        .feature-item {
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 20px;
            border: none;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            text-decoration: none;
            display: block;
            color: inherit;
            cursor: pointer;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .feature-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient-secondary);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .feature-item:hover::after {
            transform: scaleX(1);
        }

        .feature-item:hover {
            transform: translateY(-15px);
            box-shadow: var(--shadow-medium);
        }

        .feature-icon {
            width: 90px;
            height: 90px;
            background: var(--gradient-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: white;
            font-size: 36px;
            transition: var(--transition-smooth);
            position: relative;
            box-shadow: 0 10px 20px rgba(13, 202, 240, 0.3);
        }

        .feature-item:hover .feature-icon {
            transform: rotateY(360deg) scale(1.1);
            background: var(--gradient-accent);
        }

        .feature-item h4 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.4rem;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .feature-item:hover h4 {
            color: var(--primary-color);
        }

        .feature-item p {
            color: #666;
            font-size: 1rem;
            line-height: 1.7;
        }

        .limitations {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: none;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 60px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .limitations::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,193,7,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: float 15s linear infinite;
        }

        .limitations h3 {
            color: #856404;
            margin-bottom: 25px;
            font-size: 1.8rem;
            font-weight: 600;
            position: relative;
            padding-left: 50px;
        }

        .limitations h3::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.8rem;
            color: #ffc107;
        }

        .limitations ul {
            list-style: none;
            padding-left: 50px;
        }

        .limitations li {
            margin-bottom: 15px;
            color: #856404;
            position: relative;
            padding-left: 40px;
            font-size: 1.05rem;
            line-height: 1.6;
        }

        .limitations li::before {
            content: '✗';
            position: absolute;
            left: 0;
            color: #dc3545;
            font-weight: bold;
            font-size: 1.3rem;
        }

        .limitations p {
            margin-top: 25px;
            color: #856404;
            font-style: italic;
            font-size: 1.1rem;
            padding-left: 50px;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 70px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 18px 45px;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            position: relative;
            overflow: hidden;
            min-width: 220px;
            text-align: center;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            border: none;
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(13, 110, 253, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--primary-color);
            border: 3px solid var(--primary-color);
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.1);
        }

        .btn-secondary:hover {
            background: var(--light-blue);
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(13, 110, 253, 0.2);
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

        .footer-btn {
            margin-top: 10px;
            padding: 10px 20px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition-smooth);
            border: none;
            font-weight: 600;
        }

        .footer-btn:hover {
            background: linear-gradient(135deg, #0b5ed7 0%, #0a4eb3 100%);
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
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

        @keyframes ripple {
            from {
                transform: scale(0);
                opacity: 1;
            }
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Media Queries */
        @media (max-width: 1200px) {
            .features-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .guest-header h1 {
                font-size: 2.8rem;
            }
            
            .guest-content {
                padding: 40px 30px;
            }
            
            .guest-info {
                grid-template-columns: 1fr;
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
            
            .btn {
                min-width: 200px;
                padding: 15px 30px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 0;
            }
            
            .guest-header {
                padding: 40px 20px;
            }
            
            .guest-header h1 {
                font-size: 2.2rem;
            }
            
            .guest-header p {
                font-size: 1.1rem;
            }
            
            .guest-content {
                padding: 30px 20px;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
                gap: 20px;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .info-card, .limitations {
                padding: 30px 25px;
            }
            
            .info-card h3, .limitations h3 {
                padding-left: 40px;
                font-size: 1.5rem;
            }
            
            .info-card p, .info-card ul, .limitations ul, .limitations p {
                padding-left: 40px;
            }

            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .footer-section {
                text-align: center;
            }
            
            .footer-section h3::after {
                left: 50%;
                transform: translateX(-50%);
            }
            
            .footer-links a {
                justify-content: center;
            }
            
            .contact-item {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .guest-header h1 {
                font-size: 1.8rem;
            }
            
            .guest-badge {
                font-size: 0.9rem;
                padding: 8px 20px;
            }
            
            .section-title h2 {
                font-size: 1.8rem;
            }
            
            .feature-item {
                padding: 30px 20px;
            }
            
            .feature-icon {
                width: 70px;
                height: 70px;
                font-size: 28px;
            }
            
            .feature-item h4 {
                font-size: 1.2rem;
            }
            
            .info-card h3 {
                font-size: 1.3rem;
            }
            
            .limitations h3 {
                font-size: 1.3rem;
            }
            
            .btn {
                font-size: 1rem;
                padding: 12px 25px;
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
    <div class="guest-container">
        <div class="guest-header">
            <h1>Bienvenido Invitado</h1>
            <p>Explora Alma Viajera y descubre todo lo que Girardot tiene para ofrecerte</p>
            <div class="guest-badge">
                <i class="fas fa-user-clock"></i> Modo Invitado - Acceso Limitado
            </div>
        </div>
        
        <div class="guest-content">
            <div class="guest-info">
                <div class="info-card" style="animation-delay: 0.1s;">
                    <h3>¿Qué es el acceso como invitado?</h3>
                    <p>El modo invitado te permite explorar la plataforma de Alma Viajera sin necesidad de crear una cuenta o iniciar sesión. Puedes navegar por los diferentes servicios y conocer todas las opciones que ofrecemos para tu próxima aventura en Girardot.</p>
                </div>
                
                <div class="info-card" style="animation-delay: 0.2s;">
                    <h3>Ventajas de explorar como invitado</h3>
                    <ul>
                        <li>Visualiza hoteles, restaurantes y atracciones</li>
                        <li>Conoce las experiencias disponibles</li>
                        <li>Explora sin compromiso ni registro necesario</li>
                    </ul>
                </div>
            </div>
            
            <div class="section-title">
                <h2>Funcionalidades Disponibles</h2>
            </div>
            
            <div class="features-grid">
                <a href="hoteles.php" class="feature-item" style="animation-delay: 0.1s;">
                    <div class="feature-icon">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <h4>Hoteles & Alojamiento</h4>
                    <p>Descubre los mejores alojamientos en Girardot con fotos en alta calidad, precios competitivos y ubicaciones estratégicas.</p>
                </a>
                
                <a href="transporte.php" class="feature-item" style="animation-delay: 0.2s;">
                    <div class="feature-icon">
                        <i class="fas fa-route"></i>
                    </div>
                    <h4>Transporte</h4>
                    <p>Encuentra las mejores opciones de transporte para moverte por Girardot y sus alrededores, con horarios y rutas disponibles.</p>
                </a>
                
                <a href="sitios_turisticos.php" class="feature-item" style="animation-delay: 0.3s;">
                    <div class="feature-icon">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <h4>Atracciones Turísticas</h4>
                    <p>Conoce los lugares turísticos más populares, actividades recreativas y experiencias únicas para disfrutar.</p>
                </a>
                
                <a href="eventos.php" class="feature-item" style="animation-delay: 0.4s;">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h4>Eventos & Actividades</h4>
                    <p>Mantente informado sobre eventos especiales, festivales culturales y actividades programadas en la ciudad.</p>
                </a>
            </div>
            
            <div class="limitations" style="animation-delay: 0.5s;">
                <h3>Limitaciones del Acceso Invitado</h3>
                <ul>
                    <li>No tendrás acceso a descuentos exclusivos para miembros registrados</li>
                    <li>No podrás guardar tus preferencias, favoritos o itinerarios</li>
                    <li>No recibirás notificaciones personalizadas sobre ofertas especiales</li>
                    <li>Acceso limitado a funciones premium y contenido exclusivo</li>
                </ul>
            </div>
            
            <div class="action-buttons">
                <a href="../perfil/registro.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Crear Cuenta
                </a>
                <a href="../perfil/login.php" class="btn btn-secondary">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </a>
            </div>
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
                    <li><a href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="sitios_turisticos.php"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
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
            
            <!-- Sección 4: Modo Invitado -->
            <div class="footer-section">
                <h3>Modo Invitado</h3>
                <p>Actualmente estás explorando como invitado. Para realizar reservas y acceder a descuentos exclusivos, crea tu cuenta gratuita.</p>
            </div>
        </div>
        
        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
            <div class="footer-disclaimer">
                <i class="fas fa-info-circle"></i> Los servicios mostrados son administrados desde el panel de administración.
            </div>
        </div>
    </footer>
    
    <script>
        // Animación mejorada para las tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const featureItems = document.querySelectorAll('.feature-item');
            const infoCards = document.querySelectorAll('.info-card');
            const limitations = document.querySelector('.limitations');
            const buttons = document.querySelectorAll('.btn');
            
            // Animación secuencial para tarjetas de características
            featureItems.forEach((item, index) => {
                setTimeout(() => {
                    item.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100);
            });
            
            // Animación para tarjetas de información
            infoCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100 + 200);
            });
            
            // Animación para limitaciones
            setTimeout(() => {
                limitations.style.animation = `fadeInUp 0.6s ease forwards`;
            }, 500);
            
            // Animación para botones
            buttons.forEach((button, index) => {
                setTimeout(() => {
                    button.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100 + 600);
            });
            
            // Efecto de onda al hacer clic en botones
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const x = e.clientX - e.target.getBoundingClientRect().left;
                    const y = e.clientY - e.target.getBoundingClientRect().top;
                    
                    const ripple = document.createElement('span');
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.style.position = 'absolute';
                    ripple.style.borderRadius = '50%';
                    ripple.style.backgroundColor = 'rgba(255, 255, 255, 0.3)';
                    ripple.style.transform = 'scale(0)';
                    ripple.style.animation = 'ripple 0.6s linear';
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
            
            // Efecto de parallax en el header
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const header = document.querySelector('.guest-header');
                if (header) {
                    header.style.transform = `translateY(${scrolled * 0.1}px)`;
                }
            });

            // Cambiar enlace activo en el header
            const currentUrl = window.location.href;
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                if (link.href === currentUrl) {
                    link.classList.add('active');
                }
                
                link.addEventListener('click', function() {
                    navLinks.forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                });
            });
        });
    </script>
</body>
</html>