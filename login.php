<?php
session_start();
date_default_timezone_set('America/Mexico_City');
$usuarios_file = 'usuarios.json';

function cargarUsuarios($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true);
    } else {
        $usuarios_default = [
            'admin' => [
                'password' => 'admin123',
                'nombre' => 'Administrador Principal',
                'rol' => 'admin',
                'email' => 'admin@almaviajera.com',
                'fecha_registro' => date('Y-m-d H:i:s')
            ],
            'usuario1' => [
                'password' => 'usuario123',
                'nombre' => 'Juan Pérez',
                'rol' => 'usuario',
                'email' => 'juan@ejemplo.com',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-7 days'))
            ]
        ];
        
        file_put_contents($archivo, json_encode($usuarios_default, JSON_PRETTY_PRINT));
        return $usuarios_default;
    }
}

$usuarios = cargarUsuarios($usuarios_file);
$mensaje = '';
$tipoMensaje = '';

// Verificar si ya hay sesión activa
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'admin') {
        header('Location: admin_panel.php');
        exit();
    } else {
        header('Location: cuenta/index.php');
        exit();
    }
}

// Procesar el login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($usuario) || empty($password)) {
        $mensaje = 'Por favor, completa todos los campos';
        $tipoMensaje = 'error';
    } elseif (isset($usuarios[$usuario]) && $usuarios[$usuario]['password'] == $password) {
        // Login exitoso
        $_SESSION['usuario'] = $usuario;
        $_SESSION['nombre'] = $usuarios[$usuario]['nombre'];
        $_SESSION['rol'] = $usuarios[$usuario]['rol'];
        $_SESSION['email'] = $usuarios[$usuario]['email'] ?? '';
        $_SESSION['ultimo_acceso'] = date('Y-m-d H:i:s');
        
        // Redirigir según el rol
        if ($usuarios[$usuario]['rol'] == 'admin') {
            header('Location: admin_panel.php');
        } else {
            header('Location: registro.php');
        }
        exit();
    } else {
        $mensaje = 'Usuario o contraseña incorrectos';
        $tipoMensaje = 'error';
    }
}

// Verificar si viene de registro exitoso
$registro_exitoso = isset($_GET['registro']) && $_GET['registro'] == 'exito';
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

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            padding: 30px 40px 50px 40px; /* Reducido el padding superior */
            position: relative;
            z-index: 10;
            animation: fadeInUp 0.8s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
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
            margin-bottom: 20px; /* Espacio debajo del botón */
            transition: all 0.3s;
            width: fit-content;
        }

        .back-link:hover {
            color: #0d2b4e;
            transform: translateX(-5px);
            background: white;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-container h1 {
            font-size: 2.2rem;
            color: #0d2b4e;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .logo-container p {
            color: #666;
            font-size: 0.95rem;
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-header h2 {
            color: #0d2b4e;
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .login-header p {
            color: #666;
            font-size: 1rem;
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
            font-size: 0.95rem;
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
            background: white;
            box-shadow: 0 5px 15px rgba(13, 43, 78, 0.1);
        }

        .form-group input::placeholder {
            color: #aaa;
            font-size: 0.95rem;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            color: #666;
            cursor: pointer;
            font-size: 1.1rem;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: #0d2b4e;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 0.95rem;
            cursor: pointer;
        }

        .remember input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #0d2b4e;
        }

        .forgot-link {
            color: #0d2b4e;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-link:hover {
            color: #1a4b7a;
            text-decoration: underline;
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
            background: linear-gradient(135deg, #1a4b7a 0%, #0d2b4e 100%);
        }

        .login-btn i {
            font-size: 1.2rem;
        }

        .footer-links {
            margin-top: 25px;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
        }

        .footer-links a {
            color: #0d2b4e;
            text-decoration: none;
            font-weight: 500;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 25px 25px 40px 25px;
            }

            .logo-container h1 {
                font-size: 1.8rem;
            }

            .login-header h2 {
                font-size: 1.8rem;
            }

            .remember-forgot {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Volver al inicio
        </a>

        <div class="logo-container">
            <h1>Iniciar Sesion</h1>
            <p>Ingresa tus credenciales para acceder</p>
        </div>

        <?php if ($mensaje): ?>
            <div class="message <?php echo $tipoMensaje; ?>">
                <i class="fas <?php echo $tipoMensaje == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <?php if ($registro_exitoso): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i>
                ¡Registro exitoso! Ahora puedes iniciar sesión con tu nueva cuenta.
            </div>
        <?php endif; ?>

        <form method="POST" action="" onsubmit="return validarFormulario()">
            <div class="form-group">
                <label for="usuario">
                    <i class="fas fa-user"></i> Usuario
                </label>
                <div class="input-group">
                    <i class="fas fa-user input-icon"></i>
                    <input 
                        type="text" 
                        id="usuario" 
                        name="usuario" 
                        placeholder="Ingresa tu nombre de usuario"
                        value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>"
                        required
                        autofocus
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
                        placeholder="Ingresa tu contraseña"
                        required
                    >
                    <i class="fas fa-eye password-toggle" onclick="togglePassword()" id="togglePassword"></i>
                </div>
            </div>

            <div class="remember-forgot">
                <label class="remember">
                    <input type="checkbox" name="recordar" id="recordar">
                    <span>Recordarme</span>
                </label>
                <a href="recuperar_password.php" class="forgot-link">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>

            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i>
                Iniciar Sesión
            </button>
        </form>

        <div class="footer-links">
            <p>¿No tienes una cuenta? <a href="registro.php">Regístrate aquí</a></p>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Validación del formulario
        function validarFormulario() {
            const usuario = document.getElementById('usuario').value.trim();
            const password = document.getElementById('password').value.trim();

            if (usuario === '') {
                alert('Por favor, ingresa tu nombre de usuario');
                document.getElementById('usuario').focus();
                return false;
            }

            if (password === '') {
                alert('Por favor, ingresa tu contraseña');
                document.getElementById('password').focus();
                return false;
            }

            return true;
        }

        // Recordar usuario (opcional - guarda en localStorage)
        document.addEventListener('DOMContentLoaded', function() {
            const usuarioGuardado = localStorage.getItem('usuario_recordado');
            if (usuarioGuardado) {
                document.getElementById('usuario').value = usuarioGuardado;
                document.getElementById('recordar').checked = true;
            }
        });

        document.getElementById('recordar').addEventListener('change', function(e) {
            if (this.checked) {
                const usuario = document.getElementById('usuario').value.trim();
                if (usuario) {
                    localStorage.setItem('usuario_recordado', usuario);
                }
            } else {
                localStorage.removeItem('usuario_recordado');
            }
        });

        // Animación de entrada
        document.querySelector('.login-container').style.opacity = '0';
        setTimeout(() => {
            document.querySelector('.login-container').style.opacity = '1';
        }, 100);
    </script>
</body>
</html>