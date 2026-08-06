<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Emergencia.php';

$db   = new Database();
$conn = $db->getConnection();

$usuario_nombre = $_SESSION['nombre'] ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);
$es_invitado    = !isset($_SESSION['rol']);

$emergencia_model = new Emergencia();
$emergencias      = $emergencia_model->getAll();
$cats             = Emergencia::CATEGORIAS;

$total_activos = count(array_filter($emergencias, function($e){ return ($e['estado']??'activo')==='activo'; }));

// Líneas rápidas
$lineas = [
    ['num'=>'123','label'=>'Policía Nacional','color'=>'#3498db'],
    ['num'=>'125','label'=>'Defensa Civil',   'color'=>'#F5A623'],
    ['num'=>'119','label'=>'Bomberos',         'color'=>'#e67e22'],
    ['num'=>'132','label'=>'Urgencias',        'color'=>'#e74c3c'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Emergencias · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22;height:100%;}

/* NAV */
.nav{background:#0F1923;display:flex;align-items:center;justify-content:space-between;padding:0 24px;height:52px;position:sticky;top:0;z-index:200;}
.nav-logo{display:flex;align-items:center;gap:8px;color:#fff;font-weight:700;font-size:14px;text-decoration:none;}
.nav-logo .sq{width:30px;height:30px;background:#27AE60;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:13px;}
.nav-links{display:flex;gap:2px;}
.nav-links a{padding:5px 11px;border-radius:6px;color:rgba(255,255,255,0.6);font-size:12px;font-weight:500;text-decoration:none;transition:all .15s;}
.nav-links a:hover{background:rgba(255,255,255,0.08);color:#fff;}
.nav-links a.active{background:rgba(231,76,60,0.2);color:#e74c3c;}
.nav-right{display:flex;align-items:center;gap:8px;}
.badge-invitado{padding:5px 12px;border-radius:20px;background:#ffd166;color:#0F1923;font-size:11px;font-weight:700;}
.nav-btn{padding:6px 14px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s;}
.nav-btn.outline{border:1.5px solid rgba(255,255,255,0.2);color:#fff;}
.nav-btn.outline:hover{border-color:#27AE60;color:#27AE60;}
.nav-btn.solid{background:#27AE60;color:#fff;}

/* HERO */
.hero{background:linear-gradient(160deg,#4a0000 0%,#8b0000 50%,#c0392b 100%);padding:32px 24px 28px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,0.04);bottom:-60px;right:-60px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr auto;gap:24px;align-items:start;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#ffd166;text-transform:uppercase;margin-bottom:8px;}
.hero-h1{font-size:28px;font-weight:700;color:#fff;margin-bottom:8px;}
.hero-p{font-size:13px;color:rgba(255,255,255,0.75);line-height:1.6;margin-bottom:20px;max-width:400px;}
.lineas-row{display:flex;gap:10px;flex-wrap:wrap;}
.linea-card{background:rgba(0,0,0,0.3);border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:10px 16px;display:flex;align-items:center;gap:10px;cursor:pointer;transition:all .2s;text-decoration:none;}
.linea-card:hover{background:rgba(0,0,0,0.5);}
.linea-num{font-size:20px;font-weight:700;}
.linea-lbl{font-size:10px;color:rgba(255,255,255,0.7);font-weight:500;}
.hero-stats{display:flex;flex-direction:column;gap:10px;}
.stat-box{background:rgba(0,0,0,0.3);border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:14px 20px;text-align:center;min-width:100px;}
.stat-box .num{font-size:32px;font-weight:700;color:#ffd166;}
.stat-box .lbl{font-size:10px;font-weight:700;letter-spacing:0.1em;color:rgba(255,255,255,0.6);text-transform:uppercase;}

/* LAYOUT PRINCIPAL */
.main-layout{display:grid;grid-template-columns:280px 1fr 290px;height:calc(100vh - 52px - 155px);min-height:500px;max-height:700px;}
@media(max-width:1100px){.main-layout{grid-template-columns:300px 1fr;height:auto;max-height:none;}
    .main-layout .ac-widget{grid-column:1 / -1;height:440px;}}
@media(max-width:768px){.main-layout{grid-template-columns:1fr;height:auto;max-height:none;}
    .main-layout .ac-widget{grid-column:auto;}}

/* PANEL IZQUIERDO */
.panel-left{background:#fff;border-right:1px solid #e0ece6;overflow-y:auto;display:flex;flex-direction:column;}
.panel-search{padding:14px 16px;border-bottom:1px solid #e0ece6;position:sticky;top:0;background:#fff;z-index:1;}
.search-inp{width:100%;padding:9px 12px 9px 36px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#f8fbf9;color:#1a2e22;outline:none;transition:border-color .2s;}
.search-inp:focus{border-color:#e74c3c;background:#fff;}
.search-icon{position:absolute;left:28px;top:50%;transform:translateY(-50%);color:#9ab3a5;font-size:12px;pointer-events:none;}
.search-wrap{position:relative;}
.filter-chips{display:flex;gap:6px;flex-wrap:wrap;padding:10px 16px;border-bottom:1px solid #e0ece6;}
.fchip{padding:5px 12px;border-radius:20px;border:1.5px solid #e0ece6;background:#fff;font-size:11px;font-weight:600;cursor:pointer;transition:all .15s;font-family:inherit;}
.fchip:hover{border-color:#e74c3c;}
.fchip.on{color:#fff;}
.punto-list{flex:1;overflow-y:auto;}
.punto-item{padding:14px 16px;border-bottom:1px solid #f0f5f2;cursor:pointer;transition:background .15s;border-left:4px solid transparent;}
.punto-item:hover,.punto-item.selected{background:#fff8f8;}
.punto-item.selected{border-left-color:var(--cat-color,#e74c3c);}
.punto-nombre{font-size:14px;font-weight:700;color:#0D2B1B;margin-bottom:3px;}
.punto-dir{font-size:12px;color:#6B8A75;margin-bottom:5px;}
.punto-tel{font-size:12px;font-weight:600;margin-bottom:8px;}
.punto-ruta-btn{width:100%;padding:7px;border:none;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;color:#fff;display:flex;align-items:center;justify-content:center;gap:6px;transition:opacity .2s;}
.punto-ruta-btn:hover{opacity:.85;}

/* MAPA */
.mapa-wrap{position:relative;}
#mapa{width:100%;height:100%;}
.llamar-btn{position:absolute;bottom:20px;left:50%;transform:translateX(-50%);background:#e74c3c;color:#fff;border:none;border-radius:30px;padding:14px 28px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:10px;box-shadow:0 4px 20px rgba(231,76,60,0.5);z-index:500;transition:all .2s;}
.llamar-btn:hover{background:#c0392b;transform:translateX(-50%) scale(1.03);}
.leyenda-box{position:absolute;bottom:80px;left:16px;background:#fff;border-radius:10px;padding:12px 16px;box-shadow:0 4px 16px rgba(0,0,0,0.12);z-index:400;font-size:12px;}
.ley-title{font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#6B8A75;margin-bottom:8px;}
.ley-item{display:flex;align-items:center;gap:7px;margin-bottom:5px;font-size:12px;color:#3D5A47;font-weight:500;}
.ley-item:last-child{margin-bottom:0;}
.ley-dot{width:11px;height:11px;border-radius:50%;flex-shrink:0;}

/* ── ASISTENTE DE RUTAS ── */
.ar-toolbar{position:absolute;top:12px;left:16px;right:16px;z-index:450;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.ar-btn-ubicar{padding:9px 16px;background:#0F1923;color:#fff;border:none;border-radius:9px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:7px;box-shadow:0 4px 14px rgba(0,0,0,0.25);}
.ar-btn-ubicar:hover{background:#1a2a35;}
.ar-estado{font-size:12px;color:#0D2B1B;background:#fff;padding:8px 12px;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,0.12);}
.ar-panel{display:none;position:absolute;top:66px;right:16px;left:16px;max-width:340px;margin-left:auto;background:#fff;border-radius:12px;padding:16px 18px;box-shadow:0 8px 28px rgba(0,0,0,0.18);z-index:450;max-height:70%;overflow-y:auto;}
.ar-panel.ar-visible{display:block;}
.ar-panel-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;}
.ar-panel-head h4{font-size:13px;font-weight:700;color:#0D2B1B;display:flex;align-items:center;gap:8px;}
.ar-btn-cerrar{background:none;border:none;color:#6B8A75;font-size:13px;cursor:pointer;}
#ar-resumen{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:10px;}
.ar-resumen-item{font-size:12px;font-weight:600;color:#27AE60;display:flex;align-items:center;gap:5px;}
.ar-resumen-destino{font-size:12px;color:#3D5A47;width:100%;}
.ar-lista-pasos{padding-left:18px;}
.ar-lista-pasos li{font-size:12px;color:#3D5A47;margin-bottom:7px;line-height:1.5;}
.ar-paso-dist{color:#94a89c;font-size:11px;}
.ar-paso-actual{color:#0D2B1B;font-weight:700;background:#fdeceb;padding:6px 8px;border-radius:8px;list-style:none;margin-left:-8px;border-left:3px solid #e74c3c;}
.ar-controles-navegacion{display:flex;gap:6px;align-items:center;margin:8px 0;}
.ar-btn-navegar{padding:7px 12px;background:#e74c3c;color:#fff;border:none;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;}
.ar-btn-navegar:hover{background:#c0392b;}
.ar-btn-navegar.ar-navegando{background:#0F1923;}
.ar-btn-navegar.ar-navegando:hover{background:#1a2a35;}
.ar-btn-voz{width:28px;height:28px;flex-shrink:0;border-radius:8px;border:1.5px solid #e0ece6;background:#fff;color:#3D5A47;cursor:pointer;display:none;align-items:center;justify-content:center;font-size:12px;}
.ar-btn-voz:hover{border-color:#e74c3c;color:#0D2B1B;}

/* ── CHAT DEL ASISTENTE ── */
.ac-widget{background:#fff;border:1px solid #e0ece6;border-left:1px solid #e0ece6;box-shadow:-2px 0 16px rgba(0,0,0,0.04);display:flex;flex-direction:column;overflow:hidden;height:100%;}
.ac-header{background:linear-gradient(135deg,#0F1923 0%,#3a1414 55%,#4d0f0f 100%);color:#fff;padding:14px 16px;flex-shrink:0;position:relative;overflow:hidden;}
.ac-header::after{content:'';position:absolute;top:-50%;right:-15%;width:150px;height:150px;background:radial-gradient(circle,rgba(231,76,60,0.35),transparent 70%);pointer-events:none;}
.ac-header-top{display:flex;align-items:center;gap:10px;position:relative;z-index:1;}
.ac-header-icon{width:34px;height:34px;border-radius:10px;background:rgba(231,76,60,0.15);border:1px solid rgba(231,76,60,0.4);display:flex;align-items:center;justify-content:center;font-size:15px;color:#ff6b5b;flex-shrink:0;box-shadow:0 0 16px rgba(231,76,60,0.4);}
.ac-header-title{font-size:14.5px;font-weight:800;letter-spacing:.01em;display:flex;align-items:center;gap:9px;}
.ac-badge-ia{font-size:9px;font-weight:700;background:#ff6b5b;color:#3a1414;padding:3px 8px 3px 12px;border-radius:20px;letter-spacing:.05em;position:relative;}
.ac-badge-ia::before{content:'';position:absolute;left:5px;top:50%;width:6px;height:6px;background:#3a1414;border-radius:50%;transform:translateY(-50%);animation:ac-pulse 1.6s infinite;}
.ac-header-sub{font-size:11px;color:rgba(255,255,255,0.6);margin-top:4px;position:relative;z-index:1;}
@keyframes ac-pulse{0%{box-shadow:0 0 0 0 rgba(58,20,20,.45);}70%{box-shadow:0 0 0 5px rgba(58,20,20,0);}100%{box-shadow:0 0 0 0 rgba(58,20,20,0);}}
.ac-mensajes{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;background:#f9fbfa;}
.ac-burbuja{max-width:92%;font-size:12.5px;line-height:1.5;padding:9px 12px;border-radius:12px;}
.ac-asistente{background:#fff;border:1px solid #f0e4e2;color:#1a2e22;align-self:flex-start;border-bottom-left-radius:2px;}
.ac-usuario{background:#e74c3c;color:#fff;align-self:flex-end;border-bottom-right-radius:2px;}
.ac-sub{color:#6B8A75;font-size:11.5px;}
.ac-nota{display:block;color:#94a89c;font-size:11px;margin-top:6px;}
.ac-opciones{display:flex;flex-direction:column;gap:6px;margin-top:8px;}
.ac-opcion-btn{padding:7px 10px;background:#fdeceb;border:1px solid #f6d0cc;color:#3a1414;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;text-align:left;font-family:inherit;}
.ac-opcion-btn:hover{background:#fbdad6;}
.ac-ubicar-btn{margin-top:8px;padding:7px 12px;background:#0F1923;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;}
.ac-ubicar-btn:disabled{opacity:.6;cursor:wait;}
.ac-transporte-lista{display:flex;flex-direction:column;gap:6px;margin-top:8px;}
.ac-transporte-card{display:block;padding:8px 10px;background:#f4f9f6;border:1px solid #e0ece6;border-radius:8px;text-decoration:none;color:inherit;}
.ac-transporte-card:hover{border-color:#e74c3c;}
.ac-transporte-tipo{font-size:10px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#e74c3c;}
.ac-transporte-empresa{font-size:12.5px;font-weight:700;color:#0D2B1B;}
.ac-transporte-detalle{font-size:11.5px;color:#6B8A75;}
.ac-form{display:flex;gap:8px;padding:10px;border-top:1px solid #ecf3ef;flex-shrink:0;background:#fff;}
.ac-input{flex:1;border:1.5px solid #e0ece6;border-radius:9px;padding:9px 12px;font-size:12.5px;font-family:inherit;outline:none;}
.ac-input:focus{border-color:#e74c3c;}
.ac-send-btn{width:38px;height:38px;border-radius:9px;background:#e74c3c;color:#fff;border:none;cursor:pointer;flex-shrink:0;}
.ac-send-btn:hover{background:#c0392b;}

        /* ── PROTECCIÓN INVITADO ── */
        .guest-modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:99000;display:none;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(3px);}
        .guest-modal-overlay.open{display:flex;}
        .guest-modal{background:var(--surface-2,#fff);border-radius:16px;width:100%;max-width:420px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,0.25);}
        .guest-modal-top{background:linear-gradient(135deg,#0F1923 0%,#1a3a2a 100%);padding:32px 28px;text-align:center;position:relative;}
        .guest-modal-icon{width:64px;height:64px;border-radius:50%;background:rgba(39,174,96,0.15);border:2px solid rgba(39,174,96,0.3);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px;}
        .guest-modal-title{font-size:20px;font-weight:700;color:#fff;margin-bottom:6px;}
        .guest-modal-sub{font-size:13px;color:rgba(255,255,255,0.6);line-height:1.5;}
        .guest-modal-body{padding:24px 28px;}
        .guest-perks{display:flex;flex-direction:column;gap:10px;margin-bottom:22px;}
        .guest-perk{display:flex;align-items:center;gap:10px;font-size:13px;color:#3D5A47;}
        .guest-perk-icon{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:14px;}
        .guest-modal-btns{display:flex;flex-direction:column;gap:8px;}
        .guest-btn-p{padding:12px;background:#27AE60;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;text-align:center;text-decoration:none;display:block;transition:background .2s;}
        .guest-btn-p:hover{background:#1e8a4a;}
        .guest-btn-s{padding:11px;background:#fff;color:#3D5A47;border:1.5px solid #d8e8de;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;font-family:inherit;text-align:center;text-decoration:none;display:block;transition:all .2s;}
        .guest-btn-s:hover{border-color:#27AE60;color:#27AE60;}
        .guest-btn-close{position:absolute;top:12px;right:14px;background:none;border:none;cursor:pointer;color:rgba(255,255,255,0.5);font-size:18px;padding:4px;}
        .guest-btn-close:hover{color:#fff;}
        /* Bloquear botones de acción */
        .btn-bloqueado{opacity:0.5;cursor:not-allowed!important;pointer-events:none;}
        .guest-lock-wrap{position:relative;display:inline-block;}
        .guest-lock-wrap::after{content:'';position:absolute;inset:0;cursor:pointer;z-index:10;}

</style>
</head>
<body>

<!-- NAV -->
<nav class="nav">
    <a href="../index.php" class="nav-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></a>
    <div class="nav-links">
        <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Sitios</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emergencias.php" class="active"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-right">
        <?php if ($es_invitado): ?>
            <span class="badge-invitado">⚡ Modo Invitado</span>
        <?php elseif ($es_usuario): ?>
            <span style="font-size:12px;color:rgba(255,255,255,0.6);"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?></span>
            <a href="../perfil/logout.php" class="nav-btn outline">Salir</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-inner">
        <div>
            <div class="hero-eyebrow"><i class="fas fa-exclamation-triangle"></i> Líneas de emergencia · Girardot</div>
            <h1 class="hero-h1">Rutas de Emergencia</h1>
            <p class="hero-p">Encuentra rápidamente los puntos de atención de emergencia más cercanos. Hospitales, policía, bomberos y más en Girardot.</p>
            <div class="lineas-row">
                <?php foreach($lineas as $l): ?>
                <a href="tel:<?php echo $l['num']; ?>" class="linea-card">
                    <i class="fas fa-phone" style="color:<?php echo $l['color']; ?>;font-size:16px;"></i>
                    <div>
                        <div class="linea-num" style="color:<?php echo $l['color']; ?>"><?php echo $l['num']; ?></div>
                        <div class="linea-lbl"><?php echo $l['label']; ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hero-stats">
            <div class="stat-box"><div class="num"><?php echo $total_activos; ?></div><div class="lbl">Puntos<br>activos</div></div>
            <div class="stat-box"><div class="num">24h</div><div class="lbl">Disponibles</div></div>
        </div>
    </div>
</section>

<!-- LAYOUT MAPA + LISTA -->
<div class="main-layout">

    <!-- PANEL IZQUIERDO -->
    <div class="panel-left">
        <div class="panel-search">
            <div class="search-wrap">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-inp" id="buscarPunto" placeholder="Buscar punto de emergencia..." oninput="filtrarPuntos()"/>
            </div>
        </div>
        <div class="filter-chips" id="filterChips">
            <button class="fchip on" data-cat="todos" style="background:#0F1923;border-color:#0F1923;color:#fff;" onclick="setFiltro('todos',this)">Todos</button>
            <?php foreach($cats as $key => $cat): ?>
            <button class="fchip" data-cat="<?php echo $key; ?>"
                style="--cat-color:<?php echo $cat['color']; ?>"
                onclick="setFiltro('<?php echo $key; ?>',this)">
                <?php echo $cat['label']; ?>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="punto-list" id="puntoList">
            <?php foreach($emergencias as $em):
                $cat_info = $cats[$em['categoria']] ?? ['label'=>$em['categoria'],'color'=>'#999','bg'=>'#f5f5f5'];
            ?>
            <div class="punto-item" id="item-<?php echo $em['id']; ?>"
                 data-cat="<?php echo $em['categoria']; ?>"
                 data-nombre="<?php echo htmlspecialchars(strtolower($em['nombre'])); ?>"
                 style="--cat-color:<?php echo $cat_info['color']; ?>"
                 onclick="seleccionarPunto(<?php echo $em['id']; ?>,<?php echo $em['latitud']??'null'; ?>,<?php echo $em['longitud']??'null'; ?>,'<?php echo htmlspecialchars(addslashes($em['nombre'])); ?>')">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                    <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $cat_info['color']; ?>;flex-shrink:0;"></div>
                    <div class="punto-nombre"><?php echo htmlspecialchars($em['nombre']); ?></div>
                </div>
                <div class="punto-dir"><i class="fas fa-map-marker-alt" style="font-size:10px;margin-right:4px;"></i><?php echo htmlspecialchars($em['direccion'] ?? 'Girardot'); ?></div>
                <?php if(!empty($em['telefono'])): ?>
                <div class="punto-tel" style="color:<?php echo $cat_info['color']; ?>"><i class="fas fa-phone" style="font-size:10px;margin-right:4px;"></i><?php echo htmlspecialchars($em['telefono']); ?></div>
                <?php endif; ?>
                <button class="punto-ruta-btn" style="background:<?php echo $cat_info['color']; ?>"
                    onclick="event.stopPropagation(); seleccionarPunto(<?php echo $em['id']; ?>,<?php echo $em['latitud']??'null'; ?>,<?php echo $em['longitud']??'null'; ?>,'<?php echo htmlspecialchars(addslashes($em['nombre'])); ?>'); AsistenteRutas.trazarRuta(marcadores[<?php echo $em['id']; ?>].data);">
                    <i class="fas fa-route"></i> Ver ruta
                </button>
            </div>
            <?php endforeach; ?>
            <?php if(empty($emergencias)): ?>
            <div style="text-align:center;padding:40px;color:#6B8A75;"><i class="fas fa-ambulance" style="font-size:36px;display:block;margin-bottom:12px;color:#e0ece6;"></i>No hay puntos registrados aún.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MAPA -->
    <div class="mapa-wrap">
        <div class="ar-toolbar">
            <button type="button" class="ar-btn-ubicar" id="ar-btn-ubicar"><i class="fas fa-location-crosshairs"></i> Usar mi ubicación</button>
            <span class="ar-estado" id="ar-estado">Elige un punto y pulsa "Ver ruta"</span>
        </div>

        <div id="mapa"></div>

        <div class="ar-panel" id="ar-panel">
            <div class="ar-panel-head">
                <h4><i class="fas fa-route" style="color:#27AE60;"></i> Tu ruta</h4>
                <button type="button" class="ar-btn-cerrar" id="ar-btn-cerrar"><i class="fas fa-xmark"></i></button>
            </div>
            <div id="ar-resumen"></div>
            <div class="ar-controles-navegacion">
                <button type="button" class="ar-btn-navegar" id="ar-btn-navegar" style="display:none;"><i class="fas fa-location-arrow"></i> Iniciar navegación</button>
                <button type="button" class="ar-btn-voz" id="ar-btn-voz" title="Silenciar voz"><i class="fas fa-volume-high"></i></button>
            </div>
            <div id="ar-pasos"></div>
        </div>

        <div class="leyenda-box">
            <div class="ley-title">Leyenda</div>
            <?php foreach($cats as $cat): ?>
            <div class="ley-item"><div class="ley-dot" style="background:<?php echo $cat['color']; ?>"></div><?php echo $cat['label']; ?></div>
            <?php endforeach; ?>
        </div>

        <button class="llamar-btn" onclick="window.location='tel:123'">
            <i class="fas fa-phone"></i> LLAMAR EMERGENCIAS · 123
        </button>
    </div>

    <!-- CHAT DEL ASISTENTE -->
    <div class="ac-widget">
        <div class="ac-header">
            <div class="ac-header-top">
                <div class="ac-header-icon"><i class="fas fa-robot"></i></div>
                <div class="ac-header-title">Asistente de Viaje <span class="ac-badge-ia">IA</span></div>
            </div>
            <div class="ac-header-sub">Dime a dónde ir y te trazo la ruta 🧭</div>
        </div>
        <div class="ac-mensajes" id="ac-mensajes"></div>
        <form class="ac-form" id="ac-form">
            <input type="text" class="ac-input" id="ac-input" placeholder="Ej: cómo llego al hospital…" autocomplete="off"/>
            <button type="submit" class="ac-send-btn"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../public/js/asistente_rutas.js"></script>
<script src="../public/js/asistente_chat.js"></script>
<script>
var puntos = <?php
$puntos_js = [];
foreach ($emergencias as $em) {
    $ci = $cats[$em['categoria']] ?? ['label'=>$em['categoria'],'color'=>'#999'];
    $puntos_js[] = [
        'id'       => (int)$em['id'],
        'nombre'   => $em['nombre'],
        'dir'      => $em['direccion'] ?? 'Girardot',
        'tel'      => $em['telefono'] ?? '',
        'cat'      => $em['categoria'],
        'label'    => $ci['label'],
        'color'    => $ci['color'],
        'lat'      => $em['latitud']  ? (float)$em['latitud']  : (4.3025 + (crc32($em['nombre']) % 80)/5000),
        'lng'      => $em['longitud'] ? (float)$em['longitud'] : (-74.7987 + (crc32($em['nombre'].'z') % 80)/5000),
        'estado'   => $em['estado'] ?? 'activo',
    ];
}
echo json_encode($puntos_js, JSON_UNESCAPED_UNICODE);
?>;

var limites = L.latLngBounds(L.latLng(4.255,-74.855), L.latLng(4.355,-74.745));
var mapa = L.map('mapa',{
    center:[4.3025,-74.7987], zoom:14,
    minZoom:13, maxZoom:18,
    maxBounds:limites, maxBoundsViscosity:1.0,
    zoomControl:false
});
L.control.zoom({position:'bottomright'}).addTo(mapa);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap',maxZoom:18}).addTo(mapa);

var marcadores = {};
var marcadorActivo = null;

function crearIcono(color, size) {
    size = size || 16;
    return L.divIcon({
        className:'',
        html:'<div style="width:'+size+'px;height:'+size+'px;border-radius:50%;background:'+color+';border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.35);"></div>',
        iconSize:[size,size], iconAnchor:[size/2,size/2]
    });
}

puntos.forEach(function(p) {
    var popup = '<div style="min-width:180px;font-family:Inter,sans-serif;">'
        +'<div style="font-weight:700;font-size:14px;color:#0D2B1B;margin-bottom:3px;">'+p.nombre+'</div>'
        +'<div style="font-size:12px;color:#6B8A75;margin-bottom:6px;">'+p.dir+'</div>'
        +(p.tel?'<div style="font-size:13px;font-weight:700;color:'+p.color+';margin-bottom:8px;"><i class="fas fa-phone"></i> '+p.tel+' · Urgencias 24h</div>':'')
        +'<button type="button" onclick=\'AsistenteRutas.trazarRuta('+JSON.stringify({lat:p.lat,lng:p.lng,nombre:p.nombre})+')\' '
        +'style="display:block;width:100%;padding:8px;background:'+p.color+';color:#fff;text-align:center;border-radius:7px;font-weight:700;font-size:12px;border:none;cursor:pointer;font-family:inherit;margin-bottom:6px;">'
        +'<i class="fas fa-route"></i> Cómo llegar</button>'
        +'<a href="https://www.google.com/maps/dir/?api=1&destination='+p.lat+','+p.lng+'" target="_blank" '
        +'style="display:block;text-align:center;font-size:11px;color:#94a89c;text-decoration:none;">Abrir en Google Maps</a>'
        +'</div>';
    var m = L.marker([p.lat,p.lng],{icon:crearIcono(p.color)})
        .addTo(mapa)
        .bindPopup(popup);
    marcadores[p.id] = {marker:m, data:p};
});

AsistenteRutas.init(mapa, { apiUrl: '../api/asistente_ruta.php' });
AsistenteChat.init({ buscarUrl: '../api/asistente_buscar.php' });

function seleccionarPunto(id, lat, lng, nombre) {
    // Deselect previous
    document.querySelectorAll('.punto-item').forEach(function(el){ el.classList.remove('selected'); });
    var item = document.getElementById('item-'+id);
    if (item) { item.classList.add('selected'); item.scrollIntoView({behavior:'smooth',block:'nearest'}); }
    // Focus map
    if (marcadores[id]) {
        var m = marcadores[id].marker;
        mapa.setView(m.getLatLng(), 16, {animate:true});
        m.openPopup();
    }
}

var filtroActual = 'todos';
var busqueda = '';

function filtrarPuntos() {
    busqueda = document.getElementById('buscarPunto').value.toLowerCase();
    aplicarFiltros();
}

function setFiltro(cat, btn) {
    filtroActual = cat;
    document.querySelectorAll('.fchip').forEach(function(b){
        b.classList.remove('on');
        b.style.background='';b.style.borderColor='';b.style.color='';
    });
    btn.classList.add('on');
    btn.style.background = cat==='todos'?'#0F1923':btn.style.getPropertyValue('--cat-color')||marcadores[Object.keys(marcadores)[0]]?.data.color||'#e74c3c';
    // Use data-cat color
    var catColors = <?php
        $cc = [];
        foreach($cats as $k=>$c) $cc[$k] = $c['color'];
        echo json_encode($cc);
    ?>;
    if (cat !== 'todos' && catColors[cat]) {
        btn.style.background = catColors[cat];
        btn.style.borderColor = catColors[cat];
        btn.style.color = '#fff';
    } else if (cat === 'todos') {
        btn.style.background = '#0F1923';
        btn.style.borderColor = '#0F1923';
        btn.style.color = '#fff';
    }
    aplicarFiltros();
}

function aplicarFiltros() {
    document.querySelectorAll('.punto-item').forEach(function(item){
        var cat    = item.dataset.cat;
        var nombre = item.dataset.nombre;
        var mostrar = (filtroActual==='todos'||cat===filtroActual) && nombre.includes(busqueda);
        item.style.display = mostrar ? '' : 'none';
    });
    // Toggle marcadores
    Object.keys(marcadores).forEach(function(id){
        var m = marcadores[id];
        var cat    = m.data.cat;
        var nombre = m.data.nombre ? m.data.nombre.toLowerCase() : '';
        var mostrar = (filtroActual==='todos'||cat===filtroActual) && (!busqueda||nombre.includes(busqueda));
        if (mostrar) { if (!mapa.hasLayer(m.marker)) mapa.addLayer(m.marker); }
        else         { if (mapa.hasLayer(m.marker))  mapa.removeLayer(m.marker); }
    });
}

    // ── Protección invitado emergencias ──
    var esusuario = <?php echo $es_usuario ? 'true' : 'false'; ?>;
    var esInvitado = !esusuario;
    function mostrarGuestModal() {
        if (esInvitado) {
            document.getElementById('guestModal').classList.add('open');
            document.body.style.overflow = 'hidden';
            return true;
        }
        return false;
    }
    function cerrarGuestModal() {
        document.getElementById('guestModal').classList.remove('open');
        document.body.style.overflow = '';
    }
    document.addEventListener('DOMContentLoaded', function() {
        if (!esInvitado) return;
        // Bloquear botones Ver ruta y Cómo llegar en emergencias
        document.querySelectorAll('.punto-ruta-btn, .lf-popup-btn').forEach(function(el){
            el.style.opacity = '0.5';
            el.style.cursor = 'not-allowed';
            el.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation(); mostrarGuestModal(); }, true);
        });
        // Bloquear click en items de la lista
        document.querySelectorAll('.punto-item').forEach(function(el){
            el.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation(); mostrarGuestModal(); }, true);
        });
    });

</script>

    <!-- MODAL PROTECCIÓN INVITADO -->
    <div class="guest-modal-overlay" id="guestModal" onclick="if(event.target===this)cerrarGuestModal()">
        <div class="guest-modal">
            <div class="guest-modal-top">
                <button class="guest-btn-close" onclick="cerrarGuestModal()"><i class="fas fa-times"></i></button>
                <div class="guest-modal-icon">🔒</div>
                <div class="guest-modal-title">Función exclusiva para usuarios</div>
                <div class="guest-modal-sub">Crea una cuenta gratis para acceder a todos los detalles y funciones de la plataforma.</div>
            </div>
            <div class="guest-modal-body">
                <div class="guest-perks">
                    <div class="guest-perk"><div class="guest-perk-icon" style="background:#e8f5ee;"><i class="fas fa-eye" style="color:#27AE60;"></i></div>Ver detalles completos de cada lugar</div>
                    <div class="guest-perk"><div class="guest-perk-icon" style="background:#e3f0fd;"><i class="fas fa-star" style="color:#2980b9;"></i></div>Leer y escribir reseñas</div>
                    <div class="guest-perk"><div class="guest-perk-icon" style="background:#fef0f0;"><i class="fas fa-heart" style="color:#e74c3c;"></i></div>Guardar tus favoritos</div>
                    <div class="guest-perk"><div class="guest-perk-icon" style="background:#fef9e0;"><i class="fas fa-bell" style="color:#F5A623;"></i></div>Recibir notificaciones personalizadas</div>
                </div>
                <div class="guest-modal-btns">
                    <a href="../perfil/registro.php" class="guest-btn-p"><i class="fas fa-user-plus"></i> Crear cuenta gratis</a>
                    <a href="../perfil/login.php" class="guest-btn-s"><i class="fas fa-sign-in-alt"></i> Ya tengo cuenta — Iniciar sesión</a>
                </div>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/partials/canal_flotante.php'; ?>
</body>
</html>
