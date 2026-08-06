<?php
session_start();
date_default_timezone_set('America/Mexico_City');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';

$usuarioModel = new Usuario();
$mensaje = '';
$tipoMensaje = '';

// Verificar sesión activa
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'admin') {
        header('Location: ../admin_panel/admin_panel.php');
        exit();
    } else {
        header('Location: ../cuenta/index.php');
        exit();
    }
}

// Procesar registro
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmar = trim($_POST['confirmar_password'] ?? '');
    
    if (empty($nombre) || empty($email) || empty($password) || empty($confirmar)) {
        $mensaje = 'Completa todos los campos';
        $tipoMensaje = 'error';
    } elseif ($password !== $confirmar) {
        $mensaje = 'Las contraseñas no coinciden';
        $tipoMensaje = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Email inválido';
        $tipoMensaje = 'error';
    } elseif ($usuarioModel->existeEmail($email)) {
        $mensaje = 'El email ya está registrado';
        $tipoMensaje = 'error';
    } else {
        $user_data = [
            'nombre' => $nombre,
            'email' => $email,
            'password' => $password, // TEXTO PLANO
            'rol' => 'usuario'
        ];
        
        if ($usuarioModel->create($user_data)) {
            header('Location: login.php?registro=exito');
            exit();
        } else {
            $mensaje = 'Error al registrar';
            $tipoMensaje = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Alma Viajera</title>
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
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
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
            position: absolute;
            width: 2000px;
            height: 2000px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            bottom: -1000px;
            left: -500px;
            transform: rotate(45deg);
            z-index: 1;
        }

        .register-wrapper {
            position: relative;
            width: 100%;
            max-width: 500px;
            z-index: 10;
        }

        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
            padding: 30px 40px 40px 40px;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            scroll-behavior: smooth;
        }

        .register-container::-webkit-scrollbar {
            width: 8px;
        }

        .register-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .register-container::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            border-radius: 10px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 8px 15px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            transition: all 0.3s;
            width: fit-content;
        }

        .back-link:hover {
            color: #0d2b4e;
            transform: translateX(-5px);
            background: white;
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h2 {
            color: #0d2b4e;
            font-size: 1.8rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .register-header p {
            color: #666;
            font-size: 0.95rem;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #333;
            font-weight: 500;
            font-size: 0.9rem;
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
            font-size: 0.95rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-group input:focus {
            border-color: #0d2b4e;
            outline: none;
            background: white;
            box-shadow: 0 5px 15px rgba(13, 43, 78, 0.1);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            color: #666;
            cursor: pointer;
            font-size: 1rem;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: #0d2b4e;
        }

        .password-requirements {
            margin-top: 8px;
            padding: 10px;
            background: #f8fafc;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            margin-bottom: 3px;
        }

        .terms {
            margin: 20px 0;
        }

        .terms label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .terms input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #0d2b4e;
        }

        .terms a {
            color: #0d2b4e;
            text-decoration: none;
            font-weight: 500;
        }

        .terms a:hover {
            text-decoration: underline;
        }

        .register-btn {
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
            box-shadow: 0 10px 20px rgba(13, 43, 78, 0.2);
        }

        .register-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
        }

        .register-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .login-link {
            margin-top: 20px;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
        }

        .login-link a {
            color: #0d2b4e;
            text-decoration: none;
            font-weight: 500;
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

        @media (max-width: 480px) {
            .register-container {
                padding: 25px 20px 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-wrapper">
        <div class="register-container">
            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Volver al inicio de sesión
            </a>

            <div class="register-header">
                <h2>Crear Cuenta</h2>
                <p>Regístrate para comenzar tu aventura</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="message <?php echo $tipoMensaje; ?>">
                    <i class="fas <?php echo $tipoMensaje == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registroForm" onsubmit="return validarFormulario()">
                <div class="form-group">
                    <label for="nombre">
                        <i class="fas fa-user"></i> Nombre Completo
                    </label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input 
                            type="text" 
                            id="nombre" 
                            name="nombre" 
                            placeholder="Ingresa tu nombre completo"
                            value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="Ingresa tu correo electrónico"
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Contraseña
                    </label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Mínimo 6 caracteres"
                            required
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')" id="togglePassword"></i>
                    </div>
                    <div class="password-requirements">
                        <div class="requirement">
                            <i class="fas fa-circle" id="req-length-icon"></i>
                            <span id="req-length">Mínimo 6 caracteres</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirmar_password">
                        <i class="fas fa-lock"></i> Confirmar Contraseña
                    </label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input 
                            type="password" 
                            id="confirmar_password" 
                            name="confirmar_password" 
                            placeholder="Repite tu contraseña"
                            required
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirmar_password')" id="toggleConfirmPassword"></i>
                    </div>
                    <div class="requirement">
                        <i class="fas fa-circle" id="req-match-icon"></i>
                        <span id="req-match">Las contraseñas deben coincidir</span>
                    </div>
                </div>

                <div class="terms">
                    <label>
                        <input type="checkbox" name="terminos" id="terminos" required>
                        <span>Acepto los <a href="terminos.php" target="_blank">Términos y Condiciones</a> y las <a href="privacidad.php" target="_blank">Políticas de Privacidad</a></span>
                    </label>
                </div>

                <button type="submit" class="register-btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i>
                    <span>Registrarse</span>
                </button>
            </form>

            <div class="login-link">
                <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = inputId === 'password' ? document.getElementById('togglePassword') : document.getElementById('toggleConfirmPassword');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        document.getElementById('password').addEventListener('input', function() {
            const lengthIcon = document.getElementById('req-length-icon');
            const lengthText = document.getElementById('req-length');
            
            if (this.value.length >= 6) {
                lengthIcon.className = 'fas fa-check-circle';
                lengthIcon.style.color = '#28a745';
                lengthText.style.color = '#28a745';
            } else {
                lengthIcon.className = 'fas fa-circle';
                lengthIcon.style.color = '#ccc';
                lengthText.style.color = '#666';
            }
            verificarCoincidencia();
        });

        document.getElementById('confirmar_password').addEventListener('input', verificarCoincidencia);

        function verificarCoincidencia() {
            const password = document.getElementById('password').value;
            const confirmar = document.getElementById('confirmar_password').value;
            const matchIcon = document.getElementById('req-match-icon');
            const matchText = document.getElementById('req-match');
            
            if (confirmar.length > 0) {
                if (password === confirmar) {
                    matchIcon.className = 'fas fa-check-circle';
                    matchIcon.style.color = '#28a745';
                    matchText.style.color = '#28a745';
                } else {
                    matchIcon.className = 'fas fa-times-circle';
                    matchIcon.style.color = '#dc3545';
                    matchText.style.color = '#dc3545';
                }
            } else {
                matchIcon.className = 'fas fa-circle';
                matchIcon.style.color = '#ccc';
                matchText.style.color = '#666';
            }
        }

        function validarFormulario() {
            const nombre = document.getElementById('nombre').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmar = document.getElementById('confirmar_password').value;
            const terminos = document.getElementById('terminos').checked;

            if (!nombre || !email || !password || !confirmar) {
                mostrarNotificacion('Completa todos los campos', 'error');
                return false;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                mostrarNotificacion('Email inválido', 'error');
                return false;
            }

            if (password.length < 6) {
                mostrarNotificacion('La contraseña debe tener 6+ caracteres', 'error');
                return false;
            }

            if (password !== confirmar) {
                mostrarNotificacion('Las contraseñas no coinciden', 'error');
                return false;
            }

            if (!terminos) {
                mostrarNotificacion('Debes aceptar los Términos y Condiciones y las Políticas de Privacidad', 'error');
                return false;
            }

            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').innerHTML = '<span class="loading-spinner"></span> Procesando...';
            return true;
        }

        function mostrarNotificacion(mensaje, tipo) {
            const notificacion = document.createElement('div');
            notificacion.className = `message ${tipo}`;
            notificacion.style.position = 'fixed';
            notificacion.style.top = '20px';
            notificacion.style.right = '20px';
            notificacion.style.zIndex = '9999';
            notificacion.style.maxWidth = '300px';
            notificacion.innerHTML = `<i class="fas fa-${tipo === 'error' ? 'exclamation-circle' : 'check-circle'}"></i> ${mensaje}`;
            document.body.appendChild(notificacion);
            
            setTimeout(() => {
                notificacion.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notificacion.remove(), 300);
            }, 3000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('nombre').focus();
        });
    </script>
</body>
</html>