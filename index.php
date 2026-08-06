<?php
session_start();
date_default_timezone_set('America/Mexico_City');

require_once 'models/Usuario.php';

$usuarioModel = new Usuario();

$mensaje = '';
$tipoMensaje = '';

if (isset($_GET['logout']) && $_GET['logout'] == 'exito') {
    $mensaje = 'Has cerrado sesión exitosamente. ¡Vuelve pronto!';
    $tipoMensaje = 'success';
}

// Manejar logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
}

// Redirigir si ya hay sesión activa
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 'admin' || $_SESSION['rol'] == 'sub-admin') {
        // Admin: mostrar página con opción de ir al panel o cerrar sesión
        $es_admin_activo = true;
    } else {
        header('Location: cuenta/index.php');
        exit();
    }
}
$es_admin_activo = $es_admin_activo ?? false;

$total_usuarios = $usuarioModel->getTotalUsuarios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yakü · Girardot, Cundinamarca</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --pub-bg:      #2e7d4f;
            --pub-light:   #f4f9f6;
            --pub-card:    #ffffff;
            --pub-accent:  #28a745;
            --pub-text:    #1a3a2a;
            --pub-muted:   #6c8f7a;
            --pub-hover:   #e8f5ee;
            --pub-selected:#d0edda;
            --radius: 14px;
        }

        html, body { height: 100%; }

        body {
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: var(--pub-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .page-wrap {
            display: flex;
            width: 100%;
            max-width: 900px;
            min-height: 560px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0,0,0,.3);
        }

        /* ── Hero verde ── */
        .pub-hero {
            flex: 0 0 52%;
            background: linear-gradient(160deg, #2e7d4f 0%, #1a5c36 100%);
            padding: 48px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .pub-hero::before {
            content: '';
            position: absolute;
            width: 320px; height: 320px;
            border-radius: 50%;
            background: rgba(255,255,255,.05);
            bottom: -80px; right: -80px;
            pointer-events: none;
        }
        .pub-hero::after {
            content: '';
            position: absolute;
            width: 180px; height: 180px;
            border-radius: 50%;
            background: rgba(255,255,255,.04);
            top: 40px; left: -50px;
            pointer-events: none;
        }

        .pub-header-bar {
            font-size: .72rem;
            letter-spacing: .06em;
            color: rgba(255,255,255,.75);
            text-transform: uppercase;
        }

        .pub-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 10px;
            padding: 8px 14px;
            font-size: .9rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 20px;
            width: fit-content;
        }

        .pub-eyebrow {
            font-size: .7rem;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: #ffd166;
            margin-bottom: 12px;
        }

        .pub-headline {
            font-size: 1.55rem;
            font-weight: 700;
            line-height: 1.3;
            color: #fff;
            margin-bottom: 16px;
        }

        .pub-desc {
            font-size: .88rem;
            color: rgba(255,255,255,.8);
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .pub-image-placeholder {
            border: 1.5px dashed rgba(255,255,255,.25);
            border-radius: 10px;
            padding: 26px 16px;
            text-align: center;
            color: rgba(255,255,255,.4);
            font-size: .8rem;
            line-height: 1.6;
        }
        .pub-image-placeholder i { font-size: 1.4rem; display:block; margin-bottom: 8px; opacity:.5; }

        .pub-stats {
            display: flex;
            gap: 20px;
            margin-top: 18px;
        }
        .pub-stat strong {
            display: block;
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffd166;
        }
        .pub-stat span {
            font-size: .72rem;
            color: rgba(255,255,255,.65);
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        /* ── Panel acceso blanco ── */
        .pub-access {
            flex: 1;
            background: #fff;
            padding: 48px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .pub-welcome {
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--pub-text);
            margin-bottom: 6px;
        }

        .pub-question {
            font-size: .9rem;
            color: var(--pub-muted);
            margin-bottom: 26px;
        }

        .msg-public {
            padding: 11px 16px;
            border-radius: 9px;
            font-size: .88rem;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown .3s ease;
        }
        .msg-public.error   { background:#fdf0f0; border:1px solid #f5c6c6; color:#c0392b; }
        .msg-public.warning { background:#fff8e1; border:1px solid #ffe082; color:#856404; }
        .msg-public.success { background:#f0f9f4; border:1px solid #b8e0c8; color:#1a6b36; }
        @keyframes slideDown {
            from { opacity:0; transform:translateY(-8px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .access-option {
            border: 1.5px solid #e0e8e3;
            border-radius: var(--radius);
            padding: 16px 18px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: background .2s, border-color .2s, box-shadow .2s;
            background: #fff;
        }
        .access-option:hover {
            background: var(--pub-hover);
            border-color: #a8d5b8;
            box-shadow: 0 2px 12px rgba(40,167,69,.1);
        }
        .access-option.selected {
            background: var(--pub-selected);
            border-color: var(--pub-accent);
        }

        .opt-icon {
            width: 38px; height: 38px;
            border-radius: 9px;
            background: #e8f5ee;
            display: flex; align-items: center; justify-content: center;
            color: var(--pub-accent);
            font-size: .95rem;
            flex-shrink: 0;
        }

        .opt-text strong { display: block; font-size: .95rem; font-weight: 600; color: var(--pub-text); }
        .opt-text span   { font-size: .8rem; color: var(--pub-muted); }

        .btn-register {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: var(--pub-accent);
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s, transform .2s, box-shadow .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 6px;
            text-decoration: none;
        }
        .btn-register:hover {
            background: #229938;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(40,167,69,.3);
        }

        .pub-footer {
            margin-top: 22px;
            font-size: .75rem;
            color: var(--pub-muted);
            text-align: center;
            line-height: 1.5;
        }

        @media (max-width: 700px) {
            .page-wrap { flex-direction: column; }
            .pub-hero  { flex: unset; width: 100%; }
            .pub-access { width: 100%; }
        }
    </style>
</head>
<body>

<div class="page-wrap">

    <?php if ($es_admin_activo): ?>
    <!-- Banner admin -->
    <div style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#0F1923;color:#fff;padding:10px 24px;display:flex;align-items:center;justify-content:space-between;font-size:13px;">
        <span><i class="fas fa-shield-halved" style="color:#27AE60;margin-right:8px;"></i>Sesión de administrador activa</span>
        <div style="display:flex;gap:10px;">
            <a href="admin_panel/admin_panel.php" style="color:#27AE60;text-decoration:none;font-weight:600;"><i class="fas fa-th-large"></i> Ir al Panel</a>
            <span style="color:rgba(255,255,255,0.3)">|</span>
            <a href="?logout=1" style="color:#e74c3c;text-decoration:none;font-weight:600;"><i class="fas fa-right-from-bracket"></i> Cerrar sesión</a>
        </div>
    </div>
    <div style="height:40px;"></div>
    <?php endif; ?>

    <!-- Hero verde -->
    <div class="pub-hero">
        <div class="pub-header-bar">
            Secretaría de Turismo · Girardot, Cundinamarca
            <span style="float:right">girardot-cundinamarca.gov.co</span>
        </div>

        <div>
            <div class="pub-logo">
                <img src="public/img/logo-yaku.png" alt="Yakü" style="height:32px;width:auto;display:inline-block;vertical-align:middle;">
            </div>
            <div class="pub-eyebrow">Descubre Girardot</div>
            <h2 class="pub-headline">Cada río, cada calle, cada atardecer tiene una historia esperándote</h2>
            <p class="pub-desc">Tu compañero perfecto para explorar el corazón turístico de Cundinamarca. Sin complicaciones.</p>
            <div class="pub-image-placeholder">
                <i class="fas fa-image"></i>
                Imagen destacada del destino<br>
                <small>Foto del río Magdalena, parques o festivales</small>
            </div>
        </div>

        <div class="pub-stats">
            <div class="pub-stat"><strong>15</strong><span>Hoteles</span></div>
            <div class="pub-stat"><strong>9</strong><span>Sitios</span></div>
            <div class="pub-stat"><strong>6</strong><span>Eventos</span></div>
            <div class="pub-stat"><strong><?php echo $total_usuarios; ?></strong><span>Usuarios</span></div>
        </div>
    </div>

    <!-- Panel acceso -->
    <div class="pub-access">
        <div class="pub-welcome">Bienvenido</div>
        <div class="pub-question">¿Cómo quieres explorar hoy?</div>

        <?php if ($mensaje): ?>
        <div class="msg-public <?php echo $tipoMensaje; ?>">
            <i class="fas <?php echo $tipoMensaje == 'success' ? 'fa-check-circle' : ($tipoMensaje == 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-exclamation'); ?>"></i>
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
        <?php endif; ?>

        <a href="views/index.php" class="access-option">
            <div class="opt-icon"><i class="fas fa-user-slash"></i></div>
            <div class="opt-text">
                <strong>Explorar como invitado</strong>
                <span>Sin registro, acceso inmediato</span>
            </div>
        </a>

        <a href="perfil/login.php" class="access-option selected">
            <div class="opt-icon"><i class="fas fa-right-to-bracket"></i></div>
            <div class="opt-text">
                <strong>Iniciar sesión</strong>
                <span>Accede a tus favoritos y reservas</span>
            </div>
        </a>

        <a href="perfil/registro.php" class="btn-register">
            <i class="fas fa-user-plus"></i> Crear cuenta nueva
        </a>

        <div class="pub-footer">
            Plataforma oficial de turismo · Secretaría de Turismo de Girardot
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.msg-public').forEach(function (el) {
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
