<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/SitioTuristico.php';

$db   = new Database();
$conn = $db->getConnection();
$sitioModel = new SitioTuristico();

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

// ── Favoritos AJAX ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_fav'])) {
    header('Content-Type: application/json');
    if (!$usuario_id) { echo json_encode(['ok'=>false]); exit; }
    $sid = (int)($_POST['sitio_id'] ?? 0);
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='sitio' AND referencia_id=:s");
        $chk->execute([':u'=>$usuario_id,':s'=>$sid]);
        if ($chk->fetch()) {
            $conn->prepare("DELETE FROM favoritos WHERE usuario_id=:u AND tipo='sitio' AND referencia_id=:s")->execute([':u'=>$usuario_id,':s'=>$sid]);
            echo json_encode(['ok'=>true,'fav'=>false]);
        } else {
            $conn->prepare("INSERT INTO favoritos (usuario_id,tipo,referencia_id) VALUES (:u,'sitio',:s)")->execute([':u'=>$usuario_id,':s'=>$sid]);
            echo json_encode(['ok'=>true,'fav'=>true]);
        }
    } catch(PDOException $e) { echo json_encode(['ok'=>false]); }
    exit;
}

// ── Cargar sitios ──
$sitios = $sitioModel->getAll(['estado'=>'activo']);

// Favoritos
$favs = [];
if ($usuario_id) {
    try {
        $fs = $conn->prepare("SELECT referencia_id FROM favoritos WHERE usuario_id=:u AND tipo='sitio'");
        $fs->execute([':u'=>$usuario_id]);
        $favs = array_column($fs->fetchAll(PDO::FETCH_ASSOC), 'referencia_id');
    } catch(PDOException $e) {}
}

// Calificaciones
foreach ($sitios as &$s) {
    $r = $conn->prepare("SELECT AVG(calificacion) as prom, COUNT(*) as total FROM resenas WHERE tipo='sitio' AND referencia_id=:id AND aprobada=1");
    $r->execute([':id'=>$s['id']]);
    $rd = $r->fetch(PDO::FETCH_ASSOC);
    $s['prom_cal']     = round($rd['prom'] ?? 0, 1);
    $s['total_resenas']= (int)($rd['total'] ?? 0);
    $s['es_fav']       = in_array($s['id'], $favs);
}
unset($s);

// Filtros
$filtro_tipo   = $_GET['tipo']  ?? '';
$filtro_buscar = trim($_GET['q'] ?? '');
$sitios_filtrados = array_filter($sitios, function($s) use ($filtro_tipo, $filtro_buscar) {
    if ($filtro_tipo && stripos($s['tipo']??'', $filtro_tipo) === false) return false;
    if ($filtro_buscar && stripos(($s['nombre']??'').($s['descripcion']??'').($s['ciudad']??''), $filtro_buscar) === false) return false;
    return true;
});
$sitios_filtrados = array_values($sitios_filtrados);
$total = count($sitios_filtrados);

// Colores por tipo
$tipo_config = [
    'parque'       => ['bg'=>'linear-gradient(135deg,#1a5c36,#0e4a22)','icon'=>'🌳','label'=>'Parque natural','badge'=>'#27AE60'],
    'playa'        => ['bg'=>'linear-gradient(135deg,#1a3a5c,#0e3a6e)','icon'=>'🏖','label'=>'Playa / Río','badge'=>'#2980b9'],
    'histórico'    => ['bg'=>'linear-gradient(135deg,#5c3a1a,#4a2a0e)','icon'=>'🏛','label'=>'Histórico / Museo','badge'=>'#e67e22'],
    'histórico'    => ['bg'=>'linear-gradient(135deg,#5c3a1a,#4a2a0e)','icon'=>'🏛','label'=>'Histórico / Museo','badge'=>'#e67e22'],
    'religioso'    => ['bg'=>'linear-gradient(135deg,#3a1a5c,#2a0e4a)','icon'=>'⛪','label'=>'Religioso','badge'=>'#8e44ad'],
    'cultural'     => ['bg'=>'linear-gradient(135deg,#5c1a3a,#4a0e2a)','icon'=>'🎭','label'=>'Cultural','badge'=>'#c0392b'],
    'gastronómico' => ['bg'=>'linear-gradient(135deg,#5c4a1a,#4a3a0e)','icon'=>'🍽','label'=>'Gastronómico','badge'=>'#F5A623'],
    'museo'        => ['bg'=>'linear-gradient(135deg,#1a3a5c,#0e2a4a)','icon'=>'🏛','label'=>'Museo','badge'=>'#2980b9'],
    'montaña'      => ['bg'=>'linear-gradient(135deg,#2a4a1a,#1a3a0e)','icon'=>'⛰','label'=>'Montaña / Mirador','badge'=>'#27AE60'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Sitios Turísticos · Yakü</title>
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
.hero{background:linear-gradient(160deg,#0e3d1e 0%,#1a5c36 50%,#27AE60 100%);padding:48px 32px 40px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:350px;height:350px;border-radius:50%;background:rgba(255,255,255,0.05);bottom:-60px;right:-60px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#ffd166;text-transform:uppercase;margin-bottom:10px;}
.hero-h1{font-size:32px;font-weight:700;color:#fff;margin-bottom:10px;}
.hero-p{font-size:14px;color:rgba(255,255,255,0.75);margin-bottom:24px;max-width:520px;}
.filtros-bar{background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.15);border-radius:12px;padding:16px 20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;}
.filt-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:130px;}
.filt-label{font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.55);}
.filt-sel,.filt-inp{background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);border-radius:8px;color:#fff;padding:9px 12px;font-size:13px;font-family:inherit;outline:none;}
.filt-sel option{background:#1a3a2a;color:#fff;}
.filt-inp::placeholder{color:rgba(255,255,255,0.45);}
.filt-btn{padding:10px 20px;background:#fff;color:#1a5c36;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px;white-space:nowrap;transition:all .2s;}
.filt-btn:hover{background:#ffd166;}
.info-bar{display:flex;align-items:center;gap:16px;margin-top:14px;flex-wrap:wrap;}
.info-dot{display:flex;align-items:center;gap:6px;font-size:12px;color:rgba(255,255,255,0.7);}
.info-dot::before{content:'';width:8px;height:8px;border-radius:50%;background:#ffd166;display:inline-block;}

/* CONTENT */
.content{max-width:1100px;margin:0 auto;padding:24px 32px;}
.chips-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;align-items:center;}
.chip{padding:7px 14px;border-radius:20px;border:1.5px solid #d8e8de;background:#fff;font-size:12px;font-weight:600;color:#3D5A47;cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;gap:5px;}
.chip:hover,.chip.on{border-color:#27AE60;background:#27AE60;color:#fff;}
.sort-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.sort-info{font-size:14px;color:#6B8A75;}
.sort-info strong{color:#0D2B1B;}
.sort-sel{padding:8px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1a2e22;outline:none;cursor:pointer;}

/* GRID */
.sitios-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
@media(max-width:900px){.sitios-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.sitios-grid{grid-template-columns:1fr;}}

.sitio-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .15s;display:flex;flex-direction:column;}
.sitio-card:hover{box-shadow:0 8px 28px rgba(0,0,0,0.1);transform:translateY(-3px);}
.sitio-card-img{position:relative;height:160px;display:flex;align-items:center;justify-content:center;font-size:48px;overflow:hidden;}
.sitio-card-img img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;}
.badge-abierto{position:absolute;top:10px;left:10px;background:#27AE60;color:#fff;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;}
.badge-tipo-card{position:absolute;top:10px;right:10px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;color:#fff;}
.fav-wrap{position:absolute;bottom:10px;right:10px;}
.fav-btn{width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.9);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;color:#ccc;transition:all .2s;}
.fav-btn.active,.fav-btn:hover{color:#e74c3c;}
.sitio-card-body{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:5px;}
.sitio-name{font-size:15px;font-weight:700;color:#0D2B1B;}
.sitio-loc{font-size:12px;color:#6B8A75;display:flex;align-items:center;gap:4px;}
.sitio-stars{display:flex;align-items:center;gap:3px;}
.sitio-stars .fa-star{color:#F5A623;font-size:12px;}
.sitio-stars .fa-star.empty{color:#d8e8de;}
.sitio-stars .cal{font-size:11px;color:#6B8A75;margin-left:3px;}
.sitio-horario{font-size:11px;color:#3D5A47;display:flex;align-items:center;gap:5px;}
.sitio-precio{font-size:14px;font-weight:700;color:#0D2B1B;margin-top:auto;}
.sitio-precio.gratis{color:#27AE60;}
.sitio-desc{font-size:12px;color:#3D5A47;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.sitio-card-footer{padding:10px 16px;border-top:1px solid #f0f5f2;display:flex;gap:8px;}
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
        <a href="sitios_turisticos.php" class="active"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php"><i class="fas fa-bus"></i> Transporte</a>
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
        <div class="hero-eyebrow"><i class="fas fa-map-marker-alt"></i> Girardot y alrededores</div>
        <h1 class="hero-h1">Sitios Turísticos</h1>
        <p class="hero-p">Descubre los lugares más increíbles de Girardot. Desde balnearios y parques hasta miradores con vistas espectaculares.</p>
        <form method="GET" action="" class="filtros-bar">
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-map-marker-alt"></i> Ubicación</div>
                <select name="ciudad" class="filt-sel">
                    <option value="">Todas las ubicaciones</option>
                    <option value="Girardot">Girardot</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-tag"></i> Tipo de sitio</div>
                <select name="tipo" class="filt-sel">
                    <option value="">Todos los tipos</option>
                    <option value="parque"       <?php echo $filtro_tipo==='parque'?'selected':'';?>>Parque natural</option>
                    <option value="playa"        <?php echo $filtro_tipo==='playa'?'selected':'';?>>Playa / Río</option>
                    <option value="histórico"    <?php echo $filtro_tipo==='histórico'?'selected':'';?>>Histórico / Museo</option>
                    <option value="religioso"    <?php echo $filtro_tipo==='religioso'?'selected':'';?>>Religioso</option>
                    <option value="cultural"     <?php echo $filtro_tipo==='cultural'?'selected':'';?>>Cultural</option>
                    <option value="gastronómico" <?php echo $filtro_tipo==='gastronómico'?'selected':'';?>>Gastronómico</option>
                    <option value="montaña"      <?php echo $filtro_tipo==='montaña'?'selected':'';?>>Montaña / Mirador</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-search"></i> Buscar</div>
                <input type="text" name="q" class="filt-inp" placeholder="Nombre del sitio..." value="<?php echo htmlspecialchars($filtro_buscar); ?>"/>
            </div>
            <button type="submit" class="filt-btn"><i class="fas fa-search"></i> Buscar sitios</button>
        </form>
        <div class="info-bar">
            <div class="info-dot"><?php echo $total; ?> sitios turísticos</div>
            <div class="info-dot">Todos abiertos al público</div>
            <div class="info-dot">Girardot, Cundinamarca</div>
        </div>
    </div>
</section>

<div class="content">
    <div class="chips-row">
        <a href="sitios_turisticos.php" class="chip <?php echo !$filtro_tipo?'on':''; ?>">🗺 Todos</a>
        <a href="?tipo=playa"        class="chip <?php echo $filtro_tipo==='playa'?'on':''; ?>">🏖 Playa / Río</a>
        <a href="?tipo=parque"       class="chip <?php echo $filtro_tipo==='parque'?'on':''; ?>">🌳 Parque natural</a>
        <a href="?tipo=histórico"    class="chip <?php echo $filtro_tipo==='histórico'?'on':''; ?>">🏛 Histórico / Museo</a>
        <a href="?tipo=religioso"    class="chip <?php echo $filtro_tipo==='religioso'?'on':''; ?>">⛪ Religioso</a>
        <a href="?tipo=montaña"      class="chip <?php echo $filtro_tipo==='montaña'?'on':''; ?>">⛰ Montaña / Mirador</a>
        <a href="?tipo=gastronómico" class="chip <?php echo $filtro_tipo==='gastronómico'?'on':''; ?>">🍽 Gastronómico</a>
    </div>

    <div class="sort-row">
        <div class="sort-info">Mostrando <strong id="showing">—</strong> sitios turísticos disponibles</div>
        <select class="sort-sel" id="sortSel" onchange="sortSitios(this.value)">
            <option value="nombre">Nombre A-Z</option>
            <option value="cal">Mejor calificación</option>
            <option value="precio_asc">Precio: menor a mayor</option>
            <option value="gratis">Solo gratuitos</option>
        </select>
    </div>

    <div class="sitios-grid" id="sitiosGrid"></div>
    <div class="pager" id="pager"></div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="modalRes" onclick="if(event.target===this)cerrarModal()">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle">Reseñas</h3>
            <button class="modal-close" onclick="cerrarModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="f-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></div>
            <p style="font-size:12px;line-height:1.7;">Plataforma oficial de turismo de la Secretaría de Turismo de Girardot, Cundinamarca.</p>
            <div style="display:flex;gap:7px;margin-top:12px;">
                <div style="width:9px;height:9px;border-radius:50%;background:#e74c3c;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#F5A623;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#27AE60;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#2980b9;"></div>
            </div>
        </div>
        <div>
            <div class="f-title">Explorar</div>
            <ul class="f-links">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="hoteles.php">Hoteles</a></li>
                <li><a href="sitios_turisticos.php" class="current">Sitios Turísticos</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="transporte.php">Transporte</a></li>
            </ul>
        </div>
        <div>
            <div class="f-title">Contacto</div>
            <ul class="f-links">
                <li><a href="#"><i class="fas fa-map-marker-alt"></i> Girardot, Cundinamarca</a></li>
                <li><a href="tel:+5718310000"><i class="fas fa-phone"></i> +57 (1) 831 0000</a></li>
                <li><a href="mailto:turismo@girardot.gov.co"><i class="fas fa-envelope"></i> turismo@girardot.gov.co</a></li>
            </ul>
        </div>
        <div>
            <div class="f-title"><?php echo $es_usuario ? 'Mi cuenta' : 'Modo invitado'; ?></div>
            <?php if ($es_usuario): ?>
            <ul class="f-links"><li><a href="../perfil/index.php">Mi perfil</a></li><li><a href="../perfil/logout.php">Cerrar sesión</a></li></ul>
            <?php else: ?>
            <p style="font-size:12px;line-height:1.7;">Explorando sitios turísticos como invitado. Crea una cuenta para guardar favoritos.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Yakü · Secretaría de Turismo de Girardot</span>
        <span>Plataforma oficial de turismo</span>
    </div>
</footer>

<script>
var POR_PAG   = 3;
var pagActual = 1;
var esusuario = <?php echo $es_usuario?'true':'false'; ?>;
var sitios    = <?php echo json_encode($sitios_filtrados, JSON_UNESCAPED_UNICODE); ?>;

var tipoCfg = {
    'parque':      {bg:'linear-gradient(135deg,#1a5c36,#0e4a22)',icon:'🌳',badge:'#27AE60'},
    'playa':       {bg:'linear-gradient(135deg,#1a3a5c,#0e3a6e)',icon:'🏖',badge:'#2980b9'},
    'histórico':   {bg:'linear-gradient(135deg,#5c3a1a,#4a2a0e)',icon:'🏛',badge:'#e67e22'},
    'religioso':   {bg:'linear-gradient(135deg,#3a1a5c,#2a0e4a)',icon:'⛪',badge:'#8e44ad'},
    'cultural':    {bg:'linear-gradient(135deg,#5c1a3a,#4a0e2a)',icon:'🎭',badge:'#c0392b'},
    'gastronómico':{bg:'linear-gradient(135deg,#5c4a1a,#4a3a0e)',icon:'🍽',badge:'#F5A623'},
    'museo':       {bg:'linear-gradient(135deg,#1a3a5c,#0e2a4a)',icon:'🏛',badge:'#2980b9'},
    'montaña':     {bg:'linear-gradient(135deg,#2a4a1a,#1a3a0e)',icon:'⛰',badge:'#27AE60'},
};

function cfg(tipo) { return tipoCfg[tipo] || {bg:'linear-gradient(135deg,#1a3a2a,#0e4a22)',icon:'📍',badge:'#27AE60'}; }

function estrellas(n) {
    var s=''; for(var i=1;i<=5;i++) s+='<i class="fas fa-star'+(i<=n?'':' empty')+'"></i>'; return s;
}

function renderGrid() {
    var ini = (pagActual-1)*POR_PAG;
    var fin = ini+POR_PAG;
    var pag = sitios.slice(ini,fin);
    var grid = document.getElementById('sitiosGrid');

    document.getElementById('showing').textContent = sitios.length;

    var cols=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
    grid.innerHTML = pag.map(function(s) {
        var c   = cfg(s.tipo);
        var img = s.imagen && s.imagen!=='sitio_default.jpg'
            ? '<img src="../uploads/'+s.imagen+'" alt="'+s.nombre+'" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;" onerror="this.style.display=\'none\'">'
            : '';
        var precio = (s.costo_entrada>0)
            ? '$'+parseInt(s.costo_entrada).toLocaleString('es-CO')
            : '<span class="sitio-precio gratis">Entrada libre</span>';
        var horario = s.horario ? '<div class="sitio-horario"><i class="fas fa-clock"></i>'+s.horario+'</div>' : '';
        var favCls  = s.es_fav?'active':'';
        var favIco  = s.es_fav?'fa-solid fa-heart':'fa-regular fa-heart';

        return '<div class="sitio-card">'
            +'<div class="sitio-card-img" style="background:'+c.bg+';">'
            + img
            +'<span style="position:relative;z-index:1;font-size:44px;">'+c.icon+'</span>'
            +'<div class="badge-abierto">● Abierto</div>'
            +(s.tipo?'<div class="badge-tipo-card" style="background:'+c.badge+'">'+s.tipo.charAt(0).toUpperCase()+s.tipo.slice(1)+'</div>':'')
            +'<div class="fav-wrap"><button class="fav-btn '+favCls+'" onclick="toggleFav(this,'+s.id+')" title="Favorito"><i class="'+favIco+'"></i></button></div>'
            +'</div>'
            +'<div class="sitio-card-body">'
            +'<div class="sitio-name">'+s.nombre+'</div>'
            +'<div class="sitio-loc"><i class="fas fa-map-marker-alt"></i>'+s.ciudad+', Girardot</div>'
            +'<div class="sitio-stars">'+estrellas(Math.round(s.prom_cal))+'<span class="cal">'+s.prom_cal+' · '+s.total_resenas+' reseñas</span></div>'
            + horario
            +'<div class="sitio-precio">'+(s.costo_entrada>0?'$'+parseInt(s.costo_entrada).toLocaleString('es-CO'):'Gratis')+'</div>'
            +'<div class="sitio-desc">'+(s.descripcion||'Sitio turístico en Girardot.')+'</div>'
            +'</div>'
            +'<div class="sitio-card-footer">'
            +'<a href="sitio_detalle.php?id='+s.id+'" class="btn-det"><i class="fas fa-eye"></i> Ver detalles</a>'
            +'<button class="btn-res" onclick="verResenas('+s.id+',\''+s.nombre+'\')"><i class="fas fa-star"></i> Reseñas</button>'
            +'</div>'
            +'</div>';
    }).join('');

    renderPager();
}

function renderPager() {
    var total = Math.ceil(sitios.length/POR_PAG);
    var p = document.getElementById('pager');
    var h = '<button class="pg-btn" onclick="irPag('+(pagActual-1)+')" '+(pagActual===1?'disabled':'')+'>← Anterior</button>';
    for (var i=1;i<=total;i++) h+='<button class="pg-btn'+(i===pagActual?' active':'')+'" onclick="irPag('+i+')">'+i+'</button>';
    h+='<button class="pg-btn" onclick="irPag('+(pagActual+1)+')" '+(pagActual===total?'disabled':'')+'>Siguiente →</button>';
    p.innerHTML=h;
}

function irPag(p) {
    var t=Math.ceil(sitios.length/POR_PAG);
    if(p<1||p>t) return;
    pagActual=p; renderGrid();
    window.scrollTo({top:0,behavior:'smooth'});
}

function toggleFav(btn,sid) {
    if (!esusuario) { alert('Inicia sesión para guardar favoritos.'); return; }
    var fd=new FormData(); fd.append('accion_fav','1'); fd.append('sitio_id',sid);
    fetch('sitios_turisticos.php',{method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        if(d.ok){ btn.classList.toggle('active',d.fav); btn.querySelector('i').className=d.fav?'fa-solid fa-heart':'fa-regular fa-heart'; sitios.forEach(function(s){if(s.id==sid) s.es_fav=d.fav;}); }
    });
}

function verResenas(sid,nombre) {
    document.getElementById('modalTitle').textContent='Reseñas · '+nombre;
    document.getElementById('modalBody').innerHTML='<div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';
    document.getElementById('modalRes').classList.add('open');
    fetch('get_resenas.php?tipo=sitio&id='+sid)
    .then(function(r){return r.json();})
    .then(function(data){
        if(!data.length){document.getElementById('modalBody').innerHTML='<div class="resena-empty">Sin reseñas aún.</div>';return;}
        var cols=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
        document.getElementById('modalBody').innerHTML=data.map(function(r){
            var ini=(r.nombre_usuario||'U').substring(0,2).toUpperCase();
            var col=cols[Math.abs((r.nombre_usuario||'U').charCodeAt(0))%cols.length];
            var fecha=new Date(r.fecha).toLocaleDateString('es-CO',{year:'numeric',month:'short',day:'numeric'});
            var stars=''; for(var i=1;i<=5;i++) stars+='<i class="fas fa-star'+(i<=r.calificacion?'':' empty')+'"></i>';
            return '<div class="resena-item"><div class="resena-head"><div class="resena-av" style="background:'+col+'">'+ini+'</div><div><div class="resena-uname">'+(r.nombre_usuario||'Usuario')+'</div><div class="resena-fecha">'+fecha+'</div></div></div><div class="resena-stars">'+stars+'</div><div class="resena-txt">"'+(r.comentario||'')+'"</div></div>';
        }).join('');
    });
}
function cerrarModal(){document.getElementById('modalRes').classList.remove('open');}
function sortSitios(o){
    sitios.sort(function(a,b){
        if(o==='cal') return (b.prom_cal||0)-(a.prom_cal||0);
        if(o==='precio_asc') return (a.costo_entrada||0)-(b.costo_entrada||0);
        if(o==='gratis') return (a.costo_entrada||0)-(b.costo_entrada||0);
        return a.nombre.localeCompare(b.nombre,'es');
    });
    pagActual=1; renderGrid();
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
