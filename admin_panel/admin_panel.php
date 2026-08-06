 
 <?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


session_start();

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit();
}

// Cargar modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/SitioTuristico.php';
require_once __DIR__ . '/../models/Transporte.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Resena.php';
require_once __DIR__ . '/../models/Emergencia.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../models/Configuracion.php';

// Conexion directa PDO para consultas inline
$_db_inst = new Database();
$conn = $_db_inst->getConnection();

// Inicializar modelos
$usuarioModel = new Usuario();
$hotelModel = new Hotel();
$sitioModel = new SitioTuristico();
$transporteModel = new Transporte();
$eventoModel = new Evento();
$resenaModel = new Resena();
$logModel = new Log();
$configModel = new Configuracion();

// Cargar datos
$usuarios = $usuarioModel->getAll();
$logs = $logModel->getAll();
$config = $configModel->getAll();
$hoteles = $hotelModel->getAll();
$sitios = $sitioModel->getAll();
$transportes = $transporteModel->getAll();
$eventos = $eventoModel->getAll();
$reseñas = $resenaModel->getAll();

// ── Emergencias ──
$emergencia_model = new Emergencia();
if (isset($_POST['accion']) && $_POST['accion'] === 'crear_emergencia' && in_array($_SESSION['rol'] ?? '', ['admin','sub-admin'])) {
    $edata = [
        'categoria'  => $_POST['cat_emergencia'] ?? 'hospital',
        'nombre'     => trim($_POST['nombre_emerg'] ?? ''),
        'direccion'  => trim($_POST['dir_emerg'] ?? '') ?: null,
        'telefono'   => trim($_POST['tel_emerg'] ?? '') ?: null,
        'latitud'    => !empty($_POST['lat_emerg']) ? $_POST['lat_emerg'] : null,
        'longitud'   => !empty($_POST['lon_emerg']) ? $_POST['lon_emerg'] : null,
        'notas'      => trim($_POST['notas_emerg'] ?? '') ?: null,
        'estado'     => $_POST['estado_emerg'] ?? 'activo',
        'creado_por' => $_SESSION['user_id'] ?? null,
    ];
    if (!empty($edata['nombre'])) $emergencia_model->create($edata);
    header('Location: ?seccion=emergencias'); exit;
}
if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar_emergencia') {
    $emergencia_model->delete((int)($_POST['emerg_id'] ?? 0));
    header('Location: ?seccion=emergencias'); exit;
}
$emergencias = $emergencia_model->getAll();
$emerg_cats  = Emergencia::CATEGORIAS;

$seccion_actual = $_GET['seccion'] ?? 'panel';
$mensaje = '';
$tipoMensaje = '';

// Función para agregar logs
function agregarLog($usuario_id, $accion, $detalles = null) {
    global $logModel;
    return $logModel->create($usuario_id, $accion, $detalles);
}

// Función para manejar la subida de imágenes
function subirImagen($archivo, $tipo) {
    $target_dir = __DIR__ . "/../uploads/{$tipo}/";
    
    // Crear directorio si no existe
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $extension = strtolower(pathinfo($archivo["name"], PATHINFO_EXTENSION));
    $nombre_archivo = uniqid() . '_' . time() . '.' . $extension;
    $target_file = $target_dir . $nombre_archivo;
    
    // Verificar si es una imagen real
    $check = getimagesize($archivo["tmp_name"]);
    if($check === false) {
        return ['success' => false, 'mensaje' => 'El archivo no es una imagen válida'];
    }
    
    // Verificar tamaño (máximo 5MB)
    if ($archivo["size"] > 5000000) {
        return ['success' => false, 'mensaje' => 'La imagen es demasiado grande (máximo 5MB)'];
    }
    
    // Permitir ciertos formatos
    if($extension != "jpg" && $extension != "png" && $extension != "jpeg" && $extension != "gif" && $extension != "webp") {
        return ['success' => false, 'mensaje' => 'Solo se permiten archivos JPG, JPEG, PNG, GIF y WEBP'];
    }
    
    if (move_uploaded_file($archivo["tmp_name"], $target_file)) {
        return ['success' => true, 'nombre' => $nombre_archivo];
    } else {
        return ['success' => false, 'mensaje' => 'Error al subir la imagen'];
    }
}

// Función mejorada para obtener datos del usuario
function getDatosUsuario($usuario_id) {
    global $usuarioModel;
    $usuario = $usuarioModel->getById($usuario_id);
    if ($usuario) {
        return [
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email']
        ];
    }
    return [
        'nombre' => 'Usuario #' . $usuario_id,
        'email' => 'Email no disponible'
    ];
}

// Procesar acciones según la sección
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
                
            case 'crear_usuario':
                $nuevo_usuario = trim($_POST['nuevo_usuario'] ?? '');
                $nuevo_password = trim($_POST['nuevo_password'] ?? '');
                $nombre_completo = trim($_POST['nombre_completo'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $rol = 'admin';
                
                if (empty($nuevo_usuario) || empty($nuevo_password) || empty($nombre_completo) || empty($email)) {
                    $mensaje = 'Todos los campos obligatorios deben ser completados';
                    $tipoMensaje = 'error';
                } else {
                    $usuario_existente = $usuarioModel->getByEmail($email);
                    if ($usuario_existente) {
                        $mensaje = 'El email ya está registrado';
                        $tipoMensaje = 'error';
                    } else {
                        $user_data = [
                            'nombre' => $nombre_completo,
                            'email' => $email,
                            'password' => $nuevo_password,
                            'rol' => $rol,
                            'telefono' => $_POST['telefono'] ?? '',
                            'estado' => 'activo',
                            'email_verificado' => 1
                        ];
                        
                        $resultado = $usuarioModel->create($user_data);
                        
                        if ($resultado['success']) {
                            $mensaje = 'Usuario administrador creado exitosamente';
                            $tipoMensaje = 'success';
                            agregarLog($_SESSION['user_id'], "Crear usuario: $email (admin)");
                            $usuarios = $usuarioModel->getAll();
                        } else {
                            $mensaje = $resultado['error'] ?? 'Error al crear el usuario';
                            $tipoMensaje = 'error';
                        }
                    }
                }
                break;
                
            case 'eliminar_usuario':
                $usuario_id = intval($_POST['usuario_id'] ?? 0);
                if ($usuario_id == $_SESSION['user_id']) {
                    $mensaje = 'No puedes eliminar tu propio usuario';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $usuarioModel->delete($usuario_id);
                    
                    if ($resultado['success']) {
                        $mensaje = 'Usuario eliminado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Eliminar usuario ID: $usuario_id");
                        $usuarios = $usuarioModel->getAll();
                    } else {
                        $mensaje = $resultado['error'] ?? 'Error al eliminar el usuario';
                        $tipoMensaje = 'error';
                    }
                }
                break;
                
            case 'actualizar_configuracion':
                $config_data = [
                    'nombre_sistema' => trim($_POST['nombre_sistema'] ?? $config['nombre_sistema']),
                    'email_contacto' => trim($_POST['email_contacto'] ?? $config['email_contacto']),
                    'telefono_contacto' => trim($_POST['telefono_contacto'] ?? $config['telefono_contacto']),
                    'limite_usuarios' => strval(intval($_POST['limite_usuarios'] ?? $config['limite_usuarios'])),
                    'mantenimiento' => isset($_POST['mantenimiento']) ? 'true' : 'false',
                    'color_principal' => trim($_POST['color_principal'] ?? $config['color_principal']),
                    'notificaciones_email' => isset($_POST['notificaciones_email']) ? 'true' : 'false'
                ];
                
                if ($configModel->updateMultiple($config_data)) {
                    $config = $configModel->getAll();
                    $mensaje = 'Configuración actualizada exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], 'Actualizar configuración');
                } else {
                    $mensaje = 'Error al actualizar la configuración';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'resetear_sistema':
                $mensaje = 'Función de reseteo deshabilitada por seguridad';
                $tipoMensaje = 'error';
                break;
                
            case 'crear_hotel':
                $imagen_nombre = 'hotel_default.jpg';
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'hoteles');
                    if ($resultado_imagen['success']) {
                        $imagen_nombre = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $data = [
                    'nombre' => trim($_POST['nombre_hotel'] ?? $_POST['nombre'] ?? ''),
                    'ciudad' => trim($_POST['ciudad_hotel'] ?? $_POST['ciudad'] ?? ''),
                    'direccion' => trim($_POST['direccion_hotel'] ?? $_POST['direccion'] ?? ''),
                    'descripcion' => trim($_POST['descripcion_hotel'] ?? $_POST['descripcion'] ?? ''),
                    'precio_noche' => floatval($_POST['precio_noche'] ?? 0),
                    'telefono' => trim($_POST['telefono_hotel'] ?? $_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email_hotel'] ?? $_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web_hotel'] ?? $_POST['sitio_web'] ?? ''),
                    'categoria' => trim($_POST['categoria'] ?? ''),
                    'habitaciones' => intval($_POST['habitaciones'] ?? 0),
                    'servicios' => trim($_POST['servicios'] ?? ''),
                    'horario_checkin' => trim($_POST['horario_checkin'] ?? '15:00'),
                    'horario_checkout' => trim($_POST['horario_checkout'] ?? '12:00'),
                    'imagen' => $imagen_nombre,
                    'estado' => 'activo'
                ];
                
                // Verificar campos obligatorios
                $errores = [];
                if (empty($data['nombre'])) $errores[] = 'nombre';
                if (empty($data['ciudad'])) $errores[] = 'ciudad';
                if (empty($data['direccion'])) $errores[] = 'dirección';
                
                if (!empty($errores)) {
                    $mensaje = 'Los campos ' . implode(', ', $errores) . ' son obligatorios';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $hotelModel->create($data);
                    
                    if ($resultado) {
                        $mensaje = 'Hotel creado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Crear hotel: {$data['nombre']}");
                        $hoteles = $hotelModel->getAll();
                    } else {
                        $mensaje = 'Error al crear el hotel';
                        $tipoMensaje = 'error';
                    }
                }
                break;
                
            case 'editar_hotel':
                $hotel_id = intval($_POST['hotel_id'] ?? 0);
                $data = [
                    'nombre' => trim($_POST['nombre'] ?? ''),
                    'ciudad' => trim($_POST['ciudad'] ?? ''),
                    'direccion' => trim($_POST['direccion'] ?? ''),
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'precio_noche' => floatval($_POST['precio_noche'] ?? 0),
                    'telefono' => trim($_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web'] ?? ''),
                    'categoria' => trim($_POST['categoria'] ?? ''),
                    'habitaciones' => intval($_POST['habitaciones'] ?? 0),
                    'servicios' => trim($_POST['servicios'] ?? ''),
                    'horario_checkin' => trim($_POST['horario_checkin'] ?? '15:00'),
                    'horario_checkout' => trim($_POST['horario_checkout'] ?? '12:00'),
                    'estado' => trim($_POST['estado'] ?? 'activo')
                ];
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'hoteles');
                    if ($resultado_imagen['success']) {
                        $data['imagen'] = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $resultado = $hotelModel->update($hotel_id, $data);
                
                if ($resultado) {
                    $mensaje = 'Hotel actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Editar hotel ID: $hotel_id");
                    $hoteles = $hotelModel->getAll();
                } else {
                    $mensaje = 'Error al actualizar el hotel';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'eliminar_hotel':
                $hotel_id = intval($_POST['hotel_id'] ?? 0);
                $resultado = $hotelModel->delete($hotel_id);
                
                if ($resultado) {
                    $mensaje = 'Hotel eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Eliminar hotel ID: $hotel_id");
                    $hoteles = $hotelModel->getAll();
                } else {
                    $mensaje = 'Error al eliminar el hotel';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'crear_sitio':
                $imagen_nombre = 'sitio_default.jpg';
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'sitios');
                    if ($resultado_imagen['success']) {
                        $imagen_nombre = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $data = [
                    'nombre' => trim($_POST['nombre_sitio'] ?? $_POST['nombre'] ?? ''),
                    'ciudad' => trim($_POST['ciudad_sitio'] ?? $_POST['ciudad'] ?? ''),
                    'descripcion' => trim($_POST['descripcion_sitio'] ?? $_POST['descripcion'] ?? ''),
                    'horario' => trim($_POST['horario'] ?? ''),
                    'costo_entrada' => floatval($_POST['costo_entrada'] ?? 0),
                    'telefono' => trim($_POST['telefono_sitio'] ?? $_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email_sitio'] ?? $_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web_sitio'] ?? $_POST['sitio_web'] ?? ''),
                    'tipo' => trim($_POST['tipo'] ?? ''),
                    'duracion_visita' => trim($_POST['duracion_visita'] ?? ''),
                    'mejor_epoca' => trim($_POST['mejor_epoca'] ?? ''),
                    'accesibilidad' => trim($_POST['accesibilidad'] ?? ''),
                    'servicios' => trim($_POST['servicios_sitio'] ?? $_POST['servicios'] ?? ''),
                    'imagen' => $imagen_nombre,
                    'estado' => 'activo'
                ];
                
                // Verificar campos obligatorios
                $errores = [];
                if (empty($data['nombre'])) $errores[] = 'nombre';
                if (empty($data['ciudad'])) $errores[] = 'ciudad';
                if (empty($data['descripcion'])) $errores[] = 'descripción';
                
                if (!empty($errores)) {
                    $mensaje = 'Los campos ' . implode(', ', $errores) . ' son obligatorios';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $sitioModel->create($data);
                    
                    if ($resultado) {
                        $mensaje = 'Sitio turístico creado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Crear sitio: {$data['nombre']}");
                        $sitios = $sitioModel->getAll();
                    } else {
                        $mensaje = 'Error al crear el sitio';
                        $tipoMensaje = 'error';
                    }
                }
                break;
                
            case 'editar_sitio':
                $sitio_id = intval($_POST['sitio_id'] ?? 0);
                $data = [
                    'nombre' => trim($_POST['nombre'] ?? ''),
                    'ciudad' => trim($_POST['ciudad'] ?? ''),
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'horario' => trim($_POST['horario'] ?? ''),
                    'costo_entrada' => floatval($_POST['costo_entrada'] ?? 0),
                    'telefono' => trim($_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web'] ?? ''),
                    'tipo' => trim($_POST['tipo'] ?? ''),
                    'duracion_visita' => trim($_POST['duracion_visita'] ?? ''),
                    'mejor_epoca' => trim($_POST['mejor_epoca'] ?? ''),
                    'accesibilidad' => trim($_POST['accesibilidad'] ?? ''),
                    'servicios' => trim($_POST['servicios'] ?? ''),
                    'estado' => trim($_POST['estado'] ?? 'activo')
                ];
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'sitios');
                    if ($resultado_imagen['success']) {
                        $data['imagen'] = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $resultado = $sitioModel->update($sitio_id, $data);
                
                if ($resultado) {
                    $mensaje = 'Sitio actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Editar sitio ID: $sitio_id");
                    $sitios = $sitioModel->getAll();
                } else {
                    $mensaje = 'Error al actualizar el sitio';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'eliminar_sitio':
                $sitio_id = intval($_POST['sitio_id'] ?? 0);
                $resultado = $sitioModel->delete($sitio_id);
                
                if ($resultado) {
                    $mensaje = 'Sitio eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Eliminar sitio ID: $sitio_id");
                    $sitios = $sitioModel->getAll();
                } else {
                    $mensaje = 'Error al eliminar el sitio';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'crear_transporte':
                $data = [
                    'tipo' => trim($_POST['tipo'] ?? ''),
                    'empresa' => trim($_POST['empresa'] ?? ''),
                    'telefono' => trim($_POST['telefono_transporte'] ?? $_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email_transporte'] ?? $_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web_transporte'] ?? $_POST['sitio_web'] ?? ''),
                    'descripcion' => trim($_POST['descripcion_transporte'] ?? $_POST['descripcion'] ?? ''),
                    'precio_aproximado' => floatval($_POST['precio_aproximado'] ?? 0),
                    'origen' => trim($_POST['origen'] ?? ''),
                    'destino' => trim($_POST['destino'] ?? ''),
                    'duracion' => trim($_POST['duracion'] ?? ''),
                    'frecuencia' => trim($_POST['frecuencia'] ?? ''),
                    'capacidad' => intval($_POST['capacidad'] ?? 0),
                    'servicios' => trim($_POST['servicios_transporte'] ?? $_POST['servicios'] ?? ''),
                    'horario_salida' => trim($_POST['horario_salida'] ?? ''),
                    'horario_llegada' => trim($_POST['horario_llegada'] ?? ''),
                    'estado' => 'activo'
                ];
                
                // Verificar campos obligatorios
                $errores = [];
                if (empty($data['tipo'])) $errores[] = 'tipo';
                if (empty($data['empresa'])) $errores[] = 'empresa';
                
                if (!empty($errores)) {
                    $mensaje = 'Los campos ' . implode(', ', $errores) . ' son obligatorios';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $transporteModel->create($data);
                    
                    if ($resultado) {
                        $mensaje = 'Transporte creado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Crear transporte: {$data['empresa']}");
                        $transportes = $transporteModel->getAll();
                    } else {
                        $mensaje = 'Error al crear el transporte';
                        $tipoMensaje = 'error';
                    }
                }
                break;
                
            case 'editar_transporte':
                $transporte_id = intval($_POST['transporte_id'] ?? 0);
                $data = [
                    'tipo' => trim($_POST['tipo'] ?? ''),
                    'empresa' => trim($_POST['empresa'] ?? ''),
                    'telefono' => trim($_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web'] ?? ''),
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'precio_aproximado' => floatval($_POST['precio_aproximado'] ?? 0),
                    'origen' => trim($_POST['origen'] ?? ''),
                    'destino' => trim($_POST['destino'] ?? ''),
                    'duracion' => trim($_POST['duracion'] ?? ''),
                    'frecuencia' => trim($_POST['frecuencia'] ?? ''),
                    'capacidad' => intval($_POST['capacidad'] ?? 0),
                    'servicios' => trim($_POST['servicios'] ?? ''),
                    'horario_salida' => trim($_POST['horario_salida'] ?? ''),
                    'horario_llegada' => trim($_POST['horario_llegada'] ?? ''),
                    'estado' => trim($_POST['estado'] ?? 'activo')
                ];
                
                $resultado = $transporteModel->update($transporte_id, $data);
                
                if ($resultado) {
                    $mensaje = 'Transporte actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Editar transporte ID: $transporte_id");
                    $transportes = $transporteModel->getAll();
                } else {
                    $mensaje = 'Error al actualizar el transporte';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'eliminar_transporte':
                $transporte_id = intval($_POST['transporte_id'] ?? 0);
                $resultado = $transporteModel->delete($transporte_id);
                
                if (is_array($resultado) && isset($resultado['success'])) {
                    if ($resultado['success']) {
                        $mensaje = 'Transporte eliminado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Eliminar transporte ID: $transporte_id");
                        $transportes = $transporteModel->getAll();
                    } else {
                        $mensaje = $resultado['error'] ?? 'Error al eliminar el transporte';
                        $tipoMensaje = 'error';
                    }
                } else if ($resultado) {
                    $mensaje = 'Transporte eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Eliminar transporte ID: $transporte_id");
                    $transportes = $transporteModel->getAll();
                } else {
                    $mensaje = 'Error al eliminar el transporte';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'crear_evento':
                $imagen_nombre = 'evento_default.jpg';
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'eventos');
                    if ($resultado_imagen['success']) {
                        $imagen_nombre = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $data = [
                    'titulo' => trim($_POST['titulo'] ?? ''),
                    'ciudad' => trim($_POST['ciudad_evento'] ?? $_POST['ciudad'] ?? ''),
                    'ubicacion' => trim($_POST['ubicacion'] ?? ''),
                    'fecha_evento' => !empty($_POST['fecha_evento']) ? $_POST['fecha_evento'] : null,
                    'fecha_fin' => !empty($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null,
                    'hora_inicio' => trim($_POST['hora_inicio'] ?? ''),
                    'hora_fin' => trim($_POST['hora_fin'] ?? ''),
                    'descripcion' => trim($_POST['descripcion_evento'] ?? $_POST['descripcion'] ?? ''),
                    'organizador' => trim($_POST['organizador'] ?? ''),
                    'telefono' => trim($_POST['telefono_evento'] ?? $_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email_evento'] ?? $_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web_evento'] ?? $_POST['sitio_web'] ?? ''),
                    'costo' => floatval($_POST['costo'] ?? 0),
                    'capacidad' => intval($_POST['capacidad'] ?? 0),
                    'categoria' => trim($_POST['categoria'] ?? ''),
                    'artistas' => trim($_POST['artistas'] ?? ''),
                    'patrocinadores' => trim($_POST['patrocinadores'] ?? ''),
                    'imagen' => $imagen_nombre,
                    'estado' => 'activo'
                ];
                
                // Verificar campos obligatorios
                $errores = [];
                if (empty($data['titulo'])) $errores[] = 'título';
                if (empty($data['ciudad'])) $errores[] = 'ciudad';
                if (empty($data['ubicacion'])) $errores[] = 'ubicación';
                if (empty($data['descripcion'])) $errores[] = 'descripción';
                
                if (!empty($errores)) {
                    $mensaje = 'Los campos ' . implode(', ', $errores) . ' son obligatorios';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $eventoModel->create($data);
                    
                    if ($resultado) {
                        $mensaje = 'Evento creado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Crear evento: {$data['titulo']}");
                        $eventos = $eventoModel->getAll();
                    } else {
                        $mensaje = 'Error al crear el evento';
                        $tipoMensaje = 'error';
                    }
                }
                break;
                
            case 'editar_evento':
                $evento_id = intval($_POST['evento_id'] ?? 0);
                $data = [
                    'titulo' => trim($_POST['titulo'] ?? ''),
                    'ciudad' => trim($_POST['ciudad'] ?? ''),
                    'ubicacion' => trim($_POST['ubicacion'] ?? ''),
                    'fecha_evento' => !empty($_POST['fecha_evento']) ? $_POST['fecha_evento'] : null,
                    'fecha_fin' => !empty($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null,
                    'hora_inicio' => trim($_POST['hora_inicio'] ?? ''),
                    'hora_fin' => trim($_POST['hora_fin'] ?? ''),
                    'descripcion' => trim($_POST['descripcion'] ?? ''),
                    'organizador' => trim($_POST['organizador'] ?? ''),
                    'telefono' => trim($_POST['telefono'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'sitio_web' => trim($_POST['sitio_web'] ?? ''),
                    'costo' => floatval($_POST['costo'] ?? 0),
                    'capacidad' => intval($_POST['capacidad'] ?? 0),
                    'categoria' => trim($_POST['categoria'] ?? ''),
                    'artistas' => trim($_POST['artistas'] ?? ''),
                    'patrocinadores' => trim($_POST['patrocinadores'] ?? ''),
                    'estado' => trim($_POST['estado'] ?? 'activo')
                ];
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
                    $resultado_imagen = subirImagen($_FILES['imagen'], 'eventos');
                    if ($resultado_imagen['success']) {
                        $data['imagen'] = $resultado_imagen['nombre'];
                    } else {
                        $mensaje = $resultado_imagen['mensaje'];
                        $tipoMensaje = 'error';
                        break;
                    }
                }
                
                $resultado = $eventoModel->update($evento_id, $data);
                
                if ($resultado) {
                    $mensaje = 'Evento actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Editar evento ID: $evento_id");
                    $eventos = $eventoModel->getAll();
                } else {
                    $mensaje = 'Error al actualizar el evento';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'eliminar_evento':
                $evento_id = intval($_POST['evento_id'] ?? 0);
                $resultado = $eventoModel->delete($evento_id);
                
                if ($resultado) {
                    $mensaje = 'Evento eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Eliminar evento ID: $evento_id");
                    $eventos = $eventoModel->getAll();
                } else {
                    $mensaje = 'Error al eliminar el evento';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'editar_reseña':
                $reseña_id = intval($_POST['reseña_id'] ?? 0);
                $data = [
                    'calificacion' => intval($_POST['calificacion'] ?? 5),
                    'comentario' => trim($_POST['comentario'] ?? '')
                ];
                
                $resultado = $resenaModel->update($reseña_id, $data);
                
                if (is_array($resultado) && isset($resultado['success'])) {
                    if ($resultado['success']) {
                        $mensaje = 'Reseña actualizada exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Editar reseña ID: $reseña_id");
                        $reseñas = $resenaModel->getAll();
                    } else {
                        $mensaje = $resultado['error'] ?? 'Error al actualizar la reseña';
                        $tipoMensaje = 'error';
                    }
                } else if ($resultado) {
                    $mensaje = 'Reseña actualizada exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Editar reseña ID: $reseña_id");
                    $reseñas = $resenaModel->getAll();
                } else {
                    $mensaje = 'Error al actualizar la reseña';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'eliminar_reseña':
                $reseña_id = intval($_POST['reseña_id'] ?? 0);
                $resultado = $resenaModel->delete($reseña_id);
                
                if (is_array($resultado) && isset($resultado['success'])) {
                    if ($resultado['success']) {
                        $mensaje = 'Reseña eliminada exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Eliminar reseña ID: $reseña_id");
                        $reseñas = $resenaModel->getAll();
                    } else {
                        $mensaje = $resultado['error'] ?? 'Error al eliminar la reseña';
                        $tipoMensaje = 'error';
                    }
                } else if ($resultado) {
                    $mensaje = 'Reseña eliminada exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['user_id'], "Eliminar reseña ID: $reseña_id");
                    $reseñas = $resenaModel->getAll();
                } else {
                    $mensaje = 'Error al eliminar la reseña';
                    $tipoMensaje = 'error';
                }
                break;
                
            case 'editar_usuario':
                $usuario_id = intval($_POST['usuario_id'] ?? 0);
                $data = [
                    'nombre' => trim($_POST['nombre'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'rol' => trim($_POST['rol'] ?? 'usuario'),
                    'estado' => trim($_POST['estado'] ?? 'activo')
                ];
                
                if ($usuario_id == $_SESSION['user_id'] && $data['rol'] != 'admin') {
                    $mensaje = 'No puedes cambiar tu propio rol de administrador';
                    $tipoMensaje = 'error';
                } else {
                    $resultado = $usuarioModel->update($usuario_id, $data);
                    
                    if (is_array($resultado) && isset($resultado['success'])) {
                        if ($resultado['success']) {
                            $mensaje = 'Usuario actualizado exitosamente';
                            $tipoMensaje = 'success';
                            agregarLog($_SESSION['user_id'], "Editar usuario ID: $usuario_id");
                            $usuarios = $usuarioModel->getAll();
                        } else {
                            $mensaje = $resultado['error'] ?? 'Error al actualizar el usuario';
                            $tipoMensaje = 'error';
                        }
                    } else if ($resultado) {
                        $mensaje = 'Usuario actualizado exitosamente';
                        $tipoMensaje = 'success';
                        agregarLog($_SESSION['user_id'], "Editar usuario ID: $usuario_id");
                        $usuarios = $usuarioModel->getAll();
                    } else {
                        $mensaje = 'Error al actualizar el usuario';
                        $tipoMensaje = 'error';
                    }
                }
                break;
        }
    }
}

// Cerrar sesión
if (isset($_GET['logout'])) {
    agregarLog($_SESSION['user_id'], 'Cerrar sesión');
    session_destroy();
    header('Location: ../admin/login.php');
    exit();
}

// Generar estadísticas para el panel
$total_usuarios = count($usuarios);
$total_hoteles = count($hoteles);
$total_sitios = count($sitios);
$total_transportes = count($transportes);
$total_eventos = count($eventos);
$total_reseñas = count($reseñas);
$total_logs = count($logs);

// Ordenar reseñas por fecha (más recientes primero)
$reseñas_ordenadas = $reseñas;
usort($reseñas_ordenadas, function($a, $b) {
    return strtotime($b['fecha']) - strtotime($a['fecha']);
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - <?php echo htmlspecialchars($config['nombre_sistema'] ?? 'Yakü'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --sidebar-bg:   #0d1b2a;
            --sidebar-w:    240px;
            --accent:       #3dd68c;
            --accent2:      #f59e0b;
            --text-main:    #e2e8f0;
            --text-muted:   #7f9ab0;
            --card-bg:      #ffffff;
            --page-bg:      #f0f4f8;
            --border:       #e2e8f0;
        }

        html, body { height: 100%; font-family: 'Segoe UI', system-ui, sans-serif; }

        body { display: flex; background: var(--page-bg); }

        /* ── SIDEBAR ── */
        .admin-sidebar {
            width: var(--sidebar-w);
            min-height: 100vh;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
            overflow-y: auto;
        }

        .sidebar-brand {
            padding: 20px 18px 14px;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }
        .sidebar-brand .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 4px;
        }
        .sidebar-brand .brand-icon {
            width: 34px; height: 34px;
            background: var(--accent);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: #0d1b2a;
            font-size: .9rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sidebar-brand .brand-name {
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
        }
        .sidebar-brand .brand-sub {
            font-size: .7rem;
            color: var(--text-muted);
            padding-left: 44px;
        }

        /* color bar */
        .sidebar-colorbar {
            height: 3px;
            background: linear-gradient(90deg, #e63946, #f4a261, #2ec4b6, #3a86ff);
        }

        .sidebar-nav { flex: 1; padding: 16px 0; }

        .nav-group-label {
            font-size: .65rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 12px 18px 6px;
        }

        .admin-sidebar ul { list-style: none; }

        .admin-sidebar ul li a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            color: #a0b4c8;
            text-decoration: none;
            font-size: .88rem;
            border-left: 3px solid transparent;
            transition: all .2s;
        }
        .admin-sidebar ul li a i { width: 16px; text-align: center; font-size: .85rem; }
        .admin-sidebar ul li a:hover {
            color: #fff;
            background: rgba(255,255,255,.05);
        }
        .admin-sidebar ul li a.active {
            color: var(--accent);
            border-left-color: var(--accent);
            background: rgba(61,214,140,.08);
        }

        /* sidebar footer */
        .sidebar-footer {
            padding: 14px 18px;
            border-top: 1px solid rgba(255,255,255,.07);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-footer .avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--accent);
            display: flex; align-items: center; justify-content: center;
            color: #0d1b2a;
            font-weight: 700;
            font-size: .85rem;
            flex-shrink: 0;
        }
        .sidebar-footer .user-info-text { flex: 1; overflow: hidden; }
        .sidebar-footer .user-info-text strong {
            display: block;
            font-size: .82rem;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-footer .user-info-text span {
            font-size: .7rem;
            color: var(--accent);
        }

        /* ── MAIN AREA ── */
        .admin-container {
            display: flex;
            width: 100%;
        }
        .admin-content {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* top bar */
        .admin-header {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .admin-header h1 {
            font-size: 1rem;
            font-weight: 600;
            color: #1a2e44;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .admin-header h1 i { color: var(--accent); }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: 8px;
            background: #f0f4f8;
            color: #475569;
            text-decoration: none;
            font-size: .85rem;
            font-weight: 500;
            transition: background .2s, color .2s;
        }
        .logout-btn:hover { background: #fee2e2; color: #dc2626; }

        .admin-main {
            padding: 28px;
            flex: 1;
        }

        /* ── PANEL SECTION ── */
        .panel-title { margin-bottom: 6px; }
        .panel-title h2 { font-size: 1.4rem; font-weight: 700; color: #1a2e44; }
        .panel-title p  { font-size: .85rem; color: var(--text-muted); margin-top: 2px; }

        /* stat cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            border: 1.5px solid var(--border);
            border-left-width: 4px;
            transition: transform .2s, box-shadow .2s;
            cursor: default;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.1); }

        .stat-card:nth-child(1) { border-left-color: #f59e0b; }
        .stat-card:nth-child(2) { border-left-color: #3b82f6; }
        .stat-card:nth-child(3) { border-left-color: #10b981; }
        .stat-card:nth-child(4) { border-left-color: #8b5cf6; }
        .stat-card:nth-child(5) { border-left-color: #ef4444; }
        .stat-card:nth-child(6) { border-left-color: #ec4899; }
        .stat-card:nth-child(7) { border-left-color: #6b7280; }

        .stat-icon {
            width: 46px; height: 46px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .stat-card:nth-child(1) .stat-icon { background: #fef3c7; color: #d97706; }
        .stat-card:nth-child(2) .stat-icon { background: #dbeafe; color: #2563eb; }
        .stat-card:nth-child(3) .stat-icon { background: #d1fae5; color: #059669; }
        .stat-card:nth-child(4) .stat-icon { background: #ede9fe; color: #7c3aed; }
        .stat-card:nth-child(5) .stat-icon { background: #fee2e2; color: #dc2626; }
        .stat-card:nth-child(6) .stat-icon { background: #fce7f3; color: #db2777; }
        .stat-card:nth-child(7) .stat-icon { background: #f3f4f6; color: #4b5563; }

        .stat-info h3 { font-size: 1.6rem; font-weight: 700; color: #1a2e44; line-height: 1; }
        .stat-info p  { font-size: .78rem; color: var(--text-muted); margin-top: 4px; text-transform: uppercase; letter-spacing: .04em; }

        /* bottom row: actividad + emergencias */
        .panel-bottom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 24px;
        }

        .panel-card {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            border: 1px solid var(--border);
        }
        .panel-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .panel-card-header h3 { font-size: .95rem; font-weight: 600; color: #1a2e44; }

        .badge-ok {
            font-size: .72rem;
            padding: 3px 10px;
            border-radius: 20px;
            background: #fef3c7;
            color: #d97706;
            font-weight: 600;
        }

        /* activity list */
        .activity-list { list-style: none; }
        .activity-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 9px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: .85rem;
            color: #475569;
        }
        .activity-list li:last-child { border-bottom: none; }
        .activity-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            margin-top: 4px;
            flex-shrink: 0;
        }
        .dot-login    { background: #f59e0b; }
        .dot-create   { background: #3b82f6; }
        .dot-review   { background: #f59e0b; }
        .dot-event    { background: #10b981; }
        .dot-config   { background: #9ca3af; }

        .activity-time { margin-left: auto; font-size: .75rem; color: #94a3b8; white-space: nowrap; }

        /* emergencias */
        .emergency-ok {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            text-align: center;
            color: var(--text-muted);
            gap: 10px;
        }
        .emergency-ok .ok-circle {
            width: 60px; height: 60px;
            border-radius: 50%;
            background: #d1fae5;
            display: flex; align-items: center; justify-content: center;
            color: #059669;
            font-size: 1.4rem;
        }
        .emergency-ok p { font-size: .85rem; line-height: 1.5; }

        .btn-reportar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 11px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            background: #fff;
            color: #475569;
            font-size: .88rem;
            font-weight: 500;
            cursor: pointer;
            margin-top: 14px;
            transition: background .2s, border-color .2s;
            text-decoration: none;
        }
        .btn-reportar:hover { background: #f8fafc; border-color: #94a3b8; }

        /* ── SECCION CONTENT (otras secciones) ── */
        .seccion-content { display: none; }
        .seccion-content.active { display: block; }

        /* ── ADMIN SECTION ── */
        .admin-section {
            background: #fff;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            border: 1px solid var(--border);
        }
        .admin-section h2 {
            font-size: 1rem;
            font-weight: 600;
            color: #1a2e44;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .admin-section h2 i { color: var(--accent); }

        /* ── FORM STYLES ── */
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: .85rem; font-weight: 500; color: #374151; margin-bottom: 6px; }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: .9rem;
            color: #1a2e44;
            background: #fff;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(61,214,140,.12);
        }
        .form-group textarea { resize: vertical; min-height: 80px; }

        /* ── BUTTONS ── */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: .88rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: opacity .2s, transform .2s;
            text-decoration: none;
        }
        .btn:hover { opacity: .88; transform: translateY(-1px); }
        .btn-primary { background: #1a2e44; color: #fff; }
        .btn-success { background: var(--accent); color: #0d1b2a; }
        .btn-danger  { background: #ef4444; color: #fff; }
        .btn-warning { background: #f59e0b; color: #fff; }
        .btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid var(--border); }

        /* ── TABLES ── */
        .admin-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .admin-table th {
            background: #f8fafc;
            padding: 10px 14px;
            text-align: left;
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
            border-bottom: 1px solid var(--border);
        }
        .admin-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #374151;
            vertical-align: middle;
        }
        .admin-table tr:hover td { background: #f8fafc; }

        /* ── BADGES ── */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: .73rem;
            font-weight: 600;
        }
        .badge-admin   { background: #ede9fe; color: #7c3aed; }
        .badge-user    { background: #dbeafe; color: #2563eb; }
        .badge-activo  { background: #d1fae5; color: #059669; }
        .badge-inactivo{ background: #fee2e2; color: #dc2626; }
        .badge-pendiente{ background: #fef3c7; color: #d97706; }
        .badge-aprobada { background: #d1fae5; color: #059669; }
        .badge-rechazada{ background: #fee2e2; color: #dc2626; }

        /* ── NOTIFICATION ── */
        #notification-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .notification {
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 10px;
            font-size: .88rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,.12);
            animation: slideIn .3s ease;
        }
        .notification.success { background: #d1fae5; color: #065f46; border-left: 4px solid #059669; }
        .notification.error   { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
        @keyframes slideIn { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:translateX(0); } }

        /* ── MODAL ── */
        /* Ocultar todos los modales por defecto */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: #fff;
            border-radius: 14px;
            padding: 28px;
            width: 90%;
            max-width: 600px;
            margin: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,.2);
            position: relative;
        }
        .modal-content h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a2e44;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .modal-content .close-btn {
            position: absolute;
            top: 16px; right: 16px;
            background: #f1f5f9;
            border: none;
            border-radius: 6px;
            width: 28px; height: 28px;
            cursor: pointer;
            color: #64748b;
            font-size: .9rem;
            display: flex; align-items: center; justify-content: center;
        }
        .modal-content .close-btn:hover { background: #fee2e2; color: #dc2626; }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: #fff;
            border-radius: 14px;
            padding: 28px;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0,0,0,.2);
        }
        .modal-box h3 { font-size: 1.1rem; font-weight: 700; color: #1a2e44; margin-bottom: 10px; }
        .modal-box p  { font-size: .9rem; color: #64748b; margin-bottom: 20px; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }

        /* search */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }
        .search-bar input {
            flex: 1;
            padding: 9px 14px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: .88rem;
            outline: none;
        }
        .search-bar input:focus { border-color: var(--accent); }

        /* actions column */
        .actions-column { width: 110px; text-align: right; }
        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 6px;
            font-size: .78rem;
            cursor: pointer;
            font-weight: 600;
            transition: opacity .2s;
            margin-left: 4px;
        }
        .action-btn:hover { opacity: .8; }
        .action-edit   { background: #dbeafe; color: #2563eb; }
        .action-delete { background: #fee2e2; color: #dc2626; }
        .action-view   { background: #d1fae5; color: #059669; }

        /* config grid */
        .config-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        @media(max-width: 900px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-content { margin-left: 0; }
            .panel-bottom { grid-template-columns: 1fr; }
            .config-grid { grid-template-columns: 1fr; }
            .stats-cards { grid-template-columns: repeat(2, 1fr); }
        }

        /* hide old header styles that conflict */
        .user-avatar, .user-data { display: none; }

        /* ================================================
           GESTIÓN DE USUARIOS — NUEVO DISEÑO
        ================================================ */
        .ugest-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .ugest-title {
            font-size: 22px;
            font-weight: 700;
            color: #0D2B1B;
            margin: 0 0 4px;
        }
        .ugest-sub { font-size: 13px; color: #6B8A75; margin: 0; }

        .ugest-btn-new {
            background: #27AE60;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .ugest-btn-new:hover { background: #1e8a4a; }

        .ugest-filtros {
            display: flex;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .ugest-select {
            padding: 8px 14px;
            border: 1.5px solid #d8e8de;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            background: #f8fbf9;
            color: #1a2e22;
            cursor: pointer;
            outline: none;
            min-width: 160px;
        }
        .ugest-select:focus { border-color: #27AE60; }

        .ugest-table-wrap {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid #e3ede7;
            background: #fff;
        }
        .ugest-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .ugest-table thead tr {
            background: #f4f9f6;
            border-bottom: 1px solid #e3ede7;
        }
        .ugest-table th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #6B8A75;
            white-space: nowrap;
        }
        .ugest-table tbody tr {
            border-bottom: 1px solid #f0f5f2;
            transition: background 0.15s;
        }
        .ugest-table tbody tr:last-child { border-bottom: none; }
        .ugest-table tbody tr:hover { background: #f8fbf9; }
        .ugest-table td {
            padding: 13px 16px;
            vertical-align: middle;
        }

        .ugest-user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .ugest-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
        }
        .ugest-uname { font-weight: 600; color: #0D2B1B; font-size: 14px; }
        .ugest-uid   { font-size: 12px; color: #6B8A75; }
        .ugest-email { color: #3D5A47; font-size: 13px; }
        .ugest-fecha { color: #6B8A75; font-size: 13px; white-space: nowrap; }

        .ugest-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .ugest-badge-admin    { background: #fef3cd; color: #856404; }
        .ugest-badge-subadmin { background: #e8d5f5; color: #6f42c1; }
        .ugest-badge-user     { background: #e3f0fd; color: #0c63ce; }

        .ugest-estado {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .ugest-estado-activo     { background: #d1f2e1; color: #15773f; }
        .ugest-estado-inactivo   { background: #fde0dc; color: #b91c1c; }
        .ugest-estado-suspendido { background: #fef3cd; color: #856404; }

        /* Modal */
        .ugest-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 9000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ugest-modal {
            background: #fff;
            border-radius: 12px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .ugest-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid #e3ede7;
        }
        .ugest-modal-header h3 {
            font-size: 17px;
            font-weight: 700;
            color: #0D2B1B;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }
        .ugest-modal-header h3 i { color: #27AE60; }
        .ugest-modal-close {
            background: none;
            border: none;
            font-size: 16px;
            color: #6B8A75;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            transition: background 0.2s;
        }
        .ugest-modal-close:hover { background: #f0f5f2; }
        .ugest-modal-body   { padding: 20px 24px; }
        .ugest-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 14px 24px;
            border-top: 1px solid #e3ede7;
        }
        .ugest-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .ugest-form-group { margin-bottom: 14px; }
        .ugest-form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #3D5A47;
            margin-bottom: 6px;
        }
        .ugest-form-group input,
        .ugest-form-group select {
            width: 100%;
            padding: 9px 12px;
            border: 1.5px solid #d8e8de;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            background: #f8fbf9;
            color: #0D2B1B;
            outline: none;
            transition: border-color 0.2s;
        }
        .ugest-form-group input:focus,
        .ugest-form-group select:focus { border-color: #27AE60; background: #fff; }
        .ugest-btn-cancel {
            padding: 9px 20px;
            border: 1.5px solid #d8e8de;
            background: #fff;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            color: #3D5A47;
            cursor: pointer;
            transition: background 0.2s;
        }
        .ugest-btn-cancel:hover { background: #f0f5f2; }
        .ugest-btn-submit {
            padding: 9px 20px;
            background: #27AE60;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 7px;
            transition: background 0.2s;
        }
        .ugest-btn-submit:hover { background: #1e8a4a; }


        /* ================================================
           MENÚ DE ACCIONES — BOTONES EDITAR / ELIMINAR
        ================================================ */
        .action-menu-container {
            position: relative;
            display: inline-block;
        }

        /* Botón trigger (tres puntos) */
        .action-menu-button {
            background: #f0f4f2;
            border: 1.5px solid #d8e8de;
            border-radius: 8px;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #5a7a68;
            font-size: 14px;
            transition: background 0.2s, border-color 0.2s, color 0.2s;
        }
        .action-menu-button:hover {
            background: #27AE60;
            border-color: #27AE60;
            color: #fff;
        }

        /* Dropdown panel */
        .action-menu-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            background: #ffffff;
            border: 1px solid #e0ece6;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            min-width: 150px;
            z-index: 500;
            overflow: hidden;
            padding: 6px;
        }
        .action-menu-dropdown.show {
            display: block;
            animation: menuFadeIn 0.15s ease;
        }
        @keyframes menuFadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Items base */
        .action-menu-item {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 9px 12px;
            border: none;
            background: transparent;
            border-radius: 7px;
            font-size: 13px;
            font-family: inherit;
            font-weight: 500;
            cursor: pointer;
            text-align: left;
            transition: background 0.15s, color 0.15s;
            color: #2d4a38;
        }

        /* Editar */
        .action-menu-item.edit {
            color: #1565C0;
        }
        .action-menu-item.edit i {
            width: 16px;
            text-align: center;
            color: #1976D2;
        }
        .action-menu-item.edit:hover {
            background: #E3F2FD;
            color: #0D47A1;
        }

        /* Eliminar */
        .action-menu-item.delete {
            color: #C62828;
        }
        .action-menu-item.delete i {
            width: 16px;
            text-align: center;
            color: #D32F2F;
        }
        .action-menu-item.delete:hover {
            background: #FFEBEE;
            color: #B71C1C;
        }

        /* Divisor */
        .action-menu-divider {
            height: 1px;
            background: #eef4f1;
            margin: 4px 0;
        }


        /* ================================================
           PAGINACIÓN HOTELES
        ================================================ */
        .htl-pager {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 4px 4px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .htl-pager-info {
            font-size: 13px;
            color: #6B8A75;
        }
        .htl-pager-info strong { color: #1a2e22; }
        .htl-pager-btns {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        .htl-page-btn {
            width: 34px; height: 34px;
            border: 1.5px solid #d8e8de;
            background: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            color: #3D5A47;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.15s;
            font-weight: 500;
        }
        .htl-page-btn:hover { background: #f0f5f2; border-color: #27AE60; color: #27AE60; }
        .htl-page-btn.active { background: #27AE60; border-color: #27AE60; color: #fff; }
        .htl-page-btn:disabled { opacity: 0.35; cursor: not-allowed; }
        .htl-page-btn.nav { font-size: 15px; }

        /* ================================================
           RESEÑAS — DISEÑO CARDS
        ================================================ */
        .res-stats {
            display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;
        }
        .res-stat-card {
            background: #fff; border: 1px solid #e0ece6; border-radius: 10px;
            padding: 14px 20px; flex: 1; min-width: 100px; text-align: center;
        }
        .res-stat-lbl { font-size: 10px; font-weight: 600; letter-spacing: 0.12em; color: #6B8A75; margin-bottom: 6px; }
        .res-stat-val { font-size: 28px; font-weight: 700; color: #0D2B1B; display: flex; align-items: center; justify-content: center; gap: 6px; }
        .res-stat-gold { color: #F5A623; }
        .res-stat-blue { color: #2980b9; }
        .res-stat-green { color: #27AE60; }

        .res-filtros { display: flex; gap: 12px; margin-bottom: 18px; align-items: center; flex-wrap: wrap; }
        .res-search-wrap { position: relative; flex: 1; min-width: 180px; }
        .res-search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #9ab3a5; font-size: 13px; }
        .res-search { width: 100%; padding: 9px 12px 9px 34px; border: 1.5px solid #d8e8de; border-radius: 8px; font-size: 13px; font-family: inherit; background: #f8fbf9; color: #1a2e22; outline: none; transition: border-color .2s; }
        .res-search:focus { border-color: #27AE60; background: #fff; }

        .res-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
        .res-tab { padding: 7px 16px; border-radius: 20px; border: 1.5px solid #d8e8de; background: #fff; font-size: 13px; font-weight: 500; color: #3D5A47; cursor: pointer; font-family: inherit; transition: all .15s; }
        .res-tab:hover { border-color: #27AE60; color: #27AE60; }
        .res-tab.active { background: #0F1923; border-color: #0F1923; color: #fff; }

        .res-card {
            background: #fff; border: 1px solid #e0ece6; border-radius: 10px;
            padding: 18px 20px; margin-bottom: 12px;
            transition: box-shadow .15s;
        }
        .res-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.07); }
        .res-card-header { margin-bottom: 10px; }
        .res-card-stars { display: flex; gap: 3px; margin-bottom: 10px; }
        .res-card-stars .fas.fa-star { color: #F5A623; font-size: 16px; }
        .res-card-stars .far.fa-star { color: #F5A623; font-size: 16px; }
        .res-card-comment { font-size: 14px; color: #3D5A47; line-height: 1.65; font-style: italic; }
        .res-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .res-hidden { display: none !important; }

        /* ================================================
           EMERGENCIAS
        ================================================ */
        .em-tabs-nav { display:flex; gap:6px; margin-bottom:20px; }
        .em-tab-btn {
            padding:8px 20px; border-radius:20px;
            border:1.5px solid #d8e8de; background:#fff;
            font-size:13px; font-weight:500; color:#3D5A47;
            cursor:pointer; font-family:inherit; transition:all .15s;
        }
        .em-tab-btn:hover { border-color:#27AE60; color:#27AE60; }
        .em-tab-btn.active { background:#0F1923; border-color:#0F1923; color:#fff; }

        .em-card { background:#fff; border:1px solid #e0ece6; border-radius:12px; padding:20px; margin-bottom:16px; }
        .em-card-label { font-size:11px; font-weight:600; letter-spacing:0.12em; text-transform:uppercase; color:#6B8A75; margin-bottom:14px; }
        .em-card-section { font-size:14px; font-weight:600; color:#0D2B1B; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

        .em-cat-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
        .em-cat-card {
            padding:12px 16px; border-radius:10px;
            border:2px solid var(--cat-color);
            background:var(--cat-bg);
            color:var(--cat-color);
            font-size:14px; font-weight:600;
            cursor:pointer; text-align:center;
            transition:all .15s; user-select:none;
        }
        .em-cat-card:has(input:checked) { box-shadow:0 0 0 3px var(--cat-color); }
        .em-cat-card:hover { opacity:0.85; }

        .em-row2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .em-fg { margin-bottom:14px; }
        .em-fg:last-child { margin-bottom:0; }
        .em-fg label { display:block; font-size:13px; font-weight:500; color:#3D5A47; margin-bottom:7px; }
        .em-fg input, .em-fg select, .em-fg textarea {
            width:100%; padding:10px 14px;
            border:1.5px solid #d8e8de; border-radius:8px;
            font-size:14px; font-family:inherit;
            background:#f8fbf9; color:#0D2B1B; outline:none;
            transition:border-color .2s;
        }
        .em-fg input:focus, .em-fg select:focus, .em-fg textarea:focus { border-color:#27AE60; background:#fff; }
        .em-fg input::placeholder, .em-fg textarea::placeholder { color:#9ab3a5; }
        .em-fg textarea { resize:vertical; }

        .em-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }

        .em-stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
        .em-stats-card { background:#fff; border:1px solid #e0ece6; border-radius:10px; padding:18px 20px; }
        .em-stats-cat { font-size:13px; font-weight:600; margin-bottom:8px; }
        .em-stats-num { font-size:32px; font-weight:700; color:#0D2B1B; line-height:1; margin-bottom:4px; }
        .em-stats-lbl { font-size:12px; color:#6B8A75; }

        /* ================================================
           VISTA DE TARJETAS — todas las secciones
        ================================================ */
        .view-toggle {
            display: flex;
            gap: 6px;
            margin-left: auto;
        }
        .view-btn {
            width: 34px; height: 34px;
            border: 1.5px solid #d8e8de;
            background: #fff; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; color: #6B8A75; font-size: 14px;
            transition: all .15s;
        }
        .view-btn:hover { border-color: #27AE60; color: #27AE60; }
        .view-btn.active { background: #27AE60; border-color: #27AE60; color: #fff; }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }
        @media (max-width: 1100px) { .cards-grid { grid-template-columns: repeat(2,1fr); } }
        @media (max-width: 700px)  { .cards-grid { grid-template-columns: 1fr; } }

        .item-card {
            background: #fff;
            border: 1px solid #e0ece6;
            border-radius: 12px;
            overflow: hidden;
            transition: box-shadow .2s, transform .15s;
            display: flex; flex-direction: column;
        }
        .item-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,0.09); transform: translateY(-2px); }

        .item-card-img {
            width: 100%; height: 140px;
            object-fit: cover; display: block;
        }
        .item-card-img-placeholder {
            width: 100%; height: 140px;
            background: linear-gradient(135deg, #e8f5ee 0%, #d1f2e1 100%);
            display: flex; align-items: center; justify-content: center;
            font-size: 40px; font-weight: 700; color: #fff;
        }
        .item-card-body { padding: 14px 16px; flex: 1; display: flex; flex-direction: column; gap: 6px; }
        .item-card-name { font-size: 15px; font-weight: 700; color: #0D2B1B; line-height: 1.3; }
        .item-card-meta { font-size: 12px; color: #6B8A75; display: flex; align-items: center; gap: 5px; }
        .item-card-desc { font-size: 12px; color: #3D5A47; line-height: 1.5; flex: 1;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .item-card-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 4px; }
        .item-card-tag { font-size: 11px; padding: 2px 8px; border-radius: 20px;
            background: #e8f5ee; color: #1B6B3A; font-weight: 500; }
        .item-card-price { font-size: 15px; font-weight: 700; color: #0D2B1B; }
        .item-card-price small { font-size: 11px; color: #6B8A75; font-weight: 400; }

        .item-card-footer {
            padding: 10px 16px;
            border-top: 1px solid #f0f5f2;
            display: flex; align-items: center; justify-content: space-between;
        }
        .item-card-btns { display: flex; gap: 6px; }
        .item-card-edit {
            padding: 6px 12px; border-radius: 7px;
            border: 1.5px solid #d8e8de; background: #fff;
            font-size: 12px; font-weight: 500; color: #1565C0;
            cursor: pointer; font-family: inherit;
            display: flex; align-items: center; gap: 5px;
            transition: background .15s;
        }
        .item-card-edit:hover { background: #E3F2FD; border-color: #90c4f0; }
        .item-card-del {
            padding: 6px 12px; border-radius: 7px;
            border: 1.5px solid #FAC0C0; background: #fff;
            font-size: 12px; font-weight: 500; color: #C62828;
            cursor: pointer; font-family: inherit;
            display: flex; align-items: center; gap: 5px;
            transition: background .15s;
        }
        .item-card-del:hover { background: #FFEBEE; }

        .cards-hidden { display: none !important; }

        /* ================================================
           CONFIGURACIÓN
        ================================================ */
        .cfg-topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; flex-wrap:wrap; gap:12px; }
        .cfg-alert { padding:12px 16px; border-radius:8px; font-size:14px; margin-bottom:16px; display:flex; gap:10px; align-items:center; }
        .cfg-ok  { background:#EAF7EF; color:#1B6B3A; border:1px solid #9FD9B8; }
        .cfg-err { background:#FEF0F0; color:#C0392B; border:1px solid #FAC0C0; }

        .cfg-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px; }
        @media(max-width:800px){ .cfg-stats { grid-template-columns:1fr 1fr; } }
        .cfg-stat { border-radius:12px; padding:18px 20px; color:#fff; }
        .cfg-stat-num { font-size:32px; font-weight:700; line-height:1; margin-bottom:6px; }
        .cfg-stat-lbl { font-size:12px; opacity:0.85; }

        .cfg-card { background:#fff; border:1px solid #e0ece6; border-radius:12px; overflow:hidden; margin-bottom:16px; }
        .cfg-card-header { display:flex; align-items:center; gap:10px; padding:14px 20px; border-bottom:1px solid #f0f5f2; font-size:14px; font-weight:600; color:#0D2B1B; }
        .cfg-card-sub { font-size:12px; font-weight:400; color:#6B8A75; margin-left:auto; }
        .cfg-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
        .cfg-card-body { padding:20px; }

        .cfg-row2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        @media(max-width:700px){ .cfg-row2 { grid-template-columns:1fr; } }
        .cfg-fg { margin-bottom:14px; }
        .cfg-fg:last-child { margin-bottom:0; }
        .cfg-fg label { display:block; font-size:13px; font-weight:500; color:#3D5A47; margin-bottom:7px; }
        .cfg-fg input, .cfg-fg select {
            width:100%; padding:10px 14px;
            border:1.5px solid #d8e8de; border-radius:8px;
            font-size:14px; font-family:inherit;
            background:#f8fbf9; color:#0D2B1B; outline:none;
            transition:border-color .2s;
        }
        .cfg-fg input:focus, .cfg-fg select:focus { border-color:#27AE60; background:#fff; }
        .cfg-sub-lbl { font-size:11px; color:#6B8A75; margin-top:6px; }

        /* Color swatches */
        .cfg-color-row { display:flex; gap:8px; flex-wrap:wrap; }
        .cfg-color-swatch { width:32px; height:32px; border-radius:50%; cursor:pointer; border:2px solid transparent; transition:border-color .15s; }
        .cfg-color-swatch:hover { border-color: #0D2B1B; }

        /* Upload logo */
        .cfg-upload {
            display:flex; flex-direction:column; align-items:center; justify-content:center;
            border:2px dashed #d8e8de; border-radius:10px; padding:20px;
            min-height:100px; cursor:pointer; text-align:center;
            background:#f8fbf9; transition:border-color .2s;
            gap:6px; font-size:13px; color:#6B8A75;
        }
        .cfg-upload:hover { border-color:#27AE60; background:#f0faf4; }
        .cfg-upload input { display:none; }
        .cfg-upload-icon { font-size:28px; color:#d8e8de; }

        /* Toggle switch */
        .cfg-toggle-row { display:flex; align-items:center; justify-content:space-between; padding:12px 0; border-bottom:1px solid #f0f5f2; }
        .cfg-toggle-row:last-child { border-bottom:none; padding-bottom:0; }
        .cfg-toggle-lbl { font-size:14px; font-weight:500; color:#0D2B1B; }
        .cfg-toggle-sub { font-size:12px; color:#6B8A75; margin-top:2px; }
        .cfg-toggle { position:relative; display:inline-block; width:44px; height:24px; flex-shrink:0; }
        .cfg-toggle input { opacity:0; width:0; height:0; }
        .cfg-toggle-slider {
            position:absolute; cursor:pointer; inset:0;
            background:#d8e8de; border-radius:24px; transition:.2s;
        }
        .cfg-toggle-slider::before {
            content:''; position:absolute;
            height:18px; width:18px; left:3px; bottom:3px;
            background:#fff; border-radius:50%; transition:.2s;
        }
        .cfg-toggle input:checked + .cfg-toggle-slider { background:#27AE60; }
        .cfg-toggle input:checked + .cfg-toggle-slider::before { transform:translateX(20px); }

        /* Backup rows */
        .cfg-backup-row { display:flex; align-items:center; justify-content:space-between; padding:14px 0; border-bottom:1px solid #f0f5f2; gap:12px; }
        .cfg-backup-row:last-child { border-bottom:none; padding-bottom:0; }
        .cfg-backup-btn {
            padding:8px 18px; border:1.5px solid #d8e8de;
            background:#fff; border-radius:8px;
            font-size:13px; font-weight:500; color:#3D5A47;
            cursor:pointer; font-family:inherit;
            display:inline-flex; align-items:center; gap:7px;
            text-decoration:none; transition:background .2s; white-space:nowrap;
        }
        .cfg-backup-btn:hover { background:#f0f5f2; border-color:#27AE60; }

        /* ================================================
           LOGS DEL SISTEMA
        ================================================ */
        .log-topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; flex-wrap:wrap; gap:12px; }
        .log-export-btn {
            padding:9px 18px; border:1.5px solid #d8e8de; background:#fff;
            border-radius:8px; font-size:13px; font-weight:600;
            color:#3D5A47; cursor:pointer; font-family:inherit;
            display:inline-flex; align-items:center; gap:7px;
            text-decoration:none; transition:all .15s;
        }
        .log-export-btn:hover { border-color:#27AE60; }

        .log-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:20px; }
        @media(max-width:800px){ .log-stats { grid-template-columns:1fr 1fr; } }
        .log-stat { background:#fff; border:1px solid #e0ece6; border-radius:10px; padding:16px 20px; }
        .log-stat-lbl { font-size:10px; font-weight:600; letter-spacing:0.12em; color:#6B8A75; margin-bottom:8px; }
        .log-stat-num { font-size:32px; font-weight:700; color:#0D2B1B; line-height:1; }

        .log-filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
        .log-select {
            padding:9px 14px; border:1.5px solid #d8e8de; border-radius:8px;
            font-size:13px; font-family:inherit; background:#f8fbf9;
            color:#1a2e22; cursor:pointer; outline:none;
            transition:border-color .2s; min-width:160px;
        }
        .log-select:focus { border-color:#27AE60; }

        .log-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }

        .log-pager { display:flex; align-items:center; justify-content:space-between; padding:14px 4px 4px; flex-wrap:wrap; gap:10px; }
        .log-page-btn {
            padding:8px 16px; border:1.5px solid #d8e8de; background:#fff;
            border-radius:8px; font-size:13px; font-weight:500; color:#3D5A47;
            text-decoration:none; display:inline-flex; align-items:center; gap:6px;
            transition:all .15s;
        }
        .log-page-btn:hover { border-color:#27AE60; color:#27AE60; }
    </style>
</head>
<body>
<div class="admin-container">

    <!-- ═══ SIDEBAR ═══ -->
    <aside class="admin-sidebar">
        <div class="sidebar-colorbar"></div>
        <div class="sidebar-brand">
            <div class="brand-logo">
                <div class="brand-icon">AV</div>
                <span class="brand-name">Yakü</span>
            </div>
            <div class="brand-sub">Sec. Turismo Girardot</div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-group-label">GENERAL</div>
            <ul>
                <li><a href="?seccion=panel" class="<?php echo $seccion_actual == 'panel' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Panel</a></li>
            </ul>

            <div class="nav-group-label">GESTIÓN</div>
            <ul>
                <li><a href="?seccion=usuarios" class="<?php echo $seccion_actual == 'usuarios' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Usuarios</a></li>
                <li><a href="?seccion=hoteles" class="<?php echo $seccion_actual == 'hoteles' ? 'active' : ''; ?>"><i class="fas fa-hotel"></i> Hoteles</a></li>
                <li><a href="?seccion=sitios" class="<?php echo $seccion_actual == 'sitios' ? 'active' : ''; ?>"><i class="fas fa-map-marked-alt"></i> Sitios</a></li>
                <li><a href="?seccion=transportes" class="<?php echo $seccion_actual == 'transportes' ? 'active' : ''; ?>"><i class="fas fa-bus"></i> Transportes</a></li>
                <li><a href="?seccion=eventos" class="<?php echo $seccion_actual == 'eventos' ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                <li><a href="?seccion=reseñas" class="<?php echo $seccion_actual == 'reseñas' ? 'active' : ''; ?>"><i class="fas fa-star"></i> Reseñas</a></li>
                                <li><a href="?seccion=emergencias" class="<?php echo $seccion_actual == 'emergencias' ? 'active' : ''; ?>"><i class="fas fa-ambulance"></i> Emergencias</a></li>
            </ul>

            <div class="nav-group-label">SISTEMA</div>
            <ul>
                <li><a href="?seccion=configuracion" class="<?php echo $seccion_actual == 'configuracion' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?seccion=logs" class="<?php echo $seccion_actual == 'logs' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Logs</a></li>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 2)); ?></div>
            <div class="user-info-text">
                <strong><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></strong>
                <span>Sesión activa</span>
            </div>
        </div>
    </aside>

    <!-- ═══ MAIN CONTENT ═══ -->
    <div class="admin-content">
        <!-- Top bar -->
        <header class="admin-header">
            <h1><i class="fas fa-shield-halved"></i> Panel de Administración</h1>
            <a href="?logout=1" class="logout-btn">
                <i class="fas fa-right-from-bracket"></i> cerrar sesión
            </a>
        </header>

        <div class="admin-main">
                <!-- Las notificaciones se mostrarán aquí mediante JavaScript -->
                <div id="notification-container"></div>
                
                <!-- Sección: Panel -->
                <div id="panel" class="seccion-content <?php echo $seccion_actual == 'panel' ? 'active' : ''; ?>">
                    <div class="panel-title">
                        <h2>Resumen general</h2>
                        <p><?php echo date('l, d \de F \de Y'); ?> &middot; Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador'); ?></p>
                    </div>

                    <div class="stats-cards">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-users"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_usuarios; ?></h3>
                                <p>Usuarios registrados</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-hotel"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_hoteles; ?></h3>
                                <p>Hoteles</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-map-marked-alt"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_sitios; ?></h3>
                                <p>Sitios turísticos</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_eventos; ?></h3>
                                <p>Eventos</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-star"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_reseñas; ?></h3>
                                <p>Reseñas</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-history"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $total_logs; ?></h3>
                                <p>Registros de actividad</p>
                            </div>
                        </div>
                    </div>

                    <div class="panel-bottom">
                        <!-- Actividad reciente -->
                        <div class="panel-card">
                            <div class="panel-card-header">
                                <h3>Actividad reciente</h3>
                            </div>
                            <ul class="activity-list">
                                <?php
                                $logs_recientes = array_slice(array_reverse($logs), 0, 6);
                                $dot_map = ['login' => 'dot-login', 'crear' => 'dot-create', 'reseña' => 'dot-review', 'evento' => 'dot-event'];
                                foreach ($logs_recientes as $log):
                                    $accion = strtolower($log['accion'] ?? '');
                                    $dot = 'dot-config';
                                    foreach ($dot_map as $k => $v) { if (str_contains($accion, $k)) { $dot = $v; break; } }
                                    $ts = strtotime($log['fecha'] ?? 'now');
                                    $diff = time() - $ts;
                                    if ($diff < 3600) $tiempo = 'Hace ' . round($diff/60) . ' min';
                                    elseif ($diff < 86400) $tiempo = 'Hace ' . round($diff/3600) . ' h';
                                    else $tiempo = 'Ayer';
                                ?>
                                <li>
                                    <span class="activity-dot <?php echo $dot; ?>"></span>
                                    <span><?php echo htmlspecialchars($log['accion'] ?? '—'); ?></span>
                                    <span class="activity-time"><?php echo $tiempo; ?></span>
                                </li>
                                <?php endforeach; ?>
                                <?php if (empty($logs_recientes)): ?>
                                <li><span class="activity-dot dot-config"></span><span>Sin actividad reciente</span></li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- Emergencias -->
                        <div class="panel-card">
                            <div class="panel-card-header">
                                <h3>Emergencias</h3>
                                <span class="badge-ok">Sin alertas activas</span>
                            </div>
                            <div class="emergency-ok">
                                <div class="ok-circle"><i class="fas fa-check"></i></div>
                                <p>Todo en orden. No hay emergencias reportadas.</p>
                            </div>
                            <a href="?seccion=logs" class="btn-reportar">
                                <i class="fas fa-triangle-exclamation"></i> Reportar incidente
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Usuarios -->
                <div id="usuarios" class="seccion-content <?php echo $seccion_actual == 'usuarios' ? 'active' : ''; ?>">


                    <?php if (isset($_GET['creado']) && $_GET['creado'] == '1'): ?>
                        <div style="background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas fa-check-circle"></i> Usuario creado correctamente.
                        </div>
                    <?php endif; ?>
                    <!-- Cabecera -->
                    <div class="ugest-header">
                        <div>
                            <h2 class="ugest-title">Gestión de usuarios</h2>
                            <p class="ugest-sub"><?php echo count($usuarios); ?> usuarios registrados en la plataforma</p>
                        </div>
                        <button class="ugest-btn-new" onclick="window.location.href='nuevo_usuario.php'">
                            <i class="fas fa-plus"></i> Nuevo usuario
                        </button>
                    </div>

                    <!-- Filtros de rol y estado -->
                    <div class="ugest-filtros">
                        <select class="ugest-select" id="ugestFiltroRol" onchange="ugestFiltrar()">
                            <option value="">Todos los roles</option>
                            <option value="admin">Admin</option>
                            <option value="sub-admin">Sub-admin</option>
                            <option value="usuario">Usuario</option>
                        </select>
                        <select class="ugest-select" id="ugestFiltroEstado" onchange="ugestFiltrar()">
                            <option value="">Estado: todos</option>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                            <option value="suspendido">Suspendido</option>
                        </select>
                    </div>

                    <!-- Barra de búsqueda (separada, como estaba) -->
                    <div class="search-bar" style="margin-bottom:16px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarUsuarios" class="search-input" placeholder="Buscar por nombre, email o rol..." oninput="ugestFiltrar()">
                        <button class="search-clear" onclick="document.getElementById('buscarUsuarios').value='';ugestFiltrar();" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Tabla -->
                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>USUARIO</th>
                                    <th>CORREO</th>
                                    <th>ROL</th>
                                    <th>ESTADO</th>
                                    <th>REGISTRO</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="usuariosBody">
                                <?php foreach ($usuarios as $usuario):
                                    $nombre   = $usuario['nombre'] ?? '';
                                    $partes   = explode(' ', trim($nombre));
                                    $iniciales = strtoupper(substr($partes[0], 0, 1) . (isset($partes[1]) ? substr($partes[1], 0, 1) : ''));
                                    $colores  = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9','#d35400'];
                                    $color    = $colores[abs(crc32($nombre)) % count($colores)];
                                    $rol      = $usuario['rol'] ?? 'usuario';
                                    $estado   = $usuario['estado'] ?? 'activo';
                                    $fecha    = isset($usuario['fecha_registro']) ? date('j M Y', strtotime($usuario['fecha_registro'])) : '—';
                                ?>
                                <tr class="ugest-row"
                                    data-nombre="<?php echo htmlspecialchars(strtolower($nombre)); ?>"
                                    data-email="<?php echo htmlspecialchars(strtolower($usuario['email'] ?? '')); ?>"
                                    data-rol="<?php echo htmlspecialchars(strtolower($rol)); ?>"
                                    data-estado="<?php echo htmlspecialchars(strtolower($estado)); ?>">

                                    <td>
                                        <div class="ugest-user-cell">
                                            <div class="ugest-avatar" style="background:<?php echo $color; ?>">
                                                <?php echo htmlspecialchars($iniciales); ?>
                                            </div>
                                            <div>
                                                <div class="ugest-uname"><?php echo htmlspecialchars($nombre); ?></div>
                                                <div class="ugest-uid">@<?php echo htmlspecialchars($usuario['usuario'] ?? strtolower($partes[0])); ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="ugest-email"><?php echo htmlspecialchars($usuario['email'] ?? ''); ?></td>

                                    <td>
                                        <?php if ($rol === 'admin'): ?>
                                            <span class="ugest-badge ugest-badge-admin">Admin</span>
                                        <?php elseif ($rol === 'sub-admin' || $rol === 'subadmin'): ?>
                                            <span class="ugest-badge ugest-badge-subadmin">Sub-admin</span>
                                        <?php else: ?>
                                            <span class="ugest-badge ugest-badge-user">Usuario</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($estado === 'activo'): ?>
                                            <span class="ugest-estado ugest-estado-activo">Activo</span>
                                        <?php elseif ($estado === 'inactivo'): ?>
                                            <span class="ugest-estado ugest-estado-inactivo">Inactivo</span>
                                        <?php else: ?>
                                            <span class="ugest-estado ugest-estado-suspendido"><?php echo ucfirst($estado); ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="ugest-fecha"><?php echo $fecha; ?></td>

                                    <td class="actions-column">
                                        <div class="action-menu-container">
                                            <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="action-menu-dropdown">
                                                <button class="action-menu-item edit" onclick="event.stopPropagation(); editarUsuario(<?php echo htmlspecialchars(json_encode($usuario)); ?>); cerrarTodosMenus()">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                                    <div class="action-menu-divider"></div>
                                                    <button class="action-menu-item delete" onclick="event.stopPropagation(); confirmarEliminar('usuario', <?php echo $usuario['id']; ?>, '<?php echo htmlspecialchars(addslashes($usuario['nombre'])); ?>')">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </button>
                                                <?php else: ?>
                                                    <div class="action-menu-item" style="color:#999;cursor:default">
                                                        <i class="fas fa-user"></i> Tu usuario
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (empty($usuarios)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75">
                            <i class="fas fa-users" style="font-size:48px;margin-bottom:16px;display:block"></i>
                            <p>No hay usuarios registrados</p>
                        </div>
                    <?php endif; ?>

                </div>


                                <!-- Sección: Gestión de Hoteles -->
                <div id="hoteles" class="seccion-content <?php echo $seccion_actual == 'hoteles' ? 'active' : ''; ?>">

                    <?php if (isset($_GET['creado']) && $_GET['creado'] == '1' && $seccion_actual === 'hoteles'): ?>
                        <div style="background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas fa-check-circle"></i> Hotel creado correctamente.
                        </div>
                    <?php endif; ?>

                    <div class="ugest-header" style="margin-bottom:20px;">
                        <div>
                            <h2 class="ugest-title">Gestión de hoteles</h2>
                            <p class="ugest-sub"><?php echo count($hoteles); ?> hoteles registrados</p>
                        </div>
                        <a href="agregar_hotel.php" class="ugest-btn-new">
                            <i class="fas fa-plus"></i> Agregar hotel
                        </a>
                    </div>


                    <!-- Barra de búsqueda -->
                    <div class="search-bar" style="margin-bottom:16px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarHoteles" class="search-input" placeholder="Buscar por nombre, ciudad o dirección...">
                        <button class="search-clear" onclick="limpiarBusqueda('hoteles')" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <!-- Toggle vista tabla/cards -->
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <button class="view-btn active" id="btnTable_hoteles" onclick="toggleVista_hoteles('table')" title="Vista tabla"><i class="fas fa-list"></i></button>
                        <button class="view-btn" id="btnCards_hoteles" onclick="toggleVista_hoteles('cards')" title="Vista tarjetas"><i class="fas fa-th-large"></i></button>
                    </div>
                        
                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>HOTEL</th>
                                    <th>UBICACIÓN</th>
                                    <th>PRECIO / NOCHE</th>
                                    <th>CATEGORÍA</th>
                                    <th>ESTADO</th>
                                    <th>REGISTRO</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="hotelesBody">
                                <?php foreach ($hoteles as $hotel):
                                    $estado_hotel = $hotel['estado'] ?? 'activo';
                                    $nombre_h     = $hotel['nombre'] ?? '';
                                    $partes_h     = explode(' ', trim($nombre_h));
                                    $ini_h        = strtoupper(substr($partes_h[0], 0, 1) . (isset($partes_h[1]) ? substr($partes_h[1], 0, 1) : ''));
                                    $cols_h       = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9','#d35400'];
                                    $col_h        = $cols_h[abs(crc32($nombre_h)) % count($cols_h)];
                                    $categoria_h  = $hotel['categoria'] ?? '';
                                    $precio_h     = $hotel['precio_noche'] ?? 0;
                                    $fecha_h      = date('j M Y', strtotime($hotel['fecha_creacion'] ?? $hotel['creado_en'] ?? 'now'));
                                ?>
                                <tr class="hotel-row ugest-row"
                                    data-nombre="<?php echo htmlspecialchars(strtolower($nombre_h)); ?>"
                                    data-ciudad="<?php echo htmlspecialchars(strtolower($hotel['ciudad'] ?? '')); ?>"
                                    data-direccion="<?php echo htmlspecialchars(strtolower($hotel['direccion'] ?? '')); ?>">

                                    <td>
                                        <div class="ugest-user-cell">
                                            <div class="ugest-avatar" style="background:<?php echo $col_h; ?>;border-radius:10px;">
                                                <?php echo htmlspecialchars($ini_h); ?>
                                            </div>
                                            <div>
                                                <div class="ugest-uname"><?php echo htmlspecialchars($nombre_h); ?></div>
                                                <?php if (!empty($hotel['telefono'])): ?>
                                                    <div class="ugest-uid"><i class="fas fa-phone" style="font-size:10px;margin-right:3px;"></i><?php echo htmlspecialchars($hotel['telefono']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="ugest-uname" style="font-size:13px;"><?php echo htmlspecialchars($hotel['ciudad'] ?? ''); ?></div>
                                        <div class="ugest-uid"><?php echo htmlspecialchars($hotel['direccion'] ?? ''); ?></div>
                                    </td>

                                    <td>
                                        <?php if ($precio_h > 0): ?>
                                            <span style="font-weight:600;color:#1a2e22;font-size:14px;">$<?php echo number_format($precio_h, 0, ',', '.'); ?></span>
                                            <div class="ugest-uid">COP</div>
                                        <?php else: ?>
                                            <span class="ugest-uid">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($categoria_h)): ?>
                                            <span class="ugest-badge ugest-badge-user"><?php echo htmlspecialchars($categoria_h); ?></span>
                                        <?php else: ?>
                                            <span class="ugest-uid">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($estado_hotel === 'activo'): ?>
                                            <span class="ugest-estado ugest-estado-activo">Activo</span>
                                        <?php else: ?>
                                            <span class="ugest-estado ugest-estado-inactivo">Inactivo</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="ugest-fecha"><?php echo $fecha_h; ?></td>

                                    <td>
                                        <div class="action-menu-container">
                                            <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="action-menu-dropdown">
                                                <button class="action-menu-item edit" onclick="event.stopPropagation(); editarHotel(<?php echo htmlspecialchars(json_encode($hotel)); ?>); cerrarTodosMenus()">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <div class="action-menu-divider"></div>
                                                <button class="action-menu-item delete" onclick="event.stopPropagation(); confirmarEliminar('hotel', <?php echo $hotel['id']; ?>, '<?php echo htmlspecialchars(addslashes($hotel['nombre'])); ?>')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINADOR -->
                    <div class="htl-pager" id="htlPager">
                        <div class="htl-pager-info" id="htlPagerInfo"></div>
                        <div class="htl-pager-btns" id="htlPagerBtns"></div>
                    </div>


                    <!-- VISTA TARJETAS HOTELES -->
                    <div id="hotelesCards" style="display:none">
                    <div class="cards-grid" id="hotelesCardsGrid">
                    <?php foreach($hoteles as $h): $ini_hc=strtoupper(substr($h['nombre']??'H',0,2)); $cols_hc=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22']; $col_hc=$cols_hc[abs(crc32($h['nombre']??''))%count($cols_hc)]; $est_hc=$h['estado']??'activo'; ?>
                    <div class="item-card hotel-card" data-nombre="<?php echo htmlspecialchars(strtolower($h['nombre']??'')); ?>" data-ciudad="<?php echo htmlspecialchars(strtolower($h['ciudad']??'')); ?>">
                        <?php if(!empty($h['imagen'])): ?><img class="item-card-img" src="../uploads/<?php echo htmlspecialchars($h['imagen']); ?>" alt=""/><?php else: ?><div class="item-card-img-placeholder" style="background:<?php echo $col_hc; ?>"><?php echo $ini_hc; ?></div><?php endif; ?>
                        <div class="item-card-body">
                            <div class="item-card-name"><?php echo htmlspecialchars($h['nombre']??''); ?></div>
                            <div class="item-card-meta"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars(($h['ciudad']??'').(!empty($h['direccion'])?' · '.$h['direccion']:'')); ?></div>
                            <div class="item-card-desc"><?php echo htmlspecialchars($h['descripcion']??''); ?></div>
                            <div class="item-card-tags"><?php if(!empty($h['servicios'])): foreach(explode(',',$h['servicios']) as $sv): if(trim($sv)): ?><span class="item-card-tag"><?php echo htmlspecialchars(trim($sv)); ?></span><?php endif; endforeach; endif; ?><?php if(!empty($h['categoria'])): ?><span class="ugest-badge ugest-badge-user" style="font-size:11px;"><?php echo $h['categoria']; ?></span><?php endif; ?></div>
                            <?php if(($h['precio_noche']??0)>0): ?><div class="item-card-price">$<?php echo number_format($h['precio_noche'],0,',','.'); ?> <small>COP/noche</small></div><?php else: ?><span style="font-size:12px;color:#6B8A75;">Precio no especificado</span><?php endif; ?>
                        </div>
                        <div class="item-card-footer">
                            <?php if($est_hc==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                            <div class="item-card-btns">
                                <button class="item-card-edit" onclick="editarHotel(<?php echo htmlspecialchars(json_encode($h)); ?>)"><i class="fas fa-edit"></i> Editar</button>
                                <button class="item-card-del" onclick="confirmarEliminar('hotel',<?php echo $h['id']; ?>,'<?php echo htmlspecialchars(addslashes($h['nombre']??'')); ?>')"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="htl-pager" id="hotelesCardsPager">
                        <div class="htl-pager-info" id="hotelesCardsPagerInfo"></div>
                        <div class="htl-pager-btns" id="hotelesCardsPagerBtns"></div>
                    </div>
                    </div>
                    <?php if (empty($hoteles)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75;">
                            <i class="fas fa-hotel" style="font-size:48px;margin-bottom:16px;display:block;"></i>
                            <p>No hay hoteles registrados aún.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sección: Gestión de sitios turísticos -->
                <div id="sitios" class="seccion-content <?php echo $seccion_actual == 'sitios' ? 'active' : ''; ?>">

                    <?php if (isset($_GET['creado']) && $_GET['creado'] == '1' && $seccion_actual === 'sitios'): ?>
                        <div style="background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas fa-check-circle"></i> Sitio creado correctamente.
                        </div>
                    <?php endif; ?>

                    <div class="ugest-header" style="margin-bottom:20px;">
                        <div>
                            <h2 class="ugest-title">Gestión de sitios turísticos</h2>
                            <p class="ugest-sub"><?php echo count($sitios); ?> registros</p>
                        </div>
                        <a href="agregar_sitio.php" class="ugest-btn-new">
                            <i class="fas fa-plus"></i> Agregar sitio
                        </a>
                    </div>

                    <div class="search-bar" style="margin-bottom:16px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarSitios" class="search-input" placeholder="Buscar...">
                        <button class="search-clear" onclick="limpiarBusqueda('sitios')" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <!-- Toggle vista tabla/cards -->
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <button class="view-btn active" id="btnTable_sitios" onclick="toggleVista_sitios('table')" title="Vista tabla"><i class="fas fa-list"></i></button>
                        <button class="view-btn" id="btnCards_sitios" onclick="toggleVista_sitios('cards')" title="Vista tarjetas"><i class="fas fa-th-large"></i></button>
                    </div>

                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>SITIO</th>
                                    <th>CIUDAD</th>
                                    <th>TIPO</th>
                                    <th>HORARIO</th>
                                    <th>ENTRADA</th>
                                    <th>ESTADO</th>
                                    <th>REGISTRO</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="sitiosBody">
                                <?php foreach ($sitios as $sitio):
                                    $estado_sitio = $sitio['estado'] ?? 'activo';
                                    $nombre_s = $sitio['nombre'] ?? '';
                                    $partes_s = explode(' ', trim($nombre_s));
                                    $ini_s    = strtoupper(substr($partes_s[0],0,1).(isset($partes_s[1])?substr($partes_s[1],0,1):''));
                                    $cols_s   = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9'];
                                    $col_s    = $cols_s[abs(crc32($nombre_s)) % count($cols_s)];
                                    $fecha_s  = date('j M Y', strtotime($sitio['creado_en'] ?? $sitio['fecha_creacion'] ?? 'now'));
                                ?>
                                <tr class="sitio-row ugest-row"
                                    data-nombre="<?php echo htmlspecialchars(strtolower($nombre_s)); ?>"
                                    data-ciudad="<?php echo htmlspecialchars(strtolower($sitio['ciudad'] ?? '')); ?>">
                                    <td>
                                        <div class="ugest-user-cell">
                                            <div class="ugest-avatar" style="background:<?php echo $col_s; ?>;border-radius:10px;"><?php echo $ini_s; ?></div>
                                            <div>
                                                <div class="ugest-uname"><?php echo htmlspecialchars($nombre_s); ?></div>
                                                <div class="ugest-uid"><?php echo htmlspecialchars(substr($sitio['descripcion'] ?? '', 0, 40)); ?>...</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="ugest-email"><?php echo htmlspecialchars($sitio['ciudad'] ?? ''); ?></td>
                                    <td><?php if(!empty($sitio['tipo'])): ?><span class="ugest-badge ugest-badge-user"><?php echo ucfirst($sitio['tipo']); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td class="ugest-uid"><?php echo htmlspecialchars($sitio['horario'] ?? '—'); ?></td>
                                    <td>
                                        <?php if(($sitio['costo_entrada'] ?? 0) > 0): ?>
                                            <span style="font-weight:600;color:#1a2e22;">$<?php echo number_format($sitio['costo_entrada'],0,',','.'); ?></span>
                                        <?php else: ?>
                                            <span class="ugest-badge ugest-badge-admin" style="background:#d1f2e1;color:#15773f;">Gratis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($estado_sitio==='activo'): ?>
                                            <span class="ugest-estado ugest-estado-activo">Activo</span>
                                        <?php else: ?>
                                            <span class="ugest-estado ugest-estado-inactivo">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="ugest-fecha"><?php echo $fecha_s; ?></td>
                                    <td>
                                        <div class="action-menu-container">
                                            <button class="action-menu-button" onclick="toggleActionMenu(this,event)"><i class="fas fa-ellipsis-v"></i></button>
                                            <div class="action-menu-dropdown">
                                                <button class="action-menu-item edit" onclick="event.stopPropagation();editarSitio(<?php echo htmlspecialchars(json_encode($sitio)); ?>);cerrarTodosMenus()"><i class="fas fa-edit"></i> Editar</button>
                                                <div class="action-menu-divider"></div>
                                                <button class="action-menu-item delete" onclick="event.stopPropagation();confirmarEliminar('sitio',<?php echo $sitio['id']; ?>,'<?php echo htmlspecialchars(addslashes($sitio['nombre'])); ?>')"><i class="fas fa-trash"></i> Eliminar</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="htl-pager" id="sitiosPager">
                        <div class="htl-pager-info" id="sitiosPagerInfo"></div>
                        <div class="htl-pager-btns" id="sitiosPagerBtns"></div>
                    </div>

                    <!-- VISTA TARJETAS SITIOS -->
                    <div id="sitiosCards" style="display:none">
                    <div class="cards-grid">
                    <?php foreach($sitios as $s):
                        $ini_sc=strtoupper(substr($s['nombre']??'S',0,2));
                        $cols_sc=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
                        $col_sc=$cols_sc[abs(crc32($s['nombre']??''))%count($cols_sc)];
                        $est_sc=$s['estado']??'activo';
                    ?>
                    <div class="item-card sitio-card" data-nombre="<?php echo htmlspecialchars(strtolower($s['nombre']??'')); ?>" data-ciudad="<?php echo htmlspecialchars(strtolower($s['ciudad']??'')); ?>">
                        <?php if(!empty($s['imagen'])): ?><img class="item-card-img" src="../uploads/<?php echo htmlspecialchars($s['imagen']); ?>" alt=""/><?php else: ?><div class="item-card-img-placeholder" style="background:<?php echo $col_sc; ?>"><?php echo $ini_sc; ?></div><?php endif; ?>
                        <div class="item-card-body">
                            <div class="item-card-name"><?php echo htmlspecialchars($s['nombre']??''); ?></div>
                            <div class="item-card-meta"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($s['ciudad']??''); ?></div>
                            <div class="item-card-desc"><?php echo htmlspecialchars($s['descripcion']??''); ?></div>
                            <div class="item-card-tags">
                                <?php if(!empty($s['tipo'])): ?><span class="ugest-badge ugest-badge-user" style="font-size:11px;"><?php echo ucfirst($s['tipo']); ?></span><?php endif; ?>
                                <?php if(!empty($s['horario'])): ?><span class="item-card-tag"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($s['horario']); ?></span><?php endif; ?>
                            </div>
                            <?php if(($s['costo_entrada']??0)>0): ?><div class="item-card-price">$<?php echo number_format($s['costo_entrada'],0,',','.'); ?> <small>COP entrada</small></div><?php else: ?><span class="ugest-badge" style="background:#d1f2e1;color:#15773f;font-size:11px;padding:3px 8px;border-radius:20px;">Gratis</span><?php endif; ?>
                        </div>
                        <div class="item-card-footer">
                            <?php if($est_sc==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                            <div class="item-card-btns">
                                <button class="item-card-edit" onclick="editarSitio(<?php echo htmlspecialchars(json_encode($s)); ?>)"><i class="fas fa-edit"></i> Editar</button>
                                <button class="item-card-del" onclick="confirmarEliminar('sitio',<?php echo $s['id']; ?>,'<?php echo htmlspecialchars(addslashes($s['nombre']??'')); ?>')"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="htl-pager" id="sitiosCardsPager"><div class="htl-pager-info" id="sitiosCardsPagerInfo"></div><div class="htl-pager-btns" id="sitiosCardsPagerBtns"></div></div>
                    </div>
                    <?php if(empty($sitios)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75;"><i class="fas fa-map-marker-alt" style="font-size:48px;margin-bottom:16px;display:block;"></i><p>No hay sitios registrados aún.</p></div>
                    <?php endif; ?>
                </div>


                                <!-- Sección: Gestión de transportes -->
                <div id="transportes" class="seccion-content <?php echo $seccion_actual == 'transportes' ? 'active' : ''; ?>">

                    <?php if (isset($_GET['creado']) && $_GET['creado'] == '1' && $seccion_actual === 'transportes'): ?>
                        <div style="background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas fa-check-circle"></i> Transporte creado correctamente.
                        </div>
                    <?php endif; ?>

                    <div class="ugest-header" style="margin-bottom:20px;">
                        <div>
                            <h2 class="ugest-title">Gestión de transportes</h2>
                            <p class="ugest-sub"><?php echo count($transportes); ?> registros</p>
                        </div>
                        <a href="agregar_transporte.php" class="ugest-btn-new">
                            <i class="fas fa-plus"></i> Agregar transporte
                        </a>
                    </div>

                    <div class="search-bar" style="margin-bottom:16px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarTransportes" class="search-input" placeholder="Buscar...">
                        <button class="search-clear" onclick="limpiarBusqueda('transportes')" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <!-- Toggle vista tabla/cards -->
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <button class="view-btn active" id="btnTable_transportes" onclick="toggleVista_transportes('table')" title="Vista tabla"><i class="fas fa-list"></i></button>
                        <button class="view-btn" id="btnCards_transportes" onclick="toggleVista_transportes('cards')" title="Vista tarjetas"><i class="fas fa-th-large"></i></button>
                    </div>

                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>EMPRESA</th>
                                    <th>TIPO</th>
                                    <th>RUTA</th>
                                    <th>PRECIO</th>
                                    <th>ESTADO</th>
                                    <th>REGISTRO</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="transportesBody">
                                <?php foreach ($transportes as $transporte):
                                    $estado_t = $transporte['estado'] ?? 'activo';
                                    $empresa  = $transporte['empresa'] ?? '';
                                    $partes_t = explode(' ', trim($empresa));
                                    $ini_t    = strtoupper(substr($partes_t[0],0,1).(isset($partes_t[1])?substr($partes_t[1],0,1):''));
                                    $cols_t   = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9'];
                                    $col_t    = $cols_t[abs(crc32($empresa)) % count($cols_t)];
                                    $fecha_t  = date('j M Y', strtotime($transporte['creado_en'] ?? $transporte['fecha_creacion'] ?? 'now'));
                                ?>
                                <tr class="transporte-row ugest-row"
                                    data-nombre="<?php echo htmlspecialchars(strtolower($empresa)); ?>"
                                    data-tipo="<?php echo htmlspecialchars(strtolower($transporte['tipo'] ?? '')); ?>">
                                    <td>
                                        <div class="ugest-user-cell">
                                            <div class="ugest-avatar" style="background:<?php echo $col_t; ?>;border-radius:10px;"><?php echo $ini_t; ?></div>
                                            <div>
                                                <div class="ugest-uname"><?php echo htmlspecialchars($empresa); ?></div>
                                                <?php if(!empty($transporte['telefono'])): ?><div class="ugest-uid"><i class="fas fa-phone" style="font-size:10px;margin-right:3px;"></i><?php echo htmlspecialchars($transporte['telefono']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php if(!empty($transporte['tipo'])): ?><span class="ugest-badge ugest-badge-subadmin"><?php echo ucfirst($transporte['tipo']); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td>
                                        <div class="ugest-uname" style="font-size:13px;"><?php echo htmlspecialchars($transporte['origen'] ?? '—'); ?></div>
                                        <div class="ugest-uid">→ <?php echo htmlspecialchars($transporte['destino'] ?? '—'); ?></div>
                                    </td>
                                    <td>
                                        <?php if(($transporte['precio_aproximado'] ?? 0) > 0): ?>
                                            <span style="font-weight:600;color:#1a2e22;">$<?php echo number_format($transporte['precio_aproximado'],0,',','.'); ?></span>
                                            <div class="ugest-uid">COP</div>
                                        <?php else: ?>
                                            <span class="ugest-uid">Consultar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($estado_t==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                                    </td>
                                    <td class="ugest-fecha"><?php echo $fecha_t; ?></td>
                                    <td>
                                        <div class="action-menu-container">
                                            <button class="action-menu-button" onclick="toggleActionMenu(this,event)"><i class="fas fa-ellipsis-v"></i></button>
                                            <div class="action-menu-dropdown">
                                                <button class="action-menu-item edit" onclick="event.stopPropagation();editarTransporte(<?php echo htmlspecialchars(json_encode($transporte)); ?>);cerrarTodosMenus()"><i class="fas fa-edit"></i> Editar</button>
                                                <div class="action-menu-divider"></div>
                                                <button class="action-menu-item delete" onclick="event.stopPropagation();confirmarEliminar('transporte',<?php echo $transporte['id']; ?>,'<?php echo htmlspecialchars(addslashes($transporte['empresa'])); ?>')"><i class="fas fa-trash"></i> Eliminar</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="htl-pager" id="transportesPager">
                        <div class="htl-pager-info" id="transportesPagerInfo"></div>
                        <div class="htl-pager-btns" id="transportesPagerBtns"></div>
                    </div>

                    <!-- VISTA TARJETAS TRANSPORTES -->
                    <div id="transportesCards" style="display:none">
                    <div class="cards-grid">
                    <?php foreach($transportes as $t):
                        $ini_tc=strtoupper(substr($t['empresa']??'T',0,2));
                        $cols_tc=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
                        $col_tc=$cols_tc[abs(crc32($t['empresa']??''))%count($cols_tc)];
                        $est_tc=$t['estado']??'activo';
                    ?>
                    <div class="item-card transporte-card" data-nombre="<?php echo htmlspecialchars(strtolower($t['empresa']??'')); ?>" data-tipo="<?php echo htmlspecialchars(strtolower($t['tipo']??'')); ?>">
                        <div class="item-card-img-placeholder" style="background:<?php echo $col_tc; ?>"><?php echo $ini_tc; ?></div>
                        <div class="item-card-body">
                            <div class="item-card-name"><?php echo htmlspecialchars($t['empresa']??''); ?></div>
                            <div class="item-card-meta"><i class="fas fa-bus"></i><?php echo ucfirst($t['tipo']??''); ?></div>
                            <?php if(!empty($t['origen']) || !empty($t['destino'])): ?>
                            <div class="item-card-meta"><i class="fas fa-route"></i><?php echo htmlspecialchars($t['origen']??''); ?> → <?php echo htmlspecialchars($t['destino']??''); ?></div>
                            <?php endif; ?>
                            <div class="item-card-desc"><?php echo htmlspecialchars($t['descripcion']??''); ?></div>
                            <div class="item-card-tags">
                                <?php if(!empty($t['frecuencia'])): ?><span class="item-card-tag"><?php echo htmlspecialchars($t['frecuencia']); ?></span><?php endif; ?>
                                <?php if(!empty($t['duracion'])): ?><span class="item-card-tag"><?php echo htmlspecialchars($t['duracion']); ?></span><?php endif; ?>
                                <?php if(!empty($t['capacidad'])): ?><span class="item-card-tag"><i class="fas fa-users"></i> <?php echo $t['capacidad']; ?> personas</span><?php endif; ?>
                            </div>
                            <?php if(($t['precio_aproximado']??0)>0): ?><div class="item-card-price">$<?php echo number_format($t['precio_aproximado'],0,',','.'); ?> <small>COP aprox.</small></div><?php else: ?><span style="font-size:12px;color:#6B8A75;">Precio a consultar</span><?php endif; ?>
                        </div>
                        <div class="item-card-footer">
                            <?php if($est_tc==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                            <div class="item-card-btns">
                                <button class="item-card-edit" onclick="editarTransporte(<?php echo htmlspecialchars(json_encode($t)); ?>)"><i class="fas fa-edit"></i> Editar</button>
                                <button class="item-card-del" onclick="confirmarEliminar('transporte',<?php echo $t['id']; ?>,'<?php echo htmlspecialchars(addslashes($t['empresa']??'')); ?>')"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="htl-pager" id="transportesCardsPager"><div class="htl-pager-info" id="transportesCardsPagerInfo"></div><div class="htl-pager-btns" id="transportesCardsPagerBtns"></div></div>
                    </div>
                    <?php if(empty($transportes)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75;"><i class="fas fa-bus" style="font-size:48px;margin-bottom:16px;display:block;"></i><p>No hay transportes registrados aún.</p></div>
                    <?php endif; ?>
                </div>


                                <!-- Sección: Gestión de eventos -->
                <div id="eventos" class="seccion-content <?php echo $seccion_actual == 'eventos' ? 'active' : ''; ?>">

                    <?php if (isset($_GET['creado']) && $_GET['creado'] == '1' && $seccion_actual === 'eventos'): ?>
                        <div style="background:#EAF7EF;color:#1B6B3A;border:1px solid #9FD9B8;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas fa-check-circle"></i> Evento creado correctamente.
                        </div>
                    <?php endif; ?>

                    <div class="ugest-header" style="margin-bottom:20px;">
                        <div>
                            <h2 class="ugest-title">Gestión de eventos</h2>
                            <p class="ugest-sub"><?php echo count($eventos); ?> registros</p>
                        </div>
                        <a href="agregar_evento.php" class="ugest-btn-new">
                            <i class="fas fa-plus"></i> Agregar evento
                        </a>
                    </div>

                    <div class="search-bar" style="margin-bottom:16px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarEventos" class="search-input" placeholder="Buscar...">
                        <button class="search-clear" onclick="limpiarBusqueda('eventos')" title="Limpiar búsqueda">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <!-- Toggle vista tabla/cards -->
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <button class="view-btn active" id="btnTable_eventos" onclick="toggleVista_eventos('table')" title="Vista tabla"><i class="fas fa-list"></i></button>
                        <button class="view-btn" id="btnCards_eventos" onclick="toggleVista_eventos('cards')" title="Vista tarjetas"><i class="fas fa-th-large"></i></button>
                    </div>

                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>EVENTO</th>
                                    <th>CIUDAD · LUGAR</th>
                                    <th>CATEGORÍA</th>
                                    <th>FECHA</th>
                                    <th>ENTRADA</th>
                                    <th>ESTADO</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="eventosBody">
                                <?php foreach ($eventos as $evento):
                                    $estado_ev = $evento['estado'] ?? 'activo';
                                    $titulo_ev = $evento['titulo'] ?? '';
                                    $partes_ev = explode(' ', trim($titulo_ev));
                                    $ini_ev    = strtoupper(substr($partes_ev[0],0,1).(isset($partes_ev[1])?substr($partes_ev[1],0,1):''));
                                    $cols_ev   = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9'];
                                    $col_ev    = $cols_ev[abs(crc32($titulo_ev)) % count($cols_ev)];
                                ?>
                                <tr class="evento-row ugest-row"
                                    data-nombre="<?php echo htmlspecialchars(strtolower($titulo_ev)); ?>"
                                    data-ciudad="<?php echo htmlspecialchars(strtolower($evento['ciudad'] ?? '')); ?>">
                                    <td>
                                        <div class="ugest-user-cell">
                                            <div class="ugest-avatar" style="background:<?php echo $col_ev; ?>;border-radius:10px;"><?php echo $ini_ev; ?></div>
                                            <div>
                                                <div class="ugest-uname"><?php echo htmlspecialchars($titulo_ev); ?></div>
                                                <?php if(!empty($evento['organizador'])): ?><div class="ugest-uid"><?php echo htmlspecialchars($evento['organizador']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ugest-uname" style="font-size:13px;"><?php echo htmlspecialchars($evento['ciudad'] ?? ''); ?></div>
                                        <div class="ugest-uid"><?php echo htmlspecialchars($evento['ubicacion'] ?? ''); ?></div>
                                    </td>
                                    <td><?php if(!empty($evento['categoria'])): ?><span class="ugest-badge ugest-badge-user"><?php echo ucfirst($evento['categoria']); ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td>
                                        <?php if(!empty($evento['fecha_evento'])): ?>
                                            <span style="font-weight:600;color:#1a2e22;"><?php echo date('j M Y',strtotime($evento['fecha_evento'])); ?></span>
                                            <?php if(!empty($evento['hora_inicio'])): ?><div class="ugest-uid"><?php echo substr($evento['hora_inicio'],0,5); ?></div><?php endif; ?>
                                        <?php else: ?>
                                            <span class="ugest-uid">Por definir</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(($evento['costo'] ?? 0) > 0): ?>
                                            <span style="font-weight:600;color:#1a2e22;">$<?php echo number_format($evento['costo'],0,',','.'); ?></span>
                                        <?php else: ?>
                                            <span class="ugest-badge" style="background:#d1f2e1;color:#15773f;padding:3px 10px;border-radius:20px;font-size:12px;">Gratis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($estado_ev==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-menu-container">
                                            <button class="action-menu-button" onclick="toggleActionMenu(this,event)"><i class="fas fa-ellipsis-v"></i></button>
                                            <div class="action-menu-dropdown">
                                                <button class="action-menu-item edit" onclick="event.stopPropagation();editarEvento(<?php echo htmlspecialchars(json_encode($evento)); ?>);cerrarTodosMenus()"><i class="fas fa-edit"></i> Editar</button>
                                                <div class="action-menu-divider"></div>
                                                <button class="action-menu-item delete" onclick="event.stopPropagation();confirmarEliminar('evento',<?php echo $evento['id']; ?>,'<?php echo htmlspecialchars(addslashes($evento['titulo'])); ?>')"><i class="fas fa-trash"></i> Eliminar</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="htl-pager" id="eventosPager">
                        <div class="htl-pager-info" id="eventosPagerInfo"></div>
                        <div class="htl-pager-btns" id="eventosPagerBtns"></div>
                    </div>

                    <!-- VISTA TARJETAS EVENTOS -->
                    <div id="eventosCards" style="display:none">
                    <div class="cards-grid">
                    <?php foreach($eventos as $ev):
                        $ini_evc=strtoupper(substr($ev['titulo']??'E',0,2));
                        $cols_evc=['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
                        $col_evc=$cols_evc[abs(crc32($ev['titulo']??''))%count($cols_evc)];
                        $est_evc=$ev['estado']??'activo';
                    ?>
                    <div class="item-card evento-card" data-nombre="<?php echo htmlspecialchars(strtolower($ev['titulo']??'')); ?>" data-ciudad="<?php echo htmlspecialchars(strtolower($ev['ciudad']??'')); ?>">
                        <?php if(!empty($ev['imagen'])): ?><img class="item-card-img" src="../uploads/<?php echo htmlspecialchars($ev['imagen']); ?>" alt=""/><?php else: ?><div class="item-card-img-placeholder" style="background:<?php echo $col_evc; ?>"><?php echo $ini_evc; ?></div><?php endif; ?>
                        <div class="item-card-body">
                            <div class="item-card-name"><?php echo htmlspecialchars($ev['titulo']??''); ?></div>
                            <div class="item-card-meta"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($ev['ciudad']??''); ?> · <?php echo htmlspecialchars($ev['ubicacion']??''); ?></div>
                            <?php if(!empty($ev['fecha_evento'])): ?><div class="item-card-meta"><i class="fas fa-calendar"></i><?php echo date('j M Y',strtotime($ev['fecha_evento'])); ?><?php if(!empty($ev['hora_inicio'])): ?> · <?php echo substr($ev['hora_inicio'],0,5); ?><?php endif; ?></div><?php endif; ?>
                            <div class="item-card-desc"><?php echo htmlspecialchars($ev['descripcion']??''); ?></div>
                            <div class="item-card-tags">
                                <?php if(!empty($ev['categoria'])): ?><span class="ugest-badge ugest-badge-user" style="font-size:11px;"><?php echo ucfirst($ev['categoria']); ?></span><?php endif; ?>
                                <?php if(!empty($ev['organizador'])): ?><span class="item-card-tag"><?php echo htmlspecialchars($ev['organizador']); ?></span><?php endif; ?>
                            </div>
                            <?php if(($ev['costo']??0)>0): ?><div class="item-card-price">$<?php echo number_format($ev['costo'],0,',','.'); ?> <small>COP entrada</small></div><?php else: ?><span class="ugest-badge" style="background:#d1f2e1;color:#15773f;font-size:11px;padding:3px 8px;border-radius:20px;">Gratis</span><?php endif; ?>
                        </div>
                        <div class="item-card-footer">
                            <?php if($est_evc==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                            <div class="item-card-btns">
                                <button class="item-card-edit" onclick="editarEvento(<?php echo htmlspecialchars(json_encode($ev)); ?>)"><i class="fas fa-edit"></i> Editar</button>
                                <button class="item-card-del" onclick="confirmarEliminar('evento',<?php echo $ev['id']; ?>,'<?php echo htmlspecialchars(addslashes($ev['titulo']??'')); ?>')"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="htl-pager" id="eventosCardsPager"><div class="htl-pager-info" id="eventosCardsPagerInfo"></div><div class="htl-pager-btns" id="eventosCardsPagerBtns"></div></div>
                    </div>
                    <?php if(empty($eventos)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75;"><i class="fas fa-calendar-alt" style="font-size:48px;margin-bottom:16px;display:block;"></i><p>No hay eventos registrados aún.</p></div>
                    <?php endif; ?>
                </div>


                                <!-- Sección: Gestión de Reseñas -->
                <div id="reseñas" class="seccion-content <?php echo $seccion_actual == 'reseñas' ? 'active' : ''; ?>">

                    <?php
                    // Calcular estadísticas
                    $total_res  = count($reseñas_ordenadas);
                    $sum_cal    = array_sum(array_column($reseñas_ordenadas, 'calificacion'));
                    $prom_cal   = $total_res > 0 ? round($sum_cal / $total_res, 1) : 0;
                    $cnt_hotel  = count(array_filter($reseñas_ordenadas, function($r){ return ($r['tipo']??'')==='hotel'; }));
                    $cnt_sitio  = count(array_filter($reseñas_ordenadas, function($r){ return ($r['tipo']??'')==='sitio'; }));
                    $cnt_trans  = count(array_filter($reseñas_ordenadas, function($r){ return ($r['tipo']??'')==='transporte'; }));
                    $cnt_evento = count(array_filter($reseñas_ordenadas, function($r){ return ($r['tipo']??'')==='evento'; }));
                    ?>

                    <!-- CABECERA -->
                    <div style="margin-bottom:20px;">
                        <h2 class="ugest-title">Gestión de reseñas</h2>
                    </div>

                    <!-- ESTADÍSTICAS -->
                    <div class="res-stats">
                        <div class="res-stat-card">
                            <div class="res-stat-lbl">TOTAL</div>
                            <div class="res-stat-val"><?php echo $total_res; ?></div>
                        </div>
                        <div class="res-stat-card">
                            <div class="res-stat-lbl">PROMEDIO</div>
                            <div class="res-stat-val res-stat-gold"><?php echo $prom_cal; ?> <i class="fas fa-star" style="font-size:20px;"></i></div>
                        </div>
                        <div class="res-stat-card">
                            <div class="res-stat-lbl">HOTELES</div>
                            <div class="res-stat-val res-stat-blue"><?php echo $cnt_hotel; ?></div>
                        </div>
                        <div class="res-stat-card">
                            <div class="res-stat-lbl">SITIOS</div>
                            <div class="res-stat-val res-stat-green"><?php echo $cnt_sitio; ?></div>
                        </div>
                        <div class="res-stat-card">
                            <div class="res-stat-lbl">TRANSPORTE</div>
                            <div class="res-stat-val res-stat-gold"><?php echo $cnt_trans; ?></div>
                        </div>
                    </div>

                    <!-- FILTROS -->
                    <div class="res-filtros">
                        <div class="res-search-wrap">
                            <i class="fas fa-search res-search-icon"></i>
                            <input type="text" id="buscarReseñas" class="res-search" placeholder="Buscar por usuario, comentario...">
                        </div>
                        <div class="res-tabs">
                            <button class="res-tab active" onclick="filtrarRes('todos',this)">Todos</button>
                            <button class="res-tab" onclick="filtrarRes('hotel',this)">Hotel</button>
                            <button class="res-tab" onclick="filtrarRes('sitio',this)">Sitio</button>
                            <button class="res-tab" onclick="filtrarRes('transporte',this)">Transporte</button>
                            <button class="res-tab" onclick="filtrarRes('evento',this)">Evento</button>
                        </div>
                    </div>

                    <!-- CARDS DE RESEÑAS -->
                    <div id="resCards">
                    <?php foreach ($reseñas_ordenadas as $reseña):
                        $datosUsuario = getDatosUsuario($reseña['usuario_id']);
                        $uname  = $reseña['nombre_usuario'] ?? $datosUsuario['nombre'] ?? '';
                        $email  = $reseña['email_usuario']  ?? $datosUsuario['email']  ?? '';
                        $partes = explode(' ', trim($uname));
                        $ini    = strtoupper(substr($partes[0],0,1).(isset($partes[1])?substr($partes[1],0,1):''));
                        $cols   = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22','#16a085','#2980b9'];
                        $col    = $cols[abs(crc32($uname)) % count($cols)];
                        $tipo   = $reseña['tipo'] ?? '';
                        $cal    = (int)($reseña['calificacion'] ?? 0);
                        $fecha  = date('d M Y · H:i', strtotime($reseña['fecha']));
                        // Color borde izquierdo por tipo
                        $borde_cols = ['hotel'=>'#3498db','sitio'=>'#27AE60','transporte'=>'#F5A623','evento'=>'#8e44ad'];
                        $borde_col  = $borde_cols[$tipo] ?? '#ccc';
                        // Badge color por tipo
                        $badge_styles = ['hotel'=>'background:#e3f0fd;color:#0c63ce','sitio'=>'background:#d1f2e1;color:#15773f','transporte'=>'background:#fef3cd;color:#856404','evento'=>'background:#e8d5f5;color:#6f42c1'];
                        $badge_style  = $badge_styles[$tipo] ?? 'background:#f0f5f2;color:#3D5A47';
                    ?>
                    <div class="res-card" data-tipo="<?php echo $tipo; ?>" data-nombre="<?php echo htmlspecialchars(strtolower($uname)); ?>" data-comentario="<?php echo htmlspecialchars(strtolower($reseña['comentario'] ?? '')); ?>" style="border-left:4px solid <?php echo $borde_col; ?>">
                        <div class="res-card-header">
                            <div class="ugest-user-cell">
                                <div class="ugest-avatar" style="background:<?php echo $col; ?>"><?php echo $ini; ?></div>
                                <div>
                                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                        <span class="ugest-uname"><?php echo htmlspecialchars($uname); ?></span>
                                        <span class="ugest-uid"><?php echo htmlspecialchars($email); ?></span>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:8px;margin-top:4px;flex-wrap:wrap;">
                                        <span class="res-badge" style="<?php echo $badge_style; ?>"><?php echo ucfirst($tipo); ?></span>
                                        <?php if(!empty($reseña['item_nombre'])): ?>
                                            <span class="ugest-uid"><?php echo htmlspecialchars($reseña['item_nombre']); ?></span>
                                        <?php endif; ?>
                                        <span class="ugest-uid"><?php echo $fecha; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="res-card-stars">
                            <?php for($i=1;$i<=5;$i++): ?>
                                <i class="<?php echo $i<=$cal?'fas':'far'; ?> fa-star"></i>
                            <?php endfor; ?>
                        </div>
                        <div class="res-card-comment">"<?php echo htmlspecialchars($reseña['comentario'] ?? ''); ?>"</div>
                    </div>
                    <?php endforeach; ?>
                    </div>

                    <?php if(empty($reseñas_ordenadas)): ?>
                        <div style="text-align:center;padding:60px;color:#6B8A75;"><i class="fas fa-star" style="font-size:48px;margin-bottom:16px;display:block;"></i><p>No hay reseñas aún.</p></div>
                    <?php endif; ?>

                </div>


                
                <!-- Sección: Rutas de Emergencia -->
                <div id="emergencias" class="seccion-content <?php echo $seccion_actual == 'emergencias' ? 'active' : ''; ?>">

                    <!-- Cabecera -->
                    <div class="ugest-header" style="margin-bottom:20px;">
                        <div>
                            <h2 class="ugest-title">Rutas de emergencia</h2>
                            <p class="ugest-sub"><?php echo count($emergencias); ?> puntos registrados</p>
                        </div>
                        <button class="ugest-btn-new" onclick="emTabActivo='agregar';renderEmTabs()">
                            <i class="fas fa-plus"></i> Nuevo punto
                        </button>
                    </div>

                    <!-- TABS -->
                    <div class="em-tabs-nav">
                        <button class="em-tab-btn active" id="emtab-agregar" onclick="emTabActivo='agregar';renderEmTabs()">Agregar punto</button>
                        <button class="em-tab-btn" id="emtab-ver" onclick="emTabActivo='ver';renderEmTabs()">Ver puntos</button>
                        <button class="em-tab-btn" id="emtab-stats" onclick="emTabActivo='stats';renderEmTabs()">Estadísticas</button>
                    </div>

                    <!-- TAB: AGREGAR PUNTO -->
                    <div id="emTab-agregar" class="em-tab-content">
                        <form method="POST" action="">
                            <input type="hidden" name="accion" value="crear_emergencia"/>

                            <!-- Categoría -->
                            <div class="em-card">
                                <div class="em-card-label">Categoría</div>
                                <div class="em-cat-grid">
                                    <?php foreach($emerg_cats as $key => $cat): ?>
                                    <label class="em-cat-card" style="--cat-color:<?php echo $cat['color']; ?>;--cat-bg:<?php echo $cat['bg']; ?>">
                                        <input type="radio" name="cat_emergencia" value="<?php echo $key; ?>" <?php echo $key==='hospital'?'checked':''; ?> style="display:none">
                                        <span><?php echo $cat['label']; ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Info básica -->
                            <div class="em-card">
                                <div class="em-card-section"><i class="fas fa-info-circle" style="color:#e74c3c"></i> Información básica</div>
                                <div class="em-fg">
                                    <label>Nombre del lugar</label>
                                    <input type="text" name="nombre_emerg" placeholder="Ej: Hospital Santa Clara" required/>
                                </div>
                                <div class="em-fg">
                                    <label>Dirección</label>
                                    <input type="text" name="dir_emerg" placeholder="Ej: Cra 15 #1-59, Girardot"/>
                                </div>
                                <div class="em-row2">
                                    <div class="em-fg">
                                        <label>Teléfono</label>
                                        <input type="text" name="tel_emerg" placeholder="Ej: 132"/>
                                    </div>
                                    <div class="em-fg">
                                        <label>Estado</label>
                                        <select name="estado_emerg">
                                            <option value="activo">Activo</option>
                                            <option value="inactivo">Inactivo</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- GPS -->
                            <div class="em-card">
                                <div class="em-card-section"><i class="fas fa-map-marker-alt" style="color:#e74c3c"></i> Coordenadas GPS</div>
                                <div class="em-row2">
                                    <div class="em-fg">
                                        <label>Latitud</label>
                                        <input type="number" name="lat_emerg" step="0.000001" placeholder="4.6097"/>
                                    </div>
                                    <div class="em-fg">
                                        <label>Longitud</label>
                                        <input type="number" name="lon_emerg" step="0.000001" placeholder="-74.0817"/>
                                    </div>
                                </div>
                                <div class="em-fg">
                                    <label>Notas (opcional)</label>
                                    <textarea name="notas_emerg" rows="3" placeholder="Horario, servicios, observaciones..."></textarea>
                                </div>
                            </div>

                            <button type="submit" class="ugest-btn-new" style="margin-top:4px;">
                                <i class="fas fa-save"></i> Guardar punto
                            </button>
                        </form>
                    </div>

                    <!-- TAB: VER PUNTOS -->
                    <div id="emTab-ver" class="em-tab-content" style="display:none">

                    <!-- VISTA TARJETAS EMERGENCIAS -->
                    <div id="emergenciasCards" style="display:none">
                    <div class="cards-grid">
                    <?php foreach($emergencias as $em):
                        $cat_inf = $emerg_cats[$em['categoria']] ?? ['label'=>$em['categoria'],'color'=>'#999','bg'=>'#f5f5f5'];
                        $ini_emc = strtoupper(substr($em['nombre']??'E',0,2));
                        $est_emc = $em['estado']??'activo';
                    ?>
                    <div class="item-card emerg-card" data-nombre="<?php echo htmlspecialchars(strtolower($em['nombre']??'')); ?>" data-tipo="<?php echo $em['categoria']; ?>">
                        <div class="item-card-img-placeholder" style="background:<?php echo $cat_inf['color']; ?>"><?php echo $ini_emc; ?></div>
                        <div class="item-card-body">
                            <div class="item-card-name"><?php echo htmlspecialchars($em['nombre']??''); ?></div>
                            <div class="item-card-meta"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($em['direccion']??'Sin dirección'); ?></div>
                            <?php if(!empty($em['telefono'])): ?><div class="item-card-meta"><i class="fas fa-phone"></i><?php echo htmlspecialchars($em['telefono']); ?></div><?php endif; ?>
                            <div class="item-card-desc"><?php echo htmlspecialchars($em['notas']??''); ?></div>
                            <div class="item-card-tags">
                                <span class="em-badge" style="background:<?php echo $cat_inf['bg']; ?>;color:<?php echo $cat_inf['color']; ?>;font-size:11px;"><?php echo $cat_inf['label']; ?></span>
                                <?php if(!empty($em['latitud'])): ?><span class="item-card-tag"><i class="fas fa-location-arrow"></i> GPS</span><?php endif; ?>
                            </div>
                        </div>
                        <div class="item-card-footer">
                            <?php if($est_emc==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?>
                            <div class="item-card-btns">
                                <form method="POST" action="" style="display:inline" onsubmit="return confirm('¿Eliminar este punto?')">
                                    <input type="hidden" name="accion" value="eliminar_emergencia"/>
                                    <input type="hidden" name="emerg_id" value="<?php echo $em['id']; ?>"/>
                                    <button type="submit" class="item-card-del"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    <div class="htl-pager" id="emergenciasCardsPager"><div class="htl-pager-info" id="emergenciasCardsPagerInfo"></div><div class="htl-pager-btns" id="emergenciasCardsPagerBtns"></div></div>
                    </div>
                    <!-- Toggle emergencias -->
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <button class="view-btn active" id="btnTable_emergencias" onclick="toggleVista_emergencias('table')" title="Vista tabla"><i class="fas fa-list"></i></button>
                        <button class="view-btn" id="btnCards_emergencias" onclick="toggleVista_emergencias('cards')" title="Vista tarjetas"><i class="fas fa-th-large"></i></button>
                    </div>
                        <?php if(empty($emergencias)): ?>
                            <div style="text-align:center;padding:60px;color:#6B8A75;"><i class="fas fa-ambulance" style="font-size:48px;margin-bottom:16px;display:block;"></i><p>No hay puntos registrados aún.</p></div>
                        <?php else: ?>
                        <div class="ugest-table-wrap">
                            <table class="ugest-table">
                                <thead><tr><th>CATEGORÍA</th><th>NOMBRE</th><th>DIRECCIÓN</th><th>TELÉFONO</th><th>GPS</th><th>ESTADO</th><th></th></tr></thead>
                                <tbody>
                                    <?php foreach($emergencias as $em):
                                        $cat_info = $emerg_cats[$em['categoria']] ?? ['label'=>$em['categoria'],'color'=>'#999','bg'=>'#f5f5f5'];
                                    ?>
                                    <tr>
                                        <td><span class="em-badge" style="background:<?php echo $cat_info['bg']; ?>;color:<?php echo $cat_info['color']; ?>;"><?php echo $cat_info['label']; ?></span></td>
                                        <td><div class="ugest-uname"><?php echo htmlspecialchars($em['nombre']); ?></div><?php if(!empty($em['notas'])): ?><div class="ugest-uid"><?php echo htmlspecialchars(substr($em['notas'],0,50)); ?></div><?php endif; ?></td>
                                        <td class="ugest-uid"><?php echo htmlspecialchars($em['direccion'] ?? '—'); ?></td>
                                        <td class="ugest-uname" style="font-size:13px;"><?php echo htmlspecialchars($em['telefono'] ?? '—'); ?></td>
                                        <td class="ugest-uid"><?php echo $em['latitud'] ? $em['latitud'].', '.$em['longitud'] : '—'; ?></td>
                                        <td><?php if($em['estado']==='activo'): ?><span class="ugest-estado ugest-estado-activo">Activo</span><?php else: ?><span class="ugest-estado ugest-estado-inactivo">Inactivo</span><?php endif; ?></td>
                                        <td>
                                            <form method="POST" action="" style="display:inline" onsubmit="return confirm('¿Eliminar este punto?')">
                                                <input type="hidden" name="accion" value="eliminar_emergencia"/>
                                                <input type="hidden" name="emerg_id" value="<?php echo $em['id']; ?>"/>
                                                <button type="submit" class="action-menu-item delete" style="padding:6px 12px;border-radius:7px;"><i class="fas fa-trash"></i> Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB: ESTADÍSTICAS -->
                    <div id="emTab-stats" class="em-tab-content" style="display:none">
                        <?php
                        $em_totales = count($emergencias);
                        $em_activos = count(array_filter($emergencias, function($e){ return $e['estado']==='activo'; }));
                        ?>
                        <div class="res-stats" style="margin-bottom:24px;">
                            <div class="res-stat-card"><div class="res-stat-lbl">TOTAL</div><div class="res-stat-val"><?php echo $em_totales; ?></div></div>
                            <div class="res-stat-card"><div class="res-stat-lbl">ACTIVOS</div><div class="res-stat-val res-stat-green"><?php echo $em_activos; ?></div></div>
                            <div class="res-stat-card"><div class="res-stat-lbl">INACTIVOS</div><div class="res-stat-val" style="color:#e74c3c;"><?php echo $em_totales - $em_activos; ?></div></div>
                        </div>
                        <div class="em-stats-grid">
                            <?php foreach($emerg_cats as $key => $cat):
                                $cnt = count(array_filter($emergencias, function($e) use($key){ return $e['categoria']===$key; }));
                            ?>
                            <div class="em-stats-card" style="border-left:4px solid <?php echo $cat['color']; ?>;">
                                <div class="em-stats-cat" style="color:<?php echo $cat['color']; ?>"><?php echo $cat['label']; ?></div>
                                <div class="em-stats-num"><?php echo $cnt; ?></div>
                                <div class="em-stats-lbl">punto<?php echo $cnt!==1?'s':''; ?> registrado<?php echo $cnt!==1?'s':''; ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>

<!-- Sección: Configuración -->
                <div id="configuracion" class="seccion-content <?php echo $seccion_actual == 'configuracion' ? 'active' : ''; ?>">

                    <?php
                    // ── Manejar guardado de configuración ──
                    if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_configuracion_v2') {
                        $campos = ['nombre_sistema','slogan','email_contacto','telefono_contacto',
                                   'sitio_web','direccion_fisica','color_principal','limite_usuarios',
                                   'sesion_minutos','registro_abierto','mantenimiento','verificacion_email',
                                   'email_alertas','frecuencia_reportes','alertas_nuevos_usuarios',
                                   'alertas_nuevas_resenas','reportes_semanales'];
                        foreach ($campos as $clave) {
                            $valor = '';
                            if (in_array($clave, ['registro_abierto','mantenimiento','verificacion_email',
                                'alertas_nuevos_usuarios','alertas_nuevas_resenas','reportes_semanales'])) {
                                $valor = isset($_POST[$clave]) ? 'true' : 'false';
                            } else {
                                $valor = trim($_POST[$clave] ?? '');
                            }
                            // Upsert
                            $stmt = $conn->prepare("INSERT INTO configuracion (clave, valor, grupo) VALUES (:c,:v,'general') ON DUPLICATE KEY UPDATE valor=:v2");
                            $stmt->execute([':c'=>$clave,':v'=>$valor,':v2'=>$valor]);
                        }
                        // Handle logo upload
                        if (!empty($_FILES['logo']['name'])) {
                            $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                            $nom = 'logo.'.$ext;
                            move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__.'/../uploads/'.$nom);
                            $stmt = $conn->prepare("INSERT INTO configuracion (clave,valor,grupo) VALUES ('logo',:v,'apariencia') ON DUPLICATE KEY UPDATE valor=:v2");
                            $stmt->execute([':v'=>$nom,':v2'=>$nom]);
                        }
                        // Reload config
                        $configStmt = $conn->query("SELECT clave, valor FROM configuracion");
                        $config = [];
                        while ($row = $configStmt->fetch(PDO::FETCH_ASSOC)) {
                            $config[$row['clave']] = $row['valor'];
                        }
                        $cfg_msg = 'Configuración guardada correctamente.';
                    }

                    // ── Respaldo ──
                    if (isset($_POST['accion']) && $_POST['accion'] === 'crear_respaldo') {
                        require_once __DIR__.'/../config/db.php';
                        $dbconf = include __DIR__.'/../config/db.php';
                        // Get DB credentials from config
                        ob_start();
                        $host = DB_HOST ?? 'localhost';
                        $user = DB_USER ?? 'root';
                        $pass = DB_PASS ?? '';
                        $db   = DB_NAME ?? 'alma_viajera';
                        ob_end_clean();
                        $filename = 'backup_'.date('Y-m-d_H-i-s').'.sql';
                        $filepath = __DIR__.'/../uploads/backups/'.$filename;
                        if (!is_dir(dirname($filepath))) mkdir(dirname($filepath), 0755, true);
                        $cmd = "mysqldump --host=".escapeshellarg($host)." --user=".escapeshellarg($user);
                        if ($pass) $cmd .= " --password=".escapeshellarg($pass);
                        $cmd .= " ".escapeshellarg($db)." > ".escapeshellarg($filepath)." 2>&1";
                        exec($cmd, $output, $return);
                        if ($return === 0 && file_exists($filepath)) {
                            $cfg_msg = "Respaldo creado: $filename";
                            $backup_file = $filename;
                        } else {
                            $cfg_err = "Error al crear respaldo. Verifica que mysqldump esté disponible.";
                        }
                    }

                    // Calcular estadísticas para cabecera
                    $stat_usuarios = count($usuarios ?? []);
                    $stat_hoteles  = count($hoteles  ?? []);
                    // Uptime simulado
                    ?>

                    <!-- TOPBAR CONFIG -->
                    <div class="cfg-topbar">
                        <div>
                            <h2 class="ugest-title">Configuración del sistema</h2>
                            <p class="ugest-sub">Ajustes generales · Yakü</p>
                        </div>
                        <button class="ugest-btn-new" onclick="document.getElementById('formConfig').submit()">
                            <i class="fas fa-save"></i> Guardar cambios
                        </button>
                    </div>

                    <?php if (!empty($cfg_msg)): ?>
                        <div class="cfg-alert cfg-ok"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($cfg_msg); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($cfg_err)): ?>
                        <div class="cfg-alert cfg-err"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($cfg_err); ?></div>
                    <?php endif; ?>

                    <!-- STATS CARDS -->
                    <div class="cfg-stats">
                        <div class="cfg-stat" style="background:#27AE60">
                            <div class="cfg-stat-num"><?php echo $stat_usuarios; ?></div>
                            <div class="cfg-stat-lbl">Usuarios activos</div>
                        </div>
                        <div class="cfg-stat" style="background:#2980b9">
                            <div class="cfg-stat-num"><?php echo $stat_hoteles; ?></div>
                            <div class="cfg-stat-lbl">Hoteles registrados</div>
                        </div>
                        <div class="cfg-stat" style="background:#8e44ad">
                            <div class="cfg-stat-num">99.8%</div>
                            <div class="cfg-stat-lbl">Uptime del sistema</div>
                        </div>
                        <div class="cfg-stat" style="background:#fff;border:1px solid #e0ece6;">
                            <div class="cfg-stat-num" style="color:#27AE60">v2.1</div>
                            <div class="cfg-stat-lbl" style="color:#6B8A75">Versión actual</div>
                        </div>
                    </div>

                    <form id="formConfig" method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="actualizar_configuracion_v2"/>

                        <!-- INFORMACIÓN GENERAL -->
                        <div class="cfg-card">
                            <div class="cfg-card-header">
                                <div class="cfg-dot" style="background:#27AE60"></div>
                                <span>Información general</span>
                                <span class="cfg-card-sub">Datos visibles en la plataforma</span>
                            </div>
                            <div class="cfg-card-body">
                                <div class="cfg-row2">
                                    <div class="cfg-fg"><label>Nombre del sistema</label>
                                        <input type="text" name="nombre_sistema" value="<?php echo htmlspecialchars($config['nombre_sistema'] ?? 'Yakü'); ?>"/>
                                    </div>
                                    <div class="cfg-fg"><label>Slogan</label>
                                        <input type="text" name="slogan" value="<?php echo htmlspecialchars($config['slogan'] ?? 'Tu compañero perfecto para explorar'); ?>"/>
                                    </div>
                                </div>
                                <div class="cfg-row2">
                                    <div class="cfg-fg"><label>Email de contacto</label>
                                        <input type="email" name="email_contacto" value="<?php echo htmlspecialchars($config['email_contacto'] ?? ''); ?>"/>
                                    </div>
                                    <div class="cfg-fg"><label>Teléfono de contacto</label>
                                        <input type="text" name="telefono_contacto" value="<?php echo htmlspecialchars($config['telefono_contacto'] ?? ''); ?>"/>
                                    </div>
                                </div>
                                <div class="cfg-row2">
                                    <div class="cfg-fg"><label>Sitio web oficial</label>
                                        <input type="url" name="sitio_web" value="<?php echo htmlspecialchars($config['sitio_web'] ?? ''); ?>"/>
                                    </div>
                                    <div class="cfg-fg"><label>Dirección física</label>
                                        <input type="text" name="direccion_fisica" value="<?php echo htmlspecialchars($config['direccion_fisica'] ?? ''); ?>"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- IDENTIDAD VISUAL -->
                        <div class="cfg-card">
                            <div class="cfg-card-header">
                                <div class="cfg-dot" style="background:#27AE60"></div>
                                <span>Identidad visual</span>
                                <span class="cfg-card-sub">Colores institucionales de Girardot</span>
                            </div>
                            <div class="cfg-card-body">
                                <div class="cfg-row2">
                                    <div>
                                        <div class="cfg-fg"><label>Color principal</label>
                                            <div class="cfg-color-row">
                                                <?php
                                                $paleta = ['#0e3d6e','#1a7a4a','#27AE60','#e74c3c','#f1c40f','#8e44ad'];
                                                foreach($paleta as $clr):
                                                ?>
                                                <div class="cfg-color-swatch" style="background:<?php echo $clr; ?>"
                                                     onclick="document.getElementById('colorPicker').value='<?php echo $clr; ?>';document.getElementById('colorText').value='<?php echo $clr; ?>';"></div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div style="display:flex;gap:10px;align-items:center;margin-top:10px;">
                                                <input type="color" id="colorPicker" name="color_principal"
                                                    value="<?php echo htmlspecialchars($config['color_principal'] ?? '#27AE60'); ?>"
                                                    oninput="document.getElementById('colorText').value=this.value"
                                                    style="width:44px;height:44px;border-radius:8px;border:1.5px solid #d8e8de;cursor:pointer;padding:2px;">
                                                <input type="text" id="colorText" value="<?php echo htmlspecialchars($config['color_principal'] ?? '#27AE60'); ?>"
                                                    style="flex:1;" readonly/>
                                            </div>
                                            <div class="cfg-sub-lbl">Paleta institucional Sec. Turismo Girardot</div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="cfg-fg"><label>Logo del sistema</label>
                                            <label class="cfg-upload">
                                                <input type="file" name="logo" accept="image/*,.svg"/>
                                                <?php if(!empty($config['logo'])): ?>
                                                    <img src="../uploads/<?php echo htmlspecialchars($config['logo']); ?>" style="max-height:60px;object-fit:contain;"/>
                                                <?php else: ?>
                                                    <i class="fas fa-image cfg-upload-icon"></i>
                                                    <span>Arrastra el logo aquí</span>
                                                    <small>PNG, SVG · Máx. 2MB</small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ACCESO Y NOTIFICACIONES -->
                        <div class="cfg-row2">
                            <div class="cfg-card">
                                <div class="cfg-card-header"><div class="cfg-dot" style="background:#8e44ad"></div><span>Acceso y seguridad</span></div>
                                <div class="cfg-card-body">
                                    <div class="cfg-fg"><label>Límite de usuarios</label>
                                        <input type="number" name="limite_usuarios" min="1" max="9999" value="<?php echo htmlspecialchars($config['limite_usuarios'] ?? '100'); ?>"/>
                                    </div>
                                    <div class="cfg-fg"><label>Tiempo de sesión (min)</label>
                                        <input type="number" name="sesion_minutos" min="5" max="1440" value="<?php echo htmlspecialchars($config['sesion_minutos'] ?? '60'); ?>"/>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div>
                                            <div class="cfg-toggle-lbl">Registro abierto</div>
                                            <div class="cfg-toggle-sub">Permitir nuevas cuentas</div>
                                        </div>
                                        <label class="cfg-toggle">
                                            <input type="checkbox" name="registro_abierto" <?php echo ($config['registro_abierto'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                                            <span class="cfg-toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div>
                                            <div class="cfg-toggle-lbl">Modo mantenimiento</div>
                                            <div class="cfg-toggle-sub">Solo admins pueden entrar</div>
                                        </div>
                                        <label class="cfg-toggle">
                                            <input type="checkbox" name="mantenimiento" <?php echo ($config['mantenimiento'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                                            <span class="cfg-toggle-slider"></span>
                                        </label>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div>
                                            <div class="cfg-toggle-lbl">Verificación de email</div>
                                            <div class="cfg-toggle-sub">Confirmar al registrarse</div>
                                        </div>
                                        <label class="cfg-toggle">
                                            <input type="checkbox" name="verificacion_email" <?php echo ($config['verificacion_email'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                                            <span class="cfg-toggle-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="cfg-card">
                                <div class="cfg-card-header"><div class="cfg-dot" style="background:#F5A623"></div><span>Notificaciones</span></div>
                                <div class="cfg-card-body">
                                    <div class="cfg-fg"><label>Email de alertas</label>
                                        <input type="email" name="email_alertas" value="<?php echo htmlspecialchars($config['email_alertas'] ?? 'soporte@almaviajera.com'); ?>"/>
                                    </div>
                                    <div class="cfg-fg"><label>Frecuencia de reportes</label>
                                        <select name="frecuencia_reportes">
                                            <?php foreach(['Diario','Semanal','Mensual','Nunca'] as $f): ?>
                                                <option value="<?php echo $f; ?>" <?php echo ($config['frecuencia_reportes'] ?? 'Semanal') === $f ? 'selected' : ''; ?>><?php echo $f; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div><div class="cfg-toggle-lbl">Alertas nuevos usuarios</div></div>
                                        <label class="cfg-toggle"><input type="checkbox" name="alertas_nuevos_usuarios" <?php echo ($config['alertas_nuevos_usuarios'] ?? 'true') === 'true' ? 'checked' : ''; ?>><span class="cfg-toggle-slider"></span></label>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div><div class="cfg-toggle-lbl">Alertas nuevas reseñas</div></div>
                                        <label class="cfg-toggle"><input type="checkbox" name="alertas_nuevas_resenas" <?php echo ($config['alertas_nuevas_resenas'] ?? 'true') === 'true' ? 'checked' : ''; ?>><span class="cfg-toggle-slider"></span></label>
                                    </div>
                                    <div class="cfg-toggle-row">
                                        <div><div class="cfg-toggle-lbl">Reportes semanales</div></div>
                                        <label class="cfg-toggle"><input type="checkbox" name="reportes_semanales" <?php echo ($config['reportes_semanales'] ?? 'false') === 'true' ? 'checked' : ''; ?>><span class="cfg-toggle-slider"></span></label>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </form>

                    <!-- RESPALDO Y RESTAURACIÓN -->
                    <div class="cfg-card">
                        <div class="cfg-card-header">
                            <div class="cfg-dot" style="background:#27AE60"></div>
                            <span>Respaldo y restauración</span>
                            <span class="cfg-card-sub">Gestión de copias de seguridad</span>
                        </div>
                        <div class="cfg-card-body">
                            <div class="cfg-backup-row">
                                <div>
                                    <div class="cfg-toggle-lbl">Último respaldo automático</div>
                                    <div class="cfg-toggle-sub">
                                        <?php
                                        $backup_dir = __DIR__.'/../uploads/backups/';
                                        $backups = is_dir($backup_dir) ? glob($backup_dir.'*.sql') : [];
                                        if ($backups) {
                                            usort($backups, fn($a,$b) => filemtime($b)-filemtime($a));
                                            $last = basename($backups[0]);
                                            $size = round(filesize($backups[0])/1024/1024, 1);
                                            echo "Hace ".human_time_diff(filemtime($backups[0]))." · {$size} MB";
                                        } else { echo "Sin respaldos aún"; }
                                        function human_time_diff($ts) {
                                            $diff = time() - $ts;
                                            if ($diff < 3600) return round($diff/60)." min";
                                            if ($diff < 86400) return round($diff/3600)." horas";
                                            return round($diff/86400)." días";
                                        }
                                        ?>
                                    </div>
                                </div>
                                <?php if (!empty($backups)): ?>
                                <a href="../uploads/backups/<?php echo htmlspecialchars(basename($backups[0])); ?>" download class="cfg-backup-btn">
                                    <i class="fas fa-download"></i> Descargar
                                </a>
                                <?php endif; ?>
                            </div>

                            <div class="cfg-backup-row">
                                <div>
                                    <div class="cfg-toggle-lbl">Respaldo manual</div>
                                    <div class="cfg-toggle-sub">Genera una copia ahora mismo</div>
                                </div>
                                <form method="POST" action="" style="display:inline">
                                    <input type="hidden" name="accion" value="crear_respaldo"/>
                                    <button type="submit" class="cfg-backup-btn"><i class="fas fa-database"></i> Crear respaldo</button>
                                </form>
                            </div>

                            <div class="cfg-backup-row">
                                <div>
                                    <div class="cfg-toggle-lbl">Restaurar desde archivo</div>
                                    <div class="cfg-toggle-sub">Sube un respaldo anterior</div>
                                </div>
                                <form method="POST" action="" enctype="multipart/form-data" style="display:inline">
                                    <input type="hidden" name="accion" value="restaurar_respaldo"/>
                                    <label class="cfg-backup-btn" style="cursor:pointer;">
                                        <i class="fas fa-upload"></i> Subir archivo
                                        <input type="file" name="backup_file" accept=".sql" style="display:none" onchange="this.form.submit()"/>
                                    </label>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>


                                <!-- Sección: Logs del Sistema -->
                <div id="logs" class="seccion-content <?php echo $seccion_actual == 'logs' ? 'active' : ''; ?>">
                <?php
                // ── Exportar CSV ──
                if (isset($_GET['export_logs']) && $_GET['export_logs'] === 'csv') {
                    header('Content-Type: text/csv; charset=UTF-8');
                    header('Content-Disposition: attachment; filename="logs_'.date('Y-m-d').'.csv"');
                    echo "\xEF\xBB\xBF"; // BOM for Excel
                    echo "ID,Fecha,Usuario,Rol,Accion,IP\n";
                    foreach ($logs as $l) {
                        echo implode(',', [
                            $l['id'],
                            date('d/m/Y H:i:s', strtotime($l['fecha'])),
                            '"'.($l['usuario_nombre'] ?? 'Sistema').'"',
                            '"'.($l['usuario_rol'] ?? '').'"',
                            '"'.str_replace('"','""',$l['accion']).'"',
                            $l['ip'] ?? ''
                        ])."\n";
                    }
                    exit;
                }

                // ── Exportar SQL ──
                if (isset($_GET['export_logs']) && $_GET['export_logs'] === 'sql') {
                    header('Content-Type: text/plain; charset=UTF-8');
                    header('Content-Disposition: attachment; filename="logs_'.date('Y-m-d').'.sql"');
                    echo "-- Logs exportados el ".date('Y-m-d H:i:s')."\n";
                    echo "INSERT INTO `logs` (`id`,`usuario_id`,`accion`,`ip`,`fecha`) VALUES\n";
                    $rows = [];
                    foreach ($logs as $l) {
                        $rows[] = "(".$l['id'].",".($l['usuario_id']??"NULL").",'".addslashes($l['accion'])."','".($l['ip']??'')."','".date('Y-m-d H:i:s',strtotime($l['fecha']))."')";
                    }
                    echo implode(",\n", $rows).";";
                    exit;
                }

                // ── Filtros server-side ──
                $log_tipo    = $_GET['log_tipo']    ?? '';
                $log_usuario = $_GET['log_usuario'] ?? '';
                $log_rango   = $_GET['log_rango']   ?? '30';
                $log_page    = max(1, (int)($_GET['log_page'] ?? 1));
                $log_per     = 6;

                // Build filtered query
                $where = ["1=1"];
                $params = [];

                if ($log_tipo) {
                    if ($log_tipo === 'ingreso')   { $where[] = "l.accion LIKE '%sesión%' OR l.accion LIKE '%Inicio%'"; }
                    elseif ($log_tipo === 'cierre') { $where[] = "l.accion LIKE '%Cerrar%' OR l.accion LIKE '%sesión%'"; }
                    elseif ($log_tipo === 'creacion') { $where[] = "l.accion LIKE '%Crear%' OR l.accion LIKE '%crear%'"; }
                    elseif ($log_tipo === 'modificacion') { $where[] = "l.accion LIKE '%Editar%' OR l.accion LIKE '%editar%'"; }
                }
                if ($log_usuario) { $where[] = "l.usuario_id = :uid"; $params[':uid'] = $log_usuario; }
                if ($log_rango && is_numeric($log_rango)) {
                    $where[] = "l.fecha >= DATE_SUB(NOW(), INTERVAL :dias DAY)";
                    $params[':dias'] = (int)$log_rango;
                }

                $where_sql = implode(' AND ', $where);

                try {
                    // Total count
                    $countStmt = $conn->prepare("SELECT COUNT(*) FROM logs l WHERE $where_sql");
                    $countStmt->execute($params);
                    $log_total = (int)$countStmt->fetchColumn();

                    // Paginated results with user join
                    $offset = ($log_page - 1) * $log_per;
                    $stmt = $conn->prepare("
                        SELECT l.*, u.nombre as usuario_nombre, u.rol as usuario_rol
                        FROM logs l
                        LEFT JOIN usuarios u ON l.usuario_id = u.id
                        WHERE $where_sql
                        ORDER BY l.fecha DESC
                        LIMIT :lim OFFSET :off
                    ");
                    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
                    $stmt->bindValue(':lim', $log_per, PDO::PARAM_INT);
                    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
                    $stmt->execute();
                    $logs_filtrados = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Stats
                    $hoy = date('Y-m-d');
                    $ingresos_hoy  = (int)$conn->query("SELECT COUNT(*) FROM logs WHERE (accion LIKE '%Inicio%' OR accion LIKE '%sesión%') AND DATE(fecha)='$hoy'")->fetchColumn();
                    $cierres       = (int)$conn->query("SELECT COUNT(*) FROM logs WHERE accion LIKE '%Cerrar%'")->fetchColumn();
                    $unic          = (int)$conn->query("SELECT COUNT(DISTINCT usuario_id) FROM logs WHERE usuario_id IS NOT NULL")->fetchColumn();

                    // All users for filter dropdown
                    $usuariosFiltro = $conn->query("SELECT id, nombre, rol FROM usuarios ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
                } catch(Exception $e) {
                    $logs_filtrados = $logs ?? [];
                    $log_total = count($logs_filtrados);
                    $ingresos_hoy = $cierres = $unic = 0;
                    $usuariosFiltro = [];
                }

                $log_total_pags = max(1, ceil($log_total / $log_per));
                // Current URL for filter links
                $base_url = '?seccion=logs';
                if ($log_tipo)    $base_url .= '&log_tipo='.$log_tipo;
                if ($log_usuario) $base_url .= '&log_usuario='.$log_usuario;
                if ($log_rango)   $base_url .= '&log_rango='.$log_rango;
                ?>

                    <!-- CABECERA -->
                    <div class="log-topbar">
                        <div>
                            <h2 class="ugest-title">Logs del sistema</h2>
                            <p class="ugest-sub">Registro de actividad · <?php echo $log_total; ?> eventos registrados</p>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <a href="?seccion=logs&export_logs=csv<?php echo $log_tipo?'&log_tipo='.$log_tipo:''; ?><?php echo $log_usuario?'&log_usuario='.$log_usuario:''; ?>" class="log-export-btn" style="background:#27AE60;color:#fff;border-color:#27AE60;">
                                <i class="fas fa-file-csv"></i> CSV
                            </a>
                            <a href="?seccion=logs&export_logs=sql<?php echo $log_tipo?'&log_tipo='.$log_tipo:''; ?><?php echo $log_usuario?'&log_usuario='.$log_usuario:''; ?>" class="log-export-btn">
                                <i class="fas fa-database"></i> SQL
                            </a>
                        </div>
                    </div>

                    <!-- STATS -->
                    <div class="log-stats">
                        <div class="log-stat">
                            <div class="log-stat-lbl">TOTAL EVENTOS</div>
                            <div class="log-stat-num"><?php echo $log_total; ?></div>
                        </div>
                        <div class="log-stat">
                            <div class="log-stat-lbl">INGRESOS HOY</div>
                            <div class="log-stat-num" style="color:#27AE60"><?php echo $ingresos_hoy; ?></div>
                        </div>
                        <div class="log-stat">
                            <div class="log-stat-lbl">CIERRES DE SESIÓN</div>
                            <div class="log-stat-num" style="color:#e74c3c"><?php echo $cierres; ?></div>
                        </div>
                        <div class="log-stat">
                            <div class="log-stat-lbl">USUARIOS ÚNICOS</div>
                            <div class="log-stat-num" style="color:#F5A623"><?php echo $unic; ?></div>
                        </div>
                    </div>

                    <!-- FILTROS -->
                    <form method="GET" action="" class="log-filters">
                        <input type="hidden" name="seccion" value="logs"/>
                        <select name="log_tipo" class="log-select" onchange="this.form.submit()">
                            <option value="">Todos los tipos</option>
                            <option value="ingreso"      <?php echo $log_tipo==='ingreso'?'selected':''; ?>>Ingreso al sistema</option>
                            <option value="cierre"       <?php echo $log_tipo==='cierre'?'selected':''; ?>>Cerrar sesión</option>
                            <option value="creacion"     <?php echo $log_tipo==='creacion'?'selected':''; ?>>Creación</option>
                            <option value="modificacion" <?php echo $log_tipo==='modificacion'?'selected':''; ?>>Modificación</option>
                        </select>
                        <select name="log_usuario" class="log-select" onchange="this.form.submit()">
                            <option value="">Todos los usuarios</option>
                            <?php foreach($usuariosFiltro as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $log_usuario==$u['id']?'selected':''; ?>>
                                    <?php echo htmlspecialchars($u['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="log_rango" class="log-select" onchange="this.form.submit()">
                            <option value="7"   <?php echo $log_rango==='7'?'selected':''; ?>>Últimos 7 días</option>
                            <option value="30"  <?php echo $log_rango==='30'||!$log_rango?'selected':''; ?>>Últimos 30 días</option>
                            <option value="90"  <?php echo $log_rango==='90'?'selected':''; ?>>Últimos 90 días</option>
                            <option value="365" <?php echo $log_rango==='365'?'selected':''; ?>>Último año</option>
                            <option value="9999"<?php echo $log_rango==='9999'?'selected':''; ?>>Todo el historial</option>
                        </select>
                    </form>

                    <!-- TABLA -->
                    <div class="ugest-table-wrap">
                        <table class="ugest-table">
                            <thead>
                                <tr>
                                    <th>USUARIO</th>
                                    <th>ACCIÓN</th>
                                    <th>FECHA Y HORA INGRESO</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($logs_filtrados as $log):
                                $uname = $log['usuario_nombre'] ?? 'Sistema';
                                $urol  = $log['usuario_rol']   ?? '';
                                $partes_l = explode(' ', trim($uname));
                                $ini_l    = strtoupper(substr($partes_l[0],0,1).(isset($partes_l[1])?substr($partes_l[1],0,1):''));
                                $cols_l   = ['#1e5c8b','#27AE60','#8e44ad','#c0392b','#e67e22'];
                                $col_l    = $cols_l[abs(crc32($uname)) % count($cols_l)];
                                $accion   = $log['accion'];

                                // Determinar tipo de acción para badge
                                if (stripos($accion,'Inicio')!==false || stripos($accion,'sesión')!==false && stripos($accion,'Cerrar')===false) {
                                    $badge_style = 'background:#d1f2e1;color:#15773f';
                                    $badge_txt   = 'Ingreso al sistema';
                                } elseif (stripos($accion,'Cerrar')!==false) {
                                    $badge_style = 'background:#fde0dc;color:#b91c1c';
                                    $badge_txt   = 'Cerrar sesión';
                                } elseif (stripos($accion,'Editar')!==false || stripos($accion,'editar')!==false) {
                                    $badge_style = 'background:#e3f0fd;color:#0c63ce';
                                    $badge_txt   = 'Modificación';
                                } elseif (stripos($accion,'Crear')!==false || stripos($accion,'crear')!==false) {
                                    $badge_style = 'background:#fef9e0;color:#856404';
                                    $badge_txt   = 'Creación';
                                } else {
                                    $badge_style = 'background:#f0f5f2;color:#3D5A47';
                                    $badge_txt   = ucfirst($accion);
                                }
                            ?>
                            <tr>
                                <td>
                                    <div class="ugest-user-cell">
                                        <div class="ugest-avatar" style="background:<?php echo $col_l; ?>"><?php echo $ini_l; ?></div>
                                        <div>
                                            <div class="ugest-uname"><?php echo htmlspecialchars($uname); ?></div>
                                            <div class="ugest-uid"><?php echo ucfirst($urol); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="log-badge" style="<?php echo $badge_style; ?>"><?php echo htmlspecialchars($badge_txt); ?></span>
                                    <?php if(!empty($log['detalles'])): ?>
                                        <div class="ugest-uid" style="margin-top:3px;font-size:11px;"><?php echo htmlspecialchars(substr($log['detalles'],0,50)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="ugest-uname" style="font-size:13px;white-space:nowrap;">
                                    <?php echo date('d/m/Y', strtotime($log['fecha'])); ?>
                                    <div class="ugest-uid"><?php echo date('H:i:s', strtotime($log['fecha'])); ?></div>
                                </td>
                                <td class="ugest-uid" style="font-family:monospace;font-size:12px;"><?php echo htmlspecialchars($log['ip'] ?? '—'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($logs_filtrados)): ?>
                                <tr><td colspan="4" style="text-align:center;padding:40px;color:#6B8A75;">No hay logs para los filtros seleccionados</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINACIÓN -->
                    <div class="log-pager">
                        <div class="htl-pager-info">
                            Mostrando <strong><?php echo min($log_per, max(0, $log_total - ($log_page-1)*$log_per)); ?></strong> de <strong><?php echo $log_total; ?></strong> registros
                        </div>
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <?php if($log_page > 1): ?>
                                <a href="<?php echo $base_url.'&log_page='.($log_page-1); ?>" class="log-page-btn">← Anterior</a>
                            <?php else: ?>
                                <span class="log-page-btn" style="opacity:.35;cursor:not-allowed;">← Anterior</span>
                            <?php endif; ?>

                            <?php for($p = max(1,$log_page-2); $p <= min($log_total_pags,$log_page+2); $p++): ?>
                                <a href="<?php echo $base_url.'&log_page='.$p; ?>"
                                   class="htl-page-btn <?php echo $p===$log_page?'active':''; ?>"><?php echo $p; ?></a>
                            <?php endfor; ?>

                            <?php if($log_page < $log_total_pags): ?>
                                <a href="<?php echo $base_url.'&log_page='.($log_page+1); ?>" class="log-page-btn">Siguiente →</a>
                            <?php else: ?>
                                <span class="log-page-btn" style="opacity:.35;cursor:not-allowed;">Siguiente →</span>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>


            </div>
        </div>
    </div>
    
    <!-- Modales de Edición -->
    <div id="modalEditarHotel" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('hotel')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Hotel</h2>
            
            <form method="POST" action="" id="formEditarHotel" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="editar_hotel">
                <input type="hidden" name="hotel_id" id="edit_hotel_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_nombre">Nombre del Hotel *</label>
                        <input type="text" id="edit_nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_categoria">Categoría</label>
                        <select id="edit_categoria" name="categoria">
                            <option value="">Seleccionar</option>
                            <option value="1 estrella">1 Estrella</option>
                            <option value="2 estrellas">2 Estrellas</option>
                            <option value="3 estrellas">3 Estrellas</option>
                            <option value="4 estrellas">4 Estrellas</option>
                            <option value="5 estrellas">5 Estrellas</option>
                            <option value="boutique">Boutique</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_ciudad">Ciudad *</label>
                        <input type="text" id="edit_ciudad" name="ciudad" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_direccion">Dirección *</label>
                        <input type="text" id="edit_direccion" name="direccion" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_telefono">Teléfono</label>
                        <input type="tel" id="edit_telefono" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sitio_web">Sitio Web</label>
                        <input type="url" id="edit_sitio_web" name="sitio_web">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_precio_noche">Precio por Noche</label>
                        <input type="number" id="edit_precio_noche" name="precio_noche" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_habitaciones">Habitaciones</label>
                        <input type="number" id="edit_habitaciones" name="habitaciones" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_horario_checkin">Check-in</label>
                        <input type="time" id="edit_horario_checkin" name="horario_checkin">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_horario_checkout">Check-out</label>
                        <input type="time" id="edit_horario_checkout" name="horario_checkout">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_servicios">Servicios</label>
                    <input type="text" id="edit_servicios" name="servicios">
                </div>
                
                <div class="form-group">
                    <label for="edit_imagen">Nueva Imagen (opcional)</label>
                    <input type="file" id="edit_imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'edit_preview_hotel')">
                    <div id="edit_preview_hotel" class="image-preview"></div>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_estado_hotel">Estado</label>
                    <select id="edit_estado_hotel" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalEditarSitio" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('sitio')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Sitio Turístico</h2>
            
            <form method="POST" action="" id="formEditarSitio" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="editar_sitio">
                <input type="hidden" name="sitio_id" id="edit_sitio_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_nombre_sitio">Nombre *</label>
                        <input type="text" id="edit_nombre_sitio" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_tipo">Tipo</label>
                        <select id="edit_tipo" name="tipo">
                            <option value="">Seleccionar</option>
                            <option value="museo">Museo</option>
                            <option value="parque">Parque</option>
                            <option value="playa">Playa</option>
                            <option value="montaña">Montaña</option>
                            <option value="histórico">Sitio Histórico</option>
                            <option value="cultural">Cultural</option>
                            <option value="religioso">Religioso</option>
                            <option value="gastronómico">Gastronómico</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_ciudad_sitio">Ciudad *</label>
                        <input type="text" id="edit_ciudad_sitio" name="ciudad" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_horario_sitio">Horario</label>
                        <input type="text" id="edit_horario_sitio" name="horario">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_telefono_sitio">Teléfono</label>
                        <input type="tel" id="edit_telefono_sitio" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email_sitio">Email</label>
                        <input type="email" id="edit_email_sitio" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sitio_web">Sitio Web</label>
                        <input type="url" id="edit_sitio_web" name="sitio_web">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_costo_entrada">Costo Entrada</label>
                        <input type="number" id="edit_costo_entrada" name="costo_entrada" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_duracion_visita">Duración</label>
                        <input type="text" id="edit_duracion_visita" name="duracion_visita">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_mejor_epoca">Mejor Época</label>
                        <input type="text" id="edit_mejor_epoca" name="mejor_epoca">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_accesibilidad">Accesibilidad</label>
                        <input type="text" id="edit_accesibilidad" name="accesibilidad">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_servicios">Servicios</label>
                    <input type="text" id="edit_servicios" name="servicios">
                </div>
                
                <div class="form-group">
                    <label for="edit_imagen">Nueva Imagen (opcional)</label>
                    <input type="file" id="edit_imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'edit_preview_sitio')">
                    <div id="edit_preview_sitio" class="image-preview"></div>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion_sitio">Descripción *</label>
                    <textarea id="edit_descripcion_sitio" name="descripcion" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_estado_sitio">Estado</label>
                    <select id="edit_estado_sitio" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalEditarTransporte" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('transporte')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Transporte</h2>
            
            <form method="POST" action="" id="formEditarTransporte" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="editar_transporte">
                <input type="hidden" name="transporte_id" id="edit_transporte_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_tipo">Tipo *</label>
                        <select id="edit_tipo" name="tipo" required>
                            <option value="bus">Bus</option>
                            <option value="taxi">Taxi</option>
                            <option value="tour">Tour</option>
                            <option value="alquiler">Alquiler</option>
                            <option value="tren">Tren</option>
                            <option value="avion">Avión</option>
                            <option value="barco">Barco</option>
                            <option value="moto">Moto</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_empresa">Empresa *</label>
                        <input type="text" id="edit_empresa" name="empresa" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_telefono">Teléfono</label>
                        <input type="tel" id="edit_telefono" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sitio_web">Sitio Web</label>
                        <input type="url" id="edit_sitio_web" name="sitio_web">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_precio_aproximado">Precio</label>
                        <input type="number" id="edit_precio_aproximado" name="precio_aproximado" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_origen">Origen</label>
                        <input type="text" id="edit_origen" name="origen">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_destino">Destino</label>
                        <input type="text" id="edit_destino" name="destino">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_duracion">Duración</label>
                        <input type="text" id="edit_duracion" name="duracion">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_frecuencia">Frecuencia</label>
                        <input type="text" id="edit_frecuencia" name="frecuencia">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_capacidad">Capacidad</label>
                        <input type="number" id="edit_capacidad" name="capacidad" min="1">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_horario_salida">Salida</label>
                        <input type="time" id="edit_horario_salida" name="horario_salida">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_horario_llegada">Llegada</label>
                        <input type="time" id="edit_horario_llegada" name="horario_llegada">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_servicios">Servicios</label>
                    <input type="text" id="edit_servicios" name="servicios">
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_estado_transporte">Estado</label>
                    <select id="edit_estado_transporte" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalEditarEvento" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('evento')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Evento</h2>
            
            <form method="POST" action="" id="formEditarEvento" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="editar_evento">
                <input type="hidden" name="evento_id" id="edit_evento_id">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_titulo">Título *</label>
                        <input type="text" id="edit_titulo" name="titulo" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_categoria">Categoría</label>
                        <select id="edit_categoria" name="categoria">
                            <option value="">Seleccionar</option>
                            <option value="concierto">Concierto</option>
                            <option value="festival">Festival</option>
                            <option value="conferencia">Conferencia</option>
                            <option value="deportivo">Deportivo</option>
                            <option value="cultural">Cultural</option>
                            <option value="gastronomico">Gastronómico</option>
                            <option value="feria">Feria</option>
                            <option value="exposicion">Exposición</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_ciudad">Ciudad *</label>
                        <input type="text" id="edit_ciudad" name="ciudad" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_ubicacion">Ubicación *</label>
                        <input type="text" id="edit_ubicacion" name="ubicacion" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_fecha_evento">Fecha Inicio</label>
                        <input type="date" id="edit_fecha_evento" name="fecha_evento">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_fecha_fin">Fecha Fin</label>
                        <input type="date" id="edit_fecha_fin" name="fecha_fin">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_hora_inicio">Hora Inicio</label>
                        <input type="time" id="edit_hora_inicio" name="hora_inicio">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_hora_fin">Hora Fin</label>
                        <input type="time" id="edit_hora_fin" name="hora_fin">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_organizador">Organizador</label>
                        <input type="text" id="edit_organizador" name="organizador">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_telefono_evento">Teléfono</label>
                        <input type="tel" id="edit_telefono_evento" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sitio_web">Sitio Web</label>
                        <input type="url" id="edit_sitio_web" name="sitio_web">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_costo">Costo</label>
                        <input type="number" id="edit_costo" name="costo" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_capacidad">Capacidad</label>
                        <input type="number" id="edit_capacidad" name="capacidad" min="1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_artistas">Artistas/Invitados</label>
                    <input type="text" id="edit_artistas" name="artistas">
                </div>
                
                <div class="form-group">
                    <label for="edit_patrocinadores">Patrocinadores</label>
                    <input type="text" id="edit_patrocinadores" name="patrocinadores">
                </div>
                
                <div class="form-group">
                    <label for="edit_imagen">Nueva Imagen (opcional)</label>
                    <input type="file" id="edit_imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'edit_preview_evento')">
                    <div id="edit_preview_evento" class="image-preview"></div>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion_evento">Descripción *</label>
                    <textarea id="edit_descripcion_evento" name="descripcion" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_estado_evento">Estado</label>
                    <select id="edit_estado_evento" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalEditarUsuario" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('usuario')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Usuario</h2>
            
            <form method="POST" action="" id="formEditarUsuario">
                <input type="hidden" name="accion" value="editar_usuario">
                <input type="hidden" name="usuario_id" id="edit_usuario_id">
                
                <div class="form-group">
                    <label for="edit_usuario_nombre">Nombre de Usuario</label>
                    <input type="text" id="edit_usuario_nombre" name="nombre" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Correo Electrónico</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_rol">Rol</label>
                    <select id="edit_rol" name="rol">
                        <option value="usuario">Usuario</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_estado_usuario">Estado</label>
                    <select id="edit_estado_usuario" name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                        <option value="suspendido">Suspendido</option>
                        <option value="baneado">Baneado</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalEditarReseña" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('reseña')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Reseña</h2>
            
            <form method="POST" action="" id="formEditarReseña">
                <input type="hidden" name="accion" value="editar_reseña">
                <input type="hidden" name="reseña_id" id="edit_reseña_id">
                
                <div class="form-group">
                    <label for="edit_calificacion">Calificación</label>
                    <select id="edit_calificacion" name="calificacion">
                        <option value="1">1 Estrella</option>
                        <option value="2">2 Estrellas</option>
                        <option value="3">3 Estrellas</option>
                        <option value="4">4 Estrellas</option>
                        <option value="5">5 Estrellas</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_comentario">Comentario</label>
                    <textarea id="edit_comentario" name="comentario" rows="4"></textarea>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <div id="modalVerLog" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('log')">&times;</span>
            <h2><i class="fas fa-eye"></i> Detalle del Log</h2>
            
            <div id="detalleLog" style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                <!-- Contenido dinámico -->
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación para Eliminar -->
    <div id="modalConfirmarEliminar" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <span class="close" onclick="cerrarModalEliminar()">&times;</span>
            <h2 style="color: #dc3545;"><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h2>
            
            <div style="text-align: center; padding: 20px;">
                <i class="fas fa-trash-alt" style="font-size: 48px; color: #dc3545; margin-bottom: 20px;"></i>
                <h3 id="mensajeConfirmacion" style="margin-bottom: 20px;">¿Estás seguro de eliminar este registro?</h3>
                <p id="detalleConfirmacion" style="color: #666; margin-bottom: 25px;"></p>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button onclick="cerrarModalEliminar()" class="btn-secondary" style="padding: 12px 25px;">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button id="btnConfirmarEliminar" class="btn-danger" style="padding: 12px 25px;">
                    <i class="fas fa-trash"></i> Sí, Eliminar
                </button>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para enviar la eliminación -->
    <form id="formEliminar" method="POST" style="display: none;">
        <input type="hidden" name="accion" id="eliminar_accion" value="">
        <input type="hidden" name="usuario_id" id="eliminar_usuario_id" value="">
        <input type="hidden" name="hotel_id" id="eliminar_hotel_id" value="">
        <input type="hidden" name="sitio_id" id="eliminar_sitio_id" value="">
        <input type="hidden" name="transporte_id" id="eliminar_transporte_id" value="">
        <input type="hidden" name="evento_id" id="eliminar_evento_id" value="">
        <input type="hidden" name="reseña_id" id="eliminar_reseña_id" value="">
    </form>

    <script>
        // ============================================
        // VARIABLES GLOBALES
        // ============================================
        
        let mensajePHP = <?php echo json_encode(['mensaje' => $mensaje, 'tipo' => $tipoMensaje]); ?>;
        
        // ============================================
        // FUNCIONES DE NOTIFICACIONES
        // ============================================
        
        function mostrarNotificacion(mensaje, tipo = 'success') {
            const container = document.getElementById('notification-container');
            if (!container) return;
            
            const notificacion = document.createElement('div');
            notificacion.className = `floating-notification ${tipo}`;
            
            let icono = '';
            if (tipo === 'success') icono = 'fa-check-circle';
            else if (tipo === 'error') icono = 'fa-exclamation-circle';
            else if (tipo === 'info') icono = 'fa-info-circle';
            else if (tipo === 'warning') icono = 'fa-exclamation-triangle';
            
            notificacion.innerHTML = `
                <div class="notification-content">
                    <div class="notification-icon">
                        <i class="fas ${icono}"></i>
                    </div>
                    <div class="notification-text">
                        ${mensaje}
                    </div>
                    <div class="notification-close" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </div>
                </div>
                <div class="notification-progress"></div>
            `;
            
            container.appendChild(notificacion);
            
            setTimeout(() => {
                notificacion.classList.add('hide');
                setTimeout(() => {
                    if (notificacion.parentNode) {
                        notificacion.remove();
                    }
                }, 300);
            }, 5000);
        }
        
        // Mostrar notificación si hay mensaje desde PHP
        document.addEventListener('DOMContentLoaded', function() {
            if (mensajePHP.mensaje) {
                mostrarNotificacion(mensajePHP.mensaje, mensajePHP.tipo);
            }
        });
        
        // ============================================
        // FUNCIÓN PARA PREVISUALIZAR IMAGEN
        // ============================================
        
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            if (!preview) return;
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Vista previa">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '';
            }
        }
        
        // ============================================
        // FUNCIONES DE BÚSQUEDA
        // ============================================
        
        function inicializarBusquedas() {
            // Usuarios
            const buscarUsuarios = document.getElementById('buscarUsuarios');
            if (buscarUsuarios) {
                buscarUsuarios.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#usuariosBody .usuario-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
            // ── Hoteles: búsqueda + paginación ──
            (function() {
                var POR_PAGINA = 5;
                var paginaActual = 1;

                function getAllRows() {
                    return Array.from(document.querySelectorAll('#hotelesBody .hotel-row'));
                }

                function getVisibleRows() {
                    return getAllRows().filter(function(r) { return !r.classList.contains('htl-hidden-search'); });
                }

                function renderPage() {
                    var rows = getVisibleRows();
                    var total = rows.length;
                    var totalPags = Math.max(1, Math.ceil(total / POR_PAGINA));
                    if (paginaActual > totalPags) paginaActual = totalPags;

                    var inicio = (paginaActual - 1) * POR_PAGINA;
                    var fin    = inicio + POR_PAGINA;

                    // Mostrar/ocultar filas
                    getAllRows().forEach(function(r) {
                        r.style.display = '';  // reset
                    });
                    rows.forEach(function(r, i) {
                        r.style.display = (i >= inicio && i < fin) ? '' : 'none';
                    });

                    // Info
                    var info = document.getElementById('htlPagerInfo');
                    if (info) {
                        var desde = total === 0 ? 0 : inicio + 1;
                        var hasta = Math.min(fin, total);
                        info.innerHTML = 'Mostrando <strong>' + desde + '-' + hasta + '</strong> de <strong>' + total + '</strong> hoteles';
                    }

                    // Botones
                    var btns = document.getElementById('htlPagerBtns');
                    if (!btns) return;
                    btns.innerHTML = '';

                    // Anterior
                    var prev = document.createElement('button');
                    prev.className = 'htl-page-btn nav';
                    prev.innerHTML = '&#8249;';
                    prev.disabled = paginaActual === 1;
                    prev.onclick = function() { paginaActual--; renderPage(); };
                    btns.appendChild(prev);

                    // Números de página
                    for (var p = 1; p <= totalPags; p++) {
                        (function(pg) {
                            var btn = document.createElement('button');
                            btn.className = 'htl-page-btn' + (pg === paginaActual ? ' active' : '');
                            btn.textContent = pg;
                            btn.onclick = function() { paginaActual = pg; renderPage(); };
                            btns.appendChild(btn);
                        })(p);
                    }

                    // Siguiente
                    var next = document.createElement('button');
                    next.className = 'htl-page-btn nav';
                    next.innerHTML = '&#8250;';
                    next.disabled = paginaActual === totalPags;
                    next.onclick = function() { paginaActual++; renderPage(); };
                    btns.appendChild(next);
                }

                // Búsqueda integrada con paginación
                var buscarHoteles = document.getElementById('buscarHoteles');
                if (buscarHoteles) {
                    buscarHoteles.addEventListener('input', function() {
                        var termino = this.value.toLowerCase();
                        getAllRows().forEach(function(row) {
                            var nombre = (row.dataset.nombre || '').toLowerCase();
                            var ciudad = (row.dataset.ciudad || '').toLowerCase();
                            var dir    = (row.dataset.direccion || '').toLowerCase();
                            var match  = !termino || nombre.includes(termino) || ciudad.includes(termino) || dir.includes(termino);
                            row.classList.toggle('htl-hidden-search', !match);
                        });
                        paginaActual = 1;
                        renderPage();
                    });
                }

                // Iniciar
                document.addEventListener('DOMContentLoaded', function() { renderPage(); });
                // También renderizar si el DOM ya está listo
                if (document.readyState !== 'loading') { renderPage(); }
            })();
            
            // Sitios
            const buscarSitios = document.getElementById('buscarSitios');
            if (buscarSitios) {
                buscarSitios.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#sitiosBody .sitio-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
            // Transportes
            const buscarTransportes = document.getElementById('buscarTransportes');
            if (buscarTransportes) {
                buscarTransportes.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#transportesBody .transporte-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
            // Eventos
            const buscarEventos = document.getElementById('buscarEventos');
            if (buscarEventos) {
                buscarEventos.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#eventosBody .evento-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
            // Reseñas
            const buscarReseñas = document.getElementById('buscarReseñas');
            if (buscarReseñas) {
                buscarReseñas.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#reseñasBody .reseña-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
            // Logs
            const buscarLogs = document.getElementById('buscarLogs');
            if (buscarLogs) {
                buscarLogs.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#logsBody .log-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'table-row';
                    });
                });
            }
        }
        
        function limpiarBusqueda(seccion) {
            const input = document.getElementById(`buscar${seccion.charAt(0).toUpperCase() + seccion.slice(1)}`);
            if (input) {
                input.value = '';
                const rows = document.querySelectorAll(`#${seccion}Body .${seccion.slice(0, -1)}-row`);
                rows.forEach(row => row.style.display = '');
            }
        }
        
        // ============================================
        // FUNCIONES DE NAVEGACIÓN Y UTILIDADES GENERALES
        // ============================================
        
        function inicializarNavegacion() {
            const menuLinks = document.querySelectorAll('.admin-menu a');
            
            menuLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href && href.includes('seccion=')) {
                        e.preventDefault();
                        
                        menuLinks.forEach(a => a.classList.remove('active'));
                        this.classList.add('active');
                        
                        const seccionId = href.split('seccion=')[1];
                        document.querySelectorAll('.seccion-content').forEach(seccion => {
                            seccion.classList.remove('active');
                        });
                        
                        const seccionElement = document.getElementById(seccionId);
                        if (seccionElement) {
                            seccionElement.classList.add('active');
                        }
                        
                        history.pushState(null, '', `?seccion=${seccionId}`);
                        
                        // Cerrar todos los menús al cambiar de sección
                        cerrarTodosMenus();
                    }
                });
            });
        
            const params = new URLSearchParams(window.location.search);
            const seccion = params.get('seccion') || 'panel';
            const seccionElement = document.getElementById(seccion);
            if (seccionElement) {
                seccionElement.classList.add('active');
                
                menuLinks.forEach(link => {
                    if (link.getAttribute('href') && link.getAttribute('href').includes(`seccion=${seccion}`)) {
                        link.classList.add('active');
                    }
                });
            }
        }
        
        window.addEventListener('popstate', function() {
            const params = new URLSearchParams(window.location.search);
            const seccion = params.get('seccion') || 'panel';
            
            document.querySelectorAll('.admin-menu a').forEach(a => {
                a.classList.remove('active');
                if (a.getAttribute('href') && a.getAttribute('href').includes(`seccion=${seccion}`)) {
                    a.classList.add('active');
                }
            });
            
            document.querySelectorAll('.seccion-content').forEach(s => {
                s.classList.remove('active');
            });
            
            const seccionElement = document.getElementById(seccion);
            if (seccionElement) {
                seccionElement.classList.add('active');
            }
            
            cerrarTodosMenus();
        });
        
        function inicializarColorPicker() {
            const colorInput = document.getElementById('color_principal');
            if (colorInput) {
                colorInput.addEventListener('input', function() {
                    const preview = document.getElementById('colorPreview');
                    const text = document.getElementById('color_principal_text');
                    if (preview) preview.style.backgroundColor = this.value;
                    if (text) text.value = this.value;
                });
            }
        }
        
        // ============================================
        // FUNCIONES DEL MENÚ DE ACCIONES
        // ============================================
        
        function toggleActionMenu(button, event) {
            event.stopPropagation();
            
            // Cerrar todos los otros menús
            document.querySelectorAll('.action-menu-dropdown.show').forEach(menu => {
                if (menu !== button.nextElementSibling) {
                    menu.classList.remove('show');
                }
            });
            
            // Toggle el menú actual
            const dropdown = button.nextElementSibling;
            dropdown.classList.toggle('show');
        }
        
        function cerrarTodosMenus() {
            document.querySelectorAll('.action-menu-dropdown.show').forEach(menu => {
                menu.classList.remove('show');
            });
        }
        
        // Cerrar menús al hacer clic en cualquier parte
        document.addEventListener('click', function() {
            cerrarTodosMenus();
        });
        
        // Prevenir que el clic en el menú lo cierre
        document.addEventListener('click', function(event) {
            if (event.target.closest('.action-menu-dropdown')) {
                event.stopPropagation();
            }
        });
        
        // ============================================
        // FUNCIONES DE EDICIÓN
        // ============================================
        
        function editarHotel(hotel) {
            try {
                document.getElementById('edit_hotel_id').value = hotel.id || '';
                document.getElementById('edit_nombre').value = hotel.nombre || '';
                document.getElementById('edit_categoria').value = hotel.categoria || '';
                document.getElementById('edit_ciudad').value = hotel.ciudad || '';
                document.getElementById('edit_direccion').value = hotel.direccion || '';
                document.getElementById('edit_telefono').value = hotel.telefono || '';
                document.getElementById('edit_email').value = hotel.email || '';
                document.getElementById('edit_sitio_web').value = hotel.sitio_web || '';
                document.getElementById('edit_precio_noche').value = hotel.precio_noche || 0;
                document.getElementById('edit_habitaciones').value = hotel.habitaciones || 0;
                document.getElementById('edit_horario_checkin').value = hotel.horario_checkin || '15:00';
                document.getElementById('edit_horario_checkout').value = hotel.horario_checkout || '12:00';
                document.getElementById('edit_servicios').value = hotel.servicios || '';
                document.getElementById('edit_descripcion').value = hotel.descripcion || '';
                document.getElementById('edit_estado_hotel').value = hotel.estado || 'activo';
                
                const modal = document.getElementById('modalEditarHotel');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar hotel:', error);
                mostrarNotificacion('Error al cargar los datos del hotel', 'error');
            }
        }
        
        function editarSitio(sitio) {
            try {
                document.getElementById('edit_sitio_id').value = sitio.id || '';
                document.getElementById('edit_nombre_sitio').value = sitio.nombre || '';
                document.getElementById('edit_tipo').value = sitio.tipo || '';
                document.getElementById('edit_ciudad_sitio').value = sitio.ciudad || '';
                document.getElementById('edit_horario_sitio').value = sitio.horario || '';
                document.getElementById('edit_telefono_sitio').value = sitio.telefono || '';
                document.getElementById('edit_email_sitio').value = sitio.email || '';
                document.getElementById('edit_sitio_web').value = sitio.sitio_web || '';
                document.getElementById('edit_costo_entrada').value = sitio.costo_entrada || 0;
                document.getElementById('edit_duracion_visita').value = sitio.duracion_visita || '';
                document.getElementById('edit_mejor_epoca').value = sitio.mejor_epoca || '';
                document.getElementById('edit_accesibilidad').value = sitio.accesibilidad || '';
                document.getElementById('edit_servicios').value = sitio.servicios || '';
                document.getElementById('edit_descripcion_sitio').value = sitio.descripcion || '';
                document.getElementById('edit_estado_sitio').value = sitio.estado || 'activo';
                
                const modal = document.getElementById('modalEditarSitio');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar sitio:', error);
                mostrarNotificacion('Error al cargar los datos del sitio', 'error');
            }
        }
        
        function editarTransporte(transporte) {
            try {
                document.getElementById('edit_transporte_id').value = transporte.id || '';
                document.getElementById('edit_tipo').value = transporte.tipo || '';
                document.getElementById('edit_empresa').value = transporte.empresa || '';
                document.getElementById('edit_telefono').value = transporte.telefono || '';
                document.getElementById('edit_email').value = transporte.email || '';
                document.getElementById('edit_sitio_web').value = transporte.sitio_web || '';
                document.getElementById('edit_precio_aproximado').value = transporte.precio_aproximado || 0;
                document.getElementById('edit_origen').value = transporte.origen || '';
                document.getElementById('edit_destino').value = transporte.destino || '';
                document.getElementById('edit_duracion').value = transporte.duracion || '';
                document.getElementById('edit_frecuencia').value = transporte.frecuencia || '';
                document.getElementById('edit_capacidad').value = transporte.capacidad || 0;
                document.getElementById('edit_horario_salida').value = transporte.horario_salida || '';
                document.getElementById('edit_horario_llegada').value = transporte.horario_llegada || '';
                document.getElementById('edit_servicios').value = transporte.servicios || '';
                document.getElementById('edit_descripcion').value = transporte.descripcion || '';
                document.getElementById('edit_estado_transporte').value = transporte.estado || 'activo';
                
                const modal = document.getElementById('modalEditarTransporte');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar transporte:', error);
                mostrarNotificacion('Error al cargar los datos del transporte', 'error');
            }
        }
        
        function editarEvento(evento) {
            try {
                document.getElementById('edit_evento_id').value = evento.id || '';
                document.getElementById('edit_titulo').value = evento.titulo || '';
                document.getElementById('edit_categoria').value = evento.categoria || '';
                document.getElementById('edit_ciudad').value = evento.ciudad || '';
                document.getElementById('edit_ubicacion').value = evento.ubicacion || '';
                document.getElementById('edit_fecha_evento').value = evento.fecha_evento || '';
                document.getElementById('edit_fecha_fin').value = evento.fecha_fin || '';
                document.getElementById('edit_hora_inicio').value = evento.hora_inicio || '';
                document.getElementById('edit_hora_fin').value = evento.hora_fin || '';
                document.getElementById('edit_organizador').value = evento.organizador || '';
                document.getElementById('edit_telefono_evento').value = evento.telefono || '';
                document.getElementById('edit_email').value = evento.email || '';
                document.getElementById('edit_sitio_web').value = evento.sitio_web || '';
                document.getElementById('edit_costo').value = evento.costo || 0;
                document.getElementById('edit_capacidad').value = evento.capacidad || 0;
                document.getElementById('edit_artistas').value = evento.artistas || '';
                document.getElementById('edit_patrocinadores').value = evento.patrocinadores || '';
                document.getElementById('edit_descripcion_evento').value = evento.descripcion || '';
                document.getElementById('edit_estado_evento').value = evento.estado || 'activo';
                
                const modal = document.getElementById('modalEditarEvento');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar evento:', error);
                mostrarNotificacion('Error al cargar los datos del evento', 'error');
            }
        }
        
        function editarUsuario(usuario) {
            try {
                document.getElementById('edit_usuario_id').value = usuario.id || '';
                document.getElementById('edit_usuario_nombre').value = usuario.nombre || '';
                document.getElementById('edit_email').value = usuario.email || '';
                document.getElementById('edit_rol').value = usuario.rol || 'usuario';
                document.getElementById('edit_estado_usuario').value = usuario.estado || 'activo';
                
                const modal = document.getElementById('modalEditarUsuario');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar usuario:', error);
                mostrarNotificacion('Error al cargar los datos del usuario', 'error');
            }
        }
        
        function editarReseña(reseña) {
            try {
                document.getElementById('edit_reseña_id').value = reseña.id || '';
                document.getElementById('edit_calificacion').value = reseña.calificacion || '5';
                document.getElementById('edit_comentario').value = reseña.comentario || '';
                
                const modal = document.getElementById('modalEditarReseña');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al editar reseña:', error);
                mostrarNotificacion('Error al cargar los datos de la reseña', 'error');
            }
        }
        
        function verDetalleLog(log) {
            try {
                const detalle = document.getElementById('detalleLog');
                let detallesHTML = '';
                
                if (log.detalles && log.detalles !== 'null') {
                    try {
                        const detalles = JSON.parse(log.detalles);
                        detallesHTML = '<pre>' + JSON.stringify(detalles, null, 2) + '</pre>';
                    } catch {
                        detallesHTML = '<p>' + log.detalles + '</p>';
                    }
                }
                
                detalle.innerHTML = `
                    <p><strong>ID:</strong> ${log.id}</p>
                    <p><strong>Fecha:</strong> ${new Date(log.fecha).toLocaleString()}</p>
                    <p><strong>Usuario:</strong> ${log.usuario_nombre || 'Usuario#' + log.usuario_id}</p>
                    <p><strong>Acción:</strong> ${log.accion}</p>
                    <p><strong>IP:</strong> ${log.ip || '127.0.0.1'}</p>
                    <p><strong>User Agent:</strong> ${log.user_agent || 'No disponible'}</p>
                    ${detallesHTML ? '<p><strong>Detalles:</strong></p>' + detallesHTML : ''}
                `;
                
                const modal = document.getElementById('modalVerLog');
                if (modal) {
                    modal.classList.add('active');
                }
            } catch (error) {
                console.error('Error al ver detalle del log:', error);
                mostrarNotificacion('Error al cargar el detalle del log', 'error');
            }
        }
        
        function cerrarModal(tipo) {
            const modalId = 'modalEditar' + tipo.charAt(0).toUpperCase() + tipo.slice(1);
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('active');
            }
        }
        
        window.onclick = function(event) {
            const modals = [
                'modalEditarHotel',
                'modalEditarSitio',
                'modalEditarTransporte',
                'modalEditarEvento',
                'modalEditarUsuario',
                'modalEditarReseña',
                'modalVerLog',
                'modalConfirmarEliminar'
            ];
            
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.classList.remove('active');
                }
            });
        }
        
        // ============================================
        // FUNCIONES PARA EL MODAL DE CONFIRMACIÓN DE ELIMINACIÓN
        // ============================================
        
        let datosEliminar = null;
        
        function confirmarEliminar(tipo, id, nombre) {
            datosEliminar = {
                tipo: tipo,
                id: id,
                nombre: nombre
            };
            
            let mensaje = '';
            
            switch(tipo) {
                case 'usuario':
                    mensaje = `¿Estás seguro de eliminar al usuario "${nombre}"?`;
                    break;
                case 'hotel':
                    mensaje = `¿Estás seguro de eliminar el hotel "${nombre}"?`;
                    break;
                case 'sitio':
                    mensaje = `¿Estás seguro de eliminar el sitio "${nombre}"?`;
                    break;
                case 'transporte':
                    mensaje = `¿Estás seguro de eliminar el transporte de "${nombre}"?`;
                    break;
                case 'evento':
                    mensaje = `¿Estás seguro de eliminar el evento "${nombre}"?`;
                    break;
                default:
                    mensaje = `¿Estás seguro de eliminar este registro?`;
            }
            
            document.getElementById('mensajeConfirmacion').textContent = mensaje;
            document.getElementById('detalleConfirmacion').textContent = `Esta acción no se puede deshacer.`;
            
            document.getElementById('modalConfirmarEliminar').classList.add('active');
            
            document.getElementById('btnConfirmarEliminar').onclick = function() {
                ejecutarEliminacion();
            };
        }
        
        function ejecutarEliminacion() {
            if (!datosEliminar) return;
            
            const form = document.getElementById('formEliminar');
            document.getElementById('eliminar_accion').value = `eliminar_${datosEliminar.tipo}`;
            
            document.getElementById('eliminar_usuario_id').value = '';
            document.getElementById('eliminar_hotel_id').value = '';
            document.getElementById('eliminar_sitio_id').value = '';
            document.getElementById('eliminar_transporte_id').value = '';
            document.getElementById('eliminar_evento_id').value = '';
            document.getElementById('eliminar_reseña_id').value = '';
            
            document.getElementById(`eliminar_${datosEliminar.tipo}_id`).value = datosEliminar.id;
            
            mostrarNotificacion('Eliminando registro...', 'info');
            form.submit();
        }
        
        function cerrarModalEliminar() {
            document.getElementById('modalConfirmarEliminar').classList.remove('active');
            datosEliminar = null;
        }
        
        // ============================================
        // FUNCIONES PARA GESTIÓN DE LOGS
        // ============================================
        
        function exportarLogs() {
            const logsBody = document.getElementById('logsBody');
            if (!logsBody) return;
            
            const rows = logsBody.querySelectorAll('tr');
            if (rows.length === 0) {
                mostrarNotificacion('No hay logs para exportar', 'info');
                return;
            }
            
            let csv = 'Fecha,Usuario,Acción,IP\r\n';
            
            rows.forEach(row => {
                if (row.style.display !== 'none') {
                    const cells = row.querySelectorAll('td');
                    if (cells.length >= 5) {
                        csv += `"${cells[1]?.textContent.trim() || ''}",` +
                               `"${cells[2]?.textContent.trim() || ''}",` +
                               `"${cells[3]?.textContent.trim() || ''}",` +
                               `"${cells[4]?.textContent.trim() || ''}"\r\n`;
                    }
                }
            });
            
            const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'logs_sistema_' + new Date().toISOString().split('T')[0] + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            mostrarNotificacion('Logs exportados exitosamente', 'success');
        }
        
        // ============================================
        // INICIALIZACIÓN
        // ============================================
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('✅ Script de administración iniciado');
            
            inicializarNavegacion();
            inicializarColorPicker();
            inicializarBusquedas();
            
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (this.onsubmit && this.onsubmit() === false) {
                        e.preventDefault();
                        return;
                    }
                    mostrarNotificacion('Procesando solicitud...', 'info');
                });
            });
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    cerrarTodosMenus();
                    cerrarModalEliminar();
                }
            });
        });
    
        // ── Usuarios: modal y filtros ──
        // Modal de nuevo usuario movido a nuevo_usuario.php
        function ugestFiltrar() {
            var rol    = (document.getElementById('ugestFiltroRol')?.value    || '').toLowerCase();
            var estado = (document.getElementById('ugestFiltroEstado')?.value || '').toLowerCase();
            var texto  = (document.getElementById('buscarUsuarios')?.value    || '').toLowerCase();
            document.querySelectorAll('#usuariosBody .ugest-row').forEach(function(row) {
                var ok = (!texto  || row.dataset.nombre.includes(texto) || row.dataset.email.includes(texto) || row.dataset.rol.includes(texto))
                      && (!rol    || row.dataset.rol.includes(rol))
                      && (!estado || row.dataset.estado.includes(estado));
                row.style.display = ok ? '' : 'none';
            });
        }

        
        // ── Paginacion generica ──
        function initPager(bodyId, infoId, btnsId, searchId) {
            var pp = 5, pagina = 1;
            function getAllRows() { return Array.from(document.querySelectorAll('#'+bodyId+' .ugest-row')); }
            function getVisible() { return getAllRows().filter(function(r){ return !r.classList.contains('pg-hidden'); }); }
            function render() {
                var rows=getVisible(), total=rows.length;
                var totalPags=Math.max(1,Math.ceil(total/pp));
                if(pagina>totalPags) pagina=totalPags;
                var inicio=(pagina-1)*pp, fin=inicio+pp;
                getAllRows().forEach(function(r){ r.style.display=''; });
                rows.forEach(function(r,i){ r.style.display=(i>=inicio&&i<fin)?'':'none'; });
                var info=document.getElementById(infoId);
                if(info){ var d=total===0?0:inicio+1,h=Math.min(fin,total); info.innerHTML='Mostrando <strong>'+d+'-'+h+'</strong> de <strong>'+total+'</strong>'; }
                var btns=document.getElementById(btnsId); if(!btns) return;
                btns.innerHTML='';
                var prev=document.createElement('button'); prev.className='htl-page-btn nav'; prev.innerHTML='&#8249;'; prev.disabled=pagina===1; prev.onclick=function(){pagina--;render();}; btns.appendChild(prev);
                for(var p=1;p<=totalPags;p++){(function(pg){var b=document.createElement('button');b.className='htl-page-btn'+(pg===pagina?' active':'');b.textContent=pg;b.onclick=function(){pagina=pg;render();};btns.appendChild(b);})(p);}
                var next=document.createElement('button'); next.className='htl-page-btn nav'; next.innerHTML='&#8250;'; next.disabled=pagina===totalPags; next.onclick=function(){pagina++;render();}; btns.appendChild(next);
            }
            var si=document.getElementById(searchId);
            if(si){ si.addEventListener('input',function(){ var t=this.value.toLowerCase(); getAllRows().forEach(function(r){ var txt=(r.dataset.nombre||'')+' '+(r.dataset.ciudad||'')+' '+(r.dataset.tipo||''); r.classList.toggle('pg-hidden',t&&!txt.includes(t)); }); pagina=1; render(); }); }
            render();
        }
        document.addEventListener('DOMContentLoaded', function(){
            initPager('sitiosBody',      'sitiosPagerInfo',      'sitiosPagerBtns',      'buscarSitios');
            initPager('transportesBody', 'transportesPagerInfo', 'transportesPagerBtns', 'buscarTransportes');
            initPager('eventosBody',     'eventosPagerInfo',     'eventosPagerBtns',     'buscarEventos');
            initPager('resenas_body',    'resenasPagerInfo',     'resenasPagerBtns',     'buscarResenas');
        });

        // ── Reseñas: filtros por tipo y búsqueda ──
        function filtrarRes(tipo, btn) {
            document.querySelectorAll('.res-tab').forEach(function(t){ t.classList.remove('active'); });
            btn.classList.add('active');
            var texto = (document.getElementById('buscarReseñas')?.value || '').toLowerCase();
            document.querySelectorAll('#resCards .res-card').forEach(function(card) {
                var matchTipo  = tipo === 'todos' || card.dataset.tipo === tipo;
                var matchTexto = !texto || card.dataset.nombre.includes(texto) || card.dataset.comentario.includes(texto);
                card.classList.toggle('res-hidden', !(matchTipo && matchTexto));
            });
        }
        document.addEventListener('DOMContentLoaded', function(){
            var s = document.getElementById('buscarReseñas');
            if (s) s.addEventListener('input', function(){
                var activo = document.querySelector('.res-tab.active');
                var tipo = activo ? activo.textContent.trim().toLowerCase() : 'todos';
                if (tipo === 'todos') tipo = 'todos';
                filtrarRes(tipo === 'todos' ? 'todos' : tipo, activo);
            });
        });
        
        // ── Emergencias: tabs ──
        var emTabActivo = 'agregar';
        function renderEmTabs() {
            ['agregar','ver','stats'].forEach(function(t){
                document.getElementById('emtab-'+t)?.classList.toggle('active', t===emTabActivo);
                var el = document.getElementById('emTab-'+t);
                if(el) el.style.display = t===emTabActivo ? 'block' : 'none';
            });
        }
        
        // ── Paginación para tarjetas ──
        function initCardsPager(containerId, cardSelector, infoId, btnsId) {
            var pp = 5, pagina = 1;
            var container = document.getElementById(containerId);
            if (!container) return;
            var allCards = Array.from(container.querySelectorAll(cardSelector));
            var total = allCards.length;
            var totalPags = Math.max(1, Math.ceil(total / pp));
            if (pagina > totalPags) pagina = 1;

            function render() {
                var inicio = (pagina-1)*pp, fin = inicio+pp;
                allCards.forEach(function(c,i){ c.style.display=(i>=inicio&&i<fin)?'':'none'; });
                var info = document.getElementById(infoId);
                if(info){ var d=total===0?0:inicio+1,h=Math.min(fin,total); info.innerHTML='Mostrando <strong>'+d+'-'+h+'</strong> de <strong>'+total+'</strong>'; }
                var btns=document.getElementById(btnsId); if(!btns) return;
                btns.innerHTML='';
                var prev=document.createElement('button'); prev.className='htl-page-btn nav'; prev.innerHTML='&#8249;'; prev.disabled=pagina===1; prev.onclick=function(){pagina--;render();}; btns.appendChild(prev);
                for(var p=1;p<=totalPags;p++){(function(pg){var b=document.createElement('button');b.className='htl-page-btn'+(pg===pagina?' active':'');b.textContent=pg;b.onclick=function(){pagina=pg;render();};btns.appendChild(b);})(p);}
                var next=document.createElement('button'); next.className='htl-page-btn nav'; next.innerHTML='&#8250;'; next.disabled=pagina===totalPags; next.onclick=function(){pagina++;render();}; btns.appendChild(next);
            }
            render();
        }

        // Toggle vista hoteles
        window.toggleVista_hoteles = function(mode) {
            var tableWrap = document.querySelector('#hoteles .ugest-table-wrap');
            var cardsDiv  = document.getElementById('hotelesCards');
            var tablePager = document.getElementById('hotelesPager') || document.getElementById('htlPager');
            var btnTable  = document.getElementById('btnTable_hoteles');
            var btnCards  = document.getElementById('btnCards_hoteles');
            if (!cardsDiv) return;
            if (mode === 'table') {
                if(tableWrap) tableWrap.style.display='';
                if(tablePager) tablePager.style.display='';
                cardsDiv.style.display='none';
                if(btnTable) btnTable.classList.add('active');
                if(btnCards) btnCards.classList.remove('active');
            } else {
                if(tableWrap) tableWrap.style.display='none';
                if(tablePager) tablePager.style.display='none';
                cardsDiv.style.display='block';
                if(btnTable) btnTable.classList.remove('active');
                if(btnCards) btnCards.classList.add('active');
                // Init cards pager
                initCardsPager('hotelesCards', '.hotel-card', 'hotelesCardsPagerInfo', 'hotelesCardsPagerBtns');
            }
        };


        // Toggle vista sitios
        window.toggleVista_sitios = function(mode) {
            var tableWrap = document.querySelector('#sitios .ugest-table-wrap');
            var cardsDiv  = document.getElementById('sitiosCards');
            var tablePager = document.getElementById('sitiosPager') || document.getElementById('htlPager');
            var btnTable  = document.getElementById('btnTable_sitios');
            var btnCards  = document.getElementById('btnCards_sitios');
            if (!cardsDiv) return;
            if (mode === 'table') {
                if(tableWrap) tableWrap.style.display='';
                if(tablePager) tablePager.style.display='';
                cardsDiv.style.display='none';
                if(btnTable) btnTable.classList.add('active');
                if(btnCards) btnCards.classList.remove('active');
            } else {
                if(tableWrap) tableWrap.style.display='none';
                if(tablePager) tablePager.style.display='none';
                cardsDiv.style.display='block';
                if(btnTable) btnTable.classList.remove('active');
                if(btnCards) btnCards.classList.add('active');
                // Init cards pager
                initCardsPager('sitiosCards', '.sitio-card', 'sitiosCardsPagerInfo', 'sitiosCardsPagerBtns');
            }
        };


        // Toggle vista transportes
        window.toggleVista_transportes = function(mode) {
            var tableWrap = document.querySelector('#transportes .ugest-table-wrap');
            var cardsDiv  = document.getElementById('transportesCards');
            var tablePager = document.getElementById('transportesPager') || document.getElementById('htlPager');
            var btnTable  = document.getElementById('btnTable_transportes');
            var btnCards  = document.getElementById('btnCards_transportes');
            if (!cardsDiv) return;
            if (mode === 'table') {
                if(tableWrap) tableWrap.style.display='';
                if(tablePager) tablePager.style.display='';
                cardsDiv.style.display='none';
                if(btnTable) btnTable.classList.add('active');
                if(btnCards) btnCards.classList.remove('active');
            } else {
                if(tableWrap) tableWrap.style.display='none';
                if(tablePager) tablePager.style.display='none';
                cardsDiv.style.display='block';
                if(btnTable) btnTable.classList.remove('active');
                if(btnCards) btnCards.classList.add('active');
                // Init cards pager
                initCardsPager('transportesCards', '.transporte-card', 'transportesCardsPagerInfo', 'transportesCardsPagerBtns');
            }
        };


        // Toggle vista eventos
        window.toggleVista_eventos = function(mode) {
            var tableWrap = document.querySelector('#eventos .ugest-table-wrap');
            var cardsDiv  = document.getElementById('eventosCards');
            var tablePager = document.getElementById('eventosPager') || document.getElementById('htlPager');
            var btnTable  = document.getElementById('btnTable_eventos');
            var btnCards  = document.getElementById('btnCards_eventos');
            if (!cardsDiv) return;
            if (mode === 'table') {
                if(tableWrap) tableWrap.style.display='';
                if(tablePager) tablePager.style.display='';
                cardsDiv.style.display='none';
                if(btnTable) btnTable.classList.add('active');
                if(btnCards) btnCards.classList.remove('active');
            } else {
                if(tableWrap) tableWrap.style.display='none';
                if(tablePager) tablePager.style.display='none';
                cardsDiv.style.display='block';
                if(btnTable) btnTable.classList.remove('active');
                if(btnCards) btnCards.classList.add('active');
                // Init cards pager
                initCardsPager('eventosCards', '.evento-card', 'eventosCardsPagerInfo', 'eventosCardsPagerBtns');
            }
        };


        // Toggle vista emergencias
        window.toggleVista_emergencias = function(mode) {
            var tableWrap = document.querySelector('#emergencias .ugest-table-wrap');
            var cardsDiv  = document.getElementById('emergenciasCards');
            var tablePager = document.getElementById('emergenciasPager') || document.getElementById('htlPager');
            var btnTable  = document.getElementById('btnTable_emergencias');
            var btnCards  = document.getElementById('btnCards_emergencias');
            if (!cardsDiv) return;
            if (mode === 'table') {
                if(tableWrap) tableWrap.style.display='';
                if(tablePager) tablePager.style.display='';
                cardsDiv.style.display='none';
                if(btnTable) btnTable.classList.add('active');
                if(btnCards) btnCards.classList.remove('active');
            } else {
                if(tableWrap) tableWrap.style.display='none';
                if(tablePager) tablePager.style.display='none';
                cardsDiv.style.display='block';
                if(btnTable) btnTable.classList.remove('active');
                if(btnCards) btnCards.classList.add('active');
                // Init cards pager
                initCardsPager('emergenciasCards', '.emerg-card', 'emergenciasCardsPagerInfo', 'emergenciasCardsPagerBtns');
            }
        };
        </script>
</body>
</html>