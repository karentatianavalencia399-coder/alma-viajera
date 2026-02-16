<?php
session_start();
date_default_timezone_set('America/Mexico_City');
$usuarios_file = 'usuarios.json';

function cargarUsuarios($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    } else {
        // Crear el archivo si no existe con un usuario admin por defecto
        $usuarios_default = [
            'admin' => [
                'password' => 'admin123', // Cambiar en producción
                'nombre' => 'Administrador',
                'rol' => 'admin',
                'email' => 'admin@almaviajera.com',
                'fecha_registro' => date('Y-m-d H:i:s'),
                'ultimo_acceso' => null
            ]
        ];
        file_put_contents($archivo, json_encode($usuarios_default, JSON_PRETTY_PRINT));
        return $usuarios_default;
    }
}

function guardarUsuarios($archivo, $usuarios) {
    return file_put_contents($archivo, json_encode($usuarios, JSON_PRETTY_PRINT));
}

$usuarios = cargarUsuarios($usuarios_file);
$mensaje = '';
$tipoMensaje = '';

// Verificar si ya hay sesión activa (redirigir si ya está logueado)
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'admin') {
        header('Location: admin_panel.php');
        exit();
    } else {
        header('Location: cuenta/index.php');
        exit();
    }
}

// Procesar el registro
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmar_password = trim($_POST['confirmar_password'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validaciones
    if (empty($usuario) || empty($password) || empty($confirmar_password) || empty($nombre) || empty($email)) {
        $mensaje = 'Por favor, completa todos los campos';
        $tipoMensaje = 'error';
    } elseif (strlen($usuario) < 4) {
        $mensaje = 'El nombre de usuario debe tener al menos 4 caracteres';
        $tipoMensaje = 'error';
    } elseif (strlen($password) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres';
        $tipoMensaje = 'error';
    } elseif ($password !== $confirmar_password) {
        $mensaje = 'Las contraseñas no coinciden';
        $tipoMensaje = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Por favor, ingresa un email válido';
        $tipoMensaje = 'error';
    } elseif (isset($usuarios[$usuario])) {
        $mensaje = 'El nombre de usuario ya existe';
        $tipoMensaje = 'error';
    } else {
        // Verificar si el email ya está registrado
        $email_existe = false;
        foreach ($usuarios as $user) {
            if (isset($user['email']) && $user['email'] == $email) {
                $email_existe = true;
                break;
            }
        }
        
        if ($email_existe) {
            $mensaje = 'El email ya está registrado';
            $tipoMensaje = 'error';
        } else {
            // Crear nuevo usuario (usando password_hash para mayor seguridad)
            $usuarios[$usuario] = [
                'password' => password_hash($password, PASSWORD_DEFAULT), // ¡IMPORTANTE! Usar password_hash
                'nombre' => $nombre,
                'rol' => 'usuario',
                'email' => $email,
                'fecha_registro' => date('Y-m-d H:i:s'),
                'ultimo_acceso' => null
            ];
            
            if (guardarUsuarios($usuarios_file, $usuarios)) {
                // Redirigir al login con mensaje de éxito
                header('Location: login.php?registro=exito');
                exit();
            } else {
                $mensaje = 'Error al guardar el usuario. Verifica los permisos del archivo.';
                $tipoMensaje = 'error';
            }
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

        /* Estilo para la barra de scroll */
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

        .register-container::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #1a4b7a 0%, #0d2b4e 100%);
        }

        /* Indicador de scroll flotante */
        .scroll-indicator {
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: white;
            color: #0d2b4e;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            cursor: pointer;
            transition: all 0.3s;
            z-index: 20;
            border: 2px solid #0d2b4e;
            animation: bounce 2s infinite;
        }

        .scroll-indicator:hover {
            background: #0d2b4e;
            color: white;
            transform: translateX(-50%) scale(1.1);
        }

        .scroll-indicator.hidden {
            opacity: 0;
            pointer-events: none;
            animation: none;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateX(-50%) translateY(0);
            }
            40% {
                transform: translateX(-50%) translateY(-15px);
            }
            60% {
                transform: translateX(-50%) translateY(-7px);
            }
        }

        /* Flecha doble para indicar scroll */
        .scroll-indicator i {
            font-size: 1.2rem;
            animation: arrowBounce 1.5s infinite;
        }

        @keyframes arrowBounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(5px);
            }
        }

        /* Barra de progreso de scroll */
        .scroll-progress {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: rgba(255,255,255,0.3);
            z-index: 30;
            border-radius: 20px 20px 0 0;
            overflow: hidden;
        }

        .scroll-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            width: 0%;
            transition: width 0.1s;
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
            width: fit-content;
        }

        .back-link:hover {
            color: #0d2b4e;
            transform: translateX(-5px);
            background: white;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo-container h1 {
            font-size: 2rem;
            color: #0d2b4e;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .logo-container p {
            color: #666;
            font-size: 0.9rem;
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

        .form-group input::placeholder {
            color: #aaa;
            font-size: 0.9rem;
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

        .password-requirements p {
            color: #666;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            margin-bottom: 3px;
        }

        .requirement i {
            width: 16px;
            font-size: 0.8rem;
        }

        .requirement .fa-check-circle {
            color: #28a745;
        }

        .requirement .fa-circle {
            color: #ccc;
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

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
            background: linear-gradient(135deg, #1a4b7a 0%, #0d2b4e 100%);
        }

        .register-btn i {
            font-size: 1.1rem;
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

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 25px 20px 30px 20px;
            }

            .logo-container h1 {
                font-size: 1.8rem;
            }

            .register-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-wrapper">
        <div class="register-container" id="registerContainer">
            <!-- Barra de progreso de scroll -->
            <div class="scroll-progress">
                <div class="scroll-progress-bar" id="scrollProgressBar"></div>
            </div>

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
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" onsubmit="return validarFormulario()">
                <!-- Campo NOMBRE agregado -->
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
                    <label for="usuario">
                        <i class="fas fa-id-card"></i> Nombre de Usuario
                    </label>
                    <div class="input-group">
                        <i class="fas fa-id-card input-icon"></i>
                        <input 
                            type="text" 
                            id="usuario" 
                            name="usuario" 
                            placeholder="Elige un nombre de usuario (mínimo 4 caracteres)"
                            value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>"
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
                            placeholder="Crea una contraseña segura (mínimo 6 caracteres)"
                            required
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')" id="togglePassword"></i>
                    </div>
                    <div class="password-requirements">
                        <p>La contraseña debe tener:</p>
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
                            placeholder="Vuelve a ingresar tu contraseña"
                            required
                        >
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirmar_password')" id="toggleConfirmPassword"></i>
                    </div>
                    <div class="requirement" style="margin-top: 5px;">
                        <i class="fas fa-circle" id="req-match-icon"></i>
                        <span id="req-match">Las contraseñas deben coincidir</span>
                    </div>
                </div>

                <div class="terms">
                    <label>
                        <input type="checkbox" name="terminos" id="terminos" required>
                        <span>Acepto los <a href="terminos.php" target="_blank">Términos y Condiciones</a> y la <a href="privacidad.php" target="_blank">Política de Privacidad</a></span>
                    </label>
                </div>

                <button type="submit" class="register-btn">
                    <i class="fas fa-user-plus"></i>
                    Registrarse
                </button>
            </form>

            <div class="login-link">
                <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </div>
        </div>

        <!-- Indicador de scroll flotante -->
        <div class="scroll-indicator" id="scrollIndicator" onclick="scrollToBottom()">
            <i class="fas fa-chevron-down"></i>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = inputId === 'password' ? 
                document.getElementById('togglePassword') : 
                document.getElementById('toggleConfirmPassword');
            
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

        // Validación en tiempo real de la contraseña
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const lengthIcon = document.getElementById('req-length-icon');
            const lengthText = document.getElementById('req-length');
            
            // Validar longitud mínima
            if (password.length >= 6) {
                lengthIcon.className = 'fas fa-check-circle';
                lengthIcon.style.color = '#28a745';
                lengthText.style.color = '#28a745';
            } else {
                lengthIcon.className = 'fas fa-circle';
                lengthIcon.style.color = '#ccc';
                lengthText.style.color = '#666';
            }
            
            // Verificar coincidencia de contraseñas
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

        // Validación del formulario antes de enviar
        function validarFormulario() {
            const nombre = document.getElementById('nombre').value.trim();
            const usuario = document.getElementById('usuario').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmar = document.getElementById('confirmar_password').value;
            const terminos = document.getElementById('terminos').checked;

            // Validar campos vacíos
            if (nombre === '' || usuario === '' || email === '' || password === '' || confirmar === '') {
                alert('Por favor, completa todos los campos');
                return false;
            }

            // Validar longitud de usuario
            if (usuario.length < 4) {
                alert('El nombre de usuario debe tener al menos 4 caracteres');
                document.getElementById('usuario').focus();
                return false;
            }

            // Validar email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Por favor, ingresa un email válido');
                document.getElementById('email').focus();
                return false;
            }

            // Validar longitud de contraseña
            if (password.length < 6) {
                alert('La contraseña debe tener al menos 6 caracteres');
                document.getElementById('password').focus();
                return false;
            }

            // Validar coincidencia de contraseñas
            if (password !== confirmar) {
                alert('Las contraseñas no coinciden');
                document.getElementById('confirmar_password').focus();
                return false;
            }

            // Validar términos y condiciones
            if (!terminos) {
                alert('Debes aceptar los términos y condiciones');
                return false;
            }

            return true;
        }

        // Control del indicador de scroll
        const container = document.getElementById('registerContainer');
        const indicator = document.getElementById('scrollIndicator');
        const progressBar = document.getElementById('scrollProgressBar');

        function checkScroll() {
            const scrollTop = container.scrollTop;
            const scrollHeight = container.scrollHeight;
            const clientHeight = container.clientHeight;
            
            // Evitar división por cero
            if (scrollHeight > clientHeight) {
                const scrollPercentage = (scrollTop / (scrollHeight - clientHeight)) * 100;
                progressBar.style.width = scrollPercentage + '%';
                
                // Mostrar/ocultar indicador de scroll
                if (scrollTop + clientHeight >= scrollHeight - 10) {
                    indicator.classList.add('hidden');
                } else {
                    indicator.classList.remove('hidden');
                }
            } else {
                indicator.classList.add('hidden');
            }
        }

        function scrollToBottom() {
            container.scrollTo({
                top: container.scrollHeight,
                behavior: 'smooth'
            });
        }

        container.addEventListener('scroll', checkScroll);
        window.addEventListener('load', checkScroll);
        window.addEventListener('resize', checkScroll);

        // Animación de entrada
        document.querySelector('.register-container').style.opacity = '0';
        setTimeout(() => {
            document.querySelector('.register-container').style.opacity = '1';
        }, 100);
    </script>
</body>
</html>