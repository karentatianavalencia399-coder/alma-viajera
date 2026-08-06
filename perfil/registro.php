<?php
session_start();
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';

$usuarioModel = new Usuario();
$mensaje      = '';
$tipoMensaje  = '';

if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'usuario') {
    header('Location: ../views/index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre']             ?? '');
    $email     = trim($_POST['email']              ?? '');
    $password  = trim($_POST['password']           ?? '');
    $confirmar = trim($_POST['confirmar_password'] ?? '');

    if (empty($nombre) || empty($email) || empty($password) || empty($confirmar)) {
        $mensaje = 'Por favor completa todos los campos.'; $tipoMensaje = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'El correo electrónico no es válido.'; $tipoMensaje = 'error';
    } elseif (strlen($password) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres.'; $tipoMensaje = 'error';
    } elseif ($password !== $confirmar) {
        $mensaje = 'Las contraseñas no coinciden.'; $tipoMensaje = 'error';
    } else {
        $resultado = $usuarioModel->crear(['nombre'=>$nombre,'email'=>$email,'password'=>$password,'rol'=>'usuario','estado'=>'activo']);
        if ($resultado['success'] ?? false) {
            header('Location: login.php?registro=exito'); exit;
        } else {
            $mensaje = $resultado['error'] ?? 'Error al crear la cuenta. El email puede ya estar registrado.';
            $tipoMensaje = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Crear cuenta · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;}
.page{display:flex;min-height:100vh;}

/* ── PANEL IZQUIERDO ── */
.left-panel{width:280px;flex-shrink:0;background:linear-gradient(160deg,#0F1923 0%,#1a2e40 60%,#0e2a1e 100%);padding:32px 28px;display:flex;flex-direction:column;position:relative;overflow:hidden;}
.left-panel::before{content:'';position:absolute;width:280px;height:280px;border-radius:50%;background:rgba(39,174,96,0.06);bottom:-80px;right:-80px;pointer-events:none;}
.left-panel::after{content:'';position:absolute;width:160px;height:160px;border-radius:50%;background:rgba(245,166,35,0.05);top:200px;left:-40px;pointer-events:none;}
.color-bar{height:4px;border-radius:2px;background:linear-gradient(90deg,#e74c3c 0%,#F5A623 25%,#27AE60 50%,#2980b9 75%,#8e44ad 100%);margin-bottom:24px;}
.logo-wrap{display:flex;align-items:center;gap:10px;margin-bottom:32px;}
.logo-sq{width:40px;height:40px;background:#27AE60;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0;}
.logo-name{font-size:15px;font-weight:700;color:#fff;line-height:1.2;}
.logo-sub{font-size:10px;color:rgba(255,255,255,0.45);margin-top:1px;}
.welcome-title{font-size:22px;font-weight:700;color:#fff;margin-bottom:12px;line-height:1.3;}
.welcome-desc{font-size:13px;color:rgba(255,255,255,0.55);line-height:1.7;margin-bottom:32px;}
.feat-list{display:flex;flex-direction:column;gap:14px;flex:1;}
.feat-item{display:flex;align-items:center;gap:12px;}
.feat-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0;}
.feat-text{font-size:13px;font-weight:500;color:rgba(255,255,255,0.75);}
.left-bottom{font-size:11px;color:rgba(255,255,255,0.3);margin-top:auto;padding-top:24px;}

/* ── PANEL DERECHO ── */
.right-panel{flex:1;background:#fff;display:flex;align-items:center;justify-content:center;padding:40px 40px;}
.form-box{width:100%;max-width:420px;}
.back-link{display:inline-flex;align-items:center;gap:8px;font-size:13px;color:#6B8A75;text-decoration:none;padding:7px 14px;border:1.5px solid #e0ece6;border-radius:20px;margin-bottom:28px;transition:all .15s;}
.back-link:hover{border-color:#27AE60;color:#27AE60;}
.form-title{font-size:26px;font-weight:700;color:#0D2B1B;margin-bottom:6px;}
.form-sub{font-size:14px;color:#6B8A75;margin-bottom:24px;}

.msg{padding:12px 16px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:flex-start;gap:10px;}
.msg.error{background:#fef0f0;border:1px solid #fac0c0;color:#c0392b;}
.msg.success{background:#f0f9f4;border:1px solid #b8e0c8;color:#1a6b36;}

.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.fg{margin-bottom:14px;}
.fg-label{font-size:10px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#6B8A75;margin-bottom:7px;}
.input-wrap{position:relative;display:flex;align-items:center;border:1.5px solid #e0ece6;border-radius:10px;background:#f8fbf9;transition:border-color .2s,background .2s;}
.input-wrap:focus-within{border-color:#27AE60;background:#fff;}
.input-icon{width:42px;display:flex;align-items:center;justify-content:center;color:#9ab3a5;font-size:14px;flex-shrink:0;}
.input-wrap input{flex:1;padding:12px 12px 12px 0;border:none;background:transparent;font-size:14px;font-family:inherit;color:#0D2B1B;outline:none;}
.input-wrap input::placeholder{color:#b0c8b8;}
.eye-btn{width:42px;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:#9ab3a5;font-size:14px;transition:color .15s;}
.eye-btn:hover{color:#27AE60;}

/* Indicador fortaleza contraseña */
.pwd-strength{margin-top:6px;display:flex;gap:4px;}
.pwd-bar{flex:1;height:3px;border-radius:2px;background:#e0ece6;transition:background .3s;}
.pwd-bar.weak{background:#e74c3c;}
.pwd-bar.medium{background:#F5A623;}
.pwd-bar.strong{background:#27AE60;}
.pwd-label{font-size:10px;color:#9ab3a5;margin-top:3px;}

.terms{display:flex;align-items:flex-start;gap:9px;font-size:12px;color:#6B8A75;margin:16px 0 20px;cursor:pointer;}
.terms input[type=checkbox]{accent-color:#27AE60;width:15px;height:15px;margin-top:1px;flex-shrink:0;}
.terms a{color:#27AE60;text-decoration:none;font-weight:500;}

.register-btn{width:100%;padding:14px;background:#27AE60;color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .2s;margin-bottom:18px;}
.register-btn:hover{background:#1e8a4a;transform:translateY(-1px);}

.divider{display:flex;align-items:center;gap:12px;margin-bottom:16px;color:#9ab3a5;font-size:13px;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:#e0ece6;}

.social-row{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;}
.social-btn{padding:10px;border:1.5px solid #e0ece6;background:#fff;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:7px;color:#3D5A47;transition:all .15s;}
.social-btn:hover{border-color:#27AE60;background:#f0faf4;}
.google-icon{width:16px;height:16px;background:url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><path fill="%23EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.2l6.7-6.7C35.7 2.2 30.2 0 24 0 14.6 0 6.6 5.4 2.5 13.4l7.9 6.1C12.2 13.2 17.6 9.5 24 9.5z"/><path fill="%234285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17z"/><path fill="%2334A853" d="M10.4 28.5c-.5-1.5-.8-3.2-.8-4.9s.3-3.3.8-4.8l-7.9-6.1C.9 15.8 0 19.8 0 24s.9 8.2 2.5 11.4l7.9-6.9z"/><path fill="%23FBBC05" d="M24 48c6.1 0 11.2-2 14.9-5.4l-7.5-5.8c-2 1.4-4.6 2.2-7.4 2.2-6.4 0-11.8-4.3-13.6-10.1l-7.9 6.9C6.6 42.6 14.6 48 24 48z"/></svg>') center/contain no-repeat;flex-shrink:0;}
.fb-icon{color:#1877F2;font-size:15px;}

.login-row{text-align:center;font-size:13px;color:#6B8A75;}
.login-row a{color:#27AE60;font-weight:600;text-decoration:none;}
.login-row a:hover{text-decoration:underline;}

@media(max-width:700px){.left-panel{display:none;}.right-panel{padding:28px 20px;}.row2{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="page">

    <!-- PANEL IZQUIERDO -->
    <div class="left-panel">
        <div class="color-bar"></div>
        <div class="logo-wrap">
            <img src="../public/img/logo-yaku.png" alt="Yakü" style="height:26px;width:auto;display:block;">
            <div><div class="logo-name">Yakü</div><div class="logo-sub">Sec. Turismo Girardot</div></div>
        </div>
        <div class="welcome-title">Únete a la comunidad</div>
        <div class="welcome-desc">Crea tu cuenta gratis y accede a todas las funciones de la plataforma de turismo de Girardot.</div>
        <div class="feat-list">
            <div class="feat-item">
                <div class="feat-icon" style="background:rgba(39,174,96,0.2);"><i class="fas fa-heart" style="color:#27AE60;"></i></div>
                <div class="feat-text">Guarda tus favoritos</div>
            </div>
            <div class="feat-item">
                <div class="feat-icon" style="background:rgba(41,128,185,0.2);"><i class="fas fa-star" style="color:#2980b9;"></i></div>
                <div class="feat-text">Escribe reseñas</div>
            </div>
            <div class="feat-item">
                <div class="feat-icon" style="background:rgba(245,166,35,0.2);"><i class="fas fa-bell" style="color:#F5A623;"></i></div>
                <div class="feat-text">Recibe notificaciones</div>
            </div>
            <div class="feat-item">
                <div class="feat-icon" style="background:rgba(231,76,60,0.2);"><i class="fas fa-ambulance" style="color:#e74c3c;"></i></div>
                <div class="feat-text">Emergencias 24/7</div>
            </div>
        </div>
        <div class="left-bottom">Secretaría de Turismo · Girardot</div>
    </div>

    <!-- PANEL DERECHO -->
    <div class="right-panel">
        <div class="form-box">
            <a href="../index.php" class="back-link"><i class="fas fa-arrow-left"></i> Volver al inicio</a>

            <div class="form-title">Crear cuenta</div>
            <div class="form-sub">Regístrate gratis y empieza a explorar Girardot</div>

            <?php if ($mensaje): ?>
            <div class="msg <?php echo $tipoMensaje; ?>">
                <i class="fas <?php echo $tipoMensaje==='error'?'fa-exclamation-circle':'fa-check-circle'; ?>"></i>
                <span><?php echo $mensaje; ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="fg">
                    <div class="fg-label">Nombre completo</div>
                    <div class="input-wrap">
                        <div class="input-icon"><i class="fas fa-user"></i></div>
                        <input type="text" name="nombre" placeholder="Tu nombre completo" required value="<?php echo htmlspecialchars($_POST['nombre']??''); ?>"/>
                    </div>
                </div>

                <div class="fg">
                    <div class="fg-label">Correo electrónico</div>
                    <div class="input-wrap">
                        <div class="input-icon"><i class="fas fa-envelope"></i></div>
                        <input type="email" name="email" placeholder="tu@correo.com" required value="<?php echo htmlspecialchars($_POST['email']??''); ?>"/>
                    </div>
                </div>

                <div class="row2">
                    <div class="fg">
                        <div class="fg-label">Contraseña</div>
                        <div class="input-wrap">
                            <div class="input-icon"><i class="fas fa-lock"></i></div>
                            <input type="password" name="password" id="pwd1" placeholder="Mín. 6 caracteres" required oninput="checkStrength(this.value)"/>
                            <button type="button" class="eye-btn" onclick="togglePwd('pwd1','eye1')"><i class="fas fa-eye" id="eye1"></i></button>
                        </div>
                        <div class="pwd-strength" id="pwdBars">
                            <div class="pwd-bar" id="b1"></div>
                            <div class="pwd-bar" id="b2"></div>
                            <div class="pwd-bar" id="b3"></div>
                        </div>
                        <div class="pwd-label" id="pwdLabel">Ingresa una contraseña</div>
                    </div>
                    <div class="fg">
                        <div class="fg-label">Confirmar contraseña</div>
                        <div class="input-wrap">
                            <div class="input-icon"><i class="fas fa-lock"></i></div>
                            <input type="password" name="confirmar_password" id="pwd2" placeholder="Repite tu contraseña" required/>
                            <button type="button" class="eye-btn" onclick="togglePwd('pwd2','eye2')"><i class="fas fa-eye" id="eye2"></i></button>
                        </div>
                    </div>
                </div>

                <label class="terms">
                    <input type="checkbox" required/>
                    Acepto los <a href="#">términos y condiciones</a> y la <a href="#">política de privacidad</a>
                </label>

                <button type="submit" class="register-btn">
                    <i class="fas fa-user-plus"></i> Crear cuenta gratis
                </button>
            </form>

            <div class="divider">o regístrate con</div>
            <div class="social-row">
                <button class="social-btn" onclick="alert('Próximamente')"><div class="google-icon"></div> Google</button>
                <button class="social-btn" onclick="alert('Próximamente')"><i class="fab fa-facebook fb-icon"></i> Facebook</button>
            </div>

            <div class="login-row">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(id, icoId) {
    var inp = document.getElementById(id);
    var ico = document.getElementById(icoId);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    ico.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
function checkStrength(val) {
    var b1=document.getElementById('b1'),b2=document.getElementById('b2'),b3=document.getElementById('b3'),lbl=document.getElementById('pwdLabel');
    b1.className='pwd-bar'; b2.className='pwd-bar'; b3.className='pwd-bar';
    if (!val) { lbl.textContent='Ingresa una contraseña'; lbl.style.color='#9ab3a5'; return; }
    var score = 0;
    if (val.length >= 6) score++;
    if (val.length >= 10 && /[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val) && /[^a-zA-Z0-9]/.test(val)) score++;
    if (score === 1) { b1.classList.add('weak'); lbl.textContent='Débil'; lbl.style.color='#e74c3c'; }
    else if (score === 2) { b1.classList.add('medium'); b2.classList.add('medium'); lbl.textContent='Media'; lbl.style.color='#F5A623'; }
    else if (score === 3) { b1.classList.add('strong'); b2.classList.add('strong'); b3.classList.add('strong'); lbl.textContent='Fuerte'; lbl.style.color='#27AE60'; }
    else { b1.classList.add('weak'); lbl.textContent='Muy débil'; lbl.style.color='#e74c3c'; }
}
</script>
</body>
</html>
