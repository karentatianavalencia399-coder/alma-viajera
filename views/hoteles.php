<?php
session_start();
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Resena.php';

$db   = new Database();
$conn = $db->getConnection();

$hotelModel  = new Hotel();
$resenaModel = new Resena();

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

// ── Manejar favoritos AJAX ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_fav'])) {
    header('Content-Type: application/json');
    if (!$usuario_id) { echo json_encode(['ok'=>false,'msg'=>'Inicia sesión']); exit; }
    $hid = (int)($_POST['hotel_id'] ?? 0);
    // Check if already fav
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='hotel' AND referencia_id=:h");
        $chk->execute([':u'=>$usuario_id,':h'=>$hid]);
        if ($chk->fetch()) {
            $conn->prepare("DELETE FROM favoritos WHERE usuario_id=:u AND tipo='hotel' AND referencia_id=:h")->execute([':u'=>$usuario_id,':h'=>$hid]);
            echo json_encode(['ok'=>true,'fav'=>false]);
        } else {
            $conn->prepare("INSERT INTO favoritos (usuario_id,tipo,referencia_id) VALUES (:u,'hotel',:h)")->execute([':u'=>$usuario_id,':h'=>$hid]);
            echo json_encode(['ok'=>true,'fav'=>true]);
        }
    } catch(PDOException $e) {
        echo json_encode(['ok'=>false,'msg'=>'Ejecuta primero el SQL de favoritos.']);
    }
    exit;
}

// ── Cargar hoteles con estadísticas ──
$hoteles = $hotelModel->getAll(['estado'=>'activo']);
$total   = count($hoteles);

// Obtener favoritos del usuario (tabla puede no existir aún)
$favs = [];
if ($usuario_id) {
    try {
        $fstmt = $conn->prepare("SELECT referencia_id FROM favoritos WHERE usuario_id=:u AND tipo='hotel'");
        $fstmt->execute([':u'=>$usuario_id]);
        $favs = array_column($fstmt->fetchAll(PDO::FETCH_ASSOC), 'referencia_id');
    } catch(PDOException $e) { $favs = []; }
}

// Calcular calificación promedio por hotel
foreach ($hoteles as &$h) {
    $rStmt = $conn->prepare("SELECT AVG(calificacion) as prom, COUNT(*) as total FROM resenas WHERE tipo='hotel' AND referencia_id=:id AND aprobada=1");
    $rStmt->execute([':id'=>$h['id']]);
    $r = $rStmt->fetch(PDO::FETCH_ASSOC);
    $h['prom_cal']    = round($r['prom'] ?? 0, 1);
    $h['total_resenas'] = (int)($r['total'] ?? 0);
    $h['es_fav']      = in_array($h['id'], $favs);
}
unset($h);

// Filtros GET
$filtro_cat    = $_GET['cat']    ?? '';
$filtro_buscar = trim($_GET['q'] ?? '');
$filtro_serv   = $_GET['serv']   ?? '';
$orden         = $_GET['orden']  ?? 'nombre';

// Aplicar filtros
$hoteles_filtrados = array_filter($hoteles, function($h) use ($filtro_cat, $filtro_buscar, $filtro_serv) {
    if ($filtro_cat && stripos($h['categoria'] ?? '', $filtro_cat) === false) return false;
    if ($filtro_buscar && stripos($h['nombre'].' '.($h['ciudad']??'').' '.($h['descripcion']??''), $filtro_buscar) === false) return false;
    if ($filtro_serv && stripos($h['servicios'] ?? '', $filtro_serv) === false) return false;
    return true;
});

// Ordenar
usort($hoteles_filtrados, function($a, $b) use ($orden) {
    if ($orden === 'precio_asc')  return ($a['precio_noche']??0) <=> ($b['precio_noche']??0);
    if ($orden === 'precio_desc') return ($b['precio_noche']??0) <=> ($a['precio_noche']??0);
    if ($orden === 'cal')         return ($b['prom_cal']??0)     <=> ($a['prom_cal']??0);
    return strcasecmp($a['nombre'], $b['nombre']);
});
$hoteles_filtrados = array_values($hoteles_filtrados);
$total_filtrado    = count($hoteles_filtrados);

// Paginación JS-side (enviamos todos, JS pagina)
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Hoteles · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}

/* NAV */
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
.hero{background:linear-gradient(160deg,#0F1923 0%,#1a3a2a 70%,#0e4a22 100%);padding:48px 32px 40px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:400px;height:400px;border-radius:50%;background:rgba(39,174,96,0.07);top:-80px;right:-80px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#F5A623;text-transform:uppercase;margin-bottom:10px;}
.hero-h1{font-size:32px;font-weight:700;color:#fff;margin-bottom:10px;}
.hero-p{font-size:14px;color:rgba(255,255,255,0.65);margin-bottom:24px;max-width:520px;}

/* BARRA DE FILTROS */
.filtros-bar{background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:16px 20px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;}
.filt-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:140px;}
.filt-label{font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.5);}
.filt-select,.filt-input{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.15);border-radius:8px;color:#fff;padding:8px 12px;font-size:13px;font-family:inherit;outline:none;transition:border-color .2s;}
.filt-select:focus,.filt-input:focus{border-color:#27AE60;}
.filt-select option{background:#1a2e22;color:#fff;}
.filt-input::placeholder{color:rgba(255,255,255,0.4);}
.filt-btn{padding:9px 20px;background:#27AE60;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px;transition:background .2s;white-space:nowrap;}
.filt-btn:hover{background:#1e8a4a;}

/* INFO BAR */
.info-bar{display:flex;align-items:center;gap:16px;margin-top:14px;flex-wrap:wrap;}
.info-dot{display:flex;align-items:center;gap:6px;font-size:12px;color:rgba(255,255,255,0.6);}
.info-dot::before{content:'';width:8px;height:8px;border-radius:50%;background:#27AE60;display:inline-block;}

/* CONTENT */
.content{max-width:1100px;margin:0 auto;padding:28px 32px;}

/* CHIPS FILTRO */
.chips-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;align-items:center;}
.chip{padding:7px 16px;border-radius:20px;border:1.5px solid #d8e8de;background:#fff;font-size:13px;font-weight:500;color:#3D5A47;cursor:pointer;transition:all .15s;display:flex;align-items:center;gap:6px;}
.chip:hover,.chip.on{background:#27AE60;border-color:#27AE60;color:#fff;}
.chip i{font-size:12px;}

/* SORT + COUNT */
.sort-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.sort-count{font-size:14px;color:#6B8A75;}
.sort-count strong{color:#0D2B1B;}
.sort-select{padding:8px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1a2e22;outline:none;cursor:pointer;}

/* GRID HOTELES */
.hoteles-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
@media(max-width:900px){.hoteles-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.hoteles-grid{grid-template-columns:1fr;}}

/* CARD */
.hotel-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .15s;display:flex;flex-direction:column;}
.hotel-card:hover{box-shadow:0 8px 28px rgba(0,0,0,0.1);transform:translateY(-3px);}

.hotel-card-img{position:relative;height:160px;background:linear-gradient(135deg,#1a3a2a,#0e4a22);display:flex;align-items:center;justify-content:center;overflow:hidden;}
.hotel-card-img img{width:100%;height:100%;object-fit:cover;}
.hotel-card-img-placeholder{font-size:40px;color:rgba(255,255,255,0.3);}
.badge-disponible{position:absolute;top:10px;left:10px;background:#27AE60;color:#fff;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;display:flex;align-items:center;gap:4px;}
.badge-cat{position:absolute;top:10px;right:10px;background:rgba(0,0,0,0.5);color:#fff;font-size:10px;font-weight:600;padding:3px 8px;border-radius:20px;}
.badge-fav{position:absolute;bottom:10px;right:10px;}
.fav-btn{width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.9);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;color:#ccc;transition:all .2s;}
.fav-btn.active,.fav-btn:hover{color:#e74c3c;}

.hotel-card-body{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:6px;}
.hotel-name{font-size:15px;font-weight:700;color:#0D2B1B;line-height:1.3;}
.hotel-loc{font-size:12px;color:#6B8A75;display:flex;align-items:center;gap:5px;}
.hotel-stars{display:flex;align-items:center;gap:4px;}
.hotel-stars .fa-star{color:#F5A623;font-size:12px;}
.hotel-stars .fa-star.empty{color:#d8e8de;}
.hotel-stars .cal-num{font-size:12px;color:#6B8A75;margin-left:4px;}
.hotel-desc{font-size:12px;color:#3D5A47;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.hotel-price{font-size:16px;font-weight:700;color:#0D2B1B;margin-top:auto;}
.hotel-price small{font-size:11px;font-weight:400;color:#6B8A75;}

.hotel-card-footer{padding:10px 16px;border-top:1px solid #f0f5f2;display:flex;gap:8px;}
.btn-det{flex:1;padding:8px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:6px;border:1.5px solid #d8e8de;background:#fff;color:#3D5A47;text-decoration:none;transition:all .15s;}
.btn-det:hover{background:#f0f5f2;border-color:#27AE60;color:#27AE60;}
.btn-res{padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:5px;border:none;background:#27AE60;color:#fff;text-decoration:none;transition:background .15s;}
.btn-res:hover{background:#1e8a4a;}

/* MODAL RESEÑAS */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9000;display:none;align-items:center;justify-content:center;padding:20px;}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border-radius:14px;width:100%;max-width:540px;max-height:80vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.2);}
.modal-header{padding:18px 24px;border-bottom:1px solid #e0ece6;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:#fff;z-index:1;}
.modal-header h3{font-size:16px;font-weight:700;color:#0D2B1B;}
.modal-close{background:none;border:none;font-size:18px;color:#6B8A75;cursor:pointer;padding:4px 8px;border-radius:6px;}
.modal-close:hover{background:#f0f5f2;}
.modal-body{padding:20px 24px;}
.resena-item{padding:14px 0;border-bottom:1px solid #f0f5f2;}
.resena-item:last-child{border-bottom:none;}
.resena-head{display:flex;align-items:center;gap:10px;margin-bottom:8px;}
.resena-av{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0;}
.resena-uname{font-size:13px;font-weight:600;color:#0D2B1B;}
.resena-fecha{font-size:11px;color:#6B8A75;}
.resena-stars{display:flex;gap:3px;margin-bottom:6px;}
.resena-stars .fa-star{color:#F5A623;font-size:12px;}
.resena-txt{font-size:13px;color:#3D5A47;line-height:1.6;font-style:italic;}
.resena-empty{text-align:center;padding:40px;color:#6B8A75;}

/* Paginación */
.pager{display:flex;align-items:center;justify-content:center;gap:6px;padding:24px 0 8px;flex-wrap:wrap;}
.pg-btn{padding:8px 16px;border:1.5px solid #d8e8de;background:#fff;border-radius:8px;font-size:13px;font-weight:500;color:#3D5A47;cursor:pointer;font-family:inherit;transition:all .15s;}
.pg-btn:hover,.pg-btn.active{background:#0F1923;border-color:#0F1923;color:#fff;}
.pg-btn:disabled{opacity:.35;cursor:not-allowed;}

/* FOOTER */
.footer{background:#0F1923;color:rgba(255,255,255,0.6);padding:36px 32px 20px;}
.footer-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:28px;margin-bottom:28px;}
@media(max-width:700px){.footer-inner{grid-template-columns:1fr 1fr;}}
.footer-logo{font-size:15px;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin-bottom:8px;}
.footer-logo .sq{width:26px;height:26px;background:#27AE60;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:12px;}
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

<!-- NAV -->
<nav class="nav">
    <a href="../index.php" class="nav-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></a>
    <div class="nav-links">
        <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php" class="active"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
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

<!-- HERO + FILTROS -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-eyebrow"><i class="fas fa-hotel"></i> Alojamiento en Girardot</div>
        <h1 class="hero-h1">Hoteles & Alojamiento</h1>
        <p class="hero-p">Encuentra el lugar perfecto para tu estancia. Desde lujosos hoteles hasta acogedores alojamientos para disfrutar tu viaje en Girardot.</p>

        <form method="GET" action="" class="filtros-bar">
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-map-marker-alt"></i> Ubicación</div>
                <select name="ciudad" class="filt-select">
                    <option value="">Todas las ubicaciones</option>
                    <option value="Girardot" <?php echo ($_GET['ciudad']??'')==='Girardot'?'selected':''; ?>>Girardot</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-star"></i> Categoría</div>
                <select name="cat" class="filt-select">
                    <option value="">Todas las categorías</option>
                    <option value="5 estrellas" <?php echo $filtro_cat==='5 estrellas'?'selected':''; ?>>⭐⭐⭐⭐⭐ 5 estrellas</option>
                    <option value="4 estrellas" <?php echo $filtro_cat==='4 estrellas'?'selected':''; ?>>⭐⭐⭐⭐ 4 estrellas</option>
                    <option value="3 estrellas" <?php echo $filtro_cat==='3 estrellas'?'selected':''; ?>>⭐⭐⭐ 3 estrellas</option>
                    <option value="boutique"    <?php echo $filtro_cat==='boutique'?'selected':''; ?>>🏛 Boutique</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-search"></i> Buscar</div>
                <input type="text" name="q" class="filt-input" placeholder="Nombre del hotel..." value="<?php echo htmlspecialchars($filtro_buscar); ?>"/>
            </div>
            <button type="submit" class="filt-btn"><i class="fas fa-search"></i> Buscar hoteles</button>
        </form>

        <div class="info-bar">
            <div class="info-dot"><?php echo $total_filtrado; ?> hoteles disponibles</div>
            <div class="info-dot">Precios actualizados</div>
            <div class="info-dot">Girardot, Cundinamarca</div>
        </div>
    </div>
</section>

<!-- CONTENT -->
<div class="content">

    <!-- CHIPS -->
    <div class="chips-row">
        <span style="font-size:13px;font-weight:600;color:#6B8A75;margin-right:4px;">Filtrar:</span>
        <a href="hoteles.php" class="chip <?php echo !$filtro_cat && !$filtro_serv ? 'on' : ''; ?>">Todos</a>
        <a href="?cat=5+estrellas" class="chip <?php echo $filtro_cat==='5 estrellas'?'on':''; ?>"><i class="fas fa-star"></i> 5 estrellas</a>
        <a href="?cat=4+estrellas" class="chip <?php echo $filtro_cat==='4 estrellas'?'on':''; ?>"><i class="fas fa-star"></i> 4 estrellas</a>
        <a href="?cat=3+estrellas" class="chip <?php echo $filtro_cat==='3 estrellas'?'on':''; ?>"><i class="fas fa-star"></i> 3 estrellas</a>
        <a href="?serv=Piscina" class="chip <?php echo $filtro_serv==='Piscina'?'on':''; ?>"><i class="fas fa-swimming-pool"></i> Con piscina</a>
        <a href="?serv=WiFi" class="chip <?php echo $filtro_serv==='WiFi'?'on':''; ?>"><i class="fas fa-wifi"></i> WiFi</a>
    </div>

    <!-- SORT -->
    <div class="sort-row">
        <div class="sort-count">Mostrando <strong id="showing">—</strong> de <strong><?php echo $total_filtrado; ?></strong> hoteles</div>
        <select class="sort-select" id="sortSelect" onchange="sortHoteles(this.value)">
            <option value="nombre">Nombre A-Z</option>
            <option value="cal">Mejor calificación</option>
            <option value="precio_asc">Precio: menor a mayor</option>
            <option value="precio_desc">Precio: mayor a menor</option>
        </select>
    </div>

    <!-- GRID -->
    <div class="hoteles-grid" id="hotelesGrid"></div>

    <!-- PAGINACIÓN -->
    <div class="pager" id="pager"></div>
</div>

<!-- MODAL RESEÑAS -->
<div class="modal-overlay" id="modalResenas" onclick="if(event.target===this)cerrarModal()">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle">Reseñas</h3>
            <button class="modal-close" onclick="cerrarModal()"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="modalBody">
            <div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="footer-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></div>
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
                <li><a href="hoteles.php" class="current">Hoteles</a></li>
                <li><a href="sitios_turisticos.php">Sitios Turísticos</a></li>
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
            <ul class="f-links">
                <li><a href="../perfil/index.php">Mi perfil</a></li>
                <li><a href="../perfil/logout.php">Cerrar sesión</a></li>
            </ul>
            <?php else: ?>
            <p style="font-size:12px;line-height:1.7;">Estás explorando los hoteles como invitado. Crea una cuenta para guardar favoritos y acceder a descuentos.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Yakü · Secretaría de Turismo de Girardot</span>
        <span>Plataforma oficial de turismo</span>
    </div>
</footer>

<script>
var POR_PAG    = 3;
var pagActual  = 1;
var esusuario  = <?php echo $es_usuario ? 'true' : 'false'; ?>;
var resenasData = {};

// Datos PHP → JS
var hoteles = <?php echo json_encode(array_values($hoteles_filtrados), JSON_UNESCAPED_UNICODE); ?>;

function estrellas(n) {
    var s = '';
    for (var i=1; i<=5; i++) {
        s += '<i class="fas fa-star'+(i<=n?'':' empty')+'"></i>';
    }
    return s;
}

function renderGrid() {
    var inicio = (pagActual-1)*POR_PAG;
    var fin    = inicio + POR_PAG;
    var pagina = hoteles.slice(inicio, fin);
    var grid   = document.getElementById('hotelesGrid');

    document.getElementById('showing').textContent = Math.min(fin, hoteles.length) - inicio + ' ('+inicio+1+'-'+Math.min(fin,hoteles.length)+')';

    grid.innerHTML = pagina.map(function(h) {
        var precio = h.precio_noche > 0
            ? '$' + parseInt(h.precio_noche).toLocaleString('es-CO') + '<small>/noche</small>'
            : '<span style="color:#6B8A75;font-size:13px;">Precio a consultar</span>';
        var img = h.imagen && h.imagen !== 'hotel_default.jpg'
            ? '<img src="../uploads/'+h.imagen+'" alt="'+h.nombre+'" onerror="this.parentNode.innerHTML=\'<div class=hotel-card-img-placeholder><i class=fas fa-hotel></i></div>\'">'
            : '<div class="hotel-card-img-placeholder"><i class="fas fa-hotel"></i></div>';
        var favClass = h.es_fav ? 'active' : '';
        var favIcon  = h.es_fav ? 'fa-solid fa-heart' : 'fa-regular fa-heart';

        return '<div class="hotel-card">'
            +'<div class="hotel-card-img">'
            + img
            +'<div class="badge-disponible"><span style="width:6px;height:6px;border-radius:50%;background:#fff;display:inline-block;"></span> Disponible</div>'
            +(h.categoria ? '<div class="badge-cat">'+h.categoria+'</div>' : '')
            +'<div class="badge-fav"><button class="fav-btn '+favClass+'" onclick="toggleFav(this,'+h.id+')" title="Guardar favorito"><i class="'+favIcon+'"></i></button></div>'
            +'</div>'
            +'<div class="hotel-card-body">'
            +'<div class="hotel-name">'+h.nombre+'</div>'
            +'<div class="hotel-loc"><i class="fas fa-map-marker-alt"></i>'+h.ciudad+', Cundinamarca</div>'
            +'<div class="hotel-stars">'+estrellas(Math.round(h.prom_cal))+'<span class="cal-num">'+h.prom_cal+' ('+h.total_resenas+' reseñas)</span></div>'
            +'<div class="hotel-desc">'+(h.descripcion || 'Hotel en Girardot.')+'</div>'
            +'<div class="hotel-price">'+precio+'</div>'
            +'</div>'
            +'<div class="hotel-card-footer">'
            +'<a href="hotel_detalle.php?id='+h.id+'" class="btn-det"><i class="fas fa-eye"></i> Ver detalles</a>'
            +'<button class="btn-res" onclick="verResenas('+h.id+',\''+h.nombre+'\')"><i class="fas fa-star"></i> Reseñas</button>'
            +'</div>'
            +'</div>';
    }).join('');

    renderPager();
}

function renderPager() {
    var total   = Math.ceil(hoteles.length / POR_PAG);
    var pager   = document.getElementById('pager');
    var html    = '';

    html += '<button class="pg-btn" onclick="irPag('+(pagActual-1)+')" '+(pagActual===1?'disabled':'')+'>← Anterior</button>';
    for (var p=1; p<=total; p++) {
        html += '<button class="pg-btn'+(p===pagActual?' active':'')+'" onclick="irPag('+p+')">'+p+'</button>';
    }
    html += '<button class="pg-btn" onclick="irPag('+(pagActual+1)+')" '+(pagActual===total?'disabled':'')+'>Siguiente →</button>';
    pager.innerHTML = html;
}

function irPag(p) {
    var total = Math.ceil(hoteles.length / POR_PAG);
    if (p<1 || p>total) return;
    pagActual = p;
    renderGrid();
    window.scrollTo({top:0,behavior:'smooth'});
}

function toggleFav(btn, hid) {
    if (!esusuario) {
        alert('Inicia sesión para guardar favoritos.');
        return;
    }
    var fd = new FormData();
    fd.append('accion_fav','1');
    fd.append('hotel_id', hid);
    fetch('hoteles.php', {method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        if (d.ok) {
            btn.classList.toggle('active', d.fav);
            btn.querySelector('i').className = d.fav ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
            // Update data
            hoteles.forEach(function(h){ if(h.id==hid) h.es_fav = d.fav; });
        }
    });
}

function verResenas(hid, nombre) {
    document.getElementById('modalTitle').textContent = 'Reseñas · '+nombre;
    document.getElementById('modalBody').innerHTML = '<div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando reseñas...</div>';
    document.getElementById('modalResenas').classList.add('open');

    fetch('get_resenas.php?tipo=hotel&id='+hid)
    .then(function(r){return r.json();})
    .then(function(data){
        if (!data.length) {
            document.getElementById('modalBody').innerHTML = '<div class="resena-empty"><i class="fas fa-star" style="font-size:36px;color:#d8e8de;display:block;margin-bottom:12px;"></i>Sin reseñas aún.</div>';
            return;
        }
        var cols=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
        document.getElementById('modalBody').innerHTML = data.map(function(r){
            var ini = (r.nombre_usuario||'U').substring(0,2).toUpperCase();
            var col = cols[Math.abs(r.nombre_usuario.charCodeAt(0)) % cols.length];
            var fecha = new Date(r.fecha).toLocaleDateString('es-CO',{year:'numeric',month:'short',day:'numeric'});
            return '<div class="resena-item">'
                +'<div class="resena-head">'
                +'<div class="resena-av" style="background:'+col+'">'+ini+'</div>'
                +'<div><div class="resena-uname">'+(r.nombre_usuario||'Usuario')+'</div><div class="resena-fecha">'+fecha+'</div></div>'
                +'</div>'
                +'<div class="resena-stars">'+estrellas(r.calificacion)+'</div>'
                +'<div class="resena-txt">"'+(r.comentario||'')+'"</div>'
                +'</div>';
        }).join('');
    })
    .catch(function(){ document.getElementById('modalBody').innerHTML = '<div class="resena-empty">Error al cargar reseñas.</div>'; });
}

function cerrarModal() {
    document.getElementById('modalResenas').classList.remove('open');
}

function sortHoteles(orden) {
    hoteles.sort(function(a,b){
        if (orden==='cal')          return (b.prom_cal||0)-(a.prom_cal||0);
        if (orden==='precio_asc')   return (a.precio_noche||0)-(b.precio_noche||0);
        if (orden==='precio_desc')  return (b.precio_noche||0)-(a.precio_noche||0);
        return a.nombre.localeCompare(b.nombre,'es');
    });
    pagActual = 1;
    renderGrid();
}

// Iniciar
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
