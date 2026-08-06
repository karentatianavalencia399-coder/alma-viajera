<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Transporte.php';

$db   = new Database();
$conn = $db->getConnection();
$transporteModel = new Transporte();

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

// ── Favoritos AJAX ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_fav'])) {
    header('Content-Type: application/json');
    if (!$usuario_id) { echo json_encode(['ok'=>false]); exit; }
    $tid = (int)($_POST['transporte_id'] ?? 0);
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='transporte' AND referencia_id=:t");
        $chk->execute([':u'=>$usuario_id,':t'=>$tid]);
        if ($chk->fetch()) {
            $conn->prepare("DELETE FROM favoritos WHERE usuario_id=:u AND tipo='transporte' AND referencia_id=:t")->execute([':u'=>$usuario_id,':t'=>$tid]);
            echo json_encode(['ok'=>true,'fav'=>false]);
        } else {
            $conn->prepare("INSERT INTO favoritos (usuario_id,tipo,referencia_id) VALUES (:u,'transporte',:t)")->execute([':u'=>$usuario_id,':t'=>$tid]);
            echo json_encode(['ok'=>true,'fav'=>true]);
        }
    } catch(PDOException $e) { echo json_encode(['ok'=>false]); }
    exit;
}

$transportes = $transporteModel->getAll(['estado'=>'activo']);

$favs = [];
if ($usuario_id) {
    try {
        $fs = $conn->prepare("SELECT referencia_id FROM favoritos WHERE usuario_id=:u AND tipo='transporte'");
        $fs->execute([':u'=>$usuario_id]);
        $favs = array_column($fs->fetchAll(PDO::FETCH_ASSOC), 'referencia_id');
    } catch(PDOException $e) {}
}

foreach ($transportes as &$t) {
    $r = $conn->prepare("SELECT AVG(calificacion) as prom, COUNT(*) as total FROM resenas WHERE tipo='transporte' AND referencia_id=:id AND aprobada=1");
    $r->execute([':id'=>$t['id']]);
    $rd = $r->fetch(PDO::FETCH_ASSOC);
    $t['prom_cal']     = round($rd['prom'] ?? 0, 1);
    $t['total_resenas']= (int)($rd['total'] ?? 0);
    $t['es_fav']       = in_array($t['id'], $favs);
}
unset($t);

$filtro_tipo   = $_GET['tipo']  ?? '';
$filtro_buscar = trim($_GET['q'] ?? '');
$trans_filtrados = array_filter($transportes, function($t) use ($filtro_tipo, $filtro_buscar) {
    if ($filtro_tipo && stripos($t['tipo']??'', $filtro_tipo) === false) return false;
    if ($filtro_buscar && stripos(($t['empresa']??'').($t['descripcion']??'').($t['origen']??'').($t['destino']??''), $filtro_buscar) === false) return false;
    return true;
});
$trans_filtrados = array_values($trans_filtrados);
$total = count($trans_filtrados);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Transporte · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}
.nav{background:#0F1923;display:flex;align-items:center;justify-content:space-between;padding:0 32px;height:56px;position:sticky;top:0;z-index:100;}
.nav-logo{display:flex;align-items:center;gap:10px;color:#fff;font-weight:700;font-size:15px;text-decoration:none;}
.nav-logo .sq{width:32px;height:32px;background:#27AE60;border-radius:8px;display:flex;align-items:center;justify-content:center;}
.nav-links{display:flex;gap:4px;}
.nav-links a{padding:6px 13px;border-radius:6px;color:rgba(255,255,255,0.65);font-size:13px;font-weight:500;text-decoration:none;transition:all .15s;}
.nav-links a:hover{background:rgba(255,255,255,0.08);color:#fff;}
.nav-links a.active{background:rgba(39,174,96,0.2);color:#27AE60;}
.nav-right{display:flex;align-items:center;gap:10px;}
.nav-btn{padding:7px 16px;border-radius:7px;font-size:13px;font-weight:600;text-decoration:none;transition:all .15s;}
.nav-btn.outline{border:1.5px solid rgba(255,255,255,0.2);color:#fff;}
.nav-btn.outline:hover{border-color:#27AE60;color:#27AE60;}
.nav-btn.solid{background:#27AE60;color:#fff;}
.nav-btn.solid:hover{background:#1e8a4a;}
/* HERO */
.hero{background:linear-gradient(160deg,#0e1a2e 0%,#1a3a6c 50%,#0e3d5c 100%);padding:48px 32px 40px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:350px;height:350px;border-radius:50%;background:rgba(52,152,219,0.08);bottom:-60px;right:-60px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#3498db;text-transform:uppercase;margin-bottom:10px;}
.hero-h1{font-size:32px;font-weight:700;color:#fff;margin-bottom:10px;}
.hero-p{font-size:14px;color:rgba(255,255,255,0.75);margin-bottom:24px;max-width:540px;}
.filtros-bar{background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:16px 20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;}
.filt-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:130px;}
.filt-label{font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.55);}
.filt-sel,.filt-inp{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.18);border-radius:8px;color:#fff;padding:9px 12px;font-size:13px;font-family:inherit;outline:none;}
.filt-sel option{background:#0e1a2e;color:#fff;}
.filt-inp::placeholder{color:rgba(255,255,255,0.4);}
.filt-btn{padding:10px 20px;background:#3498db;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px;white-space:nowrap;transition:all .2s;}
.filt-btn:hover{background:#2980b9;}
.chips-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;}
.chip{padding:7px 14px;border-radius:20px;border:1.5px solid rgba(255,255,255,0.2);background:transparent;font-size:12px;font-weight:600;color:rgba(255,255,255,0.8);cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;gap:5px;}
.chip:hover,.chip.on{background:#3498db;border-color:#3498db;color:#fff;}
.info-bar{display:flex;align-items:center;gap:16px;margin-top:14px;flex-wrap:wrap;}
.info-dot{display:flex;align-items:center;gap:6px;font-size:12px;color:rgba(255,255,255,0.7);}
.info-dot::before{content:'';width:8px;height:8px;border-radius:50%;background:#3498db;display:inline-block;}
/* CONTENT */
.content{max-width:1100px;margin:0 auto;padding:24px 32px;}
.sort-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.sort-info{font-size:14px;color:#6B8A75;}.sort-info strong{color:#0D2B1B;}
.sort-sel{padding:8px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1a2e22;outline:none;cursor:pointer;width:100%;max-width:260px;}
/* GRID */
.tr-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
@media(max-width:900px){.tr-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.tr-grid{grid-template-columns:1fr;}}
.tr-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .15s;display:flex;flex-direction:column;}
.tr-card:hover{box-shadow:0 8px 28px rgba(0,0,0,0.1);transform:translateY(-3px);}
.tr-card-img{position:relative;height:160px;display:flex;align-items:center;justify-content:center;font-size:52px;overflow:hidden;}
.tr-tipo-badge{position:absolute;top:10px;right:10px;font-size:10px;font-weight:700;padding:4px 10px;border-radius:20px;color:#fff;}
.tr-precio-badge{position:absolute;top:10px;left:10px;background:rgba(0,0,0,0.6);color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px;}
.fav-wrap{position:absolute;bottom:10px;right:10px;}
.fav-btn{width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.9);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;color:#ccc;transition:all .2s;}
.fav-btn.active,.fav-btn:hover{color:#e74c3c;}
.tr-card-body{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:5px;}
.tr-name{font-size:15px;font-weight:700;color:#0D2B1B;}
.tr-ruta{font-size:12px;color:#2980b9;display:flex;align-items:center;gap:6px;font-weight:500;}
.tr-stars{display:flex;align-items:center;gap:3px;}
.tr-stars .fa-star{color:#F5A623;font-size:12px;}
.tr-stars .fa-star.empty{color:#d8e8de;}
.tr-stars .cal{font-size:11px;color:#6B8A75;margin-left:3px;}
.tr-meta{font-size:11px;color:#3D5A47;display:flex;align-items:center;gap:5px;}
.tr-desc{font-size:12px;color:#3D5A47;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.tr-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:4px;}
.tr-tag{font-size:11px;padding:2px 8px;border-radius:20px;background:#e3f0fd;color:#2980b9;font-weight:500;}
.tr-card-footer{padding:10px 16px;border-top:1px solid #f0f5f2;display:flex;gap:8px;}
.btn-det{flex:1;padding:8px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:6px;border:1.5px solid #d8e8de;background:#fff;color:#3D5A47;text-decoration:none;transition:all .15s;}
.btn-det:hover{background:#f0f5f2;border-color:#27AE60;color:#27AE60;}
.btn-res{padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:5px;border:none;background:#27AE60;color:#fff;transition:background .15s;}
.btn-res:hover{background:#1e8a4a;}
/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9000;display:none;align-items:center;justify-content:center;padding:20px;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:14px;width:100%;max-width:520px;max-height:80vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.2);}
.modal-header{padding:16px 22px;border-bottom:1px solid #e0ece6;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:#fff;}
.modal-header h3{font-size:15px;font-weight:700;color:#0D2B1B;}
.modal-close{background:none;border:none;font-size:18px;color:#6B8A75;cursor:pointer;padding:4px 8px;border-radius:6px;}
.modal-body{padding:18px 22px;}
.resena-item{padding:12px 0;border-bottom:1px solid #f0f5f2;}
.resena-item:last-child{border-bottom:none;}
.resena-head{display:flex;align-items:center;gap:10px;margin-bottom:7px;}
.resena-av{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0;}
.resena-uname{font-size:13px;font-weight:600;color:#0D2B1B;}
.resena-fecha{font-size:11px;color:#6B8A75;}
.resena-stars{display:flex;gap:3px;margin-bottom:5px;}
.resena-stars .fa-star{color:#F5A623;font-size:12px;}
.resena-txt{font-size:13px;color:#3D5A47;line-height:1.6;font-style:italic;}
.resena-empty{text-align:center;padding:36px;color:#6B8A75;}
/* PAGER */
.pager{display:flex;align-items:center;justify-content:center;gap:6px;padding:24px 0 8px;flex-wrap:wrap;}
.pg-btn{padding:8px 16px;border:1.5px solid #d8e8de;background:#fff;border-radius:8px;font-size:13px;font-weight:500;color:#3D5A47;cursor:pointer;font-family:inherit;transition:all .15s;}
.pg-btn:hover,.pg-btn.active{background:#0F1923;border-color:#0F1923;color:#fff;}
.pg-btn:disabled{opacity:.35;cursor:not-allowed;}
/* FOOTER */
.footer{background:#0F1923;color:rgba(255,255,255,0.6);padding:36px 32px 20px;margin-top:20px;}
.footer-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:28px;margin-bottom:28px;}
@media(max-width:700px){.footer-inner{grid-template-columns:1fr 1fr;}}
.f-logo{font-size:15px;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin-bottom:8px;}
.f-logo .sq{width:26px;height:26px;background:#27AE60;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.f-title{font-size:10px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:rgba(255,255,255,0.35);margin-bottom:10px;}
.f-links{list-style:none;}
.f-links li{margin-bottom:6px;}
.f-links a{font-size:12px;color:rgba(255,255,255,0.6);text-decoration:none;transition:color .15s;}
.f-links a:hover{color:#27AE60;}
.f-links a.current{color:#27AE60;font-weight:600;}
.footer-bottom{border-top:1px solid rgba(255,255,255,0.08);padding-top:16px;max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;font-size:11px;flex-wrap:wrap;gap:6px;}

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
<nav class="nav">
    <a href="../index.php" class="nav-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></a>
    <div class="nav-links">
        <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php" class="active"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emprendimientos.php" style="color:#F5A623;"><i class="fas fa-store"></i> Emprendimientos</a>
        <a href="emergencias.php" style="color:#e74c3c;"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-right">
        <?php if ($es_usuario): ?>
            <span style="font-size:13px;color:rgba(255,255,255,0.6);"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?></span>
            <a href="../perfil/logout.php" class="nav-btn outline"><i class="fas fa-sign-out-alt"></i> Salir</a>
        <?php else: ?>
            <a href="../perfil/login.php" class="nav-btn outline">Iniciar sesión</a>
            <a href="../perfil/registro.php" class="nav-btn solid">Crear cuenta</a>
        <?php endif; ?>
    </div>
</nav>

<section class="hero">
    <div class="hero-inner">
        <div class="hero-eyebrow"><i class="fas fa-bus"></i> Movilidad en Girardot</div>
        <h1 class="hero-h1">Transporte & Movilidad</h1>
        <p class="hero-p">Encuentra las mejores opciones de transporte para moverte por Girardot y sus alrededores. Buses, taxis, tours y más.</p>
        <form method="GET" action="" class="filtros-bar">
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-map-marker-alt"></i> Origen</div>
                <input type="text" name="origen" class="filt-inp" placeholder="Ciudad de origen..." value="<?php echo htmlspecialchars($_GET['origen']??''); ?>"/>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-tag"></i> Tipo</div>
                <select name="tipo" class="filt-sel">
                    <option value="">Todos los tipos</option>
                    <option value="bus"      <?php echo $filtro_tipo==='bus'?'selected':'';?>>🚌 Bus</option>
                    <option value="taxi"     <?php echo $filtro_tipo==='taxi'?'selected':'';?>>🚕 Taxi</option>
                    <option value="tour"     <?php echo $filtro_tipo==='tour'?'selected':'';?>>🗺 Tour</option>
                    <option value="alquiler" <?php echo $filtro_tipo==='alquiler'?'selected':'';?>>🚗 Alquiler</option>
                    <option value="moto"     <?php echo $filtro_tipo==='moto'?'selected':'';?>>🏍 Moto</option>
                    <option value="barco"    <?php echo $filtro_tipo==='barco'?'selected':'';?>>⛵ Barco</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-search"></i> Buscar</div>
                <input type="text" name="q" class="filt-inp" placeholder="Empresa o destino..." value="<?php echo htmlspecialchars($filtro_buscar); ?>"/>
            </div>
            <button type="submit" class="filt-btn"><i class="fas fa-search"></i> Buscar transporte</button>
        </form>
        <div class="chips-row">
            <a href="transporte.php" class="chip <?php echo !$filtro_tipo?'on':''; ?>">🚦 Todos</a>
            <a href="?tipo=bus"      class="chip <?php echo $filtro_tipo==='bus'?'on':''; ?>">🚌 Bus</a>
            <a href="?tipo=taxi"     class="chip <?php echo $filtro_tipo==='taxi'?'on':''; ?>">🚕 Taxi</a>
            <a href="?tipo=tour"     class="chip <?php echo $filtro_tipo==='tour'?'on':''; ?>">🗺 Tour</a>
            <a href="?tipo=alquiler" class="chip <?php echo $filtro_tipo==='alquiler'?'on':''; ?>">🚗 Alquiler</a>
            <a href="?tipo=moto"     class="chip <?php echo $filtro_tipo==='moto'?'on':''; ?>">🏍 Moto</a>
            <a href="?tipo=barco"    class="chip <?php echo $filtro_tipo==='barco'?'on':''; ?>">⛵ Barco</a>
        </div>
        <div class="info-bar">
            <div class="info-dot"><?php echo $total; ?> servicios disponibles</div>
            <div class="info-dot">Rutas actualizadas</div>
            <div class="info-dot">Girardot, Cundinamarca</div>
        </div>
    </div>
</section>

<div class="content">
    <div class="sort-row">
        <div class="sort-info">Mostrando <strong><?php echo $total; ?> servicios</strong> de transporte</div>
        <select class="sort-sel" onchange="sortTr(this.value)">
            <option value="nombre">Nombre A-Z</option>
            <option value="cal">Mejor calificación</option>
            <option value="precio_asc">Precio: menor a mayor</option>
            <option value="precio_desc">Precio: mayor a menor</option>
        </select>
    </div>
    <div class="tr-grid" id="trGrid"></div>
    <div class="pager" id="pager"></div>
</div>

<div class="modal-overlay" id="modalRes" onclick="if(event.target===this)cerrarModal()">
    <div class="modal">
        <div class="modal-header"><h3 id="modalTitle">Reseñas</h3><button class="modal-close" onclick="cerrarModal()"><i class="fas fa-times"></i></button></div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<footer class="footer">
    <div class="footer-inner">
        <div><div class="f-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></div><p style="font-size:12px;line-height:1.7;">Plataforma oficial de turismo de la Secretaría de Turismo de Girardot.</p><div style="display:flex;gap:7px;margin-top:12px;"><div style="width:9px;height:9px;border-radius:50%;background:#e74c3c;"></div><div style="width:9px;height:9px;border-radius:50%;background:#F5A623;"></div><div style="width:9px;height:9px;border-radius:50%;background:#27AE60;"></div><div style="width:9px;height:9px;border-radius:50%;background:#2980b9;"></div></div></div>
        <div><div class="f-title">Explorar</div><ul class="f-links"><li><a href="index.php">Inicio</a></li><li><a href="hoteles.php">Hoteles</a></li><li><a href="sitios_turisticos.php">Sitios Turísticos</a></li><li><a href="eventos.php">Eventos</a></li><li><a href="transporte.php" class="current">Transporte</a></li></ul></div>
        <div><div class="f-title">Contacto</div><ul class="f-links"><li><a href="#">Girardot, Cundinamarca</a></li><li><a href="tel:+5718310000">+57 (1) 831 0000</a></li><li><a href="mailto:turismo@girardot.gov.co">turismo@girardot.gov.co</a></li></ul></div>
        <div><div class="f-title"><?php echo $es_usuario?'Mi cuenta':'Modo invitado'; ?></div><?php if($es_usuario):?><ul class="f-links"><li><a href="../perfil/index.php">Mi perfil</a></li><li><a href="../perfil/logout.php">Cerrar sesión</a></li></ul><?php else:?><p style="font-size:12px;line-height:1.7;">Crea una cuenta para guardar rutas favoritas.</p><?php endif;?></div>
    </div>
    <div class="footer-bottom"><span>© 2026 Yakü · Secretaría de Turismo de Girardot</span><span>Plataforma oficial de turismo</span></div>
</footer>

<script>
var POR_PAG=3,pagActual=1,esusuario=<?php echo $es_usuario?'true':'false';?>;
var transportes=<?php echo json_encode($trans_filtrados,JSON_UNESCAPED_UNICODE);?>;
var tipoCfg={
    'bus'     :{bg:'linear-gradient(135deg,#0e3d6e,#1a5c8b)',icon:'🚌',color:'#2980b9'},
    'taxi'    :{bg:'linear-gradient(135deg,#6e4e0e,#8b6a1a)',icon:'🚕',color:'#F5A623'},
    'tour'    :{bg:'linear-gradient(135deg,#0e6e3d,#1a8b5c)',icon:'🗺',color:'#27AE60'},
    'alquiler':{bg:'linear-gradient(135deg,#3d0e6e,#5c1a8b)',icon:'🚗',color:'#8e44ad'},
    'moto'    :{bg:'linear-gradient(135deg,#6e0e0e,#8b1a1a)',icon:'🏍',color:'#e74c3c'},
    'barco'   :{bg:'linear-gradient(135deg,#0e2a6e,#1a408b)',icon:'⛵',color:'#3498db'},
    'tren'    :{bg:'linear-gradient(135deg,#2a2a2a,#3a3a3a)',icon:'🚂',color:'#555'},
    'avion'   :{bg:'linear-gradient(135deg,#0e4a6e,#1a6a8b)',icon:'✈',color:'#0088cc'},
};
function getCfg(tipo){return tipoCfg[tipo]||{bg:'linear-gradient(135deg,#1a3a6c,#0e2a4a)',icon:'🚦',color:'#3498db'};}
function estrellas(n){var s='';for(var i=1;i<=5;i++)s+='<i class="fas fa-star'+(i<=n?'':' empty')+'"></i>';return s;}
function renderGrid(){
    var ini=(pagActual-1)*POR_PAG,fin=ini+POR_PAG,pag=transportes.slice(ini,fin);
    document.getElementById('trGrid').innerHTML=pag.map(function(t){
        var c=getCfg(t.tipo);
        var precio=t.precio_aproximado>0?'$'+parseInt(t.precio_aproximado).toLocaleString('es-CO'):'A consultar';
        var favCls=t.es_fav?'active':'';
        var favIco=t.es_fav?'fa-solid fa-heart':'fa-regular fa-heart';
        var ruta=(t.origen&&t.destino)?'<div class="tr-ruta"><i class="fas fa-route"></i>'+t.origen+' → '+t.destino+'</div>':'';
        var svcs=t.servicios?t.servicios.split(',').slice(0,3).map(function(s){return '<span class="tr-tag">'+s.trim()+'</span>';}).join(''):'';
        return '<div class="tr-card">'
            +'<div class="tr-card-img" style="background:'+c.bg+';">'
            +'<span style="position:relative;z-index:1;font-size:50px;">'+c.icon+'</span>'
            +'<div class="tr-precio-badge">'+precio+'</div>'
            +(t.tipo?'<div class="tr-tipo-badge" style="background:'+c.color+'">'+t.tipo.charAt(0).toUpperCase()+t.tipo.slice(1)+'</div>':'')
            +'<div class="fav-wrap"><button class="fav-btn '+favCls+'" onclick="toggleFav(this,'+t.id+')" title="Favorito"><i class="'+favIco+'"></i></button></div>'
            +'</div>'
            +'<div class="tr-card-body">'
            +'<div class="tr-name">'+t.empresa+'</div>'
            +ruta
            +'<div class="tr-stars">'+estrellas(Math.round(t.prom_cal))+'<span class="cal">'+t.prom_cal+' · '+t.total_resenas+' reseñas</span></div>'
            +(t.duracion?'<div class="tr-meta"><i class="fas fa-clock"></i>Duración: '+t.duracion+'</div>':'')
            +(t.frecuencia?'<div class="tr-meta"><i class="fas fa-redo"></i>'+t.frecuencia+'</div>':'')
            +(t.capacidad?'<div class="tr-meta"><i class="fas fa-users"></i>Capacidad: '+t.capacidad+' personas</div>':'')
            +'<div class="tr-desc">'+(t.descripcion||'Servicio de transporte en Girardot.')+'</div>'
            +(svcs?'<div class="tr-tags">'+svcs+'</div>':'')
            +'</div>'
            +'<div class="tr-card-footer">'
            +'<a href="transporte_detalle.php?id='+t.id+'" class="btn-det"><i class="fas fa-eye"></i> Ver detalles</a>'
            +'<button class="btn-res" onclick="verResenas('+t.id+',\''+t.empresa+'\')"><i class="fas fa-star"></i> Reseñas</button>'
            +'</div></div>';
    }).join('');
    var total=Math.ceil(transportes.length/POR_PAG),p=document.getElementById('pager');
    var h='<button class="pg-btn" onclick="irPag('+(pagActual-1)+')" '+(pagActual===1?'disabled':'')+'>← Anterior</button>';
    for(var i=1;i<=total;i++)h+='<button class="pg-btn'+(i===pagActual?' active':'')+'" onclick="irPag('+i+')">'+i+'</button>';
    h+='<button class="pg-btn" onclick="irPag('+(pagActual+1)+')" '+(pagActual===total?'disabled':'')+'>Siguiente →</button>';
    p.innerHTML=h;
}
function irPag(p){var t=Math.ceil(transportes.length/POR_PAG);if(p<1||p>t)return;pagActual=p;renderGrid();window.scrollTo({top:0,behavior:'smooth'});}
function toggleFav(btn,tid){
    if(!esusuario){alert('Inicia sesión para guardar favoritos.');return;}
    var fd=new FormData();fd.append('accion_fav','1');fd.append('transporte_id',tid);
    fetch('transporte.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){if(d.ok){btn.classList.toggle('active',d.fav);btn.querySelector('i').className=d.fav?'fa-solid fa-heart':'fa-regular fa-heart';transportes.forEach(function(t){if(t.id==tid)t.es_fav=d.fav;});}});
}
function verResenas(id,nombre){
    document.getElementById('modalTitle').textContent='Reseñas · '+nombre;
    document.getElementById('modalBody').innerHTML='<div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';
    document.getElementById('modalRes').classList.add('open');
    fetch('get_resenas.php?tipo=transporte&id='+id).then(function(r){return r.json();}).then(function(data){
        if(!data.length){document.getElementById('modalBody').innerHTML='<div class="resena-empty">Sin reseñas aún.</div>';return;}
        var cols=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
        document.getElementById('modalBody').innerHTML=data.map(function(r){
            var ini=(r.nombre_usuario||'U').substring(0,2).toUpperCase();
            var col=cols[Math.abs((r.nombre_usuario||'U').charCodeAt(0))%cols.length];
            var stars='';for(var i=1;i<=5;i++)stars+='<i class="fas fa-star'+(i<=r.calificacion?'':' empty')+'"></i>';
            return '<div class="resena-item"><div class="resena-head"><div class="resena-av" style="background:'+col+'">'+ini+'</div><div><div class="resena-uname">'+(r.nombre_usuario||'Usuario')+'</div><div class="resena-fecha">'+new Date(r.fecha).toLocaleDateString('es-CO',{year:'numeric',month:'short',day:'numeric'})+'</div></div></div><div class="resena-stars">'+stars+'</div><div class="resena-txt">"'+(r.comentario||'')+'"</div></div>';
        }).join('');
    });
}
function cerrarModal(){document.getElementById('modalRes').classList.remove('open');}
function sortTr(o){
    transportes.sort(function(a,b){
        if(o==='cal')return (b.prom_cal||0)-(a.prom_cal||0);
        if(o==='precio_asc')return (a.precio_aproximado||0)-(b.precio_aproximado||0);
        if(o==='precio_desc')return (b.precio_aproximado||0)-(a.precio_aproximado||0);
        return (a.empresa||'').localeCompare(b.empresa||'','es');
    });
    pagActual=1;renderGrid();
}
renderGrid();

        // ── Protección invitado ──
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
        // Escuchar clicks en botones bloqueados
        document.addEventListener('DOMContentLoaded', function() {
            if (!esInvitado) return;
            // Bloquear Ver detalles, Reseñas y Favoritos
            document.querySelectorAll('.btn-det, .btn-res, .fav-btn, .fav-wrap').forEach(function(el) {
                el.style.opacity = '0.5';
                el.style.cursor = 'not-allowed';
                el.addEventListener('click', function(e) {
                    e.preventDefault(); e.stopPropagation();
                    mostrarGuestModal();
                }, true);
            });
            // Bloquear links de Ver detalles
            document.querySelectorAll('a.btn-det').forEach(function(a) {
                a.addEventListener('click', function(e) {
                    e.preventDefault(); e.stopPropagation();
                    mostrarGuestModal();
                }, true);
            });
        });
        // Override funciones de reseñas y favoritos
        var _verResenas = typeof verResenas !== 'undefined' ? verResenas : null;
        verResenas = function(id, nombre) {
            if (mostrarGuestModal()) return;
            if (_verResenas) _verResenas(id, nombre);
        };
        var _toggleFav = typeof toggleFav !== 'undefined' ? toggleFav : null;
        toggleFav = function(btn, id) {
            if (mostrarGuestModal()) return;
            if (_toggleFav) _toggleFav(btn, id);
        };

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
