<?php
session_start();
date_default_timezone_set('America/Mexico_City');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Términos y Condiciones - Alma Viajera</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            width: 2000px;
            height: 2000px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            top: -1000px;
            right: -500px;
            transform: rotate(45deg);
            z-index: 1;
        }

        body::after {
            content: '';
            position: fixed;
            width: 2000px;
            height: 2000px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            bottom: -1000px;
            left: -500px;
            transform: rotate(45deg);
            z-index: 1;
        }

        .container {
            position: relative;
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 30px;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.3);
            padding: 40px 50px;
            z-index: 10;
            backdrop-filter: blur(10px);
            animation: fadeInUp 0.8s ease;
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

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            transform: rotate(10deg);
        }

        .logo-text h1 {
            color: #0d2b4e;
            font-size: 1.8rem;
            line-height: 1.2;
        }

        .logo-text span {
            color: #666;
            font-size: 0.9rem;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #666;
            text-decoration: none;
            font-size: 1rem;
            padding: 10px 20px;
            border-radius: 25px;
            background: #f8f9fa;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: #0d2b4e;
            background: #e9ecef;
            transform: translateX(-5px);
        }

        .title-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .title-section h2 {
            color: #0d2b4e;
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .title-section .date {
            color: #666;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: #f8f9fa;
            border-radius: 20px;
        }

        .content {
            color: #333;
            line-height: 1.8;
        }

        .section {
            margin-bottom: 35px;
            padding: 25px;
            background: #f8fafc;
            border-radius: 20px;
            border-left: 4px solid #0d2b4e;
            transition: transform 0.3s;
        }

        .section:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(13, 43, 78, 0.1);
        }

        .section h3 {
            color: #0d2b4e;
            font-size: 1.4rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section h3 i {
            font-size: 1.6rem;
            color: #1a4b7a;
        }

        .section p {
            margin-bottom: 15px;
            color: #555;
        }

        .section ul {
            list-style: none;
            padding-left: 20px;
        }

        .section ul li {
            margin-bottom: 10px;
            position: relative;
            padding-left: 25px;
        }

        .section ul li:before {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 0;
            color: #28a745;
        }

        .highlight {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-top: 15px;
            border: 1px dashed #0d2b4e;
        }

        .highlight p {
            margin-bottom: 0;
            color: #0d2b4e;
            font-weight: 500;
        }

        .acceptance-box {
            margin: 40px 0 20px;
            padding: 30px;
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            border-radius: 20px;
            color: white;
            text-align: center;
        }

        .acceptance-box h4 {
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        .acceptance-box p {
            margin-bottom: 20px;
            opacity: 0.9;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 30px;
            background: white;
            color: #0d2b4e;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e1e5e9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #666;
            font-size: 0.9rem;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-links a {
            color: #0d2b4e;
            text-decoration: none;
            margin-left: 20px;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container {
                padding: 30px 20px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
            }
            
            .title-section h2 {
                font-size: 2rem;
            }
            
            .footer {
                flex-direction: column;
                text-align: center;
            }
            
            .footer-links a {
                margin: 0 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-area">
                <div class="logo-icon">
                    <i class="fas fa-plane"></i>
                </div>
                <div class="logo-text">
                    <h1>Alma Viajera</h1>
                    <span>Descubre el mundo con nosotros</span>
                </div>
            </div>
            <a href="registro.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Volver al registro
            </a>
        </div>

        <div class="title-section">
            <h2>Términos y Condiciones de Uso</h2>
            <div class="date">
                <i class="fas fa-calendar-alt"></i>
                Última actualización: 5 de marzo, 2026
            </div>
        </div>

        <div class="content">
            <div class="section">
                <h3><i class="fas fa-handshake"></i> 1. Aceptación de los términos</h3>
                <p>Al acceder y utilizar este sitio web, el usuario acepta cumplir con los presentes Términos y Condiciones, así como con la legislación vigente en la República de Colombia.</p>
            </div>

            <div class="section">
                <h3><i class="fas fa-check-circle"></i> 2. Uso adecuado del sitio</h3>
                <p>El usuario se compromete a utilizar el sitio web de manera responsable, ética y respetuosa. Queda estrictamente prohibido:</p>
                <ul>
                    <li>Publicar, transmitir o difundir lenguaje ofensivo, vulgar, obsceno o discriminatorio.</li>
                    <li>Emitir comentarios que constituyan acoso, amenazas o incitación al odio.</li>
                    <li>Difundir contenido que atente contra la dignidad humana o el buen nombre de terceros.</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-ban"></i> 3. Lenguaje inapropiado y contenido prohibido</h3>
                <p>No se permitirá contenido que:</p>
                <ul>
                    <li>Vulnere derechos fundamentales consagrados en la Constitución Política de Colombia, especialmente el derecho al buen nombre, la honra y la dignidad humana (Artículos 15 y 21).</li>
                    <li>Constituya injuria o calumnia según lo establecido en el Código Penal Colombiano (Ley 599 de 2000).</li>
                    <li>Promueva discriminación por razones de raza, género, religión, orientación sexual, nacionalidad u otras condiciones protegidas.</li>
                    <li>Contenga amenazas o mensajes que puedan configurar delitos informáticos conforme a la Ley 1273 de 2009 (Delitos Informáticos).</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-child"></i> 4. Protección de menores</h3>
                <p>Se prohíbe cualquier contenido que atente contra los derechos de niños, niñas y adolescentes, en cumplimiento del Código de la Infancia y la Adolescencia (Ley 1098 de 2006).</p>
            </div>

            <div class="section">
                <h3><i class="fas fa-gavel"></i> 5. Medidas disciplinarias</h3>
                <p>La administración del sitio podrá:</p>
                <ul>
                    <li>Eliminar comentarios o publicaciones que infrinjan estas normas.</li>
                    <li>Suspender o cancelar cuentas de usuarios que reincidan en conductas inapropiadas.</li>
                    <li>Reportar ante las autoridades competentes cualquier conducta que pueda constituir delito.</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-user-shield"></i> 6. Responsabilidad del usuario</h3>
                <p>El usuario será el único responsable por el contenido que publique y responderá civil y penalmente por las consecuencias derivadas de su conducta.</p>
            </div>

            <div class="section">
                <h3><i class="fas fa-edit"></i> 7. Modificaciones</h3>
                <p>El sitio web se reserva el derecho de modificar estos Términos y Condiciones en cualquier momento. Las modificaciones entrarán en vigor desde su publicación.</p>
            </div>

            <div class="section">
                <h3><i class="fas fa-balance-scale"></i> 8. Legislación aplicable</h3>
                <p>Estos Términos y Condiciones se rigen por las leyes de la República de Colombia.</p>
            </div>

            <div class="acceptance-box">
                <h4><i class="fas fa-check-circle"></i> Aceptación de Términos</h4>
                <p>Al hacer clic en "Aceptar" durante el registro, usted confirma que ha leído, entendido y aceptado estos Términos y Condiciones.</p>
                <a href="registro.php" class="btn">
                    <i class="fas fa-arrow-left"></i> Volver al registro
                </a>
            </div>
        </div>

        <div class="footer">
            <div>&copy; 2026 Alma Viajera. Todos los derechos reservados.</div>
            <div class="footer-links">
                <a href="terminos.php">Términos</a>
                <a href="privacidad.php">Privacidad</a>
                <a href="../index.php">Inicio</a>
            </div>
        </div>
    </div>
</body>
</html>