<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Evento.php';

$db   = new Database();
$conn = $db->getConnection();
$eventoModel = new Evento();

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

// ── Favoritos AJAX ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_fav'])) {
    header('Content-Type: application/json');
    if (!$usuario_id) { echo json_encode(['ok'=>false]); exit; }
    $eid = (int)($_POST['evento_id'] ?? 0);
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='evento' AND referencia_id=:e");
        $chk->execute([':u'=>$usuario_id,':e'=>$eid]);
        if ($chk->fetch()) {
            $conn->prepare("DELETE FROM favoritos WHERE usuario_id=:u AND tipo='evento' AND referencia_id=:e")->execute([':u'=>$usuario_id,':e'=>$eid]);
            echo json_encode(['ok'=>true,'fav'=>false]);
        } else {
            $conn->prepare("INSERT INTO favoritos (usuario_id,tipo,referencia_id) VALUES (:u,'evento',:e)")->execute([':u'=>$usuario_id,':e'=>$eid]);
            echo json_encode(['ok'=>true,'fav'=>true]);
        }
    } catch(PDOException $e) { echo json_encode(['ok'=>false]); }
    exit;
}

$eventos = $eventoModel->getAll(['estado'=>'activo']);

$favs = [];
if ($usuario_id) {
    try {
        $fs = $conn->prepare("SELECT referencia_id FROM favoritos WHERE usuario_id=:u AND tipo='evento'");
        $fs->execute([':u'=>$usuario_id]);
        $favs = array_column($fs->fetchAll(PDO::FETCH_ASSOC), 'referencia_id');
    } catch(PDOException $e) {}
}

foreach ($eventos as &$ev) {
    $r = $conn->prepare("SELECT AVG(calificacion) as prom, COUNT(*) as total FROM resenas WHERE tipo='evento' AND referencia_id=:id AND aprobada=1");
    $r->execute([':id'=>$ev['id']]);
    $rd = $r->fetch(PDO::FETCH_ASSOC);
    $ev['prom_cal']     = round($rd['prom'] ?? 0, 1);
    $ev['total_resenas']= (int)($rd['total'] ?? 0);
    $ev['es_fav']       = in_array($ev['id'], $favs);
}
unset($ev);

$filtro_cat    = $_GET['cat']  ?? '';
$filtro_buscar = trim($_GET['q'] ?? '');
$eventos_filtrados = array_filter($eventos, function($ev) use ($filtro_cat, $filtro_buscar) {
    if ($filtro_cat && stripos($ev['categoria']??'', $filtro_cat) === false) return false;
    if ($filtro_buscar && stripos(($ev['titulo']??'').($ev['descripcion']??'').($ev['ciudad']??''), $filtro_buscar) === false) return false;
    return true;
});
$eventos_filtrados = array_values($eventos_filtrados);
$total = count($eventos_filtrados);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Eventos · Yakü</title>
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
.hero{background:linear-gradient(160deg,#0e1a3d 0%,#1a2a6c 50%,#27AE60 100%);padding:48px 32px 40px;position:relative;overflow:hidden;}
.hero::before{content:'';position:absolute;width:350px;height:350px;border-radius:50%;background:rgba(255,255,255,0.04);bottom:-60px;right:-60px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;}
.hero-eyebrow{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#ffd166;text-transform:uppercase;margin-bottom:10px;}
.hero-h1{font-size:32px;font-weight:700;color:#fff;margin-bottom:10px;}
.hero-p{font-size:14px;color:rgba(255,255,255,0.75);margin-bottom:24px;max-width:540px;}
.filtros-bar{background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:16px 20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;}
.filt-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:130px;}
.filt-label{font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.55);}
.filt-sel,.filt-inp{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.18);border-radius:8px;color:#fff;padding:9px 12px;font-size:13px;font-family:inherit;outline:none;}
.filt-sel option{background:#1a2a6c;color:#fff;}
.filt-inp::placeholder{color:rgba(255,255,255,0.4);}
.filt-btn{padding:10px 20px;background:#ffd166;color:#1a2a6c;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px;white-space:nowrap;transition:all .2s;}
.filt-btn:hover{background:#fff;}
.chips-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;}
.chip{padding:7px 14px;border-radius:20px;border:1.5px solid rgba(255,255,255,0.2);background:transparent;font-size:12px;font-weight:600;color:rgba(255,255,255,0.8);cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;gap:5px;}
.chip:hover,.chip.on{background:#ffd166;border-color:#ffd166;color:#1a2a6c;}
.info-bar{display:flex;align-items:center;gap:16px;margin-top:14px;flex-wrap:wrap;}
.info-dot{display:flex;align-items:center;gap:6px;font-size:12px;color:rgba(255,255,255,0.7);}
.info-dot::before{content:'';width:8px;height:8px;border-radius:50%;background:#ffd166;display:inline-block;}
/* CONTENT */
.content{max-width:1100px;margin:0 auto;padding:24px 32px;}
.sort-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.sort-info{font-size:14px;color:#6B8A75;}
.sort-info strong{color:#0D2B1B;}
.sort-sel{padding:8px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;font-family:inherit;background:#fff;color:#1a2e22;outline:none;cursor:pointer;width:100%;max-width:260px;}
/* GRID */
.ev-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
@media(max-width:900px){.ev-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.ev-grid{grid-template-columns:1fr;}}
.ev-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .15s;display:flex;flex-direction:column;}
.ev-card:hover{box-shadow:0 8px 28px rgba(0,0,0,0.1);transform:translateY(-3px);}
.ev-card-img{position:relative;height:160px;display:flex;align-items:center;justify-content:center;font-size:52px;overflow:hidden;}
.ev-card-img img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0;}
.ev-date-badge{position:absolute;top:10px;left:10px;background:rgba(0,0,0,0.7);color:#fff;border-radius:8px;padding:6px 10px;text-align:center;line-height:1.1;}
.ev-date-badge .day{font-size:18px;font-weight:700;}
.ev-date-badge .mon{font-size:10px;font-weight:600;letter-spacing:0.1em;text-transform:uppercase;opacity:.8;}
.ev-cat-badge{position:absolute;top:10px;right:10px;font-size:10px;font-weight:700;padding:4px 10px;border-radius:20px;color:#fff;}
.fav-wrap{position:absolute;bottom:10px;right:10px;}
.fav-btn{width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.9);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:14px;color:#ccc;transition:all .2s;}
.fav-btn.active,.fav-btn:hover{color:#e74c3c;}
.ev-card-body{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:5px;}
.ev-name{font-size:15px;font-weight:700;color:#0D2B1B;}
.ev-loc{font-size:12px;color:#6B8A75;display:flex;align-items:center;gap:4px;}
.ev-stars{display:flex;align-items:center;gap:3px;}
.ev-stars .fa-star{color:#F5A623;font-size:12px;}
.ev-stars .fa-star.empty{color:#d8e8de;}
.ev-stars .cal{font-size:11px;color:#6B8A75;margin-left:3px;}
.ev-meta{font-size:11px;color:#3D5A47;display:flex;align-items:center;gap:5px;}
.ev-desc{font-size:12px;color:#3D5A47;line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.ev-card-footer{padding:10px 16px;border-top:1px solid #f0f5f2;display:flex;gap:8px;}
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
        <a href="eventos.php" class="active"><i class="fas fa-calendar-alt"></i> Eventos</a>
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
        <div class="hero-eyebrow"><i class="fas fa-calendar-alt"></i> Agenda cultural de Girardot</div>
        <h1 class="hero-h1">Eventos & Actividades</h1>
        <p class="hero-p">Descubre los mejores eventos, festivales y actividades culturales de Girardot. Música, gastronomía, deportes y mucho más.</p>
        <form method="GET" action="" class="filtros-bar">
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-map-marker-alt"></i> Ubicación</div>
                <select name="ciudad" class="filt-sel"><option value="">Todas las ubicaciones</option><option value="Girardot">Girardot</option></select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-tag"></i> Categoría</div>
                <select name="cat" class="filt-sel">
                    <option value="">Todas las categorías</option>
                    <option value="concierto"   <?php echo $filtro_cat==='concierto'?'selected':'';?>>🎵 Musical</option>
                    <option value="cultural"    <?php echo $filtro_cat==='cultural'?'selected':'';?>>🎭 Cultural / Artístico</option>
                    <option value="deportivo"   <?php echo $filtro_cat==='deportivo'?'selected':'';?>>🏆 Deportivo</option>
                    <option value="gastronomico"<?php echo $filtro_cat==='gastronomico'?'selected':'';?>>🍽 Gastronómico</option>
                    <option value="festival"    <?php echo $filtro_cat==='festival'?'selected':'';?>>🎉 Festival</option>
                    <option value="religioso"   <?php echo $filtro_cat==='religioso'?'selected':'';?>>⛪ Religioso</option>
                </select>
            </div>
            <div class="filt-group">
                <div class="filt-label"><i class="fas fa-calendar"></i> Fecha</div>
                <select name="fecha" class="filt-sel">
                    <option value="">Cualquier fecha</option>
                    <option value="hoy">Hoy</option>
                    <option value="semana">Esta semana</option>
                    <option value="mes">Este mes</option>
                </select>
            </div>
            <button type="submit" class="filt-btn"><i class="fas fa-search"></i> Buscar eventos</button>
        </form>
        <div class="chips-row">
            <a href="eventos.php" class="chip <?php echo !$filtro_cat?'on':''; ?>">🗓 Todos</a>
            <a href="?cat=concierto"    class="chip <?php echo $filtro_cat==='concierto'?'on':''; ?>">🎵 Musical</a>
            <a href="?cat=cultural"     class="chip <?php echo $filtro_cat==='cultural'?'on':''; ?>">🎭 Cultural / Artístico</a>
            <a href="?cat=deportivo"    class="chip <?php echo $filtro_cat==='deportivo'?'on':''; ?>">🏆 Deportivo</a>
            <a href="?cat=gastronomico" class="chip <?php echo $filtro_cat==='gastronomico'?'on':''; ?>">🍽 Gastronómico</a>
            <a href="?cat=religioso"    class="chip <?php echo $filtro_cat==='religioso'?'on':''; ?>">⛪ Religioso</a>
            <a href="?cat=festival"     class="chip <?php echo $filtro_cat==='festival'?'on':''; ?>">🎉 Familiar</a>
        </div>
        <div class="info-bar">
            <div class="info-dot"><?php echo $total; ?> eventos activos</div>
            <div class="info-dot">Próximos eventos este mes</div>
            <div class="info-dot">Girardot, Cundinamarca</div>
        </div>
    </div>
</section>

<div class="content">
    <div class="sort-row">
        <div class="sort-info">Mostrando <strong><?php echo $total; ?> eventos</strong> disponibles</div>
        <select class="sort-sel" onchange="sortEv(this.value)">
            <option value="fecha">Fecha más próxima</option>
            <option value="cal">Mejor calificación</option>
            <option value="nombre">Nombre A-Z</option>
            <option value="gratis">Solo gratuitos</option>
        </select>
    </div>
    <div class="ev-grid" id="evGrid"></div>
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
        <div><div class="f-title">Explorar</div><ul class="f-links"><li><a href="index.php">Inicio</a></li><li><a href="hoteles.php">Hoteles</a></li><li><a href="sitios_turisticos.php">Sitios Turísticos</a></li><li><a href="eventos.php" class="current">Eventos</a></li><li><a href="transporte.php">Transporte</a></li></ul></div>
        <div><div class="f-title">Contacto</div><ul class="f-links"><li><a href="#">Girardot, Cundinamarca</a></li><li><a href="tel:+5718310000">+57 (1) 831 0000</a></li><li><a href="mailto:turismo@girardot.gov.co">turismo@girardot.gov.co</a></li></ul></div>
        <div><div class="f-title"><?php echo $es_usuario?'Mi cuenta':'Modo invitado'; ?></div><?php if($es_usuario):?><ul class="f-links"><li><a href="../perfil/index.php">Mi perfil</a></li><li><a href="../perfil/logout.php">Cerrar sesión</a></li></ul><?php else:?><p style="font-size:12px;line-height:1.7;">Crea una cuenta para guardar favoritos y recibir notificaciones.</p><?php endif;?></div>
    </div>
    <div class="footer-bottom"><span>© 2026 Yakü · Secretaría de Turismo de Girardot</span><span>Plataforma oficial de turismo</span></div>
</footer>

<script>
var POR_PAG=3,pagActual=1,esusuario=<?php echo $es_usuario?'true':'false';?>;
var eventos=<?php echo json_encode($eventos_filtrados,JSON_UNESCAPED_UNICODE);?>;
var meses=['ENE','FEB','MAR','ABR','MAY','JUN','JUL','AGO','SEP','OCT','NOV','DIC'];
var catCfg={
    'concierto'   :{bg:'linear-gradient(135deg,#3a1a6c,#1a0a4a)',icon:'🎵',color:'#8e44ad'},
    'festival'    :{bg:'linear-gradient(135deg,#1a3a6c,#0a1a4a)',icon:'🎉',color:'#2980b9'},
    'deportivo'   :{bg:'linear-gradient(135deg,#6c1a1a,#4a0a0a)',icon:'🏆',color:'#e74c3c'},
    'cultural'    :{bg:'linear-gradient(135deg,#1a5c6c,#0a3a4a)',icon:'🎭',color:'#16a085'},
    'gastronomico':{bg:'linear-gradient(135deg,#1a5c36,#0a3a1a)',icon:'🍽',color:'#27AE60'},
    'feria'       :{bg:'linear-gradient(135deg,#6c3a1a,#4a1a0a)',icon:'🎪',color:'#e67e22'},
    'religioso'   :{bg:'linear-gradient(135deg,#3a1a5c,#1a0a3a)',icon:'⛪',color:'#9b59b6'},
    'exposicion'  :{bg:'linear-gradient(135deg,#1a3a5c,#0a1a3a)',icon:'🖼',color:'#2980b9'},
};
function getCfg(cat){return catCfg[cat]||{bg:'linear-gradient(135deg,#1a2a6c,#0a1a4a)',icon:'📅',color:'#3498db'};}
function estrellas(n){var s='';for(var i=1;i<=5;i++)s+='<i class="fas fa-star'+(i<=n?'':' empty')+'"></i>';return s;}

function renderGrid(){
    var ini=(pagActual-1)*POR_PAG,fin=ini+POR_PAG,pag=eventos.slice(ini,fin);
    var cols=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
    document.getElementById('evGrid').innerHTML=pag.map(function(ev){
        var c=getCfg(ev.categoria);
        var img=ev.imagen&&ev.imagen!='evento_default.jpg'?'<img src="../uploads/'+ev.imagen+'" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;" onerror="this.style.display=\'none\'">':'';
        var d=ev.fecha_evento?new Date(ev.fecha_evento):null;
        var dateBadge=d?'<div class="ev-date-badge"><div class="day">'+String(d.getDate()).padStart(2,'0')+'</div><div class="mon">'+meses[d.getMonth()]+'</div></div>':'';
        var favCls=ev.es_fav?'active':'';
        var favIco=ev.es_fav?'fa-solid fa-heart':'fa-regular fa-heart';
        var precio=ev.costo>0?'Entrada: $'+parseInt(ev.costo).toLocaleString('es-CO'):'Entrada: Gratis';
        var aforo=ev.capacidad?'· Aforo: '+ev.capacidad:'';
        var horario=ev.hora_inicio?'<div class="ev-meta"><i class="fas fa-clock"></i>'+(ev.fecha_evento?new Date(ev.fecha_evento).toLocaleDateString('es-CO',{day:'2-digit',month:'short'}):'')+(ev.hora_inicio?' · '+ev.hora_inicio.substring(0,5)+(ev.hora_fin?' – '+ev.hora_fin.substring(0,5):''):'')+'</div>':'';
        return '<div class="ev-card">'
            +'<div class="ev-card-img" style="background:'+c.bg+';">'
            +img+'<span style="position:relative;z-index:1;font-size:50px;">'+c.icon+'</span>'
            +dateBadge
            +(ev.categoria?'<div class="ev-cat-badge" style="background:'+c.color+'">'+ev.categoria.charAt(0).toUpperCase()+ev.categoria.slice(1)+'</div>':'')
            +'<div class="fav-wrap"><button class="fav-btn '+favCls+'" onclick="toggleFav(this,'+ev.id+')" title="Favorito"><i class="'+favIco+'"></i></button></div>'
            +'</div>'
            +'<div class="ev-card-body">'
            +'<div class="ev-name">'+ev.titulo+'</div>'
            +'<div class="ev-loc"><i class="fas fa-map-marker-alt"></i>'+(ev.ubicacion?ev.ubicacion+', ':'')+ev.ciudad+'</div>'
            +'<div class="ev-stars">'+estrellas(Math.round(ev.prom_cal))+'<span class="cal">'+ev.prom_cal+' · '+ev.total_resenas+' reseñas</span></div>'
            +horario
            +'<div class="ev-meta"><i class="fas fa-ticket-alt"></i>'+precio+' '+aforo+'</div>'
            +'<div class="ev-desc">'+(ev.descripcion||'Evento en Girardot.')+'</div>'
            +'</div>'
            +'<div class="ev-card-footer">'
            +'<a href="evento_detalle.php?id='+ev.id+'" class="btn-det"><i class="fas fa-eye"></i> Ver detalles</a>'
            +'<button class="btn-res" onclick="verResenas('+ev.id+',\''+ev.titulo+'\')"><i class="fas fa-star"></i> Reseñas</button>'
            +'</div></div>';
    }).join('');
    var t=Math.ceil(eventos.length/POR_PAG),p=document.getElementById('pager');
    var h='<button class="pg-btn" onclick="irPag('+(pagActual-1)+')" '+(pagActual===1?'disabled':'')+'>← Anterior</button>';
    for(var i=1;i<=t;i++)h+='<button class="pg-btn'+(i===pagActual?' active':'')+'" onclick="irPag('+i+')">'+i+'</button>';
    h+='<button class="pg-btn" onclick="irPag('+(pagActual+1)+')" '+(pagActual===t?'disabled':'')+'>Siguiente →</button>';
    p.innerHTML=h;
}
function irPag(p){var t=Math.ceil(eventos.length/POR_PAG);if(p<1||p>t)return;pagActual=p;renderGrid();window.scrollTo({top:0,behavior:'smooth'});}
function toggleFav(btn,eid){
    if(!esusuario){alert('Inicia sesión para guardar favoritos.');return;}
    var fd=new FormData();fd.append('accion_fav','1');fd.append('evento_id',eid);
    fetch('eventos.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){if(d.ok){btn.classList.toggle('active',d.fav);btn.querySelector('i').className=d.fav?'fa-solid fa-heart':'fa-regular fa-heart';eventos.forEach(function(ev){if(ev.id==eid)ev.es_fav=d.fav;});}});
}
function verResenas(id,nombre){
    document.getElementById('modalTitle').textContent='Reseñas · '+nombre;
    document.getElementById('modalBody').innerHTML='<div class="resena-empty"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';
    document.getElementById('modalRes').classList.add('open');
    fetch('get_resenas.php?tipo=evento&id='+id).then(function(r){return r.json();}).then(function(data){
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
function sortEv(o){
    eventos.sort(function(a,b){
        if(o==='cal')return (b.prom_cal||0)-(a.prom_cal||0);
        if(o==='gratis')return (a.costo||0)-(b.costo||0);
        if(o==='fecha')return new Date(a.fecha_evento||'9999')-new Date(b.fecha_evento||'9999');
        return (a.titulo||'').localeCompare(b.titulo||'','es');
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
