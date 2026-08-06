<?php
session_start();
date_default_timezone_set('America/Mexico_City');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Políticas de Privacidad - Alma Viajera</title>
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
            border-left: 4px solid #1a4b7a;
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
            content: '\f023';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 0;
            color: #1a4b7a;
            font-size: 0.9rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .data-table th {
            background: #0d2b4e;
            color: white;
            padding: 12px;
            text-align: left;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #e1e5e9;
        }

        .data-table tr:hover {
            background: #f1f5f9;
        }

        .highlight {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-top: 15px;
            border: 1px dashed #1a4b7a;
        }

        .contact-box {
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            border-radius: 20px;
            padding: 30px;
            color: white;
            margin: 30px 0;
        }

        .contact-box h4 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .contact-item i {
            font-size: 1.5rem;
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
            margin-top: 20px;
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
            
            .contact-info {
                grid-template-columns: 1fr;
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
                    <i class="fas fa-compass"></i>
                </div>
                <div class="logo-text">
                    <h1>Alma Viajera</h1>
                    <span>Tu privacidad es importante</span>
                </div>
            </div>
            <a href="registro.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Volver al registro
            </a>
        </div>

        <div class="title-section">
            <h2>Política de Privacidad</h2>
            <div class="date">
                <i class="fas fa-calendar-alt"></i>
                Página Informativa de Sitios Turísticos
            </div>
        </div>

        <div class="content">
            <div class="section">
                <h3><i class="fas fa-building"></i> 1. Responsable del tratamiento de datos</h3>
                <p>El presente sitio web es responsable del tratamiento de los datos personales recopilados a través de formularios de contacto, suscripciones o comentarios.</p>
            </div>

            <div class="section">
                <h3><i class="fas fa-gavel"></i> 2. Marco legal aplicable</h3>
                <p>El tratamiento de datos personales se realiza conforme a:</p>
                <ul>
                    <li>Constitución Política de Colombia (Artículo 15 – Derecho al Habeas Data).</li>
                    <li>Ley 1581 de 2012 (Protección de Datos Personales).</li>
                    <li>Decreto 1377 de 2013 (reglamentación parcial de la Ley 1581).</li>
                    <li>Demás normas concordantes y vigentes en Colombia.</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-database"></i> 3. Datos que se recopilan</h3>
                <p>Podemos recopilar los siguientes datos:</p>
                <ul>
                    <li>Nombre y apellidos</li>
                    <li>Correo electrónico</li>
                    <li>Número de contacto (si el usuario lo proporciona)</li>
                    <li>Dirección IP</li>
                    <li>Información proporcionada voluntariamente en formularios o comentarios</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-bullseye"></i> 4. Finalidad del tratamiento</h3>
                <p>Los datos personales serán utilizados para:</p>
                <ul>
                    <li>Responder consultas realizadas por los usuarios.</li>
                    <li>Enviar información relacionada con destinos turísticos.</li>
                    <li>Mejorar la experiencia de navegación.</li>
                    <li>Cumplir obligaciones legales.</li>
                </ul>
            </div>

            <div class="section">
                <h3><i class="fas fa-user-check"></i> 5. Derechos del titular</h3>
                <p>De acuerdo con la Ley 1581 de 2012, el usuario tiene derecho a:</p>
                <ul>
                    <li>Conocer, actualizar y rectificar sus datos personales.</li>
                    <li>Solicitar prueba de la autorización otorgada.</li>
                    <li>Revocar la autorización y/o solicitar la supresión del dato cuando no se respeten los principios constitucionales y legales.</li>
                    <li>Presentar quejas ante la Superintendencia de Industria y Comercio.</li>
                </ul>
                <p>Las solicitudes podrán enviarse al correo electrónico oficial del sitio web.</p>
                
                <div class="highlight">
                    <p><i class="fas fa-info-circle"></i> Para ejercer sus derechos, contáctenos a través del correo: privacidad@almaviajera.com</p>
                </div>
            </div>

            <div class="section">
                <h3><i class="fas fa-shield-alt"></i> 6. Seguridad de la información</h3>
                <p>El sitio web adopta medidas técnicas, humanas y administrativas razonables para proteger los datos personales contra pérdida, acceso no autorizado o uso indebido.</p>
            </div>

            <div class="contact-box">
                <h4><i class="fas fa-headset"></i> Contáctenos</h4>
                <p>Si tiene preguntas sobre estas políticas o sobre cómo manejamos sus datos, puede contactarnos:</p>
                
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Email:</strong><br>
                            privacidad@almaviajera.com
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Teléfono:</strong><br>
                            +57 (1) 234-5678
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Dirección:</strong><br>
                            Bogotá, Colombia
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Horario:</strong><br>
                            Lun-Vie: 9am - 6pm
                        </div>
                    </div>
                </div>
                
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