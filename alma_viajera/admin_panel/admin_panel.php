 
 <?php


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
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/../models/Configuracion.php';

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
    <title>Panel de Administración - <?php echo htmlspecialchars($config['nombre_sistema'] ?? 'Alma Viajera'); ?></title>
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
           MENÚ DE ACCIONES — BOTONES EDITAR / ELIMINAR
        ================================================ */
        .action-menu-container {
            position: relative;
            display: inline-block;
        }

        /* Botón trigger (los tres puntos) */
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
                <span class="brand-name">Alma viajera</span>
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
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Crear Nuevo Administrador</h2>
                        <form method="POST" action="" id="formCrearUsuario">
                            <input type="hidden" name="accion" value="crear_usuario">
                            
                            <div class="form-group">
                                <label for="nuevo_usuario">Nombre de Usuario *</label>
                                <input type="text" id="nuevo_usuario" name="nuevo_usuario" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="nombre_completo">Nombre Completo *</label>
                                <input type="text" id="nombre_completo" name="nombre_completo" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Correo Electrónico *</label>
                                <input type="email" id="email" name="email" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono">Teléfono</label>
                                <input type="tel" id="telefono" name="telefono">
                            </div>
                            
                            <div class="form-group">
                                <label for="nuevo_password">Contraseña *</label>
                                <input type="password" id="nuevo_password" name="nuevo_password" required>
                            </div>
                            
                            <input type="hidden" name="rol" value="admin">
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-user-plus"></i> Crear Administrador
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-users-cog"></i> Usuarios del Sistema (<?php echo count($usuarios); ?>)</h2>
                        
                        <!-- Barra de búsqueda -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarUsuarios" class="search-input" placeholder="Buscar por nombre, email o rol...">
                            <button class="search-clear" onclick="limpiarBusqueda('usuarios')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="users-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuario</th>
                                        <th>Nombre</th>
                                        <th>Rol</th>
                                        <th>Email</th>
                                        <th>Fecha Registro</th>
                                        <th>Estado</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="usuariosBody">
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <tr class="usuario-row">
                                            <td style="display: none;">#<?php echo $usuario['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($usuario['nombre']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $usuario['rol'] === 'admin' ? 'admin' : 'user'; ?>">
                                                    <?php echo $usuario['rol'] === 'admin' ? 'Administrador' : 'Usuario'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'] ?? 'now')); ?></td>
                                            <td>
                                                <?php 
                                                $estado = $usuario['estado'] ?? 'activo';
                                                if ($estado === 'activo'): 
                                                ?>
                                                    <span class="estado-activo">Activo</span>
                                                <?php elseif ($estado === 'inactivo'): ?>
                                                    <span class="estado-inactivo">Inactivo</span>
                                                <?php elseif ($estado === 'suspendido'): ?>
                                                    <span class="estado-suspendido">Suspendido</span>
                                                <?php elseif ($estado === 'baneado'): ?>
                                                    <span class="estado-baneado">Baneado</span>
                                                <?php else: ?>
                                                    <span class="estado-inactivo"><?php echo ucfirst($estado); ?></span>
                                                <?php endif; ?>
                                            </td>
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
                                                            <div class="action-menu-item" style="color: #999; cursor: default;">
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
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-users" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay usuarios registrados</h3>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Hoteles -->
                <div id="hoteles" class="seccion-content <?php echo $seccion_actual == 'hoteles' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Hotel</h2>
                        <form method="POST" action="" id="formHotel" enctype="multipart/form-data">
                            <input type="hidden" name="accion" value="crear_hotel">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nombre_hotel">Nombre del Hotel *</label>
                                    <input type="text" id="nombre_hotel" name="nombre_hotel" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="categoria">Categoría (Estrellas)</label>
                                    <select id="categoria" name="categoria">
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
                                    <label for="ciudad_hotel">Ciudad *</label>
                                    <input type="text" id="ciudad_hotel" name="ciudad_hotel" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="direccion_hotel">Dirección *</label>
                                    <input type="text" id="direccion_hotel" name="direccion_hotel" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="telefono_hotel">Teléfono</label>
                                    <input type="tel" id="telefono_hotel" name="telefono_hotel">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_hotel">Email de Contacto</label>
                                    <input type="email" id="email_hotel" name="email_hotel">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sitio_web_hotel">Sitio Web</label>
                                    <input type="url" id="sitio_web_hotel" name="sitio_web_hotel" placeholder="https://...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="precio_noche">Precio por Noche</label>
                                    <input type="number" id="precio_noche" name="precio_noche" step="0.01" min="0">
                                </div>
                                
                                <div class="form-group">
                                    <label for="habitaciones">Número de Habitaciones</label>
                                    <input type="number" id="habitaciones" name="habitaciones" min="0">
                                </div>
                                
                                <div class="form-group">
                                    <label for="horario_checkin">Hora de Check-in</label>
                                    <input type="time" id="horario_checkin" name="horario_checkin" value="15:00">
                                </div>
                                
                                <div class="form-group">
                                    <label for="horario_checkout">Hora de Check-out</label>
                                    <input type="time" id="horario_checkout" name="horario_checkout" value="12:00">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="servicios">Servicios (separados por comas)</label>
                                <input type="text" id="servicios" name="servicios" placeholder="WiFi, Piscina, Restaurante, Estacionamiento...">
                            </div>
                            
                            <div class="form-group">
                                <label for="imagen">Imagen del Hotel</label>
                                <input type="file" id="imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'preview_hotel')">
                                <div id="preview_hotel" class="image-preview"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion_hotel">Descripción</label>
                                <textarea id="descripcion_hotel" name="descripcion_hotel" rows="4" placeholder="Descripción detallada del hotel..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Hotel
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-hotel"></i> Hoteles Registrados (<?php echo count($hoteles); ?>)</h2>
                        
                        <!-- Barra de búsqueda -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarHoteles" class="search-input" placeholder="Buscar por nombre, ciudad o dirección...">
                            <button class="search-clear" onclick="limpiarBusqueda('hoteles')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="hoteles-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Ciudad</th>
                                        <th>Dirección</th>
                                        <th>Precio/Noche</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="hotelesBody">
                                    <?php foreach ($hoteles as $hotel): 
                                        $estado_hotel = $hotel['estado'] ?? 'activo';
                                    ?>
                                        <tr class="hotel-row">
                                            <td style="display: none;">#<?php echo $hotel['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($hotel['nombre']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($hotel['ciudad']); ?></td>
                                            <td><?php echo htmlspecialchars($hotel['direccion']); ?></td>
                                            <td>
                                                <?php if ($hotel['precio_noche'] > 0): ?>
                                                    $<?php echo number_format($hotel['precio_noche'], 2); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No especificado</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($estado_hotel === 'activo'): ?>
                                                    <span class="estado-activo">Activo</span>
                                                <?php else: ?>
                                                    <span class="estado-inactivo">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($hotel['fecha_creacion'] ?? $hotel['creado_en'] ?? 'now')); ?></td>
                                            <td class="actions-column">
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
                        
                        <?php if (empty($hoteles)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-hotel" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay hoteles registrados</h3>
                                <p>Agrega tu primer hotel usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Sitios Turísticos -->
                <div id="sitios" class="seccion-content <?php echo $seccion_actual == 'sitios' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Sitio Turístico</h2>
                        <form method="POST" action="" id="formSitio" enctype="multipart/form-data">
                            <input type="hidden" name="accion" value="crear_sitio">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nombre_sitio">Nombre del Sitio *</label>
                                    <input type="text" id="nombre_sitio" name="nombre_sitio" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="tipo">Tipo de Sitio</label>
                                    <select id="tipo" name="tipo">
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
                                    <label for="ciudad_sitio">Ciudad *</label>
                                    <input type="text" id="ciudad_sitio" name="ciudad_sitio" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="horario">Horario de Atención</label>
                                    <input type="text" id="horario" name="horario" placeholder="Ej: Lunes a Viernes 9am - 6pm">
                                </div>
                                
                                <div class="form-group">
                                    <label for="telefono_sitio">Teléfono</label>
                                    <input type="tel" id="telefono_sitio" name="telefono_sitio">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_sitio">Email de Contacto</label>
                                    <input type="email" id="email_sitio" name="email_sitio">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sitio_web_sitio">Sitio Web</label>
                                    <input type="url" id="sitio_web_sitio" name="sitio_web_sitio" placeholder="https://...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="costo_entrada">Costo de Entrada</label>
                                    <input type="number" id="costo_entrada" name="costo_entrada" step="0.01" min="0">
                                </div>
                                
                                <div class="form-group">
                                    <label for="duracion_visita">Duración de Visita</label>
                                    <input type="text" id="duracion_visita" name="duracion_visita" placeholder="Ej: 2-3 horas">
                                </div>
                                
                                <div class="form-group">
                                    <label for="mejor_epoca">Mejor Época para Visitar</label>
                                    <input type="text" id="mejor_epoca" name="mejor_epoca" placeholder="Ej: Todo el año, Verano...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="accesibilidad">Accesibilidad</label>
                                    <input type="text" id="accesibilidad" name="accesibilidad" placeholder="Ej: Rampas, ascensor, baños adaptados...">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="servicios_sitio">Servicios disponibles</label>
                                <input type="text" id="servicios_sitio" name="servicios_sitio" placeholder="WiFi, Guías, Restaurante, Tienda...">
                            </div>
                            
                            <div class="form-group">
                                <label for="imagen">Imagen del Sitio</label>
                                <input type="file" id="imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'preview_sitio')">
                                <div id="preview_sitio" class="image-preview"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion_sitio">Descripción *</label>
                                <textarea id="descripcion_sitio" name="descripcion_sitio" rows="4" placeholder="Descripción detallada del sitio..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Sitio
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-map-marked-alt"></i> Sitios Turísticos Registrados (<?php echo count($sitios); ?>)</h2>
                        
                        <!-- Barra de búsqueda -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarSitios" class="search-input" placeholder="Buscar por nombre, ciudad o descripción...">
                            <button class="search-clear" onclick="limpiarBusqueda('sitios')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="sitios-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Ciudad</th>
                                        <th>Horario</th>
                                        <th>Costo Entrada</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="sitiosBody">
                                    <?php foreach ($sitios as $sitio): 
                                        $estado_sitio = $sitio['estado'] ?? 'activo';
                                    ?>
                                        <tr class="sitio-row">
                                            <td style="display: none;">#<?php echo $sitio['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($sitio['nombre']); ?></strong>
                                                <br><small><?php echo htmlspecialchars(substr($sitio['descripcion'], 0, 50)) . '...'; ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($sitio['ciudad']); ?></td>
                                            <td><?php echo htmlspecialchars($sitio['horario'] ?? 'No especificado'); ?></td>
                                            <td>
                                                <?php if ($sitio['costo_entrada'] > 0): ?>
                                                    $<?php echo number_format($sitio['costo_entrada'], 2); ?>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Gratis</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($estado_sitio === 'activo'): ?>
                                                    <span class="estado-activo">Activo</span>
                                                <?php else: ?>
                                                    <span class="estado-inactivo">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($sitio['creado_en'] ?? $sitio['fecha_creacion'] ?? 'now')); ?></td>
                                            <td class="actions-column">
                                                <div class="action-menu-container">
                                                    <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-menu-dropdown">
                                                        <button class="action-menu-item edit" onclick="event.stopPropagation(); editarSitio(<?php echo htmlspecialchars(json_encode($sitio)); ?>); cerrarTodosMenus()">
                                                            <i class="fas fa-edit"></i> Editar
                                                        </button>
                                                        <div class="action-menu-divider"></div>
                                                        <button class="action-menu-item delete" onclick="event.stopPropagation(); confirmarEliminar('sitio', <?php echo $sitio['id']; ?>, '<?php echo htmlspecialchars(addslashes($sitio['nombre'])); ?>')">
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
                        
                        <?php if (empty($sitios)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-map-marked-alt" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay sitios turísticos registrados</h3>
                                <p>Agrega tu primer sitio usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Transportes -->
                <div id="transportes" class="seccion-content <?php echo $seccion_actual == 'transportes' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Transporte</h2>
                        <form method="POST" action="" id="formTransporte" enctype="multipart/form-data">
                            <input type="hidden" name="accion" value="crear_transporte">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="tipo">Tipo de Transporte *</label>
                                    <select id="tipo" name="tipo" required>
                                        <option value="">Seleccionar tipo</option>
                                        <option value="bus">Bus</option>
                                        <option value="taxi">Taxi</option>
                                        <option value="tour">Tour</option>
                                        <option value="alquiler">Alquiler de Autos</option>
                                        <option value="tren">Tren</option>
                                        <option value="avion">Avión</option>
                                        <option value="barco">Barco</option>
                                        <option value="moto">Moto</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="empresa">Nombre de la Empresa *</label>
                                    <input type="text" id="empresa" name="empresa" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="telefono_transporte">Teléfono</label>
                                    <input type="tel" id="telefono_transporte" name="telefono_transporte">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_transporte">Email de Contacto</label>
                                    <input type="email" id="email_transporte" name="email_transporte">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sitio_web_transporte">Sitio Web</label>
                                    <input type="url" id="sitio_web_transporte" name="sitio_web_transporte" placeholder="https://...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="precio_aproximado">Precio Aproximado</label>
                                    <input type="number" id="precio_aproximado" name="precio_aproximado" step="0.01" min="0">
                                </div>
                                
                                <div class="form-group">
                                    <label for="origen">Origen</label>
                                    <input type="text" id="origen" name="origen" placeholder="Ciudad/Lugar de origen">
                                </div>
                                
                                <div class="form-group">
                                    <label for="destino">Destino</label>
                                    <input type="text" id="destino" name="destino" placeholder="Ciudad/Lugar de destino">
                                </div>
                                
                                <div class="form-group">
                                    <label for="duracion">Duración del viaje</label>
                                    <input type="text" id="duracion" name="duracion" placeholder="Ej: 2 horas, 30 minutos">
                                </div>
                                
                                <div class="form-group">
                                    <label for="frecuencia">Frecuencia</label>
                                    <input type="text" id="frecuencia" name="frecuencia" placeholder="Ej: Cada hora, Diario, etc.">
                                </div>
                                
                                <div class="form-group">
                                    <label for="capacidad">Capacidad (personas)</label>
                                    <input type="number" id="capacidad" name="capacidad" min="1">
                                </div>
                                
                                <div class="form-group">
                                    <label for="horario_salida">Horario de Salida</label>
                                    <input type="time" id="horario_salida" name="horario_salida">
                                </div>
                                
                                <div class="form-group">
                                    <label for="horario_llegada">Horario de Llegada</label>
                                    <input type="time" id="horario_llegada" name="horario_llegada">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="servicios_transporte">Servicios incluidos</label>
                                <input type="text" id="servicios_transporte" name="servicios_transporte" placeholder="WiFi, Aire acondicionado, Comida, etc.">
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion_transporte">Descripción</label>
                                <textarea id="descripcion_transporte" name="descripcion_transporte" rows="3" placeholder="Información adicional del servicio..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Transporte
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-bus"></i> Transportes Registrados (<?php echo count($transportes); ?>)</h2>
                        
                        <!-- Barra de búsqueda -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarTransportes" class="search-input" placeholder="Buscar por empresa, tipo o descripción...">
                            <button class="search-clear" onclick="limpiarBusqueda('transportes')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="transportes-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tipo</th>
                                        <th>Empresa</th>
                                        <th>Teléfono</th>
                                        <th>Descripción</th>
                                        <th>Precio Aprox.</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="transportesBody">
                                    <?php foreach ($transportes as $transporte): 
                                        $estado_transporte = $transporte['estado'] ?? 'activo';
                                    ?>
                                        <tr class="transporte-row">
                                            <td style="display: none;">#<?php echo $transporte['id']; ?></td>
                                            <td>
                                                <span class="badge" style="background: #6f42c1; color: white;">
                                                    <?php echo ucfirst($transporte['tipo']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($transporte['empresa']); ?></strong>
                                            </td>
                                            <td>
                                                <?php if (!empty($transporte['telefono'])): ?>
                                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($transporte['telefono']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No especificado</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="comentario-preview" title="<?php echo htmlspecialchars($transporte['descripcion']); ?>">
                                                    <?php echo htmlspecialchars(substr($transporte['descripcion'] ?? '', 0, 50)) . '...'; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($transporte['precio_aproximado'] > 0): ?>
                                                    $<?php echo number_format($transporte['precio_aproximado'], 2); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Consultar</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($estado_transporte === 'activo'): ?>
                                                    <span class="estado-activo">Activo</span>
                                                <?php else: ?>
                                                    <span class="estado-inactivo">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($transporte['creado_en'] ?? $transporte['fecha_creacion'] ?? 'now')); ?></td>
                                            <td class="actions-column">
                                                <div class="action-menu-container">
                                                    <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-menu-dropdown">
                                                        <button class="action-menu-item edit" onclick="event.stopPropagation(); editarTransporte(<?php echo htmlspecialchars(json_encode($transporte)); ?>); cerrarTodosMenus()">
                                                            <i class="fas fa-edit"></i> Editar
                                                        </button>
                                                        <div class="action-menu-divider"></div>
                                                        <button class="action-menu-item delete" onclick="event.stopPropagation(); confirmarEliminar('transporte', <?php echo $transporte['id']; ?>, '<?php echo htmlspecialchars(addslashes($transporte['empresa'])); ?>')">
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
                        
                        <?php if (empty($transportes)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-bus" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay transportes registrados</h3>
                                <p>Agrega tu primer servicio de transporte usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Eventos -->
                <div id="eventos" class="seccion-content <?php echo $seccion_actual == 'eventos' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Evento</h2>
                        <form method="POST" action="" id="formEvento" enctype="multipart/form-data">
                            <input type="hidden" name="accion" value="crear_evento">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="titulo">Título del Evento *</label>
                                    <input type="text" id="titulo" name="titulo" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="categoria">Categoría</label>
                                    <select id="categoria" name="categoria">
                                        <option value="">Seleccionar</option>
                                        <option value="concierto">Concierto</option>
                                        <option value="festival">Festival</option>
                                        <option value="conferencia">Conferencia</option>
                                        <option value="deportivo">Evento Deportivo</option>
                                        <option value="cultural">Cultural</option>
                                        <option value="gastronomico">Gastronómico</option>
                                        <option value="feria">Feria</option>
                                        <option value="exposicion">Exposición</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="ciudad_evento">Ciudad *</label>
                                    <input type="text" id="ciudad_evento" name="ciudad_evento" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="ubicacion">Ubicación/Lugar *</label>
                                    <input type="text" id="ubicacion" name="ubicacion" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="fecha_evento">Fecha de Inicio</label>
                                    <input type="date" id="fecha_evento" name="fecha_evento">
                                </div>
                                
                                <div class="form-group">
                                    <label for="fecha_fin">Fecha de Fin</label>
                                    <input type="date" id="fecha_fin" name="fecha_fin">
                                </div>
                                
                                <div class="form-group">
                                    <label for="hora_inicio">Hora de Inicio</label>
                                    <input type="time" id="hora_inicio" name="hora_inicio">
                                </div>
                                
                                <div class="form-group">
                                    <label for="hora_fin">Hora de Fin</label>
                                    <input type="time" id="hora_fin" name="hora_fin">
                                </div>
                                
                                <div class="form-group">
                                    <label for="organizador">Organizador</label>
                                    <input type="text" id="organizador" name="organizador">
                                </div>
                                
                                <div class="form-group">
                                    <label for="telefono_evento">Teléfono de Contacto</label>
                                    <input type="tel" id="telefono_evento" name="telefono_evento">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_evento">Email de Contacto</label>
                                    <input type="email" id="email_evento" name="email_evento">
                                </div>
                                
                                <div class="form-group">
                                    <label for="sitio_web_evento">Sitio Web</label>
                                    <input type="url" id="sitio_web_evento" name="sitio_web_evento" placeholder="https://...">
                                </div>
                                
                                <div class="form-group">
                                    <label for="costo">Costo de Entrada</label>
                                    <input type="number" id="costo" name="costo" step="0.01" min="0">
                                </div>
                                
                                <div class="form-group">
                                    <label for="capacidad">Capacidad</label>
                                    <input type="number" id="capacidad" name="capacidad" min="1">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="artistas">Artistas/Invitados</label>
                                <input type="text" id="artistas" name="artistas" placeholder="Lista de artistas o invitados especiales">
                            </div>
                            
                            <div class="form-group">
                                <label for="patrocinadores">Patrocinadores</label>
                                <input type="text" id="patrocinadores" name="patrocinadores" placeholder="Empresas patrocinadoras">
                            </div>
                            
                            <div class="form-group">
                                <label for="imagen">Imagen del Evento</label>
                                <input type="file" id="imagen" name="imagen" accept="image/*" onchange="previewImage(this, 'preview_evento')">
                                <div id="preview_evento" class="image-preview"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion_evento">Descripción *</label>
                                <textarea id="descripcion_evento" name="descripcion_evento" rows="4" placeholder="Descripción detallada del evento..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Evento
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-calendar-alt"></i> Eventos Registrados (<?php echo count($eventos); ?>)</h2>
                        
                        <!-- Barra de búsqueda -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarEventos" class="search-input" placeholder="Buscar por título, ciudad o ubicación...">
                            <button class="search-clear" onclick="limpiarBusqueda('eventos')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="eventos-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Ciudad</th>
                                        <th>Ubicación</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="eventosBody">
                                    <?php foreach ($eventos as $evento): 
                                        $estado_evento = $evento['estado'] ?? 'activo';
                                    ?>
                                        <tr class="evento-row">
                                            <td style="display: none;">#<?php echo $evento['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($evento['titulo']); ?></strong>
                                                <br><small><?php echo htmlspecialchars(substr($evento['descripcion'], 0, 50)) . '...'; ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($evento['ciudad']); ?></td>
                                            <td><?php echo htmlspecialchars($evento['ubicacion']); ?></td>
                                            <td>
                                                <?php if ($evento['fecha_evento']): ?>
                                                    <?php echo date('d/m/Y', strtotime($evento['fecha_evento'])); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Por definir</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($estado_evento === 'activo'): ?>
                                                    <span class="estado-activo">Activo</span>
                                                <?php else: ?>
                                                    <span class="estado-inactivo">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="actions-column">
                                                <div class="action-menu-container">
                                                    <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-menu-dropdown">
                                                        <button class="action-menu-item edit" onclick="event.stopPropagation(); editarEvento(<?php echo htmlspecialchars(json_encode($evento)); ?>); cerrarTodosMenus()">
                                                            <i class="fas fa-edit"></i> Editar
                                                        </button>
                                                        <div class="action-menu-divider"></div>
                                                        <button class="action-menu-item delete" onclick="event.stopPropagation(); confirmarEliminar('evento', <?php echo $evento['id']; ?>, '<?php echo htmlspecialchars(addslashes($evento['titulo'])); ?>')">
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
                        
                        <?php if (empty($eventos)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-calendar-alt" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay eventos registrados</h3>
                                <p>Agrega tu primer evento usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Reseñas -->
                <div id="reseñas" class="seccion-content <?php echo $seccion_actual == 'reseñas' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-star"></i> Gestión de Reseñas</h2>
                        
                        <!-- Barra de búsqueda para reseñas -->
                        <div class="search-bar">
                            <i class="fas fa-search"></i>
                            <input type="text" id="buscarReseñas" class="search-input" placeholder="Buscar por usuario, tipo o comentario...">
                            <button class="search-clear" onclick="limpiarBusqueda('reseñas')" title="Limpiar búsqueda">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="table-container">
                            <table class="reseñas-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Usuario</th>
                                        <th>Email</th>
                                        <th>Tipo</th>
                                        <th>Item</th>
                                        <th>Calificación</th>
                                        <th>Comentario</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody id="reseñasBody">
                                    <?php foreach ($reseñas_ordenadas as $reseña): 
                                        $datosUsuario = getDatosUsuario($reseña['usuario_id']);
                                    ?>
                                        <tr class="reseña-row">
                                            <td style="display: none;">#<?php echo $reseña['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($reseña['nombre_usuario'] ?? $datosUsuario['nombre']); ?></strong>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($reseña['email_usuario'] ?? $datosUsuario['email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="tipo-badge tipo-<?php echo $reseña['tipo']; ?>">
                                                    <?php echo ucfirst($reseña['tipo']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                if (isset($reseña['item_nombre']) && !empty($reseña['item_nombre'])) {
                                                    echo '<strong>' . htmlspecialchars($reseña['item_nombre']) . '</strong>';
                                                } else {
                                                    echo '<span class="text-muted">' . ucfirst($reseña['tipo']) . ' #' . $reseña['referencia_id'] . '</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="calificacion">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <?php if ($i <= ($reseña['calificacion'] ?? 0)): ?>
                                                            <i class="fas fa-star" style="color: #ffc107;"></i>
                                                        <?php else: ?>
                                                            <i class="far fa-star" style="color: #ffc107;"></i>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                    <span class="calificacion-numero">(<?php echo $reseña['calificacion']; ?>)</span>
                                                </span>
                                            </td>
                                            <td class="comentario-cell">
                                                <div class="comentario-contenido">
                                                    <p><?php echo nl2br(htmlspecialchars($reseña['comentario'] ?? '')); ?></p>
                                                </div>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($reseña['fecha'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if (empty($reseñas_ordenadas)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-star" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay reseñas que mostrar</h3>
                                <p>Las reseñas aparecerán aquí cuando los usuarios las creen.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Configuración -->
                <div id="configuracion" class="seccion-content <?php echo $seccion_actual == 'configuracion' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-cogs"></i> Configuración General</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="accion" value="actualizar_configuracion">
                            
                            <div class="form-group">
                                <label for="nombre_sistema">Nombre del Sistema</label>
                                <input type="text" id="nombre_sistema" name="nombre_sistema" value="<?php echo htmlspecialchars($config['nombre_sistema'] ?? 'Alma Viajera'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email_contacto">Email de Contacto</label>
                                <input type="email" id="email_contacto" name="email_contacto" value="<?php echo htmlspecialchars($config['email_contacto'] ?? 'admin@almaviajera.com'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono_contacto">Teléfono de Contacto</label>
                                <input type="text" id="telefono_contacto" name="telefono_contacto" value="<?php echo htmlspecialchars($config['telefono_contacto'] ?? '+57 123 456 7890'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="limite_usuarios">Límite de Usuarios</label>
                                <input type="number" id="limite_usuarios" name="limite_usuarios" min="1" max="1000" value="<?php echo $config['limite_usuarios'] ?? '100'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="color_principal">Color Principal</label>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="color-preview" id="colorPreview" style="background-color: <?php echo $config['color_principal'] ?? '#0d6efd'; ?>;"></span>
                                    <input type="color" id="color_principal" name="color_principal" value="<?php echo $config['color_principal'] ?? '#0d6efd'; ?>" style="width: 100px; padding: 0; height: 40px;">
                                    <input type="text" id="color_principal_text" value="<?php echo $config['color_principal'] ?? '#0d6efd'; ?>" style="flex: 1;" readonly>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="mantenimiento" name="mantenimiento" <?php echo ($config['mantenimiento'] ?? 'false') === 'true' ? 'checked' : ''; ?>>
                                    <label for="mantenimiento">Modo Mantenimiento</label>
                                </div>
                                <small style="color: #666;">Cuando está activado, solo los administradores pueden acceder al sistema.</small>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="notificaciones_email" name="notificaciones_email" <?php echo ($config['notificaciones_email'] ?? 'true') === 'true' ? 'checked' : ''; ?>>
                                    <label for="notificaciones_email">Enviar notificaciones por email</label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i> Guardar Configuración
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-exclamation-triangle"></i> Operaciones Peligrosas</h2>
                        <div class="warning">
                            <h4><i class="fas fa-radiation"></i> Resetear Sistema</h4>
                            <p>Esta operación eliminará todos los usuarios (excepto admin), hoteles, sitios turísticos, transportes, eventos, reseñas, logs y restaurará la configuración a valores por defecto.</p>
                            
                            <form method="POST" action="" onsubmit="return confirm('⚠️ ¿ESTÁ ABSOLUTAMENTE SEGURO?\n\nEsta acción eliminará todos los datos del sistema.\n\nEsta acción NO se puede deshacer.')">
                                <input type="hidden" name="accion" value="resetear_sistema">
                                <div class="form-group">
                                    <label for="confirmar_reset">Escribe "RESETEAR" para confirmar:</label>
                                    <input type="text" id="confirmar_reset" name="confirmar_reset" placeholder="RESETEAR" style="border-color: #dc3545;">
                                </div>
                                
                                <button type="submit" class="btn-danger">
                                    <i class="fas fa-bomb"></i> Resetear Sistema
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Sección: Logs del Sistema -->
                <div id="logs" class="seccion-content <?php echo $seccion_actual == 'logs' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-history"></i> Registros de Actividad (<?php echo count($logs); ?>)</h2>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <div>
                                <button onclick="exportarLogs()" class="btn-primary btn-sm">
                                    <i class="fas fa-download"></i> Exportar Logs
                                </button>
                            </div>
                            <div>
                                <input type="text" id="buscarLogs" placeholder="Buscar en logs..." style="padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
                            </div>
                        </div>
                        
                        <div class="table-container">
                            <table class="logs-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                        <th>Acción</th>
                                        <th>IP</th>
                                        <th class="actions-column"></th>
                                    </tr>
                                </thead>
                                <tbody id="logsBody">
                                    <?php foreach ($logs as $log): ?>
                                        <tr class="log-row">
                                            <td style="display: none;"><?php echo $log['id']; ?></td>
                                            <td><?php echo date('d/m/Y H:i:s', strtotime($log['fecha'])); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($log['usuario_nombre'] ?? 'Usuario#' . $log['usuario_id']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge" style="background: #6c757d; color: white;">
                                                    <?php echo htmlspecialchars($log['accion']); ?>
                                                </span>
                                            </td>
                                            <td><code><?php echo $log['ip'] ?? '127.0.0.1'; ?></code></td>
                                            <td class="actions-column">
                                                <div class="action-menu-container">
                                                    <button class="action-menu-button" onclick="toggleActionMenu(this, event)">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-menu-dropdown">
                                                        <button class="action-menu-item edit" onclick="event.stopPropagation(); verDetalleLog(<?php echo htmlspecialchars(json_encode($log)); ?>); cerrarTodosMenus()">
                                                            <i class="fas fa-eye"></i> Ver Detalle
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if (empty($logs)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-info-circle" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay registros de actividad</h3>
                                <p>Los logs aparecerán aquí cuando se realicen acciones en el sistema.</p>
                            </div>
                        <?php endif; ?>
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
            
            // Hoteles
            const buscarHoteles = document.getElementById('buscarHoteles');
            if (buscarHoteles) {
                buscarHoteles.addEventListener('input', function() {
                    const termino = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#hotelesBody .hotel-row');
                    
                    rows.forEach(row => {
                        const texto = row.textContent.toLowerCase();
                        row.style.display = texto.includes(termino) ? '' : 'none';
                    });
                });
            }
            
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
    </script>
</body>
</html>