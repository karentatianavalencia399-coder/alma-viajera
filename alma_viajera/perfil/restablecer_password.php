<?php
session_start();
date_default_timezone_set('America/Mexico_City');
require_once 'config_recuperacion.php';

$mensaje = '';
$tipoMensaje = '';
$token_valido = false;
$email = '';

// Verificar token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $token_data = verificarToken($token);
    
    if ($token_data) {
        $token_valido = true;
        $email = $token_data['email'];
    } else {
        $mensaje = 'El enlace de recuperación no es válido o ha expirado.';
        $tipoMensaje = 'error';
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['password']) && isset($_POST['token'])) {
    $password = $_POST['password'];
    $confirmar = $_POST['confirmar_password'];
    $token = $_POST['token'];
    
    // Verificar token nuevamente
    $token_data = verificarToken($token);
    
    if (!$token_data) {
        $mensaje = 'El enlace de recuperación no es válido o ha expirado.';
        $tipoMensaje = 'error';
    } elseif (strlen($password) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres';
        $tipoMensaje = 'error';
    } elseif ($password !== $confirmar) {
        $mensaje = 'Las contraseñas no coinciden';
        $tipoMensaje = 'error';
    } else {
        // Actualizar contraseña
        if (actualizarPassword($token_data['email'], $password)) {
            // Eliminar token usado
            eliminarToken($token);
            
            $mensaje = '¡Contraseña actualizada exitosamente! Serás redirigido al inicio de sesión.';
            $tipoMensaje = 'success';
            
            // Registrar en log
            error_log("Contraseña actualizada exitosamente para: " . $token_data['email']);
            
            // Redirigir después de 3 segundos
            header('refresh:3;url=login.php?recuperacion=exito');
        } else {
            $mensaje = 'Error al actualizar la contraseña. Intenta nuevamente.';
            $tipoMensaje = 'error';
            error_log("Error al actualizar contraseña para: " . $token_data['email']);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Alma Viajera</title>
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

        .reset-wrapper {
            width: 100%;
            max-width: 450px;
        }

        .reset-container {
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

        .form-group input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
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
            font-size: 0.9rem;
        }

        .form-group input.valid {
            border-color: #28a745;
        }

        .form-group input.invalid {
            border-color: #dc3545;
        }

        .password-requirements {
            margin-top: 8px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            margin-top: 5px;
        }

        .requirement i {
            width: 16px;
            font-size: 0.8rem;
        }

        .fa-check-circle {
            color: #28a745;
        }

        .fa-times-circle {
            color: #dc3545;
        }

        .fa-circle {
            color: #ccc;
        }

        .reset-btn {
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
            margin-top: 20px;
            box-shadow: 0 10px 20px rgba(13, 43, 78, 0.2);
        }

        .reset-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
        }

        .reset-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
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

        .invalid-token {
            text-align: center;
            padding: 20px;
        }

        .invalid-token i {
            font-size: 3rem;
            color: #dc3545;
            margin-bottom: 15px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .invalid-token h2 {
            color: #333;
            margin-bottom: 10px;
        }

        .invalid-token p {
            color: #666;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #0d2b4e 0%, #1a4b7a 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
            box-shadow: 0 10px 20px rgba(13, 43, 78, 0.2);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(13, 43, 78, 0.3);
        }

        .btn i {
            margin-right: 5px;
        }

        /* Contador regresivo */
        .countdown {
            margin-top: 15px;
            font-size: 0.9rem;
            color: #666;
            text-align: center;
        }

        .countdown span {
            font-weight: 700;
            color: #0d2b4e;
            font-size: 1.2rem;
        }

        @media (max-width: 480px) {
            .reset-container {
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
    <div class="reset-wrapper">
        <div class="reset-container">
            <?php if ($token_valido): ?>
                <div class="header">
                    <i class="fas fa-lock"></i>
                    <h1>Restablecer Contraseña</h1>
                    <p>Ingresa tu nueva contraseña para <strong><?php echo htmlspecialchars($email); ?></strong></p>
                </div>

                <?php if ($mensaje): ?>
                    <div class="message <?php echo $tipoMensaje; ?>">
                        <i class="fas <?php echo $tipoMensaje == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <?php echo $mensaje; ?>
                        <?php if ($tipoMensaje == 'success'): ?>
                            <div class="countdown">
                                Redirigiendo en <span id="countdown">3</span> segundos...
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!$mensaje || $tipoMensaje != 'success'): ?>
                <form method="POST" action="" id="resetForm" onsubmit="return validarFormulario()">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Nueva Contraseña
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Mínimo 6 caracteres"
                                required
                                autocomplete="new-password"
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
                                autocomplete="new-password"
                            >
                            <i class="fas fa-eye password-toggle" onclick="togglePassword('confirmar_password')" id="toggleConfirmPassword"></i>
                        </div>
                        <div class="requirement" id="match-requirement">
                            <i class="fas fa-circle" id="req-match-icon"></i>
                            <span id="req-match">Las contraseñas deben coincidir</span>
                        </div>
                    </div>

                    <button type="submit" class="reset-btn" id="submitBtn">
                        <i class="fas fa-save"></i>
                        <span>Cambiar Contraseña</span>
                    </button>
                </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="invalid-token">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h2>Enlace no válido</h2>
                    <p><?php echo $mensaje ?: 'El enlace de recuperación no es válido o ha expirado.'; ?></p>
                    <a href="recuperar_password.php" class="btn">
                        <i class="fas fa-redo"></i>
                        Solicitar nuevo enlace
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = inputId === 'password' ? 
                document.getElementById('togglePassword') : 
                document.getElementById('toggleConfirmPassword');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Validación en tiempo real de la contraseña
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirmar_password');
            
            if (passwordInput) {
                passwordInput.addEventListener('input', function() {
                    const password = this.value;
                    const lengthIcon = document.getElementById('req-length-icon');
                    const lengthText = document.getElementById('req-length');
                    
                    // Validar longitud mínima
                    if (password.length >= 6) {
                        lengthIcon.className = 'fas fa-check-circle';
                        lengthIcon.style.color = '#28a745';
                        lengthText.style.color = '#28a745';
                        this.classList.remove('invalid');
                        this.classList.add('valid');
                    } else {
                        lengthIcon.className = 'fas fa-circle';
                        lengthIcon.style.color = '#ccc';
                        lengthText.style.color = '#666';
                        this.classList.remove('valid');
                        this.classList.add('invalid');
                    }
                    
                    verificarCoincidencia();
                });
            }
            
            if (confirmInput) {
                confirmInput.addEventListener('input', verificarCoincidencia);
            }

            // Focus automático en el campo de contraseña
            if (passwordInput) {
                setTimeout(() => {
                    passwordInput.focus();
                }, 500);
            }

            // Contador regresivo si hay mensaje de éxito
            if (document.querySelector('.message.success')) {
                let segundos = 3;
                const countdownElement = document.getElementById('countdown');
                const intervalo = setInterval(() => {
                    segundos--;
                    if (countdownElement) {
                        countdownElement.textContent = segundos;
                    }
                    if (segundos <= 0) {
                        clearInterval(intervalo);
                    }
                }, 1000);
            }
        });

        function verificarCoincidencia() {
            const password = document.getElementById('password')?.value || '';
            const confirmar = document.getElementById('confirmar_password')?.value || '';
            const matchIcon = document.getElementById('req-match-icon');
            const matchText = document.getElementById('req-match');
            const submitBtn = document.getElementById('submitBtn');
            
            if (confirmar.length > 0) {
                if (password === confirmar && password.length >= 6) {
                    matchIcon.className = 'fas fa-check-circle';
                    matchIcon.style.color = '#28a745';
                    matchText.style.color = '#28a745';
                    if (submitBtn) submitBtn.disabled = false;
                } else {
                    matchIcon.className = 'fas fa-times-circle';
                    matchIcon.style.color = '#dc3545';
                    matchText.style.color = '#dc3545';
                    if (submitBtn) submitBtn.disabled = true;
                }
            } else {
                matchIcon.className = 'fas fa-circle';
                matchIcon.style.color = '#ccc';
                matchText.style.color = '#666';
                if (submitBtn) submitBtn.disabled = true;
            }
        }

        // Validación del formulario antes de enviar
        function validarFormulario() {
            const password = document.getElementById('password').value;
            const confirmar = document.getElementById('confirmar_password').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (password.length < 6) {
                mostrarNotificacion('La contraseña debe tener al menos 6 caracteres', 'error');
                document.getElementById('password').focus();
                return false;
            }
            
            if (password !== confirmar) {
                mostrarNotificacion('Las contraseñas no coinciden', 'error');
                document.getElementById('confirmar_password').focus();
                return false;
            }

            // Deshabilitar botón para evitar múltiples envíos
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Procesando...';
            }
            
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
            notificacion.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
            notificacion.innerHTML = `
                <i class="fas ${tipo === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i>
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

        // Agregar animación de salida si no existe
        if (!document.querySelector('#slideOutAnimation')) {
            const style = document.createElement('style');
            style.id = 'slideOutAnimation';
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
        }

        // Animación de entrada
        const resetContainer = document.querySelector('.reset-container');
        if (resetContainer) {
            resetContainer.style.opacity = '0';
            setTimeout(() => {
                resetContainer.style.opacity = '1';
            }, 100);
        }

        // Efecto de hover en el botón
        const resetBtn = document.getElementById('submitBtn');
        if (resetBtn) {
            resetBtn.addEventListener('mouseenter', function() {
                if (!this.disabled) {
                    this.style.transform = 'translateY(-2px)';
                }
            });
            
            resetBtn.addEventListener('mouseleave', function() {
                if (!this.disabled) {
                    this.style.transform = 'translateY(0)';
                }
            });
        }

        // Prevenir envío del formulario con Enter si no es válido
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (validarFormulario()) {
                        this.submit();
                    }
                }
            });
        }

        // Verificar fortaleza de la contraseña
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            verificarFortaleza(password);
        });

        function verificarFortaleza(password) {
            const tieneMayuscula = /[A-Z]/.test(password);
            const tieneMinuscula = /[a-z]/.test(password);
            const tieneNumero = /[0-9]/.test(password);
            const tieneEspecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
            
            let fortaleza = 0;
            if (password.length >= 6) fortaleza++;
            if (tieneMayuscula) fortaleza++;
            if (tieneMinuscula) fortaleza++;
            if (tieneNumero) fortaleza++;
            if (tieneEspecial) fortaleza++;
            
            // Puedes usar esto para mostrar un indicador de fortaleza
            console.log('Fortaleza de contraseña:', fortaleza);
            
            // Aquí podrías agregar un indicador visual
            const strengthIndicator = document.getElementById('password-strength');
            if (strengthIndicator) {
                if (fortaleza <= 2) {
                    strengthIndicator.textContent = 'Débil';
                    strengthIndicator.style.color = '#dc3545';
                } else if (fortaleza <= 4) {
                    strengthIndicator.textContent = 'Media';
                    strengthIndicator.style.color = '#ffc107';
                } else {
                    strengthIndicator.textContent = 'Fuerte';
                    strengthIndicator.style.color = '#28a745';
                }
            }
        }

        // Re-habilitar botón si hay error (para navegadores que mantienen el estado)
        window.onpageshow = function(event) {
            if (event.persisted) {
                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-save"></i><span>Cambiar Contraseña</span>';
                }
            }
        };
    </script>
</body>
</html>