<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../admin/login.php'); exit;
}
require_once __DIR__ . '/../models/Evento.php';
$model = new Evento();
$mensaje = ''; $tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artistas = isset($_POST['artistas_list']) ? implode(',', array_map('trim', $_POST['artistas_list'])) : '';
    $data = [
        'titulo'       => trim($_POST['titulo']          ?? ''),
        'categoria'    => trim($_POST['categoria']       ?? ''),
        'ciudad'       => trim($_POST['ciudad_evento']   ?? ''),
        'ubicacion'    => trim($_POST['ubicacion']       ?? ''),
        'descripcion'  => trim($_POST['descripcion_evento'] ?? ''),
        'fecha_evento' => $_POST['fecha_evento']         ?? null,
        'fecha_fin'    => $_POST['fecha_fin']            ?? null,
        'hora_inicio'  => $_POST['hora_inicio']          ?? null,
        'hora_fin'     => $_POST['hora_fin']             ?? null,
        'organizador'  => trim($_POST['organizador']     ?? '') ?: null,
        'telefono'     => trim($_POST['telefono_evento'] ?? '') ?: null,
        'email'        => trim($_POST['email_evento']    ?? '') ?: null,
        'sitio_web'    => trim($_POST['sitio_web_evento']?? '') ?: null,
        'costo'        => $_POST['costo']                ?? 0,
        'capacidad'    => $_POST['capacidad']            ?? null,
        'artistas'     => $artistas,
        'patrocinadores'=> trim($_POST['patrocinadores'] ?? '') ?: null,
    ];
    if (empty($data['titulo']) || empty($data['ciudad'])) {
        $mensaje = 'Por favor completa los campos obligatorios.'; $tipo_mensaje = 'error';
    } else {
        if (!empty($_FILES['imagen']['name'])) {
            $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nom = 'evento_' . time() . '.' . $ext;
            $dst = __DIR__ . '/../uploads/' . $nom;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $dst)) $data['imagen'] = $nom;
        }
        $resultado = $model->create($data);
        if ($resultado && (is_array($resultado) ? $resultado['success'] : true)) {
            header('Location: admin_panel.php?seccion=eventos&creado=1'); exit;
        } else {
            $mensaje = (is_array($resultado) ? ($resultado['error'] ?? '') : '') ?: 'Error al guardar.';
            $tipo_mensaje = 'error';
        }
    }
}
$categorias = ['concierto'=>'Concierto','festival'=>'Festival','conferencia'=>'Conferencia','deportivo'=>'Evento Deportivo','cultural'=>'Cultural','gastronomico'=>'Gastronómico','feria'=>'Feria','exposicion'=>'Exposición'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agregar evento · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}
.layout{display:flex;min-height:100vh}
/* Sidebar */
.sidebar{width:260px;flex-shrink:0;background:#0F1923;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:10;}
.sb-logo{display:flex;align-items:center;gap:10px;padding:20px 20px 18px;border-bottom:1px solid rgba(255,255,255,0.08);}
.sb-logo .sq{width:38px;height:38px;background:#27AE60;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:15px;}
.sb-logo .name{font-weight:600;font-size:14px;color:#fff}.sb-logo .sub{font-size:11px;color:rgba(255,255,255,0.4)}
.sb-nav{flex:1;padding:12px}
.sb-grp{font-size:10px;font-weight:600;letter-spacing:0.12em;color:rgba(255,255,255,0.3);padding:0 8px;margin:14px 0 5px}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:14px;color:rgba(255,255,255,0.6);text-decoration:none;transition:background .15s,color .15s;margin-bottom:2px;}
.sb-nav a:hover{background:rgba(255,255,255,0.06);color:#fff}.sb-nav a.active{background:rgba(39,174,96,0.18);color:#27AE60}
.sb-nav a i{width:18px;text-align:center;font-size:15px}
.sb-user{padding:14px 20px;border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;gap:10px;}
.sb-user .av{width:34px;height:34px;border-radius:50%;background:#27AE60;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:#fff;}
.sb-user .un{font-size:13px;font-weight:600;color:#fff}.sb-user .ur{font-size:11px;color:rgba(255,255,255,0.4)}
/* Main */
.main{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh}
.topbar{background:#fff;border-bottom:1px solid #e8eee9;padding:14px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:5;}
.topbar .ttl{font-size:20px;font-weight:700;color:#0D2B1B}
.topbar .bread{font-size:12px;color:#6B8A75;margin-top:2px}
.topbar .bread a{color:#27AE60;text-decoration:none}.topbar .bread a:hover{text-decoration:underline}
.topbar-r{display:flex;gap:10px}
.btn-c{padding:10px 22px;border:1.5px solid #d8e8de;background:#fff;border-radius:9px;font-size:14px;font-family:inherit;color:#3D5A47;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-c:hover{background:#f0f5f2}
.btn-s{padding:10px 22px;background:#27AE60;border:none;border-radius:9px;font-size:14px;font-weight:600;font-family:inherit;color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-s:hover{background:#1e8a4a}
/* Content */
.content{padding:28px 40px;max-width:820px;margin:0 auto;width:100%}
.alert{padding:12px 16px;border-radius:8px;font-size:14px;margin-bottom:20px;display:flex;gap:10px;align-items:center;}
.alert.error{background:#FEF0F0;color:#C0392B;border:1px solid #FAC0C0}.alert.ok{background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8}
/* Cards */
.card{background:#fff;border:1px solid #e0ece6;border-radius:12px;overflow:hidden;margin-bottom:20px;}
.ch{display:flex;align-items:center;gap:8px;padding:14px 20px;border-bottom:1px solid #f0f5f2;font-size:14px;font-weight:600;color:#0D2B1B;}
.ch .dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.cb{padding:20px}
/* Form */
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.r4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px}
.fg{margin-bottom:16px}.fg:last-child{margin-bottom:0}
.fg label{display:block;font-size:13px;font-weight:500;color:#3D5A47;margin-bottom:7px;}
.fg label span{color:#E74C3C;margin-left:2px}
.fg input,.fg select,.fg textarea{width:100%;padding:10px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:14px;font-family:inherit;background:#f8fbf9;color:#0D2B1B;outline:none;transition:border-color .2s,background .2s;}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:#27AE60;background:#fff}
.fg input::placeholder,.fg textarea::placeholder{color:#9ab3a5}
.fg textarea{resize:vertical;min-height:100px}
.char-count{font-size:11px;color:#9ab3a5;text-align:right;margin-top:4px}
/* Artistas chips */
.artistas-wrap{display:flex;flex-wrap:wrap;gap:8px;padding:12px 14px;border:1.5px solid #d8e8de;border-radius:8px;background:#f8fbf9;min-height:48px;align-items:center;}
.artista-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;background:#e3f0fd;border:1.5px solid #90c4f0;color:#0c63ce;font-size:13px;font-weight:500;}
.artista-chip button{background:none;border:none;cursor:pointer;color:#0c63ce;font-size:11px;padding:0;line-height:1;}
.artista-add{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px dashed #d8e8de;color:#9ab3a5;background:transparent;font-family:inherit;transition:all .15s;}
.artista-add:hover{border-color:#27AE60;color:#27AE60}
.artista-inp{padding:4px 10px;border:1.5px solid #27AE60;border-radius:20px;font-size:13px;font-family:inherit;outline:none;width:150px;background:#fff;color:#1a2e22;}
/* Upload */
.upload{border:2px dashed #d8e8de;border-radius:10px;padding:36px 20px;text-align:center;background:#f8fbf9;cursor:pointer;transition:border-color .2s,background .2s;position:relative;}
.upload:hover{border-color:#27AE60;background:#f0faf4}
.upload input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.upload-icon{font-size:32px;color:#d8e8de;margin-bottom:10px}
.upload h4{font-size:15px;font-weight:600;color:#3D5A47;margin-bottom:4px}
.upload p{font-size:12px;color:#9ab3a5}
.file-btn{margin-top:14px;display:inline-block;padding:8px 20px;border:1.5px solid #d8e8de;border-radius:8px;font-size:13px;color:#3D5A47;background:#fff;pointer-events:none;}
.img-prev{width:100%;max-height:200px;object-fit:cover;border-radius:8px;margin-top:12px;display:none;}
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sb-logo">
      <div class="sq">AV</div>
      <div><div class="name">Yakü</div><div class="sub">Sec. Turismo Girardot</div></div>
    </div>
    <nav class="sb-nav">
      <div class="sb-grp">GENERAL</div>
      <a href="admin_panel.php"><i class="fas fa-th-large"></i> Panel</a>
      <div class="sb-grp">GESTIÓN</div>
      <a href="admin_panel.php?seccion=usuarios"><i class="fas fa-users"></i> Usuarios</a>
      <a href="admin_panel.php?seccion=hoteles"><i class="fas fa-hotel"></i> Hoteles</a>
      <a href="admin_panel.php?seccion=sitios"><i class="fas fa-map-marker-alt"></i> Sitios</a>
      <a href="admin_panel.php?seccion=transportes"><i class="fas fa-bus"></i> Transportes</a>
      <a href="admin_panel.php?seccion=eventos" class="active"><i class="fas fa-calendar-alt"></i> Eventos</a>
      <a href="admin_panel.php?seccion=resenas"><i class="fas fa-star"></i> Reseñas</a>
      <div class="sb-grp">SISTEMA</div>
      <a href="admin_panel.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
      <a href="admin_panel.php?seccion=logs"><i class="fas fa-history"></i> Logs</a>
    </nav>
    <div class="sb-user">
      <div class="av"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
      <div><div class="un"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></div><div class="ur">Sesión activa</div></div>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <div class="ttl">Agregar evento</div>
        <div class="bread"><a href="admin_panel.php?seccion=eventos">Gestión de eventos</a> · Nuevo registro</div>
      </div>
      <div class="topbar-r">
        <a href="admin_panel.php?seccion=eventos" class="btn-c"><i class="fas fa-times"></i> Cancelar</a>
        <button type="button" class="btn-s" onclick="document.getElementById('formEvento').submit()">
          <i class="fas fa-calendar-plus"></i> Guardar evento
        </button>
      </div>
    </div>

    <div class="content">
      <?php if ($mensaje): ?>
        <div class="alert <?php echo $tipo_mensaje; ?>">
          <i class="fas fa-<?php echo $tipo_mensaje==='error'?'exclamation-circle':'check-circle'; ?>"></i>
          <?php echo htmlspecialchars($mensaje); ?>
        </div>
      <?php endif; ?>

      <form id="formEvento" method="POST" action="" enctype="multipart/form-data">

        <!-- INFORMACIÓN DEL EVENTO -->
        <div class="card">
          <div class="ch"><div class="dot" style="background:#27AE60"></div> Información del evento</div>
          <div class="cb">
            <div class="r2 fg">
              <div>
                <label>Título del evento <span>*</span></label>
                <input type="text" name="titulo" placeholder="Ej. Festival del Río Magdalena" required/>
              </div>
              <div>
                <label>Categoría</label>
                <select name="categoria">
                  <option value="">Seleccionar categoría</option>
                  <?php foreach($categorias as $v=>$l): ?><option value="<?php echo $v; ?>"><?php echo $l; ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="r2 fg">
              <div>
                <label>Ciudad <span>*</span></label>
                <input type="text" name="ciudad_evento" placeholder="Girardot" required/>
              </div>
              <div>
                <label>Ubicación / Lugar <span>*</span></label>
                <input type="text" name="ubicacion" placeholder="Ej. Parque Principal, Coliseo Mun." required/>
              </div>
            </div>
            <div class="fg">
              <label>Descripción del evento</label>
              <textarea name="descripcion_evento" id="desc" maxlength="500"
                placeholder="Describe el evento, su historia, programación y qué pueden esperar los asistentes..."
                oninput="document.getElementById('cc').textContent=this.value.length"></textarea>
              <div class="char-count"><span id="cc">0</span> / 500 caracteres</div>
            </div>
          </div>
        </div>

        <!-- FECHAS Y HORARIOS -->
        <div class="card">
          <div class="ch"><div class="dot" style="background:#27AE60"></div> Fechas y horarios</div>
          <div class="cb">
            <div class="r4 fg">
              <div><label>Fecha de inicio</label><input type="date" name="fecha_evento"/></div>
              <div><label>Fecha de fin</label><input type="date" name="fecha_fin"/></div>
              <div><label>Hora de inicio</label><input type="time" name="hora_inicio" value="08:00"/></div>
              <div><label>Hora de fin</label><input type="time" name="hora_fin"/></div>
            </div>
          </div>
        </div>

        <!-- ORGANIZACIÓN Y CONTACTO -->
        <div class="card">
          <div class="ch"><div class="dot" style="background:#F5A623"></div> Organización y contacto</div>
          <div class="cb">
            <div class="r2 fg">
              <div><label>Organizador</label><input type="text" name="organizador" placeholder="Nombre del organizador o entidad"/></div>
              <div><label>Teléfono de contacto</label><input type="tel" name="telefono_evento" placeholder="+57 318 000 0000"/></div>
            </div>
            <div class="r2 fg">
              <div><label>Email de contacto</label><input type="email" name="email_evento" placeholder="evento@correo.com"/></div>
              <div><label>Sitio web</label><input type="url" name="sitio_web_evento" placeholder="https://..."/></div>
            </div>
            <div class="r2 fg">
              <div><label>Costo de entrada (COP)</label><input type="number" name="costo" placeholder="$ 0 (gratis) o $ 50.000" min="0" step="1000"/></div>
              <div><label>Capacidad (personas)</label><input type="number" name="capacidad" placeholder="Ej. 500" min="1"/></div>
            </div>
            <div class="fg">
              <label>Artistas / Invitados especiales</label>
              <div class="artistas-wrap" id="artistasWrap">
                <button type="button" class="artista-add" onclick="addArtista()">
                  <i class="fas fa-plus"></i> Agregar artista
                </button>
              </div>
              <input type="hidden" name="artistas" id="artistasHidden"/>
            </div>
            <div class="fg">
              <label>Patrocinadores</label>
              <input type="text" name="patrocinadores" placeholder="Empresas patrocinadoras, separadas por coma"/>
            </div>
          </div>
        </div>

        <!-- IMAGEN -->
        <div class="card">
          <div class="ch"><div class="dot" style="background:#E74C3C"></div> Imagen del evento</div>
          <div class="cb">
            <label class="upload" id="uploadZone">
              <input type="file" name="imagen" accept="image/*" onchange="prevImg(this)"/>
              <div class="upload-icon"><i class="fas fa-image"></i></div>
              <h4>Arrastra el afiche o imagen aquí</h4>
              <p>PNG, JPG o WEBP · Máx. 5 MB</p>
              <div class="file-btn"><i class="fas fa-folder-open"></i> Seleccionar archivo</div>
            </label>
            <img id="imgPrev" class="img-prev" src="" alt=""/>
          </div>
        </div>

      </form>
    </div>
  </main>
</div>

<script>
// Artistas
var artistas = [];
function updateArtistasHidden() { document.getElementById('artistasHidden').value = artistas.join(','); }
function addArtista() {
    var wrap = document.getElementById('artistasWrap');
    var inp = document.createElement('input');
    inp.type='text'; inp.className='artista-inp'; inp.placeholder='Ej. Carlos Vives';
    inp.addEventListener('keydown', function(e) {
        if (e.key==='Enter') { e.preventDefault(); var v=this.value.trim(); if(v){ artistas.push(v); renderArtistas(); } this.remove(); }
        if (e.key==='Escape') this.remove();
    });
    wrap.insertBefore(inp, wrap.querySelector('.artista-add')); inp.focus();
}
function renderArtistas() {
    var wrap = document.getElementById('artistasWrap');
    wrap.querySelectorAll('.artista-chip').forEach(function(c){ c.remove(); });
    var addBtn = wrap.querySelector('.artista-add');
    artistas.forEach(function(a, i) {
        var chip = document.createElement('div');
        chip.className='artista-chip';
        chip.innerHTML = a + ' <button type="button" onclick="removeArtista('+i+')"><i class="fas fa-times"></i></button>';
        wrap.insertBefore(chip, addBtn);
    });
    updateArtistasHidden();
}
function removeArtista(i) { artistas.splice(i,1); renderArtistas(); }

// Preview imagen
function prevImg(inp) {
    if (inp.files && inp.files[0]) {
        var r=new FileReader(); r.onload=function(e){ var p=document.getElementById('imgPrev'); p.src=e.target.result; p.style.display='block'; }; r.readAsDataURL(inp.files[0]);
    }
}
// Drag & drop
var z=document.getElementById('uploadZone');
z.addEventListener('dragover',function(e){e.preventDefault();this.style.borderColor='#27AE60';this.style.background='#f0faf4';});
z.addEventListener('dragleave',function(){this.style.borderColor='#d8e8de';this.style.background='#f8fbf9';});
z.addEventListener('drop',function(e){e.preventDefault();this.style.borderColor='#d8e8de';this.style.background='#f8fbf9';var f=e.dataTransfer.files[0];if(f){var inp=this.querySelector('input[type=file]');var dt=new DataTransfer();dt.items.add(f);inp.files=dt.files;prevImg(inp);}});
</script>
</body>
</html>
