<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../admin/login.php'); exit;
}
require_once __DIR__ . '/../models/Transporte.php';
$model = new Transporte();
$mensaje = ''; $tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servicios = isset($_POST['servicios']) ? implode(',', array_map('trim', $_POST['servicios'])) : '';
    $data = [
        'tipo'              => trim($_POST['tipo']                    ?? ''),
        'empresa'           => trim($_POST['empresa']                 ?? ''),
        'telefono'          => trim($_POST['telefono_transporte']     ?? '') ?: null,
        'email'             => trim($_POST['email_transporte']        ?? '') ?: null,
        'sitio_web'         => trim($_POST['sitio_web_transporte']    ?? '') ?: null,
        'precio_aproximado' => $_POST['precio_aproximado']            ?? 0,
        'origen'            => trim($_POST['origen']                  ?? '') ?: null,
        'destino'           => trim($_POST['destino']                 ?? '') ?: null,
        'duracion'          => trim($_POST['duracion']                ?? '') ?: null,
        'frecuencia'        => trim($_POST['frecuencia']              ?? '') ?: null,
        'capacidad'         => $_POST['capacidad']                    ?? null,
        'horario_salida'    => $_POST['horario_salida']               ?? null,
        'horario_llegada'   => $_POST['horario_llegada']              ?? null,
        'servicios'         => $servicios,
        'descripcion'       => trim($_POST['descripcion_transporte']  ?? ''),
    ];
    if (empty($data['empresa']) || empty($data['tipo'])) {
        $mensaje = 'Por favor completa los campos obligatorios.'; $tipo_mensaje = 'error';
    } else {
        $resultado = $model->create($data);
        if ($resultado && (is_array($resultado) ? $resultado['success'] : true)) {
            header('Location: admin_panel.php?seccion=transportes&creado=1'); exit;
        } else {
            $mensaje = (is_array($resultado) ? ($resultado['error'] ?? '') : '') ?: 'Error al guardar.';
            $tipo_mensaje = 'error';
        }
    }
}
$servicios_pred = ['WiFi','Aire acondicionado','Comida','Música','TV','Baño a bordo','Carga USB','Acceso discapacitados'];
$tipos = ['bus'=>'Bus','taxi'=>'Taxi','tour'=>'Tour','alquiler'=>'Alquiler de autos','tren'=>'Tren','avion'=>'Avión','barco'=>'Barco','moto'=>'Moto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Agregar transporte · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}
.layout{display:flex;min-height:100vh}
.sidebar{width:260px;flex-shrink:0;background:#0F1923;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:10;}
.sidebar-logo{display:flex;align-items:center;gap:10px;padding:20px 20px 18px;border-bottom:1px solid rgba(255,255,255,0.08);}
.sidebar-logo .sq{width:38px;height:38px;background:#27AE60;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:15px;}
.sidebar-logo .name{font-weight:600;font-size:14px;color:#fff}.sidebar-logo .sub{font-size:11px;color:rgba(255,255,255,0.4)}
.nav{flex:1;padding:12px}
.nav-grp{font-size:10px;font-weight:600;letter-spacing:0.12em;color:rgba(255,255,255,0.3);padding:0 8px;margin:14px 0 5px}
.nav a{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:14px;color:rgba(255,255,255,0.6);text-decoration:none;transition:background .15s,color .15s;margin-bottom:2px;}
.nav a:hover{background:rgba(255,255,255,0.06);color:#fff}.nav a.active{background:rgba(39,174,96,0.18);color:#27AE60}
.nav a i{width:18px;text-align:center;font-size:15px}
.sidebar-user{padding:14px 20px;border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;gap:10px;}
.sidebar-user .av{width:34px;height:34px;border-radius:50%;background:#27AE60;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:#fff;}
.sidebar-user .un{font-size:13px;font-weight:600;color:#fff}.sidebar-user .ur{font-size:11px;color:rgba(255,255,255,0.4)}
.main{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh}
.topbar{background:#fff;border-bottom:1px solid #e8eee9;padding:14px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:5;}
.topbar .ttl{font-size:20px;font-weight:700;color:#0D2B1B}
.topbar .bread{font-size:12px;color:#6B8A75;margin-top:2px}
.topbar .bread a{color:#27AE60;text-decoration:none}.topbar .bread a:hover{text-decoration:underline}
.topbar-right{display:flex;gap:10px}
.btn-cancel{padding:10px 22px;border:1.5px solid #d8e8de;background:#fff;border-radius:9px;font-size:14px;font-family:inherit;color:#3D5A47;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-cancel:hover{background:#f0f5f2}
.btn-save{padding:10px 22px;background:#27AE60;border:none;border-radius:9px;font-size:14px;font-weight:600;font-family:inherit;color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:background .2s;}
.btn-save:hover{background:#1e8a4a}
.content{padding:28px 40px;max-width:820px;margin:0 auto;width:100%}
.alert{padding:12px 16px;border-radius:8px;font-size:14px;margin-bottom:20px;display:flex;gap:10px;align-items:center;}
.alert.error{background:#FEF0F0;color:#C0392B;border:1px solid #FAC0C0}.alert.ok{background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8}
.card{background:#fff;border:1px solid #e0ece6;border-radius:12px;overflow:hidden;margin-bottom:20px;}
.card-header{display:flex;align-items:center;gap:8px;padding:14px 20px;border-bottom:1px solid #f0f5f2;font-size:14px;font-weight:600;color:#0D2B1B;}
.card-header .dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.card-body{padding:20px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.fg{margin-bottom:16px}.fg:last-child{margin-bottom:0}
.fg label{display:block;font-size:13px;font-weight:500;color:#3D5A47;margin-bottom:7px;}
.fg label span{color:#E74C3C;margin-left:2px}
.fg input,.fg select,.fg textarea{width:100%;padding:10px 14px;border:1.5px solid #d8e8de;border-radius:8px;font-size:14px;font-family:inherit;background:#f8fbf9;color:#0D2B1B;outline:none;transition:border-color .2s,background .2s;}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:#27AE60;background:#fff}
.fg input::placeholder,.fg textarea::placeholder{color:#9ab3a5}
.fg textarea{resize:vertical;min-height:90px}
.chips{display:flex;flex-wrap:wrap;gap:8px;padding:14px;border:1.5px solid #d8e8de;border-radius:8px;background:#f8fbf9;min-height:52px;}
.chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px solid transparent;transition:all .15s;user-select:none;}
.chip.off{background:#fff;border-color:#d8e8de;color:#6B8A75}.chip.on{background:#e8f5ee;border-color:#27AE60;color:#1B6B3A}
.chip i{font-size:12px}
.chip-add{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;border:1.5px dashed #d8e8de;color:#9ab3a5;background:transparent;font-family:inherit;transition:all .15s;}
.chip-add:hover{border-color:#27AE60;color:#27AE60}
.custom-inp{padding:4px 10px;border:1.5px solid #27AE60;border-radius:20px;font-size:13px;font-family:inherit;outline:none;width:130px;background:#fff;color:#1a2e22;}
.ruta-arrow{display:flex;align-items:center;gap:12px;}
.ruta-arrow .arrow{font-size:20px;color:#27AE60;flex-shrink:0;margin-top:24px;}
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="sq">AV</div>
      <div><div class="name">Yakü</div><div class="sub">Sec. Turismo Girardot</div></div>
    </div>
    <nav class="nav">
      <div class="nav-grp">GENERAL</div>
      <a href="admin_panel.php"><i class="fas fa-th-large"></i> Panel</a>
      <div class="nav-grp">GESTIÓN</div>
      <a href="admin_panel.php?seccion=usuarios"><i class="fas fa-users"></i> Usuarios</a>
      <a href="admin_panel.php?seccion=hoteles"><i class="fas fa-hotel"></i> Hoteles</a>
      <a href="admin_panel.php?seccion=sitios"><i class="fas fa-map-marker-alt"></i> Sitios</a>
      <a href="admin_panel.php?seccion=transportes" class="active"><i class="fas fa-bus"></i> Transportes</a>
      <a href="admin_panel.php?seccion=eventos"><i class="fas fa-calendar-alt"></i> Eventos</a>
      <a href="admin_panel.php?seccion=resenas"><i class="fas fa-star"></i> Reseñas</a>
      <div class="nav-grp">SISTEMA</div>
      <a href="admin_panel.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
      <a href="admin_panel.php?seccion=logs"><i class="fas fa-history"></i> Logs</a>
    </nav>
    <div class="sidebar-user">
      <div class="av"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
      <div><div class="un"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></div><div class="ur">Sesión activa</div></div>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <div class="ttl">Agregar transporte</div>
        <div class="bread"><a href="admin_panel.php?seccion=transportes">Gestión de transportes</a> · Nuevo registro</div>
      </div>
      <div class="topbar-right">
        <a href="admin_panel.php?seccion=transportes" class="btn-cancel"><i class="fas fa-times"></i> Cancelar</a>
        <button type="button" class="btn-save" onclick="document.getElementById('formTransporte').submit()">
          <i class="fas fa-bus"></i> Guardar transporte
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

      <form id="formTransporte" method="POST" action="">

        <!-- INFORMACIÓN BÁSICA -->
        <div class="card">
          <div class="card-header"><div class="dot" style="background:#27AE60"></div> Información básica</div>
          <div class="card-body">
            <div class="row2 fg">
              <div>
                <label>Tipo de transporte <span>*</span></label>
                <select name="tipo" required>
                  <option value="">Seleccionar tipo</option>
                  <?php foreach($tipos as $val => $lbl): ?>
                    <option value="<?php echo $val; ?>"><?php echo $lbl; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label>Nombre de la empresa <span>*</span></label>
                <input type="text" name="empresa" placeholder="Ej. Transportes Río Grande" required/>
              </div>
            </div>
            <div class="fg">
              <label>Descripción</label>
              <textarea name="descripcion_transporte" placeholder="Información adicional del servicio de transporte..."></textarea>
            </div>
          </div>
        </div>

        <!-- CONTACTO -->
        <div class="card">
          <div class="card-header"><div class="dot" style="background:#27AE60"></div> Contacto</div>
          <div class="card-body">
            <div class="row2 fg">
              <div><label>Teléfono</label><input type="tel" name="telefono_transporte" placeholder="+57 318 000 0000"/></div>
              <div><label>Email</label><input type="email" name="email_transporte" placeholder="contacto@empresa.com"/></div>
            </div>
            <div class="row2">
              <div class="fg"><label>Sitio web</label><input type="url" name="sitio_web_transporte" placeholder="https://..."/></div>
              <div class="fg"><label>Precio aproximado (COP)</label><input type="number" name="precio_aproximado" placeholder="$ 50.000" min="0" step="1000"/></div>
            </div>
          </div>
        </div>

        <!-- RUTA Y HORARIOS -->
        <div class="card">
          <div class="card-header"><div class="dot" style="background:#F5A623"></div> Ruta y horarios</div>
          <div class="card-body">
            <div class="fg">
              <label>Ruta</label>
              <div class="ruta-arrow">
                <input type="text" name="origen" placeholder="Ciudad / Lugar de origen" style="flex:1"/>
                <div class="arrow"><i class="fas fa-arrow-right"></i></div>
                <input type="text" name="destino" placeholder="Ciudad / Lugar de destino" style="flex:1"/>
              </div>
            </div>
            <div class="row3 fg">
              <div><label>Duración del viaje</label><input type="text" name="duracion" placeholder="Ej. 2 horas"/></div>
              <div><label>Horario de salida</label><input type="time" name="horario_salida"/></div>
              <div><label>Horario de llegada</label><input type="time" name="horario_llegada"/></div>
            </div>
            <div class="row2">
              <div class="fg"><label>Frecuencia</label><input type="text" name="frecuencia" placeholder="Ej. Cada hora, Diario..."/></div>
              <div class="fg"><label>Capacidad (personas)</label><input type="number" name="capacidad" placeholder="50" min="1"/></div>
            </div>
          </div>
        </div>

        <!-- SERVICIOS -->
        <div class="card">
          <div class="card-header"><div class="dot" style="background:#3498db"></div> Servicios incluidos</div>
          <div class="card-body">
            <div class="chips" id="chipsWrap">
              <?php foreach($servicios_pred as $srv): ?>
                <div class="chip off" onclick="toggleChip(this,'<?php echo $srv; ?>')">
                  <i class="fas fa-plus"></i> <?php echo $srv; ?>
                </div>
              <?php endforeach; ?>
              <button type="button" class="chip-add" onclick="addCustom()"><i class="fas fa-plus"></i> Agregar</button>
              <input type="hidden" name="servicios" id="svcHidden"/>
            </div>
          </div>
        </div>

      </form>
    </div>
  </main>
</div>

<script>
var sel=[];
function toggleChip(el,n){var i=sel.indexOf(n);if(i===-1){sel.push(n);el.classList.replace('off','on');el.querySelector('i').className='fas fa-check';}else{sel.splice(i,1);el.classList.replace('on','off');el.querySelector('i').className='fas fa-plus';}document.getElementById('svcHidden').value=sel.join(',');}
function addCustom(){var w=document.getElementById('chipsWrap');var inp=document.createElement('input');inp.type='text';inp.className='custom-inp';inp.placeholder='Ej. GPS';inp.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();var v=this.value.trim();if(v){var c=document.createElement('div');c.className='chip on';c.innerHTML='<i class="fas fa-check"></i> '+v;c.onclick=function(){toggleChip(this,v);};w.insertBefore(c,w.querySelector('.chip-add'));sel.push(v);document.getElementById('svcHidden').value=sel.join(',');}this.remove();}if(e.key==='Escape')this.remove();});w.insertBefore(inp,w.querySelector('.chip-add'));inp.focus();}
</script>
</body>
</html>
