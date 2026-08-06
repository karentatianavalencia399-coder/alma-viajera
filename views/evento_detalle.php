<?php
session_start();
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Resena.php';

$db   = new Database();
$conn = $db->getConnection();

$eventoModel = new Evento();
$resenaModel = new Resena();

$usuario_id     = $_SESSION['user_id'] ?? null;
$usuario_nombre = $_SESSION['nombre']  ?? null;
$es_usuario     = isset($_SESSION['rol']) && in_array($_SESSION['rol'], ['usuario','sub-admin']);

$id = (int)($_GET['id'] ?? 0);
$evento = $id ? $eventoModel->getById($id) : null;

if (!$evento) {
    header('Location: eventos.php');
    exit;
}

$msg_ok = '';
$msg_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_resena'])) {
    if (!$usuario_id) {
        $msg_err = 'Debes iniciar sesión para dejar una reseña.';
    } else {
        $cal = (int)($_POST['calificacion'] ?? 0);
        $com = trim($_POST['comentario'] ?? '');
        $res = $resenaModel->create([
            'usuario_id'    => $usuario_id,
            'tipo'          => 'evento',
            'referencia_id' => $id,
            'calificacion'  => $cal,
            'comentario'    => $com,
        ]);
        if ($res['success']) { $msg_ok = '¡Gracias! Tu reseña fue publicada.'; }
        else { $msg_err = $res['error'] ?? 'No se pudo publicar la reseña.'; }
    }
}

$es_fav = false;
if ($usuario_id) {
    try {
        $chk = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id=:u AND tipo='evento' AND referencia_id=:e");
        $chk->execute([':u'=>$usuario_id, ':e'=>$id]);
        $es_fav = (bool)$chk->fetch();
    } catch (PDOException $e) { $es_fav = false; }
}

$resenas = $resenaModel->getByReferencia('evento', $id, true);
$total_resenas = count($resenas);
$suma = 0;
$conteo = [5=>0,4=>0,3=>0,2=>0,1=>0];
foreach ($resenas as $r) {
    $suma += (int)$r['calificacion'];
    if (isset($conteo[$r['calificacion']])) $conteo[$r['calificacion']]++;
}
$prom_cal = $total_resenas ? round($suma / $total_resenas, 1) : 0;
$ya_reseno = $usuario_id ? $resenaModel->usuarioYaReseno($usuario_id, 'evento', $id) : false;

function estrellas_html($n, $size = '14px') {
    $n = round($n);
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fas fa-star' . ($i <= $n ? '' : ' empty') . '" style="font-size:' . $size . '"></i>';
    }
    return $html;
}

$fecha_ini = !empty($evento['fecha_evento']) ? date('d \d\e M \d\e Y', strtotime($evento['fecha_evento'])) : 'Por confirmar';
$fecha_fin = !empty($evento['fecha_fin']) ? date('d \d\e M \d\e Y', strtotime($evento['fecha_fin'])) : '';
$hora_ini  = !empty($evento['hora_inicio']) ? substr($evento['hora_inicio'],0,5) : '';
$hora_fin  = !empty($evento['hora_fin']) ? substr($evento['hora_fin'],0,5) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?php echo htmlspecialchars($evento['titulo']); ?> · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<link rel="stylesheet" href="../public/css/detalle_shared.css"/>
<style>
.content{max-width:1100px;margin:0 auto;padding:20px 32px 40px;}
.detalle-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:28px;align-items:start;}
@media(max-width:860px){.detalle-grid{grid-template-columns:1fr;}}

.foto-hero{position:relative;height:340px;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,#1a3a2a,#0e4a22);display:flex;align-items:center;justify-content:center;margin-bottom:20px;}
.foto-hero img{width:100%;height:100%;object-fit:cover;}
.foto-hero-placeholder{font-size:64px;color:rgba(255,255,255,0.3);}
.foto-hero .badge-cat{position:absolute;top:14px;right:14px;background:rgba(0,0,0,0.55);color:#fff;font-size:12px;font-weight:600;padding:5px 12px;border-radius:20px;}
.foto-hero .badge-fecha{position:absolute;top:14px;left:14px;background:#27AE60;color:#fff;font-size:12px;font-weight:700;padding:6px 14px;border-radius:20px;display:flex;align-items:center;gap:6px;}

.title-row{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:8px;flex-wrap:wrap;}
.det-title{font-size:26px;font-weight:700;color:#0D2B1B;}
.det-loc{font-size:14px;color:#6B8A75;display:flex;align-items:center;gap:6px;margin-top:4px;}
.det-fav-btn{width:42px;height:42px;border-radius:50%;background:#fff;border:1.5px solid #e0ece6;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:17px;color:#ccc;flex-shrink:0;}
.det-fav-btn.active,.det-fav-btn:hover{color:#e74c3c;border-color:#e74c3c;}

.rating-row{display:flex;align-items:center;gap:10px;margin:12px 0 18px;flex-wrap:wrap;}
.rating-row .fa-star{color:#F5A623;}
.rating-num{font-size:15px;font-weight:700;color:#0D2B1B;}
.rating-count{font-size:13px;color:#6B8A75;}

.info-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;padding:22px 24px;margin-bottom:20px;}
.info-card h3{font-size:14px;font-weight:700;color:#0D2B1B;margin-bottom:14px;display:flex;align-items:center;gap:8px;}
.info-card p.desc{font-size:14px;color:#3D5A47;line-height:1.7;margin-bottom:16px;}
.info-list{display:grid;grid-template-columns:1fr 1fr;gap:12px 20px;}
@media(max-width:500px){.info-list{grid-template-columns:1fr;}}
.info-item{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:#3D5A47;}
.info-item i{color:#27AE60;width:16px;margin-top:2px;}
.info-item strong{display:block;color:#0D2B1B;font-size:12px;}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;}
.chip-serv{background:#eef7f1;color:#1e8a4a;font-size:12px;font-weight:600;padding:5px 12px;border-radius:20px;}

.side-card{background:#fff;border:1px solid #e0ece6;border-radius:14px;padding:22px 24px;margin-bottom:20px;position:sticky;top:72px;}
.side-price{font-size:26px;font-weight:700;color:#0D2B1B;}
.side-price small{font-size:12px;font-weight:400;color:#6B8A75;}
.side-btn{display:block;text-align:center;margin-top:16px;padding:12px;background:#27AE60;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;font-family:inherit;}
.side-btn:hover{background:#1e8a4a;}
.side-info-row{display:flex;justify-content:space-between;font-size:13px;color:#3D5A47;padding:8px 0;border-bottom:1px solid #f0f5f2;}
.side-info-row:last-child{border-bottom:none;}

.cal-resumen{display:flex;gap:28px;flex-wrap:wrap;align-items:center;margin-bottom:20px;}
.cal-big{text-align:center;}
.cal-big .num{font-size:44px;font-weight:700;color:#0D2B1B;line-height:1;}
.cal-big .fa-star{color:#F5A623;font-size:14px;}
.cal-big .lbl{font-size:12px;color:#6B8A75;margin-top:6px;}
.cal-bars{flex:1;min-width:200px;display:flex;flex-direction:column;gap:6px;}
.cal-bar-row{display:flex;align-items:center;gap:8px;font-size:12px;color:#6B8A75;}
.cal-bar-track{flex:1;height:7px;background:#eef2ef;border-radius:10px;overflow:hidden;}
.cal-bar-fill{height:100%;background:#F5A623;border-radius:10px;}

.resena-item{padding:16px 0;border-bottom:1px solid #f0f5f2;}
.resena-item:last-child{border-bottom:none;}
.resena-head{display:flex;align-items:center;gap:10px;margin-bottom:8px;}
.resena-av{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0;}
.resena-uname{font-size:13px;font-weight:600;color:#0D2B1B;}
.resena-fecha{font-size:11px;color:#6B8A75;}
.resena-stars{display:flex;gap:3px;margin-bottom:6px;}
.resena-stars .fa-star{color:#F5A623;font-size:12px;}
.resena-txt{font-size:13px;color:#3D5A47;line-height:1.6;}
.resena-empty{text-align:center;padding:40px;color:#6B8A75;}

.form-resena{margin-top:8px;}
.star-picker{display:flex;gap:6px;font-size:26px;color:#d8e8de;margin-bottom:14px;}
.star-picker i{cursor:pointer;transition:color .1s;}
.star-picker i.on{color:#F5A623;}
.form-resena textarea{width:100%;border:1.5px solid #d8e8de;border-radius:10px;padding:12px;font-size:13px;font-family:inherit;resize:vertical;min-height:80px;outline:none;}
.form-resena textarea:focus{border-color:#27AE60;}
.form-resena button{margin-top:12px;padding:10px 22px;background:#27AE60;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;}
.form-resena button:hover{background:#1e8a4a;}
.alert{padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:14px;}
.alert-ok{background:#e8f5ee;color:#1e8a4a;}
.alert-err{background:#fdecea;color:#c0392b;}
.ya-reseno{font-size:13px;color:#6B8A75;background:#f4f6f8;padding:12px 16px;border-radius:10px;}
</style>
</head>
<body>

<?php $nav_activo = 'eventos.php'; include __DIR__ . '/partials/nav.php'; ?>

<div class="breadcrumb">
    <a href="index.php">Inicio</a><span class="sep">/</span>
    <a href="eventos.php">Eventos</a><span class="sep">/</span>
    <span class="cur"><?php echo htmlspecialchars($evento['titulo']); ?></span>
</div>

<div class="content">
    <a href="eventos.php" class="btn-volver" style="margin-bottom:16px;display:inline-flex;"><i class="fas fa-arrow-left"></i> Volver a Eventos</a>

    <div class="detalle-grid">
        <div>
            <div class="foto-hero">
                <?php if (!empty($evento['imagen']) && $evento['imagen'] !== 'evento_default.jpg'): ?>
                    <img src="../uploads/eventos/<?php echo htmlspecialchars($evento['imagen']); ?>" alt="<?php echo htmlspecialchars($evento['titulo']); ?>" onerror="this.style.display='none'">
                <?php else: ?>
                    <div class="foto-hero-placeholder"><i class="fas fa-calendar-alt"></i></div>
                <?php endif; ?>
                <div class="badge-fecha"><i class="fas fa-calendar"></i> <?php echo htmlspecialchars($fecha_ini); ?></div>
                <?php if (!empty($evento['categoria'])): ?><div class="badge-cat"><?php echo htmlspecialchars($evento['categoria']); ?></div><?php endif; ?>
            </div>

            <div class="title-row">
                <div>
                    <div class="det-title"><?php echo htmlspecialchars($evento['titulo']); ?></div>
                    <div class="det-loc"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($evento['ubicacion']); ?>, <?php echo htmlspecialchars($evento['ciudad']); ?></div>
                    <a href="index.php?ir_a=evento:<?php echo (int)$evento['id']; ?>#mapa-section" class="det-loc" style="color:#27AE60;font-weight:700;text-decoration:none;margin-top:8px;">
                        <i class="fas fa-route"></i> Cómo llegar (asistente de rutas)
                    </a>
                </div>
                <button class="det-fav-btn <?php echo $es_fav?'active':''; ?>" id="favBtn" onclick="toggleFav()" title="Guardar en favoritos">
                    <i class="<?php echo $es_fav ? 'fa-solid':'fa-regular'; ?> fa-heart"></i>
                </button>
            </div>

            <div class="rating-row">
                <?php echo estrellas_html($prom_cal, '16px'); ?>
                <span class="rating-num"><?php echo $prom_cal; ?></span>
                <span class="rating-count">(<?php echo $total_resenas; ?> reseña<?php echo $total_resenas==1?'':'s'; ?>)</span>
            </div>

            <div class="info-card">
                <h3><i class="fas fa-circle-info"></i> Detalles del evento</h3>
                <p class="desc"><?php echo nl2br(htmlspecialchars($evento['descripcion'] ?: 'Sin descripción disponible.')); ?></p>
                <div class="info-list">
                    <div class="info-item"><i class="fas fa-calendar-day"></i><div><strong>Fecha</strong><?php echo htmlspecialchars($fecha_ini . ($fecha_fin ? ' — '.$fecha_fin : '')); ?></div></div>
                    <div class="info-item"><i class="fas fa-clock"></i><div><strong>Horario</strong><?php echo htmlspecialchars(($hora_ini ?: '—') . ($hora_fin ? ' a '.$hora_fin : '')); ?></div></div>
                    <div class="info-item"><i class="fas fa-user-tie"></i><div><strong>Organizador</strong><?php echo htmlspecialchars($evento['organizador'] ?: 'No especificado'); ?></div></div>
                    <div class="info-item"><i class="fas fa-users"></i><div><strong>Capacidad</strong><?php echo (int)($evento['capacidad'] ?? 0) ?: 'No especificada'; ?></div></div>
                    <div class="info-item"><i class="fas fa-phone"></i><div><strong>Teléfono</strong><?php echo htmlspecialchars($evento['telefono'] ?: 'No disponible'); ?></div></div>
                    <div class="info-item"><i class="fas fa-envelope"></i><div><strong>Email</strong><?php echo htmlspecialchars($evento['email'] ?: 'No disponible'); ?></div></div>
                    <?php if (!empty($evento['artistas'])): ?>
                    <div class="info-item"><i class="fas fa-microphone"></i><div><strong>Artistas</strong><?php echo htmlspecialchars($evento['artistas']); ?></div></div>
                    <?php endif; ?>
                    <?php if (!empty($evento['sitio_web'])): ?>
                    <div class="info-item"><i class="fas fa-globe"></i><div><strong>Sitio web</strong><a href="<?php echo htmlspecialchars($evento['sitio_web']); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($evento['sitio_web']); ?></a></div></div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($evento['patrocinadores'])): ?>
                <div style="margin-top:16px;">
                    <strong style="font-size:12px;color:#0D2B1B;">Patrocinadores</strong>
                    <p style="font-size:13px;color:#3D5A47;margin-top:6px;"><?php echo htmlspecialchars($evento['patrocinadores']); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <div class="info-card">
                <h3><i class="fas fa-star"></i> Reseñas de asistentes</h3>

                <div class="cal-resumen">
                    <div class="cal-big">
                        <div class="num"><?php echo $prom_cal; ?></div>
                        <div><?php echo estrellas_html($prom_cal); ?></div>
                        <div class="lbl"><?php echo $total_resenas; ?> reseña<?php echo $total_resenas==1?'':'s'; ?></div>
                    </div>
                    <div class="cal-bars">
                        <?php for ($i=5;$i>=1;$i--): $pct = $total_resenas ? round($conteo[$i]/$total_resenas*100) : 0; ?>
                        <div class="cal-bar-row">
                            <span><?php echo $i; ?> <i class="fas fa-star" style="color:#F5A623;"></i></span>
                            <div class="cal-bar-track"><div class="cal-bar-fill" style="width:<?php echo $pct; ?>%"></div></div>
                            <span><?php echo $conteo[$i]; ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <?php if ($msg_ok): ?><div class="alert alert-ok"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($msg_ok); ?></div><?php endif; ?>
                <?php if ($msg_err): ?><div class="alert alert-err"><i class="fas fa-triangle-exclamation"></i> <?php echo htmlspecialchars($msg_err); ?></div><?php endif; ?>

                <?php if (!$es_usuario): ?>
                    <div class="ya-reseno" style="cursor:pointer;" onclick="mostrarGuestModal()"><i class="fas fa-lock"></i> Inicia sesión para dejar tu reseña.</div>
                <?php elseif ($ya_reseno): ?>
                    <div class="ya-reseno"><i class="fas fa-check"></i> Ya dejaste una reseña para este evento. ¡Gracias!</div>
                <?php else: ?>
                <form method="POST" class="form-resena" id="formResena">
                    <input type="hidden" name="nueva_resena" value="1">
                    <input type="hidden" name="calificacion" id="calInput" value="0">
                    <div class="star-picker" id="starPicker">
                        <i class="fas fa-star" data-v="1"></i><i class="fas fa-star" data-v="2"></i><i class="fas fa-star" data-v="3"></i><i class="fas fa-star" data-v="4"></i><i class="fas fa-star" data-v="5"></i>
                    </div>
                    <textarea name="comentario" placeholder="Cuéntanos tu experiencia en este evento..." required></textarea>
                    <button type="submit"><i class="fas fa-paper-plane"></i> Publicar reseña</button>
                </form>
                <?php endif; ?>

                <div style="margin-top:20px;">
                <?php if (empty($resenas)): ?>
                    <div class="resena-empty"><i class="fas fa-star" style="font-size:36px;color:#d8e8de;display:block;margin-bottom:12px;"></i>Aún no hay reseñas. ¡Sé el primero en opinar!</div>
                <?php else:
                    $cols = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
                    foreach ($resenas as $r):
                        $uname = $r['nombre_usuario'] ?: 'Usuario';
                        $ini = strtoupper(substr($uname,0,2));
                        $col = $cols[ord($uname[0]) % count($cols)];
                        $fecha = date('d M Y', strtotime($r['fecha']));
                ?>
                    <div class="resena-item">
                        <div class="resena-head">
                            <div class="resena-av" style="background:<?php echo $col; ?>"><?php echo htmlspecialchars($ini); ?></div>
                            <div><div class="resena-uname"><?php echo htmlspecialchars($uname); ?></div><div class="resena-fecha"><?php echo $fecha; ?></div></div>
                        </div>
                        <div class="resena-stars"><?php echo estrellas_html($r['calificacion']); ?></div>
                        <div class="resena-txt"><?php echo nl2br(htmlspecialchars($r['comentario'] ?? '')); ?></div>
                    </div>
                <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="side-card">
                <div class="side-price">
                    <?php if (($evento['costo'] ?? 0) > 0): ?>
                        $<?php echo number_format($evento['costo'],0,',','.'); ?> <small>entrada</small>
                    <?php else: ?>
                        <span style="font-size:15px;color:#27AE60;">Entrada gratuita</span>
                    <?php endif; ?>
                </div>
                <div class="side-info-row"><span>Categoría</span><strong><?php echo htmlspecialchars($evento['categoria'] ?: '—'); ?></strong></div>
                <div class="side-info-row"><span>Fecha</span><strong><?php echo htmlspecialchars($fecha_ini); ?></strong></div>
                <div class="side-info-row"><span>Calificación</span><strong><?php echo $prom_cal; ?> / 5</strong></div>
                <?php if (!empty($evento['telefono'])): ?>
                <a href="tel:<?php echo htmlspecialchars($evento['telefono']); ?>" class="side-btn"><i class="fas fa-phone"></i> Contactar organizador</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
<?php include __DIR__ . '/partials/guest_modal.php'; ?>

<script>
var esUsuario = <?php echo $es_usuario ? 'true' : 'false'; ?>;

(function(){
    var picker = document.getElementById('starPicker');
    if (!picker) return;
    var stars = picker.querySelectorAll('i');
    var input = document.getElementById('calInput');
    stars.forEach(function(star){
        star.addEventListener('click', function(){
            var v = parseInt(star.getAttribute('data-v'));
            input.value = v;
            stars.forEach(function(s){ s.classList.toggle('on', parseInt(s.getAttribute('data-v')) <= v); });
        });
    });
    document.getElementById('formResena').addEventListener('submit', function(e){
        if (parseInt(input.value) < 1) { e.preventDefault(); alert('Selecciona una calificación de 1 a 5 estrellas.'); }
    });
})();

function toggleFav(){
    if (!esUsuario) { mostrarGuestModal(); return; }
    var fd = new FormData();
    fd.append('accion_fav','1');
    fd.append('evento_id', <?php echo (int)$id; ?>);
    fetch('eventos.php', {method:'POST', body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        if (d.ok) {
            var btn = document.getElementById('favBtn');
            btn.classList.toggle('active', d.fav);
            btn.querySelector('i').className = (d.fav ? 'fa-solid':'fa-regular') + ' fa-heart';
        }
    });
}
</script>

</body>
</html>
