<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

require_once __DIR__ . '/../models/Hotel.php';

$hotelModel = new Hotel();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servicios = isset($_POST['servicios']) ? implode(',', array_map('trim', $_POST['servicios'])) : '';

    $data = [
        'nombre'           => trim($_POST['nombre_hotel']     ?? ''),
        'categoria'        => trim($_POST['categoria']        ?? ''),
        'ciudad'           => trim($_POST['ciudad_hotel']     ?? ''),
        'direccion'        => trim($_POST['direccion_hotel']  ?? ''),
        'telefono'         => trim($_POST['telefono_hotel']   ?? '') ?: null,
        'email'            => trim($_POST['email_hotel']      ?? '') ?: null,
        'sitio_web'        => trim($_POST['sitio_web_hotel']  ?? '') ?: null,
        'precio_noche'     => $_POST['precio_noche']          ?? null,
        'habitaciones'     => $_POST['habitaciones']          ?? null,
        'horario_checkin'  => $_POST['horario_checkin']       ?? null,
        'horario_checkout' => $_POST['horario_checkout']      ?? null,
        'servicios'        => $servicios,
        'descripcion'      => trim($_POST['descripcion_hotel'] ?? ''),
    ];

    if (empty($data['nombre']) || empty($data['ciudad']) || empty($data['direccion'])) {
        $mensaje = 'Por favor completa los campos obligatorios.';
        $tipo_mensaje = 'error';
    } else {
        // Manejar imagen
        if (!empty($_FILES['imagen']['name'])) {
            $ext      = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre   = 'hotel_' . time() . '.' . $ext;
            $destino  = __DIR__ . '/../uploads/' . $nombre;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                $data['imagen'] = $nombre;
            }
        }

        $resultado = $hotelModel->create($data);
        if ($resultado && (is_array($resultado) ? $resultado['success'] : true)) {
            header('Location: admin_panel.php?seccion=hoteles&creado=1');
            exit;
        } else {
            $mensaje = (is_array($resultado) ? ($resultado['error'] ?? '') : '') ?: 'Error al guardar el hotel.';
            $tipo_mensaje = 'error';
        }
    }
}

$servicios_predefinidos = ['WiFi','Piscina','Restaurante','Estacionamiento','Spa','Gimnasio','Bar','Aire acondicionado','Lavandería','Room service'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agregar hotel · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}

/* ── Layout ── */
.ah-layout{display:flex;min-height:100vh}

/* ── Sidebar ── */
.ah-sidebar{
    width:260px;flex-shrink:0;
    background:#0F1923;
    display:flex;flex-direction:column;
    padding:0;
    position:fixed;top:0;left:0;height:100vh;
    z-index:10;
}
.ah-sidebar-logo{
    display:flex;align-items:center;gap:10px;
    padding:20px 20px 18px;
    border-bottom:1px solid rgba(255,255,255,0.08);
}
.ah-sidebar-logo .sq{
    width:38px;height:38px;background:#27AE60;
    border-radius:10px;display:flex;align-items:center;
    justify-content:center;font-weight:700;color:#fff;font-size:15px;
}
.ah-sidebar-logo .txt .name{font-weight:600;font-size:14px;color:#fff}
.ah-sidebar-logo .txt .sub{font-size:11px;color:rgba(255,255,255,0.4)}
.ah-nav{flex:1;padding:12px}
.ah-nav-grp{font-size:10px;font-weight:600;letter-spacing:0.12em;color:rgba(255,255,255,0.3);padding:0 8px;margin:14px 0 5px}
.ah-nav a{
    display:flex;align-items:center;gap:10px;
    padding:9px 12px;border-radius:8px;
    font-size:14px;color:rgba(255,255,255,0.6);
    text-decoration:none;transition:background .15s,color .15s;margin-bottom:2px;
}
.ah-nav a:hover{background:rgba(255,255,255,0.06);color:#fff}
.ah-nav a.active{background:rgba(39,174,96,0.18);color:#27AE60}
.ah-nav a i{width:18px;text-align:center;font-size:15px}
.ah-sidebar-user{
    padding:14px 20px;border-top:1px solid rgba(255,255,255,0.08);
    display:flex;align-items:center;gap:10px;
}
.ah-sidebar-user .av{
    width:34px;height:34px;border-radius:50%;background:#27AE60;
    display:flex;align-items:center;justify-content:center;
    font-size:13px;font-weight:600;color:#fff;
}
.ah-sidebar-user .inf .un{font-size:13px;font-weight:600;color:#fff}
.ah-sidebar-user .inf .ur{font-size:11px;color:rgba(255,255,255,0.4)}

/* ── Main ── */
.ah-main{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh}

/* Topbar */
.ah-topbar{
    background:#fff;border-bottom:1px solid #e8eee9;
    padding:14px 32px;
    display:flex;align-items:center;justify-content:space-between;
    position:sticky;top:0;z-index:5;
}
.ah-topbar-left .ttl{font-size:20px;font-weight:700;color:#0D2B1B}
.ah-topbar-left .bread{font-size:12px;color:#6B8A75;margin-top:2px}
.ah-topbar-left .bread a{color:#27AE60;text-decoration:none}
.ah-topbar-left .bread a:hover{text-decoration:underline}
.ah-topbar-right{display:flex;gap:10px}
.ah-btn-cancel{
    padding:10px 22px;border:1.5px solid #d8e8de;
    background:#fff;border-radius:9px;font-size:14px;
    font-family:inherit;color:#3D5A47;cursor:pointer;
    text-decoration:none;display:inline-flex;align-items:center;gap:7px;
    transition:background .2s;
}
.ah-btn-cancel:hover{background:#f0f5f2}
.ah-btn-save{
    padding:10px 22px;background:#27AE60;
    border:none;border-radius:9px;font-size:14px;
    font-weight:600;font-family:inherit;color:#fff;
    cursor:pointer;display:inline-flex;align-items:center;gap:7px;
    transition:background .2s;
}
.ah-btn-save:hover{background:#1e8a4a}

/* Content */
.ah-content{padding:28px 40px;max-width:820px;margin:0 auto;width:100%}

/* Alert */
.ah-alert{
    padding:12px 16px;border-radius:8px;
    font-size:14px;margin-bottom:20px;
    display:flex;gap:10px;align-items:center;
}
.ah-alert.error{background:#FEF0F0;color:#C0392B;border:1px solid #FAC0C0}
.ah-alert.ok{background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8}

/* Cards de sección */
.ah-card{
    background:#fff;border:1px solid #e0ece6;
    border-radius:12px;overflow:hidden;margin-bottom:20px;
}
.ah-card-header{
    display:flex;align-items:center;gap:8px;
    padding:14px 20px;border-bottom:1px solid #f0f5f2;
    font-size:14px;font-weight:600;color:#0D2B1B;
}
.ah-card-header .dot{
    width:10px;height:10px;border-radius:50%;flex-shrink:0;
}
.ah-card-body{padding:20px}

/* Form */
.ah-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.ah-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.ah-fg{margin-bottom:16px}
.ah-fg:last-child{margin-bottom:0}
.ah-fg label{
    display:block;font-size:13px;font-weight:500;
    color:#3D5A47;margin-bottom:7px;
}
.ah-fg label span{color:#E74C3C;margin-left:2px}
.ah-fg input,
.ah-fg select,
.ah-fg textarea{
    width:100%;padding:10px 14px;
    border:1.5px solid #d8e8de;border-radius:8px;
    font-size:14px;font-family:inherit;
    background:#f8fbf9;color:#0D2B1B;outline:none;
    transition:border-color .2s,background .2s;
}
.ah-fg input:focus,
.ah-fg select:focus,
.ah-fg textarea:focus{border-color:#27AE60;background:#fff}
.ah-fg input::placeholder,
.ah-fg textarea::placeholder{color:#9ab3a5}
.ah-fg textarea{resize:vertical;min-height:100px}
.ah-fg .char-count{
    font-size:11px;color:#9ab3a5;text-align:right;margin-top:4px;
}

/* Estrellas select */
.ah-fg .star-select{position:relative}

/* Servicios chips */
.ah-servicios-wrap{
    display:flex;flex-wrap:wrap;gap:8px;
    padding:14px;
    border:1.5px solid #d8e8de;border-radius:8px;
    background:#f8fbf9;min-height:52px;
}
.ah-chip{
    display:inline-flex;align-items:center;gap:6px;
    padding:5px 12px;border-radius:20px;
    font-size:13px;font-weight:500;cursor:pointer;
    border:1.5px solid transparent;
    transition:all .15s;
    user-select:none;
}
.ah-chip.off{background:#fff;border-color:#d8e8de;color:#6B8A75}
.ah-chip.on{background:#e8f5ee;border-color:#27AE60;color:#1B6B3A}
.ah-chip i{font-size:12px}
.ah-chip-add{
    display:inline-flex;align-items:center;gap:6px;
    padding:5px 12px;border-radius:20px;
    font-size:13px;font-weight:500;cursor:pointer;
    border:1.5px dashed #d8e8de;color:#9ab3a5;
    background:transparent;font-family:inherit;
    transition:all .15s;
}
.ah-chip-add:hover{border-color:#27AE60;color:#27AE60}
.ah-custom-input{
    padding:4px 10px;border:1.5px solid #27AE60;
    border-radius:20px;font-size:13px;font-family:inherit;
    outline:none;width:130px;background:#fff;color:#1a2e22;
}

/* Upload imagen */
.ah-upload{
    border:2px dashed #d8e8de;border-radius:10px;
    padding:36px 20px;text-align:center;
    background:#f8fbf9;cursor:pointer;
    transition:border-color .2s,background .2s;
    position:relative;
}
.ah-upload:hover{border-color:#27AE60;background:#f0faf4}
.ah-upload input[type=file]{
    position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;
}
.ah-upload-icon{font-size:32px;color:#d8e8de;margin-bottom:10px}
.ah-upload h4{font-size:15px;font-weight:600;color:#3D5A47;margin-bottom:4px}
.ah-upload p{font-size:12px;color:#9ab3a5}
.ah-upload .ah-file-btn{
    margin-top:14px;display:inline-block;
    padding:8px 20px;border:1.5px solid #d8e8de;
    border-radius:8px;font-size:13px;color:#3D5A47;
    background:#fff;pointer-events:none;
}
.ah-preview{
    width:100%;max-height:200px;object-fit:cover;
    border-radius:8px;margin-top:12px;display:none;
}
</style>
</head>
<body>
<div class="ah-layout">

  <!-- SIDEBAR -->
  <aside class="ah-sidebar">
    <div class="ah-sidebar-logo">
      <div class="sq">AV</div>
      <div class="txt">
        <div class="name">Yakü</div>
        <div class="sub">Sec. Turismo Girardot</div>
      </div>
    </div>
    <nav class="ah-nav">
      <div class="ah-nav-grp">GENERAL</div>
      <a href="admin_panel.php"><i class="fas fa-th-large"></i> Panel</a>
      <div class="ah-nav-grp">GESTIÓN</div>
      <a href="admin_panel.php?seccion=usuarios"><i class="fas fa-users"></i> Usuarios</a>
      <a href="admin_panel.php?seccion=hoteles" class="active"><i class="fas fa-hotel"></i> Hoteles</a>
      <a href="admin_panel.php?seccion=sitios"><i class="fas fa-map-marker-alt"></i> Sitios</a>
      <a href="admin_panel.php?seccion=transportes"><i class="fas fa-bus"></i> Transportes</a>
      <a href="admin_panel.php?seccion=eventos"><i class="fas fa-calendar-alt"></i> Eventos</a>
      <a href="admin_panel.php?seccion=resenas"><i class="fas fa-star"></i> Reseñas</a>
      <div class="ah-nav-grp">SISTEMA</div>
      <a href="admin_panel.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
      <a href="admin_panel.php?seccion=logs"><i class="fas fa-history"></i> Logs</a>
    </nav>
    <div class="ah-sidebar-user">
      <div class="av"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
      <div class="inf">
        <div class="un"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></div>
        <div class="ur">Sesión activa</div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="ah-main">

    <!-- TOPBAR -->
    <div class="ah-topbar">
      <div class="ah-topbar-left">
        <div class="ttl">Agregar hotel</div>
        <div class="bread">
          <a href="admin_panel.php?seccion=hoteles">Gestión de hoteles</a> · Nuevo registro
        </div>
      </div>
      <div class="ah-topbar-right">
        <a href="admin_panel.php?seccion=hoteles" class="ah-btn-cancel">
          <i class="fas fa-times"></i> Cancelar
        </a>
        <button type="button" class="ah-btn-save" onclick="document.getElementById('formHotel').submit()">
          <i class="fas fa-save"></i> Guardar hotel
        </button>
      </div>
    </div>

    <!-- CONTENT -->
    <div class="ah-content">

      <?php if ($mensaje): ?>
        <div class="ah-alert <?php echo $tipo_mensaje; ?>">
          <i class="fas fa-<?php echo $tipo_mensaje==='error'?'exclamation-circle':'check-circle'; ?>"></i>
          <?php echo htmlspecialchars($mensaje); ?>
        </div>
      <?php endif; ?>

      <form id="formHotel" method="POST" action="" enctype="multipart/form-data">

        <!-- INFO BÁSICA -->
        <div class="ah-card">
          <div class="ah-card-header">
            <div class="dot" style="background:#27AE60"></div>
            Información básica
          </div>
          <div class="ah-card-body">
            <div class="ah-row ah-fg">
              <div>
                <label>Nombre del hotel <span>*</span></label>
                <input type="text" name="nombre_hotel" placeholder="Ej. Hotel Río Grande" required/>
              </div>
              <div>
                <label>Categoría (estrellas)</label>
                <select name="categoria">
                  <option value="">Seleccionar</option>
                  <option value="1 estrella">⭐ 1 estrella</option>
                  <option value="2 estrellas">⭐⭐ 2 estrellas</option>
                  <option value="3 estrellas" selected>⭐⭐⭐ 3 estrellas</option>
                  <option value="4 estrellas">⭐⭐⭐⭐ 4 estrellas</option>
                  <option value="5 estrellas">⭐⭐⭐⭐⭐ 5 estrellas</option>
                  <option value="boutique">🏛 Boutique</option>
                </select>
              </div>
            </div>
            <div class="ah-row ah-fg">
              <div>
                <label>Ciudad <span>*</span></label>
                <input type="text" name="ciudad_hotel" placeholder="Girardot" required/>
              </div>
              <div>
                <label>Dirección <span>*</span></label>
                <input type="text" name="direccion_hotel" placeholder="Cra. 10 # 15-30" required/>
              </div>
            </div>
            <div class="ah-fg">
              <label>Descripción del hotel</label>
              <textarea name="descripcion_hotel" id="desc" maxlength="500"
                placeholder="Describe las características, ambiente y atractivos del hotel. Esta información aparecerá en la ficha pública del establecimiento..."
                oninput="document.getElementById('charCount').textContent=this.value.length"></textarea>
              <div class="char-count"><span id="charCount">0</span> / 500 caracteres</div>
            </div>
          </div>
        </div>

        <!-- CONTACTO Y TARIFAS -->
        <div class="ah-card">
          <div class="ah-card-header">
            <div class="dot" style="background:#27AE60"></div>
            Contacto y tarifas
          </div>
          <div class="ah-card-body">
            <div class="ah-row ah-fg">
              <div>
                <label>Teléfono</label>
                <input type="tel" name="telefono_hotel" placeholder="+57 318 000 0000"/>
              </div>
              <div>
                <label>Email de contacto</label>
                <input type="email" name="email_hotel" placeholder="hotel@correo.com"/>
              </div>
            </div>
            <div class="ah-row">
              <div class="ah-fg">
                <label>Sitio web</label>
                <input type="url" name="sitio_web_hotel" placeholder="https://..."/>
              </div>
              <div class="ah-fg">
                <label>Precio por noche (COP)</label>
                <input type="number" name="precio_noche" placeholder="$ 150.000" min="0" step="1000"/>
              </div>
            </div>
          </div>
        </div>

        <!-- DETALLES OPERATIVOS -->
        <div class="ah-card">
          <div class="ah-card-header">
            <div class="dot" style="background:#F5A623"></div>
            Detalles operativos
          </div>
          <div class="ah-card-body">
            <div class="ah-row-3 ah-fg">
              <div>
                <label>N° de habitaciones</label>
                <input type="number" name="habitaciones" placeholder="20" min="0"/>
              </div>
              <div>
                <label>Hora de check-in</label>
                <input type="time" name="horario_checkin" value="15:00"/>
              </div>
              <div>
                <label>Hora de check-out</label>
                <input type="time" name="horario_checkout" value="12:00"/>
              </div>
            </div>
            <div class="ah-fg">
              <label>Servicios disponibles</label>
              <div class="ah-servicios-wrap" id="serviciosWrap">
                <?php foreach ($servicios_predefinidos as $srv): ?>
                  <div class="ah-chip off" onclick="toggleChip(this,'<?php echo $srv; ?>')">
                    <i class="fas fa-plus"></i> <?php echo $srv; ?>
                  </div>
                <?php endforeach; ?>
                <button type="button" class="ah-chip-add" onclick="mostrarInputCustom()">
                  <i class="fas fa-plus"></i> Agregar
                </button>
                <input type="hidden" name="servicios[]" id="serviciosHidden"/>
              </div>
            </div>
          </div>
        </div>

        <!-- IMAGEN -->
        <div class="ah-card">
          <div class="ah-card-header">
            <div class="dot" style="background:#E74C3C"></div>
            Imagen del hotel
          </div>
          <div class="ah-card-body">
            <label class="ah-upload" id="uploadZone">
              <input type="file" name="imagen" accept="image/*" onchange="previewImg(this)"/>
              <div class="ah-upload-icon"><i class="fas fa-image"></i></div>
              <h4>Arrastra la imagen aquí</h4>
              <p>PNG, JPG o WEBP · Máx. 5 MB</p>
              <div class="ah-file-btn"><i class="fas fa-folder-open"></i> Seleccionar archivo</div>
            </label>
            <img id="imgPreview" class="ah-preview" src="" alt="Preview"/>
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
    if (idx === -1) {
        seleccionados.push(nombre);
        el.classList.remove('off');
        el.classList.add('on');
        el.querySelector('i').className = 'fas fa-check';
    } else {
        seleccionados.splice(idx, 1);
        el.classList.remove('on');
        el.classList.add('off');
        el.querySelector('i').className = 'fas fa-plus';
    }
    actualizarHidden();
}

function actualizarHidden() {
    document.getElementById('serviciosHidden').value = seleccionados.join(',');
}

function mostrarInputCustom() {
    var wrap = document.getElementById('serviciosWrap');
    var inp = document.createElement('input');
    inp.type = 'text';
    inp.className = 'ah-custom-input';
    inp.placeholder = 'Ej. Jacuzzi';
    inp.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var val = this.value.trim();
            if (val) {
                var chip = document.createElement('div');
                chip.className = 'ah-chip on';
                chip.innerHTML = '<i class="fas fa-check"></i> ' + val;
                chip.onclick = function() { toggleChip(this, val); };
                wrap.insertBefore(chip, wrap.querySelector('.ah-chip-add'));
                seleccionados.push(val);
                actualizarHidden();
            }
            this.remove();
        }
        if (e.key === 'Escape') { this.remove(); }
    });
    wrap.insertBefore(inp, wrap.querySelector('.ah-chip-add'));
    inp.focus();
}

function previewImg(input) {
    var preview = document.getElementById('imgPreview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Drag & drop
var zone = document.getElementById('uploadZone');
zone.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.style.borderColor = '#27AE60';
    this.style.background = '#f0faf4';
});
zone.addEventListener('dragleave', function() {
    this.style.borderColor = '#d8e8de';
    this.style.background = '#f8fbf9';
});
zone.addEventListener('drop', function(e) {
    e.preventDefault();
    this.style.borderColor = '#d8e8de';
    this.style.background = '#f8fbf9';
    var file = e.dataTransfer.files[0];
    if (file) {
        var inp = this.querySelector('input[type=file]');
        var dt = new DataTransfer();
        dt.items.add(file);
        inp.files = dt.files;
        previewImg(inp);
    }
});
</script>
</body>
</html>
