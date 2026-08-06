<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Emprendimiento.php';

$db   = new Database();
$conn = $db->getConnection();
$model = new Emprendimiento();
$cats  = Emprendimiento::CATEGORIAS;

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

// ── Favoritos AJAX ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_fav'])) {
    header('Content-Type: application/json');
    if (!$usuario_id) { echo json_encode(['ok'=>false]); exit; }
    $eid = (int)($_POST['emp_id'] ?? 0);
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='hotel' AND referencia_id=:e");
        $chk->execute([':u'=>$usuario_id,':e'=>$eid]);
        if ($chk->fetch()) {
            $conn->prepare("DELETE FROM favoritos WHERE usuario_id=:u AND tipo='hotel' AND referencia_id=:e")->execute([':u'=>$usuario_id,':e'=>$eid]);
            echo json_encode(['ok'=>true,'fav'=>false]);
        } else {
            $conn->prepare("INSERT INTO favoritos (usuario_id,tipo,referencia_id) VALUES (:u,'hotel',:e)")->execute([':u'=>$usuario_id,':e'=>$eid]);
            echo json_encode(['ok'=>true,'fav'=>true]);
        }
    } catch(PDOException $e) { echo json_encode(['ok'=>false]); }
    exit;
}

// Filtros
$filtro_cat    = $_GET['cat'] ?? '';
$filtro_buscar = trim($_GET['q'] ?? '');
$emprendimientos = $model->getAll(['categoria'=>$filtro_cat,'q'=>$filtro_buscar]);

// Estadísticas
$total = count($emprendimientos);
try {
    $total_cats = $conn->query("SELECT COUNT(DISTINCT categoria) FROM emprendimientos WHERE estado='activo'")->fetchColumn();
    $total_resenas = $conn->query("SELECT COUNT(*) FROM resenas WHERE tipo='hotel' AND aprobada=1")->fetchColumn();
} catch(PDOException $e) { $total_cats = count($cats); $total_resenas = 0; }

// Calificaciones
foreach ($emprendimientos as &$em) {
    try {
        $r = $conn->prepare("SELECT AVG(calificacion) as prom, COUNT(*) as total FROM resenas WHERE tipo='hotel' AND referencia_id=:id AND aprobada=1");
        $r->execute([':id'=>$em['id']]);
        $rd = $r->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) { $rd = ['prom'=>0,'total'=>0]; }
    $em['prom_cal']     = round($rd['prom'] ?? 0, 1);
    $em['total_resenas']= (int)($rd['total'] ?? 0);
}
unset($em);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Emprendimientos · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}
/* NAV */
.nav{background:#0F1923;display:flex;align-items:center;justify-content:space-between;padding:0 32px;height:56px;position:sticky;top:0;z-index:100;}
.nav-logo{display:flex;align-items:center;gap:10px;color:#fff;font-weight:700;font-size:15px;text-decoration:none;}
.nav-logo .sq{width:32px;height:32px;background:#27AE60;border-radius:8px;display:flex;align-items:center;justify-content:center;}
.nav-links{display:flex;gap:3px;}
.nav-links a{padding:6px 11px;border-radius:6px;color:rgba(255,255,255,0.65);font-size:12px;font-weight:500;text-decoration:none;transition:all .15s;}
.nav-links a:hover{background:rgba(255,255,255,0.08);color:#fff;}
.nav-links a.active{background:rgba(245,166,35,0.2);color:#F5A623;}
.nav-links a.emerg{color:#e74c3c;}
.nav-right{display:flex;align-items:center;gap:10px;}
.nav-btn{padding:7px 14px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s;}
.nav-btn.outline{border:1.5px solid rgba(255,255,255,0.2);color:#fff;}
.nav-btn.outline:hover{border-color:#27AE60;color:#27AE60;}
.nav-btn.solid{background:#27AE60;color:#fff;}
/* HERO */
.hero{background:linear-gradient(160deg,#0F1923 0%,#1a3a2a 50%,#27AE60 100%);padding:44px 32px 36px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:350px;height:350px;border-radius:50%;background:rgba(255,255,255,0.04);bottom:-60px;right:-60px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#F5A623;text-transform:uppercase;margin-bottom:10px;}
.hero-h1{font-size:30px;font-weight:700;color:#fff;margin-bottom:8px;}
.hero-p{font-size:13px;color:rgba(255,255,255,0.7);margin-bottom:24px;max-width:500px;line-height:1.6;}
/* Stats hero */
.hero-stats{display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;}
.hstat{background:rgba(0,0,0,0.25);border:1px solid rgba(255,255,255,0.12);border-radius:10px;padding:14px 20px;text-align:center;min-width:120px;}
.hstat .num{font-size:28px;font-weight:700;color:#F5A623;}
.hstat .lbl{font-size:9px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:rgba(255,255,255,0.5);margin-top:3px;}
/* Filtros */
.filtros-bar{background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:14px 18px;display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;}
.filt-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:140px;}
.filt-label{font-size:9px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.5);}
.filt-inp,.filt-sel{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.18);border-radius:8px;color:#fff;padding:9px 12px;font-size:13px;font-family:inherit;outline:none;}
.filt-sel option{background:#1a3a2a;}
.filt-inp::placeholder{color:rgba(255,255,255,0.4);}
.filt-btns{display:flex;gap:8px;}
.filt-btn{padding:9px 18px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px;transition:all .2s;}
.filt-btn.primary{background:#F5A623;color:#0F1923;border:none;}
.filt-btn.primary:hover{background:#e09000;}
.filt-btn.secondary{background:transparent;border:1.5px solid rgba(255,255,255,0.3);color:#fff;}
.filt-btn.secondary:hover{background:rgba(255,255,255,0.1);}
/* CONTENT */
.content{max-width:1100px;margin:0 auto;padding:24px 32px;}
/* Chips */
.chips-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;align-items:center;overflow-x:auto;padding-bottom:4px;}
.chip{padding:7px 14px;border-radius:20px;border:1.5px solid #d8e8de;background:#fff;font-size:12px;font-weight:600;color:#3D5A47;cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;gap:5px;white-space:nowrap;}
.chip:hover,.chip.on{background:#F5A623;border-color:#F5A623;color:#0F1923;}
/* Sort row */
.sort-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.sort-info{font-size:14px;color:#6B8A75;}.sort-info strong{color:#0D2B1B;}
.sort-sel{padding:8px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1a2e22;outline:none;cursor:pointer;min-width:160px;}
/* GRID */
.emp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
@media(max-width:900px){.emp-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.emp-grid{grid-template-columns:1fr;}}
/* CARD */
.emp-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .15s;display:flex;flex-direction:column;}
.emp-card:hover{box-shadow:0 8px 28px rgba(0,0,0,0.1);transform:translateY(-3px);}
.emp-card-img{position:relative;height:155px;display:flex;align-items:center;justify-content:center;font-size:50px;overflow:hidden;}
.emp-card-img img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;}
.badge-activo{position:absolute;top:10px;left:10px;background:#27AE60;color:#fff;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;display:flex;align-items:center;gap:4px;}
.badge-mv{position:absolute;bottom:10px;left:10px;background:#F5A623;color:#0F1923;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;}
.badge-cat{position:absolute;top:10px;right:10px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;color:#fff;}
.fav-wrap{position:absolute;bottom:10px;right:10px;}
.fav-btn{width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,0.9);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;color:#ccc;transition:all .2s;}
.fav-btn.active,.fav-btn:hover{color:#e74c3c;}
.emp-card-body{padding:13px 16px;flex:1;display:flex;flex-direction:column;gap:5px;}
.emp-name{font-size:14px;font-weight:700;color:#0D2B1B;}
.emp-loc{font-size:12px;color:#6B8A75;display:flex;align-items:center;gap:4px;}
.emp-stars{display:flex;align-items:center;gap:3px;}
.emp-stars .fa-star{color:#F5A623;font-size:11px;}
.emp-stars .fa-star.empty{color:#d8e8de;}
.emp-stars .cal{font-size:11px;color:#6B8A75;margin-left:3px;}
.emp-desc{font-size:12px;color:#3D5A47;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.emp-precio{font-size:13px;font-weight:700;color:#0D2B1B;margin-top:auto;}
.emp-precio small{font-size:10px;font-weight:400;color:#6B8A75;}
.emp-card-footer{padding:10px 16px;border-top:1px solid #f0f5f2;display:flex;gap:8px;}
.btn-det{flex:1;padding:8px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:5px;border:1.5px solid #d8e8de;background:#fff;color:#3D5A47;text-decoration:none;transition:all .15s;}
.btn-det:hover{background:#f0f5f2;border-color:#F5A623;color:#e09000;}
.btn-res{padding:8px 12px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:5px;border:none;background:#F5A623;color:#0F1923;transition:all .15s;}
.btn-res:hover{background:#e09000;}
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
.resena-av{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;}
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
.f-links a:hover{color:#F5A623;}
.f-links a.current{color:#F5A623;font-weight:600;}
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
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Turismo</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emprendimientos.php" class="active"><i class="fas fa-store"></i> Emprendimientos</a>
        <a href="emergencias.php" class="emerg"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-right">
        <?php if ($es_usuario): ?>
            <span style="font-size:12px;color:rgba(255,255,255,0.6);"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?></span>
            <a href="../perfil/logout.php" class="nav-btn outline">Salir</a>
        <?php else: ?>
            <a href="../perfil/login.php" class="nav-btn outline">Iniciar sesión</a>
            <a href="../perfil/registro.php" class="nav-btn solid">Crear cuenta</a>
        <?php endif; ?>
    </div>
</nav>

<section class="hero">
    <div class="hero-inner">
        <div class="hero-eyebrow"><i class="fas fa-store"></i> Emprendimientos en Girardot</div>
        <h1 class="hero-h1">Emprendimientos & Negocios Locales</h1>
        <p class="hero-p">Descubre y apoya los negocios y emprendimientos locales de Girardot. Desde artesanías hasta gastronomía típica.</p>
        <div class="hero-stats">
            <div class="hstat"><div class="num"><?php echo $total; ?></div><div class="lbl">Emprendimientos<br>activos</div></div>
            <div class="hstat"><div class="num"><?php echo $total_cats; ?></div><div class="lbl">Categorías</div></div>
            <div class="hstat"><div class="num"><?php echo $total_resenas; ?></div><div class="lbl">Reseñas</div></div>
        </div>
        <form method="GET" action="" class="filtros-bar">
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-search"></i> Ciudad o nombre del emprendimiento</div>
                <input type="text" name="q" class="filt-inp" placeholder="Ej: Girardot, Artesanías, Café..." value="<?php echo htmlspecialchars($filtro_buscar); ?>"/>
            </div>
            <div class="filt-group" style="max-width:220px;">
                <div class="filt-label"><i class="fas fa-tag"></i> Categoría</div>
                <select name="cat" class="filt-sel">
                    <option value="">Todas las categorías</option>
                    <?php foreach($cats as $k=>$c): ?>
                    <option value="<?php echo $k; ?>" <?php echo $filtro_cat===$k?'selected':''; ?>><?php echo $c['emoji'].' '.$c['label']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filt-btns">
                <button type="submit" class="filt-btn primary"><i class="fas fa-search"></i> Buscar</button>
                <a href="emprendimientos.php" class="filt-btn secondary"><i class="fas fa-times"></i> Limpiar</a>
            </div>
        </form>
    </div>
</section>

<div class="content">
    <div class="chips-row">
        <span style="font-size:13px;font-weight:600;color:#6B8A75;margin-right:4px;">Filtrar:</span>
        <a href="emprendimientos.php" class="chip <?php echo !$filtro_cat?'on':''; ?>">🗺 Todos</a>
        <?php foreach($cats as $k=>$c): ?>
        <a href="?cat=<?php echo $k; ?>" class="chip <?php echo $filtro_cat===$k?'on':''; ?>"><?php echo $c['emoji'].' '.$c['label']; ?></a>
        <?php endforeach; ?>
    </div>
    <div class="sort-row">
        <div class="sort-info">Mostrando <strong><?php echo $total; ?> emprendimientos</strong></div>
        <select class="sort-sel" onchange="sortEmp(this.value)">
            <option value="nombre">Nombre A-Z</option>
            <option value="cal">Mejor calificación</option>
            <option value="precio_asc">Precio: menor a mayor</option>
            <option value="mv">Mejor valorados primero</option>
        </select>
    </div>
    <div class="emp-grid" id="empGrid"></div>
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
        <div><div class="f-title">Explorar</div><ul class="f-links"><li><a href="index.php">Inicio</a></li><li><a href="hoteles.php">Hoteles</a></li><li><a href="sitios_turisticos.php">Sitios Turísticos</a></li><li><a href="eventos.php">Eventos</a></li><li><a href="transporte.php">Transporte</a></li><li><a href="emprendimientos.php" class="current">Emprendimientos</a></li><li><a href="emergencias.php">Emergencias</a></li></ul></div>
        <div><div class="f-title">Contacto</div><ul class="f-links"><li><a href="#">Girardot, Cundinamarca</a></li><li><a href="tel:+5718310000">+57 (1) 831 0000</a></li><li><a href="mailto:turismo@girardot.gov.co">turismo@girardot.gov.co</a></li></ul></div>
        <div><div class="f-title"><?php echo $es_usuario?'Mi cuenta':'Modo invitado'; ?></div><?php if($es_usuario):?><ul class="f-links"><li><a href="../perfil/index.php">Mi perfil</a></li><li><a href="../perfil/logout.php">Cerrar sesión</a></li></ul><?php else:?><p style="font-size:12px;line-height:1.7;">Crea una cuenta para guardar favoritos y apoyar emprendimientos locales.</p><?php endif;?></div>
    </div>
    <div class="footer-bottom"><span>© 2026 Yakü · Secretaría de Turismo de Girardot</span><span>Plataforma oficial de turismo</span></div>
</footer>

<script>
var POR_PAG=3,pagActual=1,esusuario=<?php echo $es_usuario?'true':'false';?>;
var emps=<?php echo json_encode(array_values($emprendimientos),JSON_UNESCAPED_UNICODE);?>;
var catCfg=<?php echo json_encode(array_map(function($c){return ['bg'=>$c['bg'],'icon'=>$c['emoji'],'color'=>$c['color'],'label'=>$c['label']];}, $cats),JSON_UNESCAPED_UNICODE);?>;

function getCfg(cat){return catCfg[cat]||{bg:'linear-gradient(135deg,#1a3a2a,#0e4a22)',icon:'🏪',color:'#27AE60',label:cat};}
function estrellas(n){var s='';for(var i=1;i<=5;i++)s+='<i class="fas fa-star'+(i<=n?'':' empty')+'"></i>';return s;}

function renderGrid(){
    var ini=(pagActual-1)*POR_PAG,fin=ini+POR_PAG,pag=emps.slice(ini,fin);
    document.getElementById('empGrid').innerHTML=pag.map(function(em){
        var c=getCfg(em.categoria);
        var img=em.imagen?'<img src="../uploads/'+em.imagen+'" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;" onerror="this.style.display=\'none\'">':'';
        var precio=em.precio_desde>0?'Desde $'+parseInt(em.precio_desde).toLocaleString('es-CO')+'<small> COP</small>':'<span style="color:#27AE60;font-weight:600;">Gratuito</span>';
        return '<div class="emp-card">'
            +'<div class="emp-card-img" style="background:'+c.bg+';">'
            +img+'<span style="position:relative;z-index:1;font-size:48px;">'+c.icon+'</span>'
            +'<div class="badge-activo"><span style="width:6px;height:6px;border-radius:50%;background:#fff;display:inline-block;"></span> Activo</div>'
            +(em.mejor_valorado=='1'?'<div class="badge-mv">⭐ Mejor valorado</div>':'')
            +'<div class="badge-cat" style="background:'+c.color+'">'+c.label+'</div>'
            +'<div class="fav-wrap"><button class="fav-btn" onclick="toggleFav(this,'+em.id+')" title="Favorito"><i class="fa-regular fa-heart"></i></button></div>'
            +'</div>'
            +'<div class="emp-card-body">'
            +'<div class="emp-name">'+em.nombre+'</div>'
            +'<div class="emp-loc"><i class="fas fa-map-marker-alt"></i>'+em.ciudad+', Cundinamarca</div>'
            +'<div class="emp-stars">'+estrellas(Math.round(em.prom_cal))+'<span class="cal">'+em.prom_cal+' · '+em.total_resenas+' reseñas</span></div>'
            +'<div class="emp-desc">'+(em.descripcion||'Emprendimiento local en Girardot.')+'</div>'
            +'<div class="emp-precio">'+precio+'</div>'
            +'</div>'
            +'<div class="emp-card-footer">'
            +'<a href="emprendimiento_detalle.php?id='+em.id+'" class="btn-det"><i class="fas fa-eye"></i> Ver detalles</a>'
            +'<button class="btn-res" onclick="verResenas('+em.id+',\''+em.nombre+'\')"><i class="fas fa-star"></i> Reseñas</button>'
            +'</div></div>';
    }).join('');
    var t=Math.ceil(emps.length/POR_PAG),p=document.getElementById('pager');
    var h='<button class="pg-btn" onclick="irPag('+(pagActual-1)+')" '+(pagActual===1?'disabled':'')+'>← Anterior</button>';
    for(var i=1;i<=t;i++)h+='<button class="pg-btn'+(i===pagActual?' active':'')+'" onclick="irPag('+i+')">'+i+'</button>';
    h+='<button class="pg-btn" onclick="irPag('+(pagActual+1)+')" '+(pagActual===t||t===0?'disabled':'')+'>Siguiente →</button>';
    p.innerHTML=h;
}
function irPag(p){var t=Math.ceil(emps.length/POR_PAG);if(p<1||p>t)return;pagActual=p;renderGrid();window.scrollTo({top:0,behavior:'smooth'});}
function toggleFav(btn,eid){
    if(!esusuario){alert('Inicia sesión para guardar favoritos.');return;}
    var fd=new FormData();fd.append('accion_fav','1');fd.append('emp_id',eid);
    fetch('emprendimientos.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){if(d.ok){btn.classList.toggle('active',d.fav);btn.querySelector('i').className=d.fav?'fa-solid fa-heart':'fa-regular fa-heart';}});
}
function verResenas(id,nombre){
    document.getElementById('modalTitle').textContent='Reseñas · '+nombre;
    document.getElementById('modalBody').innerHTML='<div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';
    document.getElementById('modalRes').classList.add('open');
    fetch('get_resenas.php?tipo=hotel&id='+id).then(function(r){return r.json();}).then(function(data){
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
function sortEmp(o){
    emps.sort(function(a,b){
        if(o==='cal')return (b.prom_cal||0)-(a.prom_cal||0);
        if(o==='precio_asc')return (a.precio_desde||0)-(b.precio_desde||0);
        if(o==='mv')return (b.mejor_valorado||0)-(a.mejor_valorado||0);
        return (a.nombre||'').localeCompare(b.nombre||'','es');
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

</body>
</html>
