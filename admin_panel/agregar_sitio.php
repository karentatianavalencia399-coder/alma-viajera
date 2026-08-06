<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}
require_once __DIR__ . '/../models/SitioTuristico.php';

$sitioModel = new SitioTuristico();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servicios = isset($_POST['servicios']) ? implode(',', array_map('trim', $_POST['servicios'])) : '';
    $data = [
        'nombre'         => trim($_POST['nombre_sitio']    ?? ''),
        'tipo'           => trim($_POST['tipo']            ?? ''),
        'ciudad'         => trim($_POST['ciudad_sitio']    ?? ''),
        'horario'        => trim($_POST['horario']         ?? '') ?: null,
        'telefono'       => trim($_POST['telefono_sitio']  ?? '') ?: null,
        'email'          => trim($_POST['email_sitio']     ?? '') ?: null,
        'sitio_web'      => trim($_POST['sitio_web_sitio'] ?? '') ?: null,
        'costo_entrada'  => $_POST['costo_entrada']        ?? 0,
        'duracion_visita'=> trim($_POST['duracion_visita'] ?? '') ?: null,
        'mejor_epoca'    => trim($_POST['mejor_epoca']     ?? '') ?: null,
        'accesibilidad'  => trim($_POST['accesibilidad']   ?? '') ?: null,
        'servicios'      => $servicios,
        'descripcion'    => trim($_POST['descripcion_sitio'] ?? ''),
    ];

    if (empty($data['nombre']) || empty($data['ciudad'])) {
        $mensaje = 'Por favor completa los campos obligatorios.';
        $tipo_mensaje = 'error';
    } else {
        if (!empty($_FILES['imagen']['name'])) {
            $ext     = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre  = 'sitio_' . time() . '.' . $ext;
            $destino = __DIR__ . '/../uploads/' . $nombre;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                $data['imagen'] = $nombre;
            }
        }
        $resultado = $sitioModel->create($data);
        if ($resultado && (is_array($resultado) ? $resultado['success'] : true)) {
            header('Location: admin_panel.php?seccion=sitios&creado=1');
            exit;
        } else {
            $mensaje = (is_array($resultado) ? ($resultado['error'] ?? '') : '') ?: 'Error al guardar el sitio.';
            $tipo_mensaje = 'error';
        }
    }
}

$servicios_pred = ['WiFi','Guías','Restaurante','Tienda','Baños','Estacionamiento','Acceso discapacitados','Área de picnic'];
$tipos_sitio    = ['museo'=>'Museo','parque'=>'Parque','playa'=>'Playa','montaña'=>'Montaña','histórico'=>'Sitio Histórico','cultural'=>'Cultural','religioso'=>'Religioso','gastronómico'=>'Gastronómico'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agregar sitio turístico · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}

.as-layout{display:flex;min-height:100vh}

/* Sidebar */
.as-sidebar{width:260px;flex-shrink:0;background:#0F1923;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:10;}
.as-sidebar-logo{display:flex;align-items:center;gap:10px;padding:20px 20px 18px;border-bottom:1px solid rgba(255,255,255,0.08);}
.as-sidebar-logo .sq{width:38px;height:38px;background:#27AE60;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:15px;}
.as-sidebar-logo .txt .name{font-weight:600;font-size:14px;color:#fff}
.as-sidebar-logo .txt .sub{font-size:11px;color:rgba(255,255,255,0.4)}
.as-nav{flex:1;padding:12px}
.as-nav-grp{font-size:10px;font-weight:600;letter-spacing:0.12em;color:rgba(255,255,255,0.3);padding:0 8px;margin:14px 0 5px}
.as-nav a{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:14px;color:rgba(255,255,255,0.6);text-decoration:none;transition:background .15s,color .15s;margin-bottom:2px;}
.as-nav a:hover{background:rgba(255,255,255,0.06);color:#fff}
.as-nav a.active{background:rgba(39,174,96,0.18);color:#27AE60}
.as-nav a i{width:18px;text-align:center;font-size:15px}
.as-sidebar-user{padding:14px 20px;border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;gap:10px;}
.as-sidebar-user .av{width:34px;height:34px;border-radius:50%;background:#27AE60;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:#fff;}
.as-sidebar-user .inf .un{font-size:13px;font-weight:600;color:#fff}
.as-sidebar-user .inf .ur{font-size:11px;color:rgba(255,255,255,0.4)}

/* Main */
.as-main{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh}

/* Topbar */
.as-topbar{background:#fff;border-bottom:1px solid #e8eee9;padding:14px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:5;}
.as-topbar-left .ttl{font-size:20px;font-weight:700;color:#0D2B1B}
.as-topbar-left .bread{font-size:12px;color:#6B8A75;margin-top:2px}
.as-topbar-left .bread a{color:#27AE60;text-decoration:none}
.as-topbar-left .bread a:hover{text-decoration:underline}
.as-topbar-right{display:flex;gap:10px}
.btn-cancel{padding:10px 22px;border:1.5px solid #d8e8de;background:#fff;border-radius:9px;font-size:14px;font-family:inherit;color:#3D5A47;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-cancel:hover{background:#f0f5f2}
.btn-save{padding:10px 22px;background:#27AE60;border:none;border-radius:9px;font-size:14px;font-weight:600;font-family:inherit;color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-save:hover{background:#1e8a4a}

/* Content */
.as-content{padding:28px 40px;max-width:820px;margin:0 auto;width:100%}

/* Alert */
.as-alert{padding:12px 16px;border-radius:8px;font-size:14px;margin-bottom:20px;display:flex;gap:10px;align-items:center;}
.as-alert.error{background:#FEF0F0;color:#C0392B;border:1px solid #FAC0C0}
.as-alert.ok{background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8}

/* Cards */
.as-card{background:#fff;border:1px solid #e0ece6;border-radius:12px;overflow:hidden;margin-bottom:20px;}
.as-card-header{display:flex;align-items:center;gap:8px;padding:14px 20px;border-bottom:1px solid #f0f5f2;font-size:14px;font-weight:600;color:#0D2B1B;}
.as-card-header .dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.as-card-body{padding:20px}

/* Form */
.as-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.as-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.as-fg{margin-bottom:16px}
.as-fg:last-child{margin-bottom:0}
.as-fg label{display:block;font-size:13px;font-weight:500;color:#3D5A47;margin-bottom:7px;}
.as-fg label span{color:#E74C3C;margin-left:2px}
.as-fg input,.as-fg select,.as-fg textarea{width:100%;padding:10px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:14px;font-family:inherit;background:#f8fbf9;color:#0D2B1B;outline:none;transition:border-color .2s,background .2s;}
.as-fg input:focus,.as-fg select:focus,.as-fg textarea:focus{border-color:#27AE60;background:#fff}
.as-fg input::placeholder,.as-fg textarea::placeholder{color:#9ab3a5}
.as-fg textarea{resize:vertical;min-height:100px}
.char-count{font-size:11px;color:#9ab3a5;text-align:right;margin-top:4px}

/* Chips servicios */
.as-chips{display:flex;flex-wrap:wrap;gap:8px;padding:14px;border:1.5px solid #d8e8de;border-radius:8px;background:#f8fbf9;min-height:52px;}
.as-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px solid transparent;transition:all .15s;user-select:none;}
.as-chip.off{background:#fff;border-color:#d8e8de;color:#6B8A75}
.as-chip.on{background:#e8f5ee;border-color:#27AE60;color:#1B6B3A}
.as-chip i{font-size:12px}
.as-chip-add{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px dashed #d8e8de;color:#9ab3a5;background:transparent;font-family:inherit;transition:all .15s;}
.as-chip-add:hover{border-color:#27AE60;color:#27AE60}
.as-custom-input{padding:4px 10px;border:1.5px solid #27AE60;border-radius:20px;font-size:13px;font-family:inherit;outline:none;width:130px;background:#fff;color:#1a2e22;}

/* Upload */
.as-upload{border:2px dashed #d8e8de;border-radius:10px;padding:36px 20px;text-align:center;background:#f8fbf9;cursor:pointer;transition:border-color .2s,background .2s;position:relative;}
.as-upload:hover{border-color:#27AE60;background:#f0faf4}
.as-upload input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.as-upload-icon{font-size:32px;color:#d8e8de;margin-bottom:10px}
.as-upload h4{font-size:15px;font-weight:600;color:#3D5A47;margin-bottom:4px}
.as-upload p{font-size:12px;color:#9ab3a5}
.as-file-btn{margin-top:14px;display:inline-block;padding:8px 20px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;color:#3D5A47;background:#fff;pointer-events:none;}
.as-preview{width:100%;max-height:200px;object-fit:cover;border-radius:8px;margin-top:12px;display:none;}
</style>
</head>
<body>
<div class="as-layout">

  <!-- SIDEBAR -->
  <aside class="as-sidebar">
    <div class="as-sidebar-logo">
      <div class="sq">AV</div>
      <div class="txt"><div class="name">Yakü</div><div class="sub">Sec. Turismo Girardot</div></div>
    </div>
    <nav class="as-nav">
      <div class="as-nav-grp">GENERAL</div>
      <a href="admin_panel.php"><i class="fas fa-th-large"></i> Panel</a>
      <div class="as-nav-grp">GESTIÓN</div>
      <a href="admin_panel.php?seccion=usuarios"><i class="fas fa-users"></i> Usuarios</a>
      <a href="admin_panel.php?seccion=hoteles"><i class="fas fa-hotel"></i> Hoteles</a>
      <a href="admin_panel.php?seccion=sitios" class="active"><i class="fas fa-map-marker-alt"></i> Sitios</a>
      <a href="admin_panel.php?seccion=transportes"><i class="fas fa-bus"></i> Transportes</a>
      <a href="admin_panel.php?seccion=eventos"><i class="fas fa-calendar-alt"></i> Eventos</a>
      <a href="admin_panel.php?seccion=resenas"><i class="fas fa-star"></i> Reseñas</a>
      <div class="as-nav-grp">SISTEMA</div>
      <a href="admin_panel.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
      <a href="admin_panel.php?seccion=logs"><i class="fas fa-history"></i> Logs</a>
    </nav>
    <div class="as-sidebar-user">
      <div class="av"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
      <div class="inf"><div class="un"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></div><div class="ur">Sesión activa</div></div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="as-main">
    <div class="as-topbar">
      <div class="as-topbar-left">
        <div class="ttl">Agregar sitio turístico</div>
        <div class="bread"><a href="admin_panel.php?seccion=sitios">Gestión de sitios</a> · Nuevo registro</div>
      </div>
      <div class="as-topbar-right">
        <a href="admin_panel.php?seccion=sitios" class="btn-cancel"><i class="fas fa-times"></i> Cancelar</a>
        <button type="button" class="btn-save" onclick="document.getElementById('formSitio').submit()">
          <i class="fas fa-seedling"></i> Guardar sitio
        </button>
      </div>
    </div>

    <div class="as-content">
      <?php if ($mensaje): ?>
        <div class="as-alert <?php echo $tipo_mensaje; ?>">
          <i class="fas fa-<?php echo $tipo_mensaje==='error'?'exclamation-circle':'check-circle'; ?>"></i>
          <?php echo htmlspecialchars($mensaje); ?>
        </div>
      <?php endif; ?>

      <form id="formSitio" method="POST" action="" enctype="multipart/form-data">

        <!-- INFORMACIÓN BÁSICA -->
        <div class="as-card">
          <div class="as-card-header"><div class="dot" style="background:#27AE60"></div> Información básica</div>
          <div class="as-card-body">
            <div class="as-row as-fg">
              <div>
                <label>Nombre del sitio <span>*</span></label>
                <input type="text" name="nombre_sitio" placeholder="Ej. Parque Los Álamos" required/>
              </div>
              <div>
                <label>Tipo de sitio</label>
                <select name="tipo">
                  <option value="">Seleccionar tipo</option>
                  <?php foreach($tipos_sitio as $val => $lbl): ?>
                    <option value="<?php echo $val; ?>"><?php echo $lbl; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="as-row as-fg">
              <div>
                <label>Ciudad <span>*</span></label>
                <input type="text" name="ciudad_sitio" placeholder="Girardot" required/>
              </div>
              <div>
                <label>Horario de atención</label>
                <input type="text" name="horario" placeholder="Ej. Lunes a Viernes 9am – 6pm"/>
              </div>
            </div>
            <div class="as-fg">
              <label>Descripción</label>
              <textarea name="descripcion_sitio" id="desc" maxlength="500"
                placeholder="Describe el sitio, su historia, qué pueden esperar los visitantes y por qué vale la pena ir..."
                oninput="document.getElementById('charCount').textContent=this.value.length"></textarea>
              <div class="char-count"><span id="charCount">0</span> / 500 caracteres</div>
            </div>
          </div>
        </div>

        <!-- CONTACTO Y COSTOS -->
        <div class="as-card">
          <div class="as-card-header"><div class="dot" style="background:#27AE60"></div> Contacto y costos</div>
          <div class="as-card-body">
            <div class="as-row as-fg">
              <div>
                <label>Teléfono</label>
                <input type="tel" name="telefono_sitio" placeholder="+57 318 000 0000"/>
              </div>
              <div>
                <label>Email de contacto</label>
                <input type="email" name="email_sitio" placeholder="sitio@correo.com"/>
              </div>
            </div>
            <div class="as-row">
              <div class="as-fg">
                <label>Sitio web</label>
                <input type="url" name="sitio_web_sitio" placeholder="https://..."/>
              </div>
              <div class="as-fg">
                <label>Costo de entrada (COP)</label>
                <input type="number" name="costo_entrada" placeholder="$ 0 (gratis) o $ 15.000" min="0" step="1000"/>
              </div>
            </div>
          </div>
        </div>

        <!-- EXPERIENCIA DE VISITA -->
        <div class="as-card">
          <div class="as-card-header"><div class="dot" style="background:#F5A623"></div> Experiencia de visita</div>
          <div class="as-card-body">
            <div class="as-row as-fg">
              <div>
                <label>Duración de visita</label>
                <input type="text" name="duracion_visita" placeholder="Ej. 2-3 horas"/>
              </div>
              <div>
                <label>Mejor época para visitar</label>
                <input type="text" name="mejor_epoca" placeholder="Ej. Todo el año, Verano..."/>
              </div>
            </div>
            <div class="as-row as-fg">
              <div>
                <label>Accesibilidad</label>
                <input type="text" name="accesibilidad" placeholder="Ej. Rampas, ascensor, baños ada"/>
              </div>
              <div>
                <label>Servicios disponibles</label>
                <div class="as-chips" id="chipsWrap">
                  <?php foreach($servicios_pred as $srv): ?>
                    <div class="as-chip off" onclick="toggleChip(this,'<?php echo $srv; ?>')">
                      <i class="fas fa-plus"></i> <?php echo $srv; ?>
                    </div>
                  <?php endforeach; ?>
                  <button type="button" class="as-chip-add" onclick="addCustomChip()">
                    <i class="fas fa-plus"></i> Agregar
                  </button>
                  <input type="hidden" name="servicios_sitio" id="serviciosHidden"/>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- IMAGEN -->
        <div class="as-card">
          <div class="as-card-header"><div class="dot" style="background:#E74C3C"></div> Imagen del sitio</div>
          <div class="as-card-body">
            <label class="as-upload" id="uploadZone">
              <input type="file" name="imagen" accept="image/*" onchange="previewImg(this)"/>
              <div class="as-upload-icon"><i class="fas fa-image"></i></div>
              <h4>Arrastra la imagen aquí</h4>
              <p>PNG, JPG o WEBP · Máx. 5 MB</p>
              <div class="as-file-btn"><i class="fas fa-folder-open"></i> Seleccionar archivo</div>
            </label>
            <img id="imgPreview" class="as-preview" src="" alt="Preview"/>
          </div>
        </div>

      </form>
    </div>
  </main>
</div>

<script>
var seleccionados = [];
function toggleChip(el, nombre) {
    var idx = seleccionados.indexOf(nombre);
    if (idx === -1) { seleccionados.push(nombre); el.classList.replace('off','on'); el.querySelector('i').className='fas fa-check'; }
    else { seleccionados.splice(idx,1); el.classList.replace('on','off'); el.querySelector('i').className='fas fa-plus'; }
    document.getElementById('serviciosHidden').value = seleccionados.join(',');
}
function addCustomChip() {
    var wrap = document.getElementById('chipsWrap');
    var inp = document.createElement('input');
    inp.type='text'; inp.className='as-custom-input'; inp.placeholder='Ej. Guías';
    inp.addEventListener('keydown', function(e) {
        if (e.key==='Enter') { e.preventDefault(); var v=this.value.trim(); if(v){ var c=document.createElement('div'); c.className='as-chip on'; c.innerHTML='<i class="fas fa-check"></i> '+v; c.onclick=function(){toggleChip(this,v);}; wrap.insertBefore(c,wrap.querySelector('.as-chip-add')); seleccionados.push(v); document.getElementById('serviciosHidden').value=seleccionados.join(','); } this.remove(); }
        if (e.key==='Escape') this.remove();
    });
    wrap.insertBefore(inp, wrap.querySelector('.as-chip-add')); inp.focus();
}
function previewImg(input) {
    if (input.files && input.files[0]) {
        var r=new FileReader(); r.onload=function(e){ var p=document.getElementById('imgPreview'); p.src=e.target.result; p.style.display='block'; }; r.readAsDataURL(input.files[0]);
    }
}
var zone=document.getElementById('uploadZone');
zone.addEventListener('dragover',function(e){e.preventDefault();this.style.borderColor='#27AE60';this.style.background='#f0faf4';});
zone.addEventListener('dragleave',function(){this.style.borderColor='#d8e8de';this.style.background='#f8fbf9';});
zone.addEventListener('drop',function(e){e.preventDefault();this.style.borderColor='#d8e8de';this.style.background='#f8fbf9';var f=e.dataTransfer.files[0];if(f){var inp=this.querySelector('input[type=file]');var dt=new DataTransfer();dt.items.add(f);inp.files=dt.files;previewImg(inp);}});
</script>
</body>
</html>
