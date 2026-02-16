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

function guardarUsuario($archivo, $usuario, $datos) {
    $usuarios = cargarUsuarios($archivo);
    $usuarios[$usuario] = $datos;
    file_put_contents($archivo, json_encode($usuarios, JSON_PRETTY_PRINT));
    return true;
}

$usuarios = cargarUsuarios($usuarios_file);
$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] == 'login_admin') {
        $usuario = trim($_POST['usuario_admin'] ?? '');
        $password = trim($_POST['password_admin'] ?? '');
        
        if (empty($usuario) || empty($password)) {
            $mensaje = 'Por favor, completa todos los campos';
            $tipoMensaje = 'error';
        } elseif (isset($usuarios[$usuario]) && $usuarios[$usuario]['password'] == $password) {
            if ($usuarios[$usuario]['rol'] == 'admin') {
                $_SESSION['usuario'] = $usuario;
                $_SESSION['nombre'] = $usuarios[$usuario]['nombre'];
                $_SESSION['rol'] = 'admin';
                $_SESSION['email'] = $usuarios[$usuario]['email'] ?? '';
                $_SESSION['ultimo_acceso'] = date('Y-m-d H:i:s');
                
                // Redirigir al panel de administración
                header('Location: admin_panel.php');
                exit();
            } else {
                $mensaje = 'No tienes permisos de administrador';
                $tipoMensaje = 'error';
            }
        } else {
            $mensaje = 'Usuario o contraseña incorrectos';
            $tipoMensaje = 'error';
        }
    }
    
    if ($_POST['accion'] == 'login_usuario') {
        $usuario = trim($_POST['usuario_login'] ?? '');
        $password = trim($_POST['password_login'] ?? '');
        
        if (empty($usuario) || empty($password)) {
            $mensaje = 'Por favor, completa todos los campos';
            $tipoMensaje = 'error';
        } elseif (isset($usuarios[$usuario]) && $usuarios[$usuario]['password'] == $password) {
            $_SESSION['usuario'] = $usuario;
            $_SESSION['nombre'] = $usuarios[$usuario]['nombre'];
            $_SESSION['rol'] = 'usuario';
            $_SESSION['email'] = $usuarios[$usuario]['email'] ?? '';
            $_SESSION['ultimo_acceso'] = date('Y-m-d H:i:s');
            header('Location: cuenta/index.php');
            exit();
        } else {
            $mensaje = 'Usuario o contraseña incorrectos';
            $tipoMensaje = 'error';
        }
    }
    
    // Eliminado el código de registro
}

if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'admin') {
        header('Location: admin_panel.php');
        exit();
    } else {
        header('Location: index.php');
        exit();
    }
}

$total_usuarios = count($usuarios);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Alma Viajera</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
        background: #ffffff;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
        position: relative;
        overflow: hidden;
    }
    
    body::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(13, 110, 253, 0.05) 0%, rgba(11, 94, 215, 0.05) 100%);
        z-index: 1;
    }
    
    .main-container {
        max-width: 1400px;
        width: 100%;
        display: flex;
        justify-content: space-between;
        align-items: stretch;
        position: relative;
        z-index: 2;
        flex-wrap: wrap;
        gap: 0;
        background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 60px rgba(0, 0, 0, 0.15);
    }
    
    /* Lado izquierdo - Información */
    .left-side {
        flex: 1;
        min-width: 300px;
        max-width: 50%;
        color: white;
        padding: 50px 50px;
        display: flex;
        flex-direction: column;
        align-items: center;
        animation: fadeInLeft 0.8s ease;
        position: relative;
        background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
    }
    
    .left-side::after {
        content: '';
        position: absolute;
        top: 10%;
        right: 0;
        width: 2px;
        height: 80%;
        background: rgba(255, 255, 255, 0.2);
    }
    
    .logo-container {
        margin-bottom: 30px;
        text-align: center;
        width: 100%;
    }
    
    .logo-container h1 {
        font-size: 3.2rem;
        margin-bottom: 10px;
        line-height: 1.2;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        font-weight: 700;
        letter-spacing: 1px;
    }
    
    .logo-container .tagline {
        font-size: 1.3rem;
        margin-bottom: 15px;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 400;
        line-height: 1.4;
    }
    
    .rating {
        margin-top: 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        width: 100%;
    }
    
    .stars {
        color: #ffc107;
        font-size: 1.4rem;
        display: flex;
        gap: 3px;
        justify-content: center;
    }
    
    .stars i {
        margin-right: 2px;
    }
    
    .rating-text {
        color: white;
        font-weight: 500;
        font-size: 1.1rem;
        text-align: center;
    }
    
    .motivational-section {
        margin-top: 40px;
        width: 100%;
        text-align: center;
    }
    
    .motivational-section h2 {
        font-size: 2rem;
        margin-bottom: 20px;
        color: white;
        font-weight: 600;
        text-align: center;
    }
    
    .motivational-section .quote {
        font-size: 1.3rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.95);
        font-style: italic;
        margin-bottom: 10px;
        padding-left: 0;
        border-left: none;
        font-weight: 400;
        text-align: center;
        max-width: 80%;
        margin-left: auto;
        margin-right: auto;
    }
    
    .quote-author {
        color: rgba(255, 255, 255, 0.8);
        font-size: 1rem;
        margin-bottom: 15px;
        font-weight: 300;
        text-align: center;
        margin-left: 0;
    }
    
    .call-to-action {
        font-style: italic;
        color: #ffc107;
        font-weight: 600;
        margin-top: 5px;
        font-size: 1.1rem;
        text-align: center;
        margin-left: 0;
    }
    
    /* Lado derecho - Acceso al sistema */
    .right-side {
        flex: 1;
        min-width: 300px;
        max-width: 50%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 50px;
        animation: fadeInRight 0.8s ease;
        background: #00b4d8;
    }
    
    .access-container {
        width: 100%;
        max-width: 500px;
        text-align: center;
    }
    
    .access-title {
        color: white;
        margin-bottom: 30px;
        font-size: 2.2rem;
        font-weight: 600;
        text-align: center;
        width: 100%;
    }
    
    .options-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
        width: 100%;
    }
    
    .option-card {
        background-color: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
        display: flex;
        align-items: flex-start;
        text-decoration: none;
        color: #333;
        border: none;
        text-align: left;
        width: 100%;
    }
    
    .option-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
    }
    
    .option-icon-container {
        min-width: 50px;
        margin-right: 15px;
    }
    
    .option-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: white;
    }
    
    .admin .option-icon {
        background: #dc3545;
    }
    
    .guest .option-icon {
        background: #0dcaf0;
    }
    
    .login .option-icon {
        background: #20c997;
    }
    
    .option-content {
        flex: 1;
    }
    
    .option-content h3 {
        font-size: 1.3rem;
        margin-bottom: 8px;
        color: #0d2b4e;
        font-weight: 600;
    }
    
    .option-content p {
        color: #4a5568;
        font-size: 0.95rem;
        line-height: 1.5;
        margin-bottom: 12px;
    }
    
    .badge-counter {
        display: inline-block;
        font-size: 0.8rem;
        padding: 4px 12px;
        border-radius: 20px;
        background-color: #e2e8f0;
        color: #2d3748;
        font-weight: 500;
        letter-spacing: 0.3px;
    }
    
    /* Modal styles - Solo para admin */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        z-index: 100;
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background-color: white;
        border-radius: 15px;
        width: 90%;
        max-width: 500px;
        padding: 40px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        position: relative;
        animation: modalFadeIn 0.4s ease;
    }
    
    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-50px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes fadeInLeft {
        from { opacity: 0; transform: translateX(-50px); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    @keyframes fadeInRight {
        from { opacity: 0; transform: translateX(50px); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    .close-modal {
        position: absolute;
        top: 20px;
        right: 25px;
        font-size: 28px;
        color: #aaa;
        cursor: pointer;
        transition: color 0.3s;
    }
    
    .close-modal:hover {
        color: #333;
    }
    
    .modal h2 {
        color: #0d2b4e;
        margin-bottom: 25px;
        font-size: 28px;
        font-weight: 600;
        text-align: center;
    }
    
    .form-group {
        margin-bottom: 20px;
        text-align: left;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #2d3748;
        font-weight: 500;
    }
    
    .form-group input {
        width: 100%;
        padding: 12px 14px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 16px;
        transition: border-color 0.3s;
    }
    
    .form-group input:focus {
        border-color: #0d2b4e;
        outline: none;
    }
    
    .submit-btn {
        background: #0d2b4e;
        color: white;
        border: none;
        padding: 14px;
        width: 100%;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 10px;
    }
    
    .submit-btn:hover {
        background: #1a4b7a;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(13, 43, 78, 0.3);
    }
    
    .form-footer {
        margin-top: 20px;
        color: #666;
        text-align: center;
    }
    
    .form-footer a {
        color: #0d2b4e;
        text-decoration: none;
        font-weight: 500;
    }
    
    .form-footer a:hover {
        text-decoration: underline;
    }
    
    .message {
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 30px;
        text-align: center;
        font-weight: 500;
        width: 100%;
        max-width: 500px;
        animation: fadeIn 0.8s ease;
        margin-left: auto;
        margin-right: auto;
    }
    
    .success {
        background-color: #d1e7dd;
        color: #0f5132;
        border: 1px solid #badbcc;
    }
    
    .error {
        background-color: #f8d7da;
        color: #842029;
        border: 1px solid #f5c2c7;
    }
    
    .demo-info {
        margin-top: 30px;
        padding: 15px;
        background-color: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        color: white;
        font-size: 0.85rem;
        text-align: center;
        width: 100%;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    /* Responsive */
    @media (max-width: 1200px) {
        .main-container {
            flex-direction: column;
            max-width: 800px;
        }
        
        .left-side, .right-side {
            max-width: 100%;
            width: 100%;
        }
        
        .left-side::after {
            display: none;
        }
        
        .left-side {
            padding: 40px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .right-side {
            padding: 40px;
        }
    }
    
    @media (max-width: 768px) {
        body {
            padding: 15px;
            overflow: auto;
        }
        
        .main-container {
            border-radius: 15px;
        }
        
        .left-side, .right-side {
            padding: 30px;
        }
        
        .logo-container h1 {
            font-size: 2.5rem;
        }
        
        .logo-container .tagline {
            font-size: 1.1rem;
        }
        
        .access-title {
            font-size: 2rem;
        }
        
        .option-card {
            padding: 20px;
        }
        
        .motivational-section .quote {
            max-width: 90%;
        }
    }
    
    @media (max-width: 480px) {
        body {
            padding: 10px;
        }
        
        .left-side, .right-side {
            padding: 25px;
        }
        
        .logo-container h1 {
            font-size: 2rem;
        }
        
        .rating {
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        
        .access-title {
            font-size: 1.8rem;
            margin-bottom: 25px;
        }
        
        .option-card {
            flex-direction: column;
            text-align: left;
        }
        
        .option-icon-container {
            margin-right: 0;
            margin-bottom: 15px;
        }
        
        .motivational-section .quote {
            max-width: 100%;
            font-size: 1.1rem;
        }
    }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Lado izquierdo: Información -->
        <div class="left-side">
            <div class="logo-container">
                <center>
                <h1 class="alma-viajera-large">ALMA VIAJERA</h1>
                <img src="public/img/logo2.png" height="100">
                <p class="tagline">Tu compañero perfecto para explorar en Girardot</p>
                </center>
                <div class="rating">
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <div class="rating-text">4.5/5 (2,147 reseñas)</div>
                </div>
            </div>
            
            <div class="motivational-section">
                <h2>¡Tu próxima aventura te espera!</h2>
                <p class="quote">"El mundo es un libro y aquellos que no viajan leen sólo una página."</p>
                <p class="quote-author">- San Agustín</p>
                <p class="call-to-action">Comienza tu historia hoy mismo</p>
            </div>
            
            <div class="demo-info">
                <i class="fas fa-info-circle"></i> Sistema de demostración. Los datos se guardan localmente.
            </div>
        </div>
        
        <!-- Lado derecho: Acceso al sistema -->
        <div class="right-side">
            <div class="access-container">
                <h2 class="access-title">Acceso al Sistema</h2>
                
                <?php if ($mensaje): ?>
                    <div class="message <?php echo $tipoMensaje; ?>">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <div class="options-container">
                    <!-- Opción de Administrador -->
                    <div class="option-card admin" onclick="mostrarModal('admin')">
                        <div class="option-icon-container">
                            <div class="option-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>
                        <div class="option-content">
                            <h3>Administrador</h3>
                            <p>Acceso exclusivo para administradores del sistema. Gestiona usuarios, contenido y configuraciones.</p>
                            <span class="badge-counter">Acceso restringido</span>
                        </div>
                    </div>
                    
                    <!-- Opción de Invitado -->
                    <a href="views/index.php" class="option-card guest">
                        <div class="option-icon-container">
                            <div class="option-icon">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                        <div class="option-content">
                            <h3>Acceso como Invitado</h3>
                            <p>Explora la plataforma sin registro. Visualiza contenido pero no podrás realizar reservas.</p>
                            <span class="badge-counter">Sin registro requerido</span>
                        </div>
                    </a>
                    
                    <!-- Opción de Iniciar Sesión -->
                    <a href="login.php" class="option-card login">
                        <div class="option-icon-container">
                            <div class="option-icon">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                        </div>
                        <div class="option-content">
                            <h3>Iniciar Sesión</h3>
                            <p>¿Ya tienes una cuenta? Accede para gestionar tus reservas y favoritos.</p>
                            <span class="badge-counter"><?php echo $total_usuarios; ?> usuarios registrados</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de Administrador -->
    <div id="modalAdmin" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal('admin')">&times;</span>
            <h2>Iniciar Sesión - Administrador</h2>
            <form method="POST" action="" onsubmit="return validarFormularioAdmin()">
                <input type="hidden" name="accion" value="login_admin">
                <div class="form-group">
                    <label for="usuario_admin">Usuario:</label>
                    <input type="text" id="usuario_admin" name="usuario_admin" required placeholder="Ingresa tu usuario" value="admin">
                </div>
                <div class="form-group">
                    <label for="password_admin">Contraseña:</label>
                    <input type="password" id="password_admin" name="password_admin" required placeholder="Ingresa tu contraseña" value="admin123">
                </div>
                <button type="submit" class="submit-btn">Iniciar Sesión</button>
            </form>
            <div class="form-footer">
                <p>Credenciales de demostración: admin / admin123</p>
            </div>
        </div>
    </div>
    
    <script>
        function mostrarModal(tipo) {
            if (tipo === 'admin') {
                document.getElementById('modalAdmin').style.display = 'flex';
                document.getElementById('usuario_admin').focus();
            }
        }
        
        function cerrarModal(tipo) {
            if (tipo === 'admin') {
                document.getElementById('modalAdmin').style.display = 'none';
            }
        }
        
        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            }
        }
        
        function validarFormularioAdmin() {
            const usuario = document.getElementById('usuario_admin').value.trim();
            const password = document.getElementById('password_admin').value.trim();
            if (usuario === '' || password === '') {
                alert('Por favor, completa todos los campos');
                return false;
            }
            return true;
        }
        
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.getElementsByClassName('modal');
                for (let modal of modals) {
                    modal.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>