<?php
// config_recuperacion.php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/RecuperacionPassword.php';

// Inicializar modelos
$usuarioModel = new Usuario();
$recuperacionModel = new RecuperacionPassword();

/**
 * Busca un usuario por su email
 */
function buscarUsuarioPorEmail($email) {
    global $usuarioModel;
    
    $usuario = $usuarioModel->getByEmail($email);
    
    if ($usuario) {
        return [
            'id' => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email']
        ];
    }
    
    return false;
}

/**
 * Genera un token único para recuperación
 */
function generarTokenUnico() {
    return bin2hex(random_bytes(32));
}

/**
 * Guarda un token de recuperación
 */
function guardarTokenRecuperacion($email, $token, $expiracion) {
    global $recuperacionModel, $usuarioModel;
    
    // Obtener ID del usuario
    $usuario = $usuarioModel->getByEmail($email);
    if (!$usuario) {
        return false;
    }
    
    // Guardar token en la base de datos
    return $recuperacionModel->crearToken($usuario['id'], $token, $expiracion);
}

/**
 * Verifica si un token es válido
 */
function verificarToken($token) {
    global $recuperacionModel;
    
    $token_data = $recuperacionModel->verificarToken($token);
    
    if ($token_data) {
        return [
            'email' => $token_data['email'],
            'token' => $token,
            'usuario_id' => $token_data['usuario_id']
        ];
    }
    
    return false;
}

/**
 * Elimina un token usado
 */
function eliminarToken($token) {
    global $recuperacionModel;
    
    return $recuperacionModel->marcarComoUsado($token);
}

/**
 * Actualiza la contraseña de un usuario
 */
function actualizarPassword($email, $nueva_password) {
    global $usuarioModel;
    
    $usuario = $usuarioModel->getByEmail($email);
    if (!$usuario) {
        return false;
    }
    
    return $usuarioModel->updatePassword($usuario['id'], $nueva_password);
}

/**
 * Envía el email de recuperación
 * NOTA: Para usar este sistema, necesitas configurar un servidor SMTP
 * o usar una librería como PHPMailer
 */
function enviarEmailRecuperacion($email_destino, $token, $nombre_usuario) {
    // Aquí debes configurar el envío de emails
    // Por ahora, simulamos que se envía y guardamos el enlace en un log
    
    $enlace_recuperacion = "http://" . $_SERVER['HTTP_HOST'] . "/perfil/restablecer_password.php?token=" . $token;
    
    // Guardar en log para pruebas
    $log = "Email de recuperación para: $email_destino\n";
    $log .= "Enlace: $enlace_recuperacion\n";
    $log .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
    $log .= str_repeat("-", 50) . "\n";
    
    file_put_contents(__DIR__ . '/email_log.txt', $log, FILE_APPEND);
    
    // En un entorno real, aquí enviarías el email usando mail() o PHPMailer
    $asunto = "Recuperación de contraseña - Alma Viajera";
    $mensaje = "
    <html>
    <head>
        <title>Recuperación de contraseña</title>
    </head>
    <body>
        <h2>Hola $nombre_usuario,</h2>
        <p>Has solicitado restablecer tu contraseña. Haz clic en el siguiente enlace para continuar:</p>
        <p><a href='$enlace_recuperacion'>$enlace_recuperacion</a></p>
        <p>Este enlace expirará en 1 hora.</p>
        <p>Si no solicitaste este cambio, ignora este mensaje.</p>
        <br>
        <p>Saludos,<br>Equipo de Alma Viajera</p>
    </body>
    </html>
    ";
    
    // Para PHP mail() necesitas configurar headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: noreply@almaviajera.com\r\n";
    
    // Intentar enviar email
    if (mail($email_destino, $asunto, $mensaje, $headers)) {
        return true;
    }
    
    // Si no se puede enviar, al menos tenemos el log
    return true; // Cambiar a false si quieres probar el error
}

/**
 * Limpia tokens expirados (llamar periódicamente)
 */
function limpiarTokensExpirados() {
    global $recuperacionModel;
    
    return $recuperacionModel->limpiarExpirados();
}

// Limpiar tokens expirados al iniciar (opcional)
limpiarTokensExpirados();
?>