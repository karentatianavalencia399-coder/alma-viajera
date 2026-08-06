<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Permiso.php';

$usuarioModel = new Usuario();
$permisoModel = new Permiso();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rol        = trim($_POST['rol'] ?? 'usuario');
    $permisos   = $_POST['permisos'] ?? [];

    $data = [
        'nombre'   => trim($_POST['nombre_completo'] ?? ''),
        'usuario'  => trim($_POST['nuevo_usuario'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? '') ?: null,
        'password' => $_POST['nuevo_password'] ?? '',
        'rol'      => $rol,
        'estado'   => 'activo',
    ];

    if (empty($data['nombre']) || empty($data['email']) || empty($data['password'])) {
        $mensaje = 'Por favor completa todos los campos obligatorios.';
        $tipo_mensaje = 'error';
    } else {
        $resultado = $usuarioModel->create($data);
        if ($resultado['success']) {
            // Guardar permisos si es sub-admin
            if ($rol === 'sub-admin' && !empty($permisos)) {
                $permisoModel->sync($resultado['id'], $permisos);
            }
            header('Location: admin_panel.php?seccion=usuarios&creado=1');
            exit;
        } else {
            $mensaje = $resultado['error'] ?? 'Error al crear el usuario.';
            $tipo_mensaje = 'error';
        }
    }
}

$permisos_lista = Permiso::LISTA;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Nuevo usuario · Yakü</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; font-family: 'Inter', -apple-system, sans-serif; background: #f4f6f8; color: #1a2e22; }

/* ── Layout ── */
.nu-layout { display: flex; min-height: 100vh; }

/* ── Sidebar (copiado del panel) ── */
.nu-sidebar {
    width: 260px; flex-shrink: 0;
    background: #0F1923;
    display: flex; flex-direction: column;
    padding: 20px 0;
    position: fixed; top: 0; left: 0; height: 100vh;
    z-index: 10;
}
.nu-sidebar-logo {
    display: flex; align-items: center; gap: 10px;
    padding: 0 20px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    margin-bottom: 16px;
}
.nu-sidebar-logo .logo-sq {
    width: 38px; height: 38px; background: #27AE60;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; color: #fff; font-size: 15px;
}
.nu-sidebar-logo .logo-txt { color: #fff; }
.nu-sidebar-logo .logo-txt .name { font-weight: 600; font-size: 14px; }
.nu-sidebar-logo .logo-txt .sub { font-size: 11px; color: rgba(255,255,255,0.45); }

.nu-sidebar-nav { flex: 1; padding: 0 12px; }
.nu-nav-group { font-size: 10px; font-weight: 600; letter-spacing: 0.12em; color: rgba(255,255,255,0.3); padding: 0 8px; margin: 16px 0 6px; }
.nu-sidebar-nav a {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px; border-radius: 8px;
    font-size: 14px; color: rgba(255,255,255,0.6);
    text-decoration: none; transition: background 0.15s, color 0.15s;
    margin-bottom: 2px;
}
.nu-sidebar-nav a:hover { background: rgba(255,255,255,0.06); color: #fff; }
.nu-sidebar-nav a.active { background: rgba(39,174,96,0.18); color: #27AE60; }
.nu-sidebar-nav a i { width: 18px; text-align: center; font-size: 15px; }

.nu-sidebar-user {
    padding: 16px 20px;
    border-top: 1px solid rgba(255,255,255,0.08);
    display: flex; align-items: center; gap: 10px;
}
.nu-sidebar-user .avatar {
    width: 34px; height: 34px; border-radius: 50%;
    background: #27AE60;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 600; color: #fff;
}
.nu-sidebar-user .info .uname { font-size: 13px; font-weight: 600; color: #fff; }
.nu-sidebar-user .info .urole { font-size: 11px; color: rgba(255,255,255,0.4); }

/* ── Main ── */
.nu-main {
    margin-left: 260px;
    flex: 1;
    display: flex; flex-direction: column;
}

/* Topbar */
.nu-topbar {
    background: #fff;
    border-bottom: 1px solid #e8eee9;
    padding: 14px 32px;
    display: flex; align-items: center; justify-content: space-between;
}
.nu-topbar-title { font-size: 20px; font-weight: 700; color: #0D2B1B; }
.nu-topbar-bread { font-size: 12px; color: #6B8A75; margin-top: 2px; }
.nu-topbar-bread a { color: #27AE60; text-decoration: none; }
.nu-topbar-bread a:hover { text-decoration: underline; }

/* Content */
.nu-content { padding: 28px 40px; max-width: 780px; margin: 0 auto; width: 100%; }

/* Alert */
.nu-alert {
    padding: 12px 16px; border-radius: 8px;
    font-size: 14px; margin-bottom: 20px;
    display: flex; gap: 10px; align-items: center;
}
.nu-alert.error { background: #FEF0F0; color: #C0392B; border: 1px solid #FAC0C0; }
.nu-alert.ok    { background: #EAF7EF; color: #1B6B3A; border: 1px solid #9FD9B8; }

/* Sections */
.nu-section-label {
    font-size: 11px; font-weight: 600; letter-spacing: 0.14em;
    text-transform: uppercase; color: #6B8A75; margin-bottom: 14px;
}

/* Tipo cuenta cards */
.nu-type-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 24px; }
.nu-type-card {
    border: 1.5px solid #e0ece6; border-radius: 12px;
    padding: 20px; cursor: pointer;
    transition: border-color 0.2s, background 0.2s;
    position: relative;
    background: #fff;
}
.nu-type-card:hover { border-color: #27AE60; }
.nu-type-card.selected { border-color: #27AE60; background: #f0faf4; }
.nu-type-card .check {
    position: absolute; top: 12px; right: 12px;
    width: 22px; height: 22px; border-radius: 50%;
    background: #27AE60;
    display: none; align-items: center; justify-content: center;
    color: #fff; font-size: 12px;
}
.nu-type-card.selected .check { display: flex; }
.nu-type-card .icon {
    width: 44px; height: 44px; border-radius: 10px;
    background: #f0faf4; border: 1px solid #c8e8d4;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; color: #27AE60; margin-bottom: 12px;
}
.nu-type-card .ttl { font-size: 15px; font-weight: 600; color: #0D2B1B; margin-bottom: 5px; }
.nu-type-card .dsc { font-size: 13px; color: #6B8A75; line-height: 1.5; }

/* Permisos */
.nu-permisos-box {
    background: #f0faf4; border: 1.5px solid #c8e8d4;
    border-radius: 12px; padding: 20px; margin-bottom: 24px;
    display: none;
}
.nu-permisos-box.visible { display: block; }
.nu-permisos-title {
    font-size: 14px; font-weight: 600; color: #27AE60;
    margin-bottom: 14px; display: flex; align-items: center; gap: 8px;
}
.nu-permisos-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.nu-perm-item {
    display: flex; align-items: center; gap: 9px;
    font-size: 14px; color: #1a2e22; cursor: pointer;
}
.nu-perm-item input[type="checkbox"] {
    width: 18px; height: 18px; accent-color: #27AE60; cursor: pointer; flex-shrink: 0;
}

/* Form datos */
.nu-card {
    background: #fff; border: 1px solid #e0ece6;
    border-radius: 12px; padding: 24px; margin-bottom: 24px;
}
.nu-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.nu-form-group { margin-bottom: 16px; }
.nu-form-group:last-child { margin-bottom: 0; }
.nu-form-group label {
    display: block; font-size: 13px; font-weight: 500;
    color: #3D5A47; margin-bottom: 7px;
}
.nu-form-group label span { color: #E74C3C; margin-left: 2px; }
.nu-form-group input,
.nu-form-group select {
    width: 100%; padding: 10px 14px;
    border: 1.5px solid #d8e8de; border-radius: 8px;
    font-size: 14px; font-family: inherit;
    background: #f8fbf9; color: #0D2B1B; outline: none;
    transition: border-color 0.2s, background 0.2s;
}
.nu-form-group input:focus,
.nu-form-group select:focus { border-color: #27AE60; background: #fff; }
.nu-form-group input::placeholder { color: #9ab3a5; }

/* Contraseña wrap */
.nu-pass-wrap { position: relative; }
.nu-pass-wrap input { padding-right: 42px; }
.nu-pass-eye {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: #9ab3a5; padding: 2px;
}

/* Footer botones */
.nu-footer {
    background: #fff; border-top: 1px solid #e8eee9;
    padding: 16px 32px;
    display: flex; justify-content: flex-end; gap: 12px;
    margin-left: 260px;
    position: sticky; bottom: 0;
}
.nu-btn-cancel {
    padding: 14px 36px; border: 1.5px solid #d8e8de;
    background: #fff; border-radius: 10px; font-size: 15px;
    font-family: inherit; color: #3D5A47; cursor: pointer; text-decoration: none;
    display: inline-flex; align-items: center;
    transition: background 0.2s;
}
.nu-btn-cancel:hover { background: #f0f5f2; }
.nu-btn-submit {
    padding: 14px 36px; background: #27AE60;
    border: none; border-radius: 10px; font-size: 15px;
    font-weight: 600; font-family: inherit; color: #fff;
    cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
    transition: background 0.2s;
}
.nu-btn-submit:hover { background: #1e8a4a; }
</style>
</head>
<body>

<div class="nu-layout">

  <!-- SIDEBAR -->
  <aside class="nu-sidebar">
    <div class="nu-sidebar-logo">
      <div class="logo-sq">AV</div>
      <div class="logo-txt">
        <div class="name">Yakü</div>
        <div class="sub">Sec. Turismo Girardot</div>
      </div>
    </div>
    <nav class="nu-sidebar-nav">
      <div class="nu-nav-group">GENERAL</div>
      <a href="admin_panel.php"><i class="fas fa-th-large"></i> Panel</a>
      <div class="nu-nav-group">GESTIÓN</div>
      <a href="admin_panel.php?seccion=usuarios" class="active"><i class="fas fa-users"></i> Usuarios</a>
      <a href="admin_panel.php?seccion=hoteles"><i class="fas fa-hotel"></i> Hoteles</a>
      <a href="admin_panel.php?seccion=sitios"><i class="fas fa-map-marker-alt"></i> Sitios</a>
      <a href="admin_panel.php?seccion=transportes"><i class="fas fa-bus"></i> Transportes</a>
      <a href="admin_panel.php?seccion=eventos"><i class="fas fa-calendar-alt"></i> Eventos</a>
      <a href="admin_panel.php?seccion=resenas"><i class="fas fa-star"></i> Reseñas</a>
      <div class="nu-nav-group">SISTEMA</div>
      <a href="admin_panel.php?seccion=configuracion"><i class="fas fa-cog"></i> Configuración</a>
      <a href="admin_panel.php?seccion=logs"><i class="fas fa-history"></i> Logs</a>
    </nav>
    <div class="nu-sidebar-user">
      <div class="avatar"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
      <div class="info">
        <div class="uname"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></div>
        <div class="urole">Sesión activa</div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="nu-main">
    <div class="nu-topbar">
      <div>
        <div class="nu-topbar-title">Nuevo usuario</div>
        <div class="nu-topbar-bread">
          <a href="admin_panel.php?seccion=usuarios">Gestión de usuarios</a> · Crear
        </div>
      </div>
    </div>

    <div class="nu-content">

      <?php if ($mensaje): ?>
        <div class="nu-alert <?php echo $tipo_mensaje; ?>">
          <i class="fas fa-<?php echo $tipo_mensaje === 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i>
          <?php echo htmlspecialchars($mensaje); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">

        <!-- TIPO DE CUENTA -->
        <div class="nu-section-label">Tipo de cuenta</div>
        <div class="nu-type-grid">
          <div class="nu-type-card" id="card-usuario" onclick="selTipo('usuario')">
            <div class="check"><i class="fas fa-check"></i></div>
            <div class="icon"><i class="fas fa-user"></i></div>
            <div class="ttl">Usuario</div>
            <div class="dsc">Acceso básico: explorar y guardar favoritos.</div>
          </div>
          <div class="nu-type-card" id="card-sub-admin" onclick="selTipo('sub-admin')">
            <div class="check"><i class="fas fa-check"></i></div>
            <div class="icon"><i class="fas fa-user-shield"></i></div>
            <div class="ttl">Sub-administrador</div>
            <div class="dsc">Gestiona contenido según permisos asignados.</div>
          </div>
        </div>
        <input type="hidden" name="rol" id="campo-rol" value="usuario" />

        <!-- PERMISOS (solo sub-admin) -->
        <div class="nu-permisos-box" id="permisos-box">
          <div class="nu-permisos-title">
            <i class="fas fa-shield-alt"></i> Permisos del sub-administrador
          </div>
          <div class="nu-permisos-grid">
            <?php foreach ($permisos_lista as $key => $label): ?>
              <label class="nu-perm-item">
                <input type="checkbox" name="permisos[]" value="<?php echo $key; ?>" />
                <?php echo htmlspecialchars($label); ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- DATOS DE ACCESO -->
        <div class="nu-section-label">Datos de acceso</div>
        <div class="nu-card">
          <div class="nu-form-row">
            <div class="nu-form-group">
              <label>Nombre completo <span>*</span></label>
              <input type="text" name="nombre_completo" placeholder="Ej. Carlos Mendoza" required />
            </div>
            <div class="nu-form-group">
              <label>Usuario <span>*</span></label>
              <input type="text" name="nuevo_usuario" placeholder="carlos_mendoza" required />
            </div>
          </div>
          <div class="nu-form-row">
            <div class="nu-form-group">
              <label>Correo electrónico <span>*</span></label>
              <input type="email" name="email" placeholder="correo@ejemplo.com" required />
            </div>
            <div class="nu-form-group">
              <label>Teléfono</label>
              <input type="tel" name="telefono" placeholder="+57 310 000 0000" />
            </div>
          </div>
          <div class="nu-form-group">
            <label>Contraseña <span>*</span></label>
            <div class="nu-pass-wrap">
              <input type="password" name="nuevo_password" id="nu-pass" placeholder="••••••••" required />
              <button type="button" class="nu-pass-eye" onclick="togglePass()">
                <i class="fas fa-eye" id="eye-icon"></i>
              </button>
            </div>
          </div>
        </div>

      </form>
    </div>
  </main>

</div>

<!-- FOOTER FIJO -->
<div class="nu-footer">
  <a href="admin_panel.php?seccion=usuarios" class="nu-btn-cancel">Cancelar</a>
  <button type="button" class="nu-btn-submit" onclick="document.querySelector('form').submit()">
    <i class="fas fa-user-plus"></i> Crear usuario
  </button>
</div>

<script>
function selTipo(tipo) {
    document.getElementById('campo-rol').value = tipo;
    ['usuario','sub-admin'].forEach(function(t) {
        document.getElementById('card-' + t).classList.toggle('selected', t === tipo);
    });
    document.getElementById('permisos-box').classList.toggle('visible', tipo === 'sub-admin');
}
function togglePass() {
    var inp = document.getElementById('nu-pass');
    var ico = document.getElementById('eye-icon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fas fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fas fa-eye';
    }
}
// Seleccionar usuario por defecto
selTipo('usuario');
</script>
</body>
</html>
