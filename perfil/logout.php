<?php
session_start();

// Registrar el logout en los logs si el usuario estaba autenticado
if (isset($_SESSION['user_id']) && isset($_SESSION['usuario'])) {
    // Cargar modelo de Log
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../models/Log.php';
    
    try {
        $logModel = new Log();
        $logModel->create($_SESSION['user_id'], 'Cerrar sesión: ' . $_SESSION['usuario']);
    } catch (Exception $e) {
        // Si hay error al guardar el log, continuamos con el logout de todas formas
        error_log("Error al guardar log de logout: " . $e->getMessage());
    }
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, borrar también la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Eliminar cookies de "recordarme" si existen
if (isset($_COOKIE['usuario_recordado'])) {
    setcookie('usuario_recordado', '', time() - 3600, '/');
}

// Finalmente, destruir la sesión
session_destroy();

// Redirigir al index con mensaje de éxito
header('Location: ../index.php?logout=exito');
exit();
?>