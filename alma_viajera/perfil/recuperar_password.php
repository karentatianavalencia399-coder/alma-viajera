<?php
session_start();
date_default_timezone_set('America/Mexico_City');
require_once 'config_recuperacion.php';

$mensaje = '';
$tipoMensaje = '';

// Procesar solicitud de recuperación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $mensaje = 'Por favor, ingresa tu correo electrónico';
        $tipoMensaje = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Por favor, ingresa un email válido';
        $tipoMensaje = 'error';
    } else {
        // Buscar usuario por email
        $usuario = buscarUsuarioPorEmail($email);
        
        if ($usuario) {
            // Generar token único
            $token = generarTokenUnico();
            $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Guardar token en la base de datos
            if (guardarTokenRecuperacion($email, $token, $expiracion)) {
                // Enviar email
                if (enviarEmailRecuperacion($email, $token, $usuario['nombre'])) {
                    $mensaje = 'Hemos enviado un enlace de recuperación a tu correo electrónico. Revisa tu bandeja de entrada.';
                    $tipoMensaje = 'success';
                    
                    // Registrar en log (opcional)
                    error_log("Recuperación de contraseña solicitada para: $email");
                } else {
                    $mensaje = 'Error al enviar el email. Por favor, intenta más tarde.';
                    $tipoMensaje = 'error';
                    error_log("Error al enviar email de recuperación para: $email");
                }
            } else {
                $mensaje = 'Error al procesar la solicitud. Intenta nuevamente.';
                $tipoMensaje = 'error';
                error_log("Error al guardar token de recuperación para: $email");
            }
        } else {
            // Por seguridad, no revelamos si el email existe o no
            $mensaje = 'Si el email está registrado, recibirás un enlace de recuperación.';
            $tipoMensaje = 'info';
            
            // Simulamos un pequeño retraso para evitar ataques de timing
            sleep(1);
        }
    }
}

// Limpiar tokens expirados periódicamente
limpiarTokensExpirados();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Alma Viajera</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }

        .recovery-wrapper {
            width: 100%;
            max-width: 450px;
        }

        .recovery-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            animation: fadeInUp 0.5s ease;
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

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: #0d2b4e;
            transform: translateX(-5px);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header i {
            font-size: 3rem;
            color: #0d2b4e;
            margin-bottom: 15px;
        }

        .header h1 {
            color: #0d2b4e;
            font-size: 1.8rem;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
            animation: slideIn 0.5s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            color: #0d2b4e;
            font-size: 1rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus {
            border-color: #0d2b4e;
            outline: none;
            box-shadow: 0 5px 15px rgba(13, 43, 78, 0.1);
        }

        .form-group input.valid {
            border-color: #28a745;
        }

        .form-group input.invalid {
            border-color: #dc3545;
        }

        .recovery-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .recovery-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
        }

        .recovery-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #0d2b4e;
            text-decoration: none;
            font-weight: 500;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .security-note {
            margin-top: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            font-size: 0.85rem;
            color: #666;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .security-note i {
            color: #0d2b4e;
            font-size: 1.2rem;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 480px) {
            .recovery-container {
                padding: 25px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .header i {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="recovery-wrapper">
        <div class="recovery-container">
            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Volver al inicio de sesión
            </a>

            <div class="header">
                <i class="fas fa-key"></i>
                <h1>¿Olvidaste tu contraseña?</h1>
                <p>No te preocupes, te enviaremos un enlace para restablecerla. Ingresa el correo electrónico que usaste para registrarte.</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="message <?php echo $tipoMensaje; ?>">
                    <i class="fas <?php 
                        echo $tipoMensaje == 'success' ? 'fa-check-circle' : 
                            ($tipoMensaje == 'info' ? 'fa-info-circle' : 'fa-exclamation-circle'); 
                    ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="recoveryForm" onsubmit="return validarFormulario()">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Correo Electrónico
                    </label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="ejemplo@correo.com"
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <button type="submit" class="recovery-btn" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span>Enviar enlace de recuperación</span>
                </button>
            </form>

            <div class="login-link">
                <p><a href="registro.php">¿No tienes una cuenta? Regístrate</a></p>
            </div>

            <div class="security-note">
                <i class="fas fa-shield-alt"></i>
                <div>
                    <strong>Nota de seguridad:</strong> El enlace de recuperación expirará después de 1 hora. Si no recibes el correo, revisa tu carpeta de spam.
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validación del formulario
        function validarFormulario() {
            const email = document.getElementById('email').value.trim();
            
            if (email === '') {
                mostrarNotificacion('Por favor, ingresa tu correo electrónico', 'error');
                document.getElementById('email').focus();
                return false;
            }
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                mostrarNotificacion('Por favor, ingresa un email válido', 'error');
                document.getElementById('email').focus();
                return false;
            }

            // Deshabilitar botón para evitar múltiples envíos
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Enviando...';
            
            return true;
        }

        // Función para mostrar notificaciones personalizadas
        function mostrarNotificacion(mensaje, tipo) {
            // Crear elemento de notificación
            const notificacion = document.createElement('div');
            notificacion.className = `message ${tipo}`;
            notificacion.style.position = 'fixed';
            notificacion.style.top = '20px';
            notificacion.style.right = '20px';
            notificacion.style.zIndex = '9999';
            notificacion.style.maxWidth = '300px';
            notificacion.style.animation = 'slideIn 0.3s ease';
            notificacion.innerHTML = `
                <i class="fas ${tipo === 'error' ? 'fa-exclamation-circle' : 
                                 (tipo === 'success' ? 'fa-check-circle' : 'fa-info-circle')}"></i>
                ${mensaje}
            `;
            
            document.body.appendChild(notificacion);
            
            // Eliminar después de 3 segundos
            setTimeout(() => {
                notificacion.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    document.body.removeChild(notificacion);
                }, 300);
            }, 3000);
        }

        // Agregar animación de salida
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOut {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100%);
                }
            }
        `;
        document.head.appendChild(style);

        // Validación en tiempo real del email
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email !== '') {
                if (emailRegex.test(email)) {
                    this.classList.remove('invalid');
                    this.classList.add('valid');
                } else {
                    this.classList.remove('valid');
                    this.classList.add('invalid');
                }
            } else {
                this.classList.remove('valid', 'invalid');
            }
        });

        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.recovery-container').style.opacity = '0';
            setTimeout(() => {
                document.querySelector('.recovery-container').style.opacity = '1';
            }, 100);

            // Focus automático en el campo de email
            document.getElementById('email').focus();

            // Auto-ocultar mensajes después de 7 segundos
            const message = document.querySelector('.message');
            if (message) {
                setTimeout(() => {
                    message.style.animation = 'slideOut 0.5s ease';
                    setTimeout(() => {
                        message.style.display = 'none';
                    }, 500);
                }, 7000);
            }
        });

        // Efecto de hover en el botón
        const recoveryBtn = document.querySelector('.recovery-btn');
        if (recoveryBtn) {
            recoveryBtn.addEventListener('mouseenter', function() {
                if (!this.disabled) {
                    this.style.transform = 'translateY(-2px)';
                }
            });
            
            recoveryBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        }

        // Prevenir envío del formulario con Enter si no es válido
        document.getElementById('email').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (validarFormulario()) {
                    document.getElementById('recoveryForm').submit();
                }
            }
        });

        // Mostrar/ocultar sugerencias mientras escribe
        document.getElementById('email').addEventListener('focus', function() {
            this.placeholder = 'ejemplo@correo.com';
        });

        document.getElementById('email').addEventListener('blur', function() {
            this.placeholder = 'ejemplo@correo.com';
        });

        // Re-habilitar botón si hay error (para navegadores que mantienen el estado)
        window.onpageshow = function(event) {
            if (event.persisted) {
                const submitBtn = document.getElementById('submitBtn');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i><span>Enviar enlace de recuperación</span>';
            }
        };
    </script>
</body>
</html>