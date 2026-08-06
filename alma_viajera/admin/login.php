<?php
session_start();
date_default_timezone_set('America/Mexico_City');

require_once __DIR__ . '/../models/Usuario.php';

$usuarioModel = new Usuario();

$mensajeAdmin  = '';
$tipoMensajeAdmin = '';

// Si ya está logueado como admin, redirigir directo al panel
if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'admin') {
    header('Location: ../admin_panel/admin_panel.php');
    exit();
}

// Si hay una sesión de usuario normal, no tiene acceso aquí
if (isset($_SESSION['rol']) && $_SESSION['rol'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Procesar login admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'login_admin') {
    $usuario  = trim($_POST['usuario_admin'] ?? '');
    $password = trim($_POST['password_admin'] ?? '');

    if (empty($usuario) || empty($password)) {
        $mensajeAdmin     = 'Por favor, completa todos los campos';
        $tipoMensajeAdmin = 'error';
    } else {
        $resultado = $usuarioModel->login($usuario, $password);

        if ($resultado['success']) {
            $userData = $resultado['usuario'];
            if ($userData['rol'] == 'admin') {
                $_SESSION['usuario']       = $userData['nombre'];
                $_SESSION['user_id']       = $userData['id'];
                $_SESSION['nombre']        = $userData['nombre'];
                $_SESSION['rol']           = 'admin';
                $_SESSION['email']         = $userData['email'];
                $_SESSION['ultimo_acceso'] = date('Y-m-d H:i:s');
                header('Location: ../admin_panel/admin_panel.php');
                exit();
            } else {
                $mensajeAdmin     = 'No tienes permisos de administrador';
                $tipoMensajeAdmin = 'error';
            }
        } else {
            $mensajeAdmin     = $resultado['message'];
            $tipoMensajeAdmin = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Control · Alma Viajera</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --admin-bg:    #0f1e35;
            --admin-card:  #162847;
            --admin-border:#1e3a5f;
            --admin-accent:#E8922A;
            --admin-text:  #c8d8e8;
            --admin-dim:   rgba(200,216,232,.5);
        }

        html, body { height: 100%; }

        body {
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: var(--admin-bg);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .admin-wrap {
            width: 100%;
            max-width: 420px;
            padding: 60px 48px;
            position: relative;
        }

        /* barra superior de color */
        .top-bar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #e63946, #f4a261, #2ec4b6, #3a86ff);
        }

        /* círculos decorativos */
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            opacity: .05;
            background: #4a9eff;
            pointer-events: none;
        }
        body::before { width: 420px; height: 420px; bottom: -100px; left: -120px; }
        body::after  { width: 280px; height: 280px; top:  -80px;  right: -90px; }

        .admin-badge {
            font-size: .68rem;
            letter-spacing: .12em;
            color: #4caf50;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 38px;
            text-transform: uppercase;
            justify-content: center;
        }
        .admin-badge .dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: #4caf50;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%,100% { opacity:1; transform:scale(1); }
            50%      { opacity:.5; transform:scale(1.4); }
        }

        .admin-logo {
            width: 62px; height: 62px;
            background: var(--admin-card);
            border: 1px solid var(--admin-border);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 22px;
            color: var(--admin-accent);
            font-size: 1.6rem;
        }

        .admin-title {
            font-size: 1.85rem;
            font-weight: 700;
            color: #e8f0f8;
            margin-bottom: 6px;
            letter-spacing: .01em;
            text-align: center;
        }

        .admin-subtitle {
            font-size: .72rem;
            letter-spacing: .14em;
            color: var(--admin-dim);
            text-transform: uppercase;
            margin-bottom: 32px;
            text-align: center;
        }

        .msg-admin {
            width: 100%;
            padding: 11px 16px;
            border-radius: 9px;
            font-size: .88rem;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown .3s ease;
        }
        .msg-admin.error {
            background: rgba(220,53,69,.12);
            border: 1px solid rgba(220,53,69,.35);
            color: #ff8080;
        }
        .msg-admin.success {
            background: rgba(40,167,69,.12);
            border: 1px solid rgba(40,167,69,.35);
            color: #6fcf97;
        }
        @keyframes slideDown {
            from { opacity:0; transform:translateY(-8px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .field-label {
            font-size: .68rem;
            letter-spacing: .12em;
            color: var(--admin-dim);
            text-transform: uppercase;
            margin-bottom: 7px;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .field-label i { font-size: .75rem; }

        .field-wrap {
            position: relative;
            margin-bottom: 20px;
        }

        .field-wrap input {
            width: 100%;
            background: var(--admin-card);
            border: 1px solid var(--admin-border);
            border-radius: 10px;
            padding: 13px 44px 13px 16px;
            color: #e0ecf8;
            font-size: .95rem;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .field-wrap input::placeholder { color: rgba(200,216,232,.3); }
        .field-wrap input:focus {
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 3px rgba(232,146,42,.12);
        }

        .field-icon {
            position: absolute;
            right: 14px; top: 50%;
            transform: translateY(-50%);
            color: var(--admin-dim);
            font-size: .85rem;
            cursor: pointer;
        }

        .btn-admin {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #28a745, #34c759);
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: .03em;
            cursor: pointer;
            transition: opacity .2s, transform .2s, box-shadow .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 6px;
        }
        .btn-admin:hover {
            opacity: .92;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(40,167,69,.35);
        }
        .btn-admin:active { transform: translateY(0); }

        .admin-footer-link {
            margin-top: 24px;
            text-align: center;
        }
        .admin-footer-link a {
            font-size: .84rem;
            color: var(--admin-dim);
            text-decoration: none;
            transition: color .2s;
        }
        .admin-footer-link a:hover { color: #e8f0f8; }

        .admin-ip-bar {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            padding: 10px 20px;
            font-size: .7rem;
            color: rgba(200,216,232,.3);
            text-align: center;
            letter-spacing: .04em;
            border-top: 1px solid var(--admin-border);
        }
    </style>
</head>
<body>

<div class="top-bar"></div>

<div class="admin-wrap">

    <div class="admin-badge">
        <span class="dot"></span>
        Canal seguro &middot; Alma Viajera
    </div>

    <div class="admin-logo">
        <i class="fas fa-shield-halved"></i>
    </div>

    <div class="admin-title">Centro de Control</div>
    <div class="admin-subtitle">Acceso restringido &middot; Solo administradores</div>

    <?php if ($mensajeAdmin): ?>
    <div class="msg-admin <?php echo $tipoMensajeAdmin; ?>">
        <i class="fas <?php echo $tipoMensajeAdmin == 'success' ? 'fa-check-circle' : 'fa-circle-xmark'; ?>"></i>
        <?php echo htmlspecialchars($mensajeAdmin); ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="accion" value="login_admin">

        <div class="field-label">
            <i class="fas fa-square-dashed"></i> Identificador
        </div>
        <div class="field-wrap">
            <input type="text" name="usuario_admin" placeholder="usuario o correo" autocomplete="username">
            <i class="fas fa-user field-icon"></i>
        </div>

        <div class="field-label">
            <i class="fas fa-square-dashed"></i> Clave de acceso
        </div>
        <div class="field-wrap">
            <input type="password" name="password_admin" id="pwdAdmin" placeholder="••••••••" autocomplete="current-password">
            <i class="fas fa-eye field-icon" id="togglePwd" onclick="togglePassword()" style="cursor:pointer"></i>
        </div>

        <button type="submit" class="btn-admin">
            <i class="fas fa-right-to-bracket"></i> Autenticar
        </button>
    </form>

    <div class="admin-footer-link">
        <a href="../index.php"><i class="fas fa-arrow-left" style="margin-right:6px; font-size:.8rem;"></i>Volver al sitio público</a>
    </div>

</div>

<div class="admin-ip-bar">
    IP registrada: <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '—'); ?> &middot; Sesión auditada &middot; Secretaría de Turismo de Girardot
</div>

<script>
function togglePassword() {
    const input = document.getElementById('pwdAdmin');
    const icon  = document.getElementById('togglePwd');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.msg-admin').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(function () { el.style.display = 'none'; }, 500);
        }, 5000);
    });
});
</script>
</body>
</html>
