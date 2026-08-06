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

// Procesar login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($email) || empty($password)) {
        $mensaje = 'Completa todos los campos';
        $tipoMensaje = 'error';
    } else {
        $resultado = $usuarioModel->login($email, $password);
        
        if ($resultado['success']) {
            $userData = $resultado['usuario'];
            
            $_SESSION['usuario'] = $userData['nombre'];
            $_SESSION['user_id'] = $userData['id'];
            $_SESSION['nombre'] = $userData['nombre'];
            $_SESSION['rol'] = $userData['rol'];
            $_SESSION['email'] = $userData['email'];
            
            // Guardar cookie "Recordarme"
            if (isset($_POST['recordar']) && $_POST['recordar'] == 'on') {
                setcookie('usuario_recordado', $userData['email'], time() + (30 * 24 * 60 * 60), '/');
            } else {
                setcookie('usuario_recordado', '', time() - 3600, '/');
            }
            
            // REDIRECCIONES SEGÚN EL ROL
            if ($userData['rol'] == 'admin') {
                // ADMIN: va al panel de administración
                header('Location: ../admin_panel/admin_panel.php');
                exit();
            } else {
                // USUARIO NORMAL: redirige a diferentes opciones
                // Puedes elegir una de estas opciones:
                
                // Opción 1: Ir al dashboard del usuario
                header('Location: ../cuenta/index.php');
                
                // Opción 2: Ir a hoteles
                // header('Location: ../cuenta/buscar_hoteles.php');
                
                // Opción 3: Ir a sitios turísticos
                // header('Location: ../cuenta/sitios_turisticos.php');
                
                // Opción 4: Ir a eventos
                // header('Location: ../cuenta/eventos.php');
                
                // Opción 5: Ir a transporte
                // header('Location: ../cuenta/transporte.php');
                
                exit();
            }
        } else {
            $mensaje = 'Email o contraseña incorrectos';
            $tipoMensaje = 'error';
        }
    }
}

// Variables para mensajes
$registro_exitoso = isset($_GET['registro']) && $_GET['registro'] == 'exito';
$recuperacion_exitosa = isset($_GET['recuperacion']) && $_GET['recuperacion'] == 'exito';
$usuario_recordado = $_COOKIE['usuario_recordado'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Alma Viajera</title>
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

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            padding: 30px 40px 50px 40px;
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
        }

        .back-link:hover {
            color: #0d2b4e;
            transform: translateX(-5px);
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-header h2 {
            color: #0d2b4e;
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .login-header p {
            color: #666;
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
            animation: slideIn 0.5s ease;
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

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            font-size: 1.1rem;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-group input:focus {
            border-color: #0d2b4e;
            outline: none;
            box-shadow: 0 5px 15px rgba(13, 43, 78, 0.1);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            color: #666;
            cursor: pointer;
            font-size: 1.1rem;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            cursor: pointer;
        }

        .remember input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #0d2b4e;
        }

        .forgot-link {
            color: #0d2b4e;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 20px;
            background: rgba(13, 43, 78, 0.05);
        }

        .forgot-link:hover {
            background: rgba(13, 43, 78, 0.1);
        }

        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 20px rgba(13, 43, 78, 0.2);
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
        }

        .footer-links {
            margin-top: 30px;
            text-align: center;
            color: #666;
        }

        .footer-links a {
            color: #0d2b4e;
            text-decoration: none;
            font-weight: 500;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .register-link {
            margin-top: 5px;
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
    </style>
</head>
<body>
    <div class="login-container">
        <a href="../index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Volver al inicio
        </a>

        <div class="login-header">
            <h2>Iniciar Sesión</h2>
            <p>Ingresa tus credenciales para acceder</p>
        </div>

        <?php if ($mensaje): ?>
            <div class="message <?php echo $tipoMensaje; ?>">
                <i class="fas <?php echo $tipoMensaje == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <?php if ($registro_exitoso): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i>
                ¡Registro exitoso! Ahora puedes iniciar sesión.
            </div>
        <?php endif; ?>

        <?php if ($recuperacion_exitosa): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i>
                ¡Contraseña actualizada! Inicia sesión.
            </div>
        <?php endif; ?>

        <form method="POST" action="" onsubmit="return validarFormulario()">
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="usuario" placeholder="tu@email.com" value="<?php echo htmlspecialchars($usuario_recordado); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-lock"></i> Contraseña</label>
                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="password" placeholder="••••••" required>
                    <i class="fas fa-eye password-toggle" onclick="togglePassword()" id="togglePassword"></i>
                </div>
            </div>

            <div class="remember-forgot">
                <label class="remember">
                    <input type="checkbox" name="recordar" id="recordar" <?php echo $usuario_recordado ? 'checked' : ''; ?>>
                    <span>Recordarme</span>
                </label>
                <a href="recuperar_password.php" class="forgot-link">
                    <i class="fas fa-key"></i> ¿Olvidaste tu contraseña?
                </a>
            </div>

            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
        </form>

        <div class="footer-links">
            <p class="register-link">¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('togglePassword');
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }

        function validarFormulario() {
            const email = document.querySelector('[name="usuario"]').value.trim();
            const password = document.querySelector('[name="password"]').value.trim();

            if (!email || !password) {
                mostrarNotificacion('Completa todos los campos', 'error');
                return false;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                mostrarNotificacion('Ingresa un email válido', 'error');
                return false;
            }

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
            notificacion.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
            notificacion.innerHTML = `<i class="fas fa-${tipo === 'error' ? 'exclamation-circle' : 'check-circle'}"></i> ${mensaje}`;
            document.body.appendChild(notificacion);
            
            setTimeout(() => {
                notificacion.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notificacion.remove(), 300);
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
    </script>
</body>
</html>