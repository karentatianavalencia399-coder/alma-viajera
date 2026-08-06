<?php
session_start();

// Verificar si el usuario está autenticado y es administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$usuarios_file = 'usuarios.json';
$logs_file = 'logs_admin.json';
$config_file = 'config_admin.json';
$hoteles_file = 'hoteles.json';
$sitios_file = 'sitios.json';
$transportes_file = 'transportes.json'; // Nuevo archivo para transportes
$eventos_file = 'eventos.json'; // Nuevo archivo para eventos

// Cargar datos
function cargarDatos($archivo, $default = []) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true);
    }
    return $default;
}

function guardarDatos($archivo, $datos) {
    file_put_contents($archivo, json_encode($datos, JSON_PRETTY_PRINT));
    return true;
}

// Inicializar archivos si no existen
if (!file_exists($logs_file)) {
    $logs_default = [
        [
            'id' => 1,
            'usuario' => 'admin',
            'accion' => 'Inicio de sesión',
            'detalles' => 'Administrador inició sesión en el sistema',
            'fecha' => date('Y-m-d H:i:s'),
            'ip' => '127.0.0.1'
        ]
    ];
    guardarDatos($logs_file, $logs_default);
}

if (!file_exists($config_file)) {
    $config_default = [
        'nombre_sistema' => 'Alma Viajera',
        'email_contacto' => 'admin@almaviajera.com',
        'telefono_contacto' => '+57 123 456 7890',
        'limite_usuarios' => 100,
        'mantenimiento' => false,
        'logo' => 'logo.png',
        'color_principal' => '#0d6efd',
        'notificaciones_email' => true
    ];
    guardarDatos($config_file, $config_default);
}

// Inicializar archivo de hoteles si no existe
if (!file_exists($hoteles_file)) {
    $hoteles_default = [
        [
            'id' => 1,
            'nombre' => 'Hotel Ejemplo',
            'direccion' => 'Calle Principal 123',
            'ciudad' => 'Ciudad Ejemplo',
            'pais' => 'País Ejemplo',
            'telefono' => '+57 123 456 789',
            'email' => 'hotel@ejemplo.com',
            'categoria' => 5,
            'habitaciones' => 50,
            'descripcion' => 'Un hotel de ejemplo para mostrar la funcionalidad',
            'servicios' => ['WiFi', 'Piscina', 'Restaurante', 'Gimnasio'],
            'imagen' => 'hotel_default.jpg',
            'activo' => true,
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ];
    guardarDatos($hoteles_file, $hoteles_default);
}

// Inicializar archivo de sitios turísticos si no existe
if (!file_exists($sitios_file)) {
    $sitios_default = [
        [
            'id' => 1,
            'nombre' => 'Peñalisa',
            'descripcion' => 'Balneario con piscinas, toboganes y áreas verdes para disfrutar en familia.',
            'categoria' => 'Balneario',
            'horario' => '9:00 AM - 6:00 PM',
            'precio_entrada' => 15000,
            'ubicacion' => 'Vía al Balneario',
            'actividades' => ['Natación', 'Toboganes', 'Zonas de descanso', 'Restaurante'],
            'calificacion' => 4.7,
            'imagen' => 'penalisa.jpg',
            'recomendado' => true,
            'activo' => true,
            'fecha_registro' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'nombre' => 'Malecón Turístico',
            'descripcion' => 'Paseo peatonal a orillas del río Magdalena, ideal para caminar y disfrutar.',
            'categoria' => 'Paseo Peatonal',
            'horario' => '24 horas',
            'precio_entrada' => 0,
            'ubicacion' => 'Ribera del Río',
            'actividades' => ['Caminatas', 'Ciclismo', 'Fotografía', 'Atardeceres'],
            'calificacion' => 4.9,
            'imagen' => 'malecon.jpg',
            'recomendado' => true,
            'activo' => true,
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ];
    guardarDatos($sitios_file, $sitios_default);
}

// Inicializar archivo de transportes si no existe
if (!file_exists($transportes_file)) {
    $transportes_default = [
        [
            'id' => 1,
            'nombre' => 'Transportes Rápido',
            'tipo' => 'Taxi',
            'descripcion' => 'Servicio de taxi ejecutivo 24/7',
            'telefono' => '+57 311 234 5678',
            'email' => 'contacto@transportesrapido.com',
            'tarifa' => 5000,
            'tipo_tarifa' => 'por km', // por km, por hora, por viaje
            'ciudad' => 'Honda',
            'destinos' => ['Terminal', 'Centro', 'Malecón', 'Peñalisa'],
            'horario' => '24 horas',
            'disponible' => true,
            'imagen' => 'taxi_default.jpg',
            'fecha_registro' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'nombre' => 'Agencia de Viajes Honda',
            'tipo' => 'Bus Turístico',
            'descripcion' => 'Recorridos turísticos por los principales atractivos de Honda',
            'telefono' => '+57 312 345 6789',
            'email' => 'info@agenciaviajes.com',
            'tarifa' => 35000,
            'tipo_tarifa' => 'por persona',
            'ciudad' => 'Honda',
            'destinos' => ['Centro Histórico', 'Puente Navarro', 'Catedral', 'Malecón'],
            'horario' => '8:00 AM - 6:00 PM',
            'disponible' => true,
            'imagen' => 'bus_default.jpg',
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ];
    guardarDatos($transportes_file, $transportes_default);
}

// Inicializar archivo de eventos si no existe
if (!file_exists($eventos_file)) {
    $eventos_default = [
        [
            'id' => 1,
            'nombre' => 'Festival del Río',
            'descripcion' => 'Celebración anual con música, baile y gastronomía a orillas del río Magdalena',
            'tipo' => 'Festival',
            'fecha_inicio' => '2024-06-15',
            'fecha_fin' => '2024-06-17',
            'hora' => '10:00 AM - 10:00 PM',
            'lugar' => 'Malecón Turístico',
            'direccion' => 'Ribera del Río Magdalena',
            'ciudad' => 'Honda',
            'precio_entrada' => 15000,
            'capacidad' => 5000,
            'organizador' => 'Alcaldía de Honda',
            'contacto' => '+57 315 123 4567',
            'artistas' => ['Grupo Vallenato', 'Orquesta Tropical', 'Artistas Locales'],
            'actividades' => ['Conciertos', 'Gastronomía', 'Artesanías', 'Juegos tradicionales'],
            'recomendado' => true,
            'activo' => true,
            'imagen' => 'festival_default.jpg',
            'fecha_registro' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'nombre' => 'Feria Artesanal',
            'descripcion' => 'Exposición y venta de artesanías típicas de la región',
            'tipo' => 'Feria',
            'fecha_inicio' => '2024-07-20',
            'fecha_fin' => '2024-07-25',
            'hora' => '9:00 AM - 7:00 PM',
            'lugar' => 'Plaza de Mercado',
            'direccion' => 'Calle 12 #3-45',
            'ciudad' => 'Honda',
            'precio_entrada' => 0,
            'capacidad' => 2000,
            'organizador' => 'Cámara de Comercio',
            'contacto' => '+57 314 987 6543',
            'artistas' => [],
            'actividades' => ['Exposición artesanal', 'Talleres', 'Muestra gastronómica'],
            'recomendado' => false,
            'activo' => true,
            'imagen' => 'feria_default.jpg',
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ];
    guardarDatos($eventos_file, $eventos_default);
}

$usuarios = cargarDatos($usuarios_file);
$logs = cargarDatos($logs_file);
$config = cargarDatos($config_file);
$hoteles = cargarDatos($hoteles_file);
$sitios = cargarDatos($sitios_file);
$transportes = cargarDatos($transportes_file); // Cargar transportes
$eventos = cargarDatos($eventos_file); // Cargar eventos
$seccion_actual = $_GET['seccion'] ?? 'dashboard';
$mensaje = '';
$tipoMensaje = '';

// Función para agregar logs
function agregarLog($usuario, $accion, $detalles = '') {
    global $logs_file;
    $logs = cargarDatos($logs_file);
    
    $nuevo_log = [
        'id' => count($logs) + 1,
        'usuario' => $usuario,
        'accion' => $accion,
        'detalles' => $detalles,
        'fecha' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
    ];
    
    $logs[] = $nuevo_log;
    guardarDatos($logs_file, $logs);
    return $nuevo_log;
}

// Procesar acciones según la sección
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accion'])) {
        if ($_POST['accion'] == 'crear_usuario') {
            // Código existente para crear usuario
            $nuevo_usuario = trim($_POST['nuevo_usuario'] ?? '');
            $nuevo_password = trim($_POST['nuevo_password'] ?? '');
            $nombre_completo = trim($_POST['nombre_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $rol = trim($_POST['rol'] ?? 'usuario');
            
            if (empty($nuevo_usuario) || empty($nuevo_password) || empty($nombre_completo)) {
                $mensaje = 'Todos los campos obligatorios deben ser completados';
                $tipoMensaje = 'error';
            } elseif (isset($usuarios[$nuevo_usuario])) {
                $mensaje = 'El nombre de usuario ya está en uso';
                $tipoMensaje = 'error';
            } else {
                $nuevo_usuario_data = [
                    'password' => $nuevo_password,
                    'nombre' => $nombre_completo,
                    'rol' => $rol,
                    'email' => $email,
                    'fecha_registro' => date('Y-m-d H:i:s')
                ];
                
                $usuarios[$nuevo_usuario] = $nuevo_usuario_data;
                guardarDatos($usuarios_file, $usuarios);
                $mensaje = 'Usuario creado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Crear usuario', "Usuario creado: $nuevo_usuario ($rol)");
            }
            
        } elseif ($_POST['accion'] == 'eliminar_usuario') {
            $usuario_a_eliminar = $_POST['usuario_a_eliminar'] ?? '';
            
            if ($usuario_a_eliminar === 'admin') {
                $mensaje = 'No se puede eliminar el usuario administrador principal';
                $tipoMensaje = 'error';
            } elseif (isset($usuarios[$usuario_a_eliminar])) {
                $nombre_usuario = $usuarios[$usuario_a_eliminar]['nombre'];
                unset($usuarios[$usuario_a_eliminar]);
                guardarDatos($usuarios_file, $usuarios);
                $mensaje = 'Usuario eliminado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Eliminar usuario', "Usuario eliminado: $usuario_a_eliminar ($nombre_usuario)");
            } else {
                $mensaje = 'Usuario no encontrado';
                $tipoMensaje = 'error';
            }
            
        } elseif ($_POST['accion'] == 'actualizar_configuracion') {
            $config['nombre_sistema'] = trim($_POST['nombre_sistema'] ?? $config['nombre_sistema']);
            $config['email_contacto'] = trim($_POST['email_contacto'] ?? $config['email_contacto']);
            $config['telefono_contacto'] = trim($_POST['telefono_contacto'] ?? $config['telefono_contacto']);
            $config['limite_usuarios'] = intval($_POST['limite_usuarios'] ?? $config['limite_usuarios']);
            $config['mantenimiento'] = isset($_POST['mantenimiento']);
            $config['color_principal'] = trim($_POST['color_principal'] ?? $config['color_principal']);
            $config['notificaciones_email'] = isset($_POST['notificaciones_email']);
            
            guardarDatos($config_file, $config);
            $mensaje = 'Configuración actualizada exitosamente';
            $tipoMensaje = 'success';
            agregarLog($_SESSION['usuario'], 'Actualizar configuración', 'Configuración del sistema actualizada');
            
        } elseif ($_POST['accion'] == 'resetear_sistema') {
            if (isset($_POST['confirmar_reset']) && $_POST['confirmar_reset'] === 'RESETEAR') {
                // Crear backup antes de resetear
                $backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.json';
                $backup_data = [
                    'usuarios' => $usuarios,
                    'logs' => $logs,
                    'config' => $config,
                    'hoteles' => $hoteles,
                    'sitios' => $sitios,
                    'transportes' => $transportes,
                    'eventos' => $eventos,
                    'fecha_backup' => date('Y-m-d H:i:s')
                ];
                file_put_contents($backup_file, json_encode($backup_data, JSON_PRETTY_PRINT));
                
                // Resetear sistema
                $usuarios = [
                    'admin' => $usuarios['admin']
                ];
                $logs = [];
                $config = [
                    'nombre_sistema' => 'Alma Viajera',
                    'email_contacto' => 'admin@almaviajera.com',
                    'telefono_contacto' => '+57 123 456 7890',
                    'limite_usuarios' => 100,
                    'mantenimiento' => false,
                    'logo' => 'logo.png',
                    'color_principal' => '#0d6efd',
                    'notificaciones_email' => true
                ];
                $hoteles = [];
                $sitios = [];
                $transportes = [];
                $eventos = [];
                
                guardarDatos($usuarios_file, $usuarios);
                guardarDatos($logs_file, $logs);
                guardarDatos($config_file, $config);
                guardarDatos($hoteles_file, $hoteles);
                guardarDatos($sitios_file, $sitios);
                guardarDatos($transportes_file, $transportes);
                guardarDatos($eventos_file, $eventos);
                
                $mensaje = 'Sistema reseteado exitosamente. Backup guardado como: ' . $backup_file;
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Resetear sistema', 'Sistema reseteado a valores por defecto');
            } else {
                $mensaje = 'Debes escribir "RESETEAR" para confirmar';
                $tipoMensaje = 'error';
            }
            
        } elseif ($_POST['accion'] == 'crear_hotel') {
            // Código existente para crear hotel
            $nombre = trim($_POST['nombre'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $ciudad = trim($_POST['ciudad'] ?? '');
            $pais = trim($_POST['pais'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $categoria = intval($_POST['categoria'] ?? 3);
            $habitaciones = intval($_POST['habitaciones'] ?? 10);
            $descripcion = trim($_POST['descripcion'] ?? '');
            $servicios = isset($_POST['servicios']) ? explode(',', $_POST['servicios']) : [];
            
            if (empty($nombre) || empty($direccion) || empty($ciudad)) {
                $mensaje = 'Los campos nombre, dirección y ciudad son obligatorios';
                $tipoMensaje = 'error';
            } else {
                $nuevo_id = 1;
                if (!empty($hoteles)) {
                    $nuevo_id = max(array_column($hoteles, 'id')) + 1;
                }
                
                $nuevo_hotel = [
                    'id' => $nuevo_id,
                    'nombre' => $nombre,
                    'direccion' => $direccion,
                    'ciudad' => $ciudad,
                    'pais' => $pais,
                    'telefono' => $telefono,
                    'email' => $email,
                    'categoria' => $categoria,
                    'habitaciones' => $habitaciones,
                    'descripcion' => $descripcion,
                    'servicios' => $servicios,
                    'imagen' => 'hotel_default.jpg',
                    'activo' => isset($_POST['activo']),
                    'fecha_registro' => date('Y-m-d H:i:s')
                ];
                
                $hoteles[] = $nuevo_hotel;
                guardarDatos($hoteles_file, $hoteles);
                $mensaje = 'Hotel creado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Crear hotel', "Hotel creado: $nombre");
            }
            
        } elseif ($_POST['accion'] == 'editar_hotel') {
            // Código existente para editar hotel
            $hotel_id = intval($_POST['hotel_id'] ?? 0);
            
            foreach ($hoteles as &$hotel) {
                if ($hotel['id'] == $hotel_id) {
                    $hotel['nombre'] = trim($_POST['nombre'] ?? $hotel['nombre']);
                    $hotel['direccion'] = trim($_POST['direccion'] ?? $hotel['direccion']);
                    $hotel['ciudad'] = trim($_POST['ciudad'] ?? $hotel['ciudad']);
                    $hotel['pais'] = trim($_POST['pais'] ?? $hotel['pais']);
                    $hotel['telefono'] = trim($_POST['telefono'] ?? $hotel['telefono']);
                    $hotel['email'] = trim($_POST['email'] ?? $hotel['email']);
                    $hotel['categoria'] = intval($_POST['categoria'] ?? $hotel['categoria']);
                    $hotel['habitaciones'] = intval($_POST['habitaciones'] ?? $hotel['habitaciones']);
                    $hotel['descripcion'] = trim($_POST['descripcion'] ?? $hotel['descripcion']);
                    $hotel['servicios'] = isset($_POST['servicios']) ? explode(',', $_POST['servicios']) : $hotel['servicios'];
                    $hotel['activo'] = isset($_POST['activo']);
                    
                    guardarDatos($hoteles_file, $hoteles);
                    $mensaje = 'Hotel actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Editar hotel', "Hotel editado: {$hotel['nombre']}");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'eliminar_hotel') {
            // Código existente para eliminar hotel
            $hotel_id = intval($_POST['hotel_id'] ?? 0);
            
            foreach ($hoteles as $key => $hotel) {
                if ($hotel['id'] == $hotel_id) {
                    $nombre_hotel = $hotel['nombre'];
                    unset($hoteles[$key]);
                    $hoteles = array_values($hoteles);
                    guardarDatos($hoteles_file, $hoteles);
                    $mensaje = 'Hotel eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Eliminar hotel', "Hotel eliminado: $nombre_hotel");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'crear_sitio') {
            // Crear nuevo sitio turístico
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $categoria = trim($_POST['categoria'] ?? '');
            $horario = trim($_POST['horario'] ?? '');
            $precio_entrada = intval($_POST['precio_entrada'] ?? 0);
            $ubicacion = trim($_POST['ubicacion'] ?? '');
            $actividades = isset($_POST['actividades']) ? explode(',', $_POST['actividades']) : [];
            $calificacion = floatval($_POST['calificacion'] ?? 4.0);
            
            if (empty($nombre) || empty($descripcion) || empty($categoria) || empty($ubicacion)) {
                $mensaje = 'Los campos nombre, descripción, categoría y ubicación son obligatorios';
                $tipoMensaje = 'error';
            } else {
                $nuevo_id = 1;
                if (!empty($sitios)) {
                    $nuevo_id = max(array_column($sitios, 'id')) + 1;
                }
                
                $nuevo_sitio = [
                    'id' => $nuevo_id,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'categoria' => $categoria,
                    'horario' => $horario,
                    'precio_entrada' => $precio_entrada,
                    'ubicacion' => $ubicacion,
                    'actividades' => $actividades,
                    'calificacion' => $calificacion,
                    'imagen' => 'sitio_default.jpg',
                    'recomendado' => isset($_POST['recomendado']),
                    'activo' => isset($_POST['activo']),
                    'fecha_registro' => date('Y-m-d H:i:s')
                ];
                
                $sitios[] = $nuevo_sitio;
                guardarDatos($sitios_file, $sitios);
                $mensaje = 'Sitio turístico creado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Crear sitio', "Sitio creado: $nombre");
            }
            
        } elseif ($_POST['accion'] == 'editar_sitio') {
            // Editar sitio existente
            $sitio_id = intval($_POST['sitio_id'] ?? 0);
            
            foreach ($sitios as &$sitio) {
                if ($sitio['id'] == $sitio_id) {
                    $sitio['nombre'] = trim($_POST['nombre'] ?? $sitio['nombre']);
                    $sitio['descripcion'] = trim($_POST['descripcion'] ?? $sitio['descripcion']);
                    $sitio['categoria'] = trim($_POST['categoria'] ?? $sitio['categoria']);
                    $sitio['horario'] = trim($_POST['horario'] ?? $sitio['horario']);
                    $sitio['precio_entrada'] = intval($_POST['precio_entrada'] ?? $sitio['precio_entrada']);
                    $sitio['ubicacion'] = trim($_POST['ubicacion'] ?? $sitio['ubicacion']);
                    $sitio['actividades'] = isset($_POST['actividades']) ? explode(',', $_POST['actividades']) : $sitio['actividades'];
                    $sitio['calificacion'] = floatval($_POST['calificacion'] ?? $sitio['calificacion']);
                    $sitio['recomendado'] = isset($_POST['recomendado']);
                    $sitio['activo'] = isset($_POST['activo']);
                    
                    guardarDatos($sitios_file, $sitios);
                    $mensaje = 'Sitio turístico actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Editar sitio', "Sitio editado: {$sitio['nombre']}");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'eliminar_sitio') {
            // Eliminar sitio
            $sitio_id = intval($_POST['sitio_id'] ?? 0);
            
            foreach ($sitios as $key => $sitio) {
                if ($sitio['id'] == $sitio_id) {
                    $nombre_sitio = $sitio['nombre'];
                    unset($sitios[$key]);
                    $sitios = array_values($sitios);
                    guardarDatos($sitios_file, $sitios);
                    $mensaje = 'Sitio turístico eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Eliminar sitio', "Sitio eliminado: $nombre_sitio");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'crear_transporte') {
            // Crear nuevo transporte
            $nombre = trim($_POST['nombre'] ?? '');
            $tipo = trim($_POST['tipo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $tarifa = intval($_POST['tarifa'] ?? 0);
            $tipo_tarifa = trim($_POST['tipo_tarifa'] ?? '');
            $ciudad = trim($_POST['ciudad'] ?? '');
            $destinos = isset($_POST['destinos']) ? explode(',', $_POST['destinos']) : [];
            $horario = trim($_POST['horario'] ?? '');
            
            if (empty($nombre) || empty($tipo) || empty($ciudad)) {
                $mensaje = 'Los campos nombre, tipo y ciudad son obligatorios';
                $tipoMensaje = 'error';
            } else {
                $nuevo_id = 1;
                if (!empty($transportes)) {
                    $nuevo_id = max(array_column($transportes, 'id')) + 1;
                }
                
                $nuevo_transporte = [
                    'id' => $nuevo_id,
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'descripcion' => $descripcion,
                    'telefono' => $telefono,
                    'email' => $email,
                    'tarifa' => $tarifa,
                    'tipo_tarifa' => $tipo_tarifa,
                    'ciudad' => $ciudad,
                    'destinos' => $destinos,
                    'horario' => $horario,
                    'disponible' => isset($_POST['disponible']),
                    'imagen' => 'transporte_default.jpg',
                    'fecha_registro' => date('Y-m-d H:i:s')
                ];
                
                $transportes[] = $nuevo_transporte;
                guardarDatos($transportes_file, $transportes);
                $mensaje = 'Transporte creado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Crear transporte', "Transporte creado: $nombre ($tipo)");
            }
            
        } elseif ($_POST['accion'] == 'editar_transporte') {
            // Editar transporte existente
            $transporte_id = intval($_POST['transporte_id'] ?? 0);
            
            foreach ($transportes as &$transporte) {
                if ($transporte['id'] == $transporte_id) {
                    $transporte['nombre'] = trim($_POST['nombre'] ?? $transporte['nombre']);
                    $transporte['tipo'] = trim($_POST['tipo'] ?? $transporte['tipo']);
                    $transporte['descripcion'] = trim($_POST['descripcion'] ?? $transporte['descripcion']);
                    $transporte['telefono'] = trim($_POST['telefono'] ?? $transporte['telefono']);
                    $transporte['email'] = trim($_POST['email'] ?? $transporte['email']);
                    $transporte['tarifa'] = intval($_POST['tarifa'] ?? $transporte['tarifa']);
                    $transporte['tipo_tarifa'] = trim($_POST['tipo_tarifa'] ?? $transporte['tipo_tarifa']);
                    $transporte['ciudad'] = trim($_POST['ciudad'] ?? $transporte['ciudad']);
                    $transporte['destinos'] = isset($_POST['destinos']) ? explode(',', $_POST['destinos']) : $transporte['destinos'];
                    $transporte['horario'] = trim($_POST['horario'] ?? $transporte['horario']);
                    $transporte['disponible'] = isset($_POST['disponible']);
                    
                    guardarDatos($transportes_file, $transportes);
                    $mensaje = 'Transporte actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Editar transporte', "Transporte editado: {$transporte['nombre']}");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'eliminar_transporte') {
            // Eliminar transporte
            $transporte_id = intval($_POST['transporte_id'] ?? 0);
            
            foreach ($transportes as $key => $transporte) {
                if ($transporte['id'] == $transporte_id) {
                    $nombre_transporte = $transporte['nombre'];
                    unset($transportes[$key]);
                    $transportes = array_values($transportes);
                    guardarDatos($transportes_file, $transportes);
                    $mensaje = 'Transporte eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Eliminar transporte', "Transporte eliminado: $nombre_transporte");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'crear_evento') {
            // Crear nuevo evento
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $tipo = trim($_POST['tipo'] ?? '');
            $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
            $fecha_fin = trim($_POST['fecha_fin'] ?? '');
            $hora = trim($_POST['hora'] ?? '');
            $lugar = trim($_POST['lugar'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $ciudad = trim($_POST['ciudad'] ?? '');
            $precio_entrada = intval($_POST['precio_entrada'] ?? 0);
            $capacidad = intval($_POST['capacidad'] ?? 0);
            $organizador = trim($_POST['organizador'] ?? '');
            $contacto = trim($_POST['contacto'] ?? '');
            $artistas = isset($_POST['artistas']) ? explode(',', $_POST['artistas']) : [];
            $actividades = isset($_POST['actividades']) ? explode(',', $_POST['actividades']) : [];
            
            if (empty($nombre) || empty($descripcion) || empty($tipo) || empty($fecha_inicio) || empty($lugar) || empty($ciudad)) {
                $mensaje = 'Los campos nombre, descripción, tipo, fecha inicio, lugar y ciudad son obligatorios';
                $tipoMensaje = 'error';
            } else {
                $nuevo_id = 1;
                if (!empty($eventos)) {
                    $nuevo_id = max(array_column($eventos, 'id')) + 1;
                }
                
                $nuevo_evento = [
                    'id' => $nuevo_id,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'tipo' => $tipo,
                    'fecha_inicio' => $fecha_inicio,
                    'fecha_fin' => $fecha_fin,
                    'hora' => $hora,
                    'lugar' => $lugar,
                    'direccion' => $direccion,
                    'ciudad' => $ciudad,
                    'precio_entrada' => $precio_entrada,
                    'capacidad' => $capacidad,
                    'organizador' => $organizador,
                    'contacto' => $contacto,
                    'artistas' => $artistas,
                    'actividades' => $actividades,
                    'recomendado' => isset($_POST['recomendado']),
                    'activo' => isset($_POST['activo']),
                    'imagen' => 'evento_default.jpg',
                    'fecha_registro' => date('Y-m-d H:i:s')
                ];
                
                $eventos[] = $nuevo_evento;
                guardarDatos($eventos_file, $eventos);
                $mensaje = 'Evento creado exitosamente';
                $tipoMensaje = 'success';
                agregarLog($_SESSION['usuario'], 'Crear evento', "Evento creado: $nombre");
            }
            
        } elseif ($_POST['accion'] == 'editar_evento') {
            // Editar evento existente
            $evento_id = intval($_POST['evento_id'] ?? 0);
            
            foreach ($eventos as &$evento) {
                if ($evento['id'] == $evento_id) {
                    $evento['nombre'] = trim($_POST['nombre'] ?? $evento['nombre']);
                    $evento['descripcion'] = trim($_POST['descripcion'] ?? $evento['descripcion']);
                    $evento['tipo'] = trim($_POST['tipo'] ?? $evento['tipo']);
                    $evento['fecha_inicio'] = trim($_POST['fecha_inicio'] ?? $evento['fecha_inicio']);
                    $evento['fecha_fin'] = trim($_POST['fecha_fin'] ?? $evento['fecha_fin']);
                    $evento['hora'] = trim($_POST['hora'] ?? $evento['hora']);
                    $evento['lugar'] = trim($_POST['lugar'] ?? $evento['lugar']);
                    $evento['direccion'] = trim($_POST['direccion'] ?? $evento['direccion']);
                    $evento['ciudad'] = trim($_POST['ciudad'] ?? $evento['ciudad']);
                    $evento['precio_entrada'] = intval($_POST['precio_entrada'] ?? $evento['precio_entrada']);
                    $evento['capacidad'] = intval($_POST['capacidad'] ?? $evento['capacidad']);
                    $evento['organizador'] = trim($_POST['organizador'] ?? $evento['organizador']);
                    $evento['contacto'] = trim($_POST['contacto'] ?? $evento['contacto']);
                    $evento['artistas'] = isset($_POST['artistas']) ? explode(',', $_POST['artistas']) : $evento['artistas'];
                    $evento['actividades'] = isset($_POST['actividades']) ? explode(',', $_POST['actividades']) : $evento['actividades'];
                    $evento['recomendado'] = isset($_POST['recomendado']);
                    $evento['activo'] = isset($_POST['activo']);
                    
                    guardarDatos($eventos_file, $eventos);
                    $mensaje = 'Evento actualizado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Editar evento', "Evento editado: {$evento['nombre']}");
                    break;
                }
            }
            
        } elseif ($_POST['accion'] == 'eliminar_evento') {
            // Eliminar evento
            $evento_id = intval($_POST['evento_id'] ?? 0);
            
            foreach ($eventos as $key => $evento) {
                if ($evento['id'] == $evento_id) {
                    $nombre_evento = $evento['nombre'];
                    unset($eventos[$key]);
                    $eventos = array_values($eventos);
                    guardarDatos($eventos_file, $eventos);
                    $mensaje = 'Evento eliminado exitosamente';
                    $tipoMensaje = 'success';
                    agregarLog($_SESSION['usuario'], 'Eliminar evento', "Evento eliminado: $nombre_evento");
                    break;
                }
            }
        }
    }
}

// Cerrar sesión
if (isset($_GET['logout'])) {
    agregarLog($_SESSION['usuario'], 'Cerrar sesión', 'Administrador cerró sesión');
    session_destroy();
    header('Location: index.php');
    exit();
}

// Generar estadísticas para el dashboard
$total_usuarios = count($usuarios);
$total_hoteles = count($hoteles);
$total_sitios = count($sitios);
$total_transportes = count($transportes);
$total_eventos = count($eventos);
$total_logs = count($logs);
$habitaciones_totales = array_sum(array_column($hoteles, 'habitaciones'));

$hoteles_activos = count(array_filter($hoteles, fn($h) => $h['activo'] ?? false));
$sitios_activos = count(array_filter($sitios, fn($s) => $s['activo'] ?? false));
$sitios_recomendados = count(array_filter($sitios, fn($s) => $s['recomendado'] ?? false));
$transportes_disponibles = count(array_filter($transportes, fn($t) => $t['disponible'] ?? false));
$eventos_activos = count(array_filter($eventos, fn($e) => $e['activo'] ?? false));
$eventos_recomendados = count(array_filter($eventos, fn($e) => $e['recomendado'] ?? false));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - <?php echo $config['nombre_sistema']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .admin-header {
            background: linear-gradient(135deg, <?php echo $config['color_principal']; ?> 0%, #0b5ed7 100%);
            color: white;
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-header h1 {
            font-size: 2.5rem;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: <?php echo $config['color_principal']; ?>;
            font-size: 24px;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
            padding: 10px 25px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: white;
            color: <?php echo $config['color_principal']; ?>;
        }
        
        .admin-content {
            padding: 40px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            min-height: 800px;
        }
        
        .admin-sidebar {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            height: fit-content;
        }
        
        .admin-menu {
            list-style: none;
        }
        
        .admin-menu li {
            margin-bottom: 15px;
        }
        
        .admin-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .admin-menu a:hover {
            background: <?php echo $config['color_principal']; ?>;
            color: white;
            border-color: <?php echo $config['color_principal']; ?>;
        }
        
        .admin-menu a.active {
            background: <?php echo $config['color_principal']; ?>;
            color: white;
            border-color: <?php echo $config['color_principal']; ?>;
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }
        
        .admin-menu i {
            width: 20px;
            text-align: center;
        }
        
        .admin-main {
            flex: 1;
        }
        
        .seccion-content {
            display: none;
        }
        
        .seccion-content.active {
            display: block;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-info h3 {
            font-size: 2.5rem;
            margin-bottom: 5px;
        }
        
        .stat-info p {
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .admin-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .admin-section h2 {
            color: <?php echo $config['color_principal']; ?>;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: <?php echo $config['color_principal']; ?>;
            outline: none;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, <?php echo $config['color_principal']; ?> 0%, #0b5ed7 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #198754 0%, #157347 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(25, 135, 84, 0.3);
        }
        
        .btn-info {
            background: linear-gradient(135deg, #0dcaf0 0%, #0bb2d4 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-info:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(13, 202, 240, 0.3);
        }
        
        .users-table,
        .hoteles-table,
        .sitios-table,
        .transportes-table,
        .eventos-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .users-table th,
        .users-table td,
        .hoteles-table th,
        .hoteles-table td,
        .sitios-table th,
        .sitios-table td,
        .transportes-table th,
        .transportes-table td,
        .eventos-table th,
        .eventos-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .users-table th,
        .hoteles-table th,
        .sitios-table th,
        .transportes-table th,
        .eventos-table th {
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        .users-table tr:hover,
        .hoteles-table tr:hover,
        .sitios-table tr:hover,
        .transportes-table tr:hover,
        .eventos-table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        
        .badge-user {
            background: #20c997;
            color: white;
        }
        
        .badge-success {
            background: #198754;
            color: white;
        }
        
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        .badge-info {
            background: #0dcaf0;
            color: white;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
        }
        
        .success {
            background-color: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
        
        .error {
            background-color: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
        }
        
        .warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .info {
            background-color: #cff4fc;
            color: #055160;
            border: 1px solid #b6effb;
        }
        
        .estrellas {
            color: #ffc107;
            font-size: 1.1rem;
        }
        
        .servicios-tags,
        .actividades-tags,
        .destinos-tags,
        .artistas-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .servicio-tag,
        .actividad-tag,
        .destino-tag,
        .artista-tag {
            background: <?php echo $config['color_principal']; ?>;
            color: white;
            padding: 3px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .actividad-tag {
            background: #28a745;
        }
        
        .destino-tag {
            background: #fd7e14;
        }
        
        .artista-tag {
            background: #6f42c1;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #dc3545;
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 5px;
            display: inline-block;
            margin-right: 10px;
            vertical-align: middle;
            border: 1px solid #ddd;
        }
        
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .logs-table th,
        .logs-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        .logs-table th {
            background: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        
        .log-info {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .precio-gratis {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .tipo-transporte {
            display: inline-block;
            padding: 3px 10px;
            background: #6c757d;
            color: white;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        @media (max-width: 1024px) {
            .admin-content {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                order: 2;
            }
        }
        
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .users-table,
            .hoteles-table,
            .logs-table,
            .sitios-table,
            .transportes-table,
            .eventos-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>
                <i class="fas fa-user-shield"></i>
                Panel de Administración - <?php echo $config['nombre_sistema']; ?>
            </h1>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h3><?php echo htmlspecialchars($_SESSION['nombre']); ?></h3>
                    <p><?php echo htmlspecialchars($_SESSION['usuario']); ?> • <?php echo $_SESSION['rol']; ?></p>
                </div>
                <a href="?logout=1" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="admin-sidebar">
                <ul class="admin-menu">
                    <li><a href="?seccion=dashboard" class="<?php echo $seccion_actual == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="?seccion=hoteles" class="<?php echo $seccion_actual == 'hoteles' ? 'active' : ''; ?>"><i class="fas fa-hotel"></i> Gestión de Hoteles</a></li>
                    <li><a href="?seccion=sitios" class="<?php echo $seccion_actual == 'sitios' ? 'active' : ''; ?>"><i class="fas fa-map-marked-alt"></i> Gestión de Sitios</a></li>
                    <li><a href="?seccion=transportes" class="<?php echo $seccion_actual == 'transportes' ? 'active' : ''; ?>"><i class="fas fa-bus"></i> Gestión de Transportes</a></li>
                    <li><a href="?seccion=eventos" class="<?php echo $seccion_actual == 'eventos' ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Gestión de Eventos</a></li>
                    <li><a href="?seccion=usuarios" class="<?php echo $seccion_actual == 'usuarios' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Gestión de Usuarios</a></li>
                    <li><a href="?seccion=configuracion" class="<?php echo $seccion_actual == 'configuracion' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Configuración</a></li>
                    <li><a href="?seccion=logs" class="<?php echo $seccion_actual == 'logs' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Logs del Sistema</a></li>
                </ul>
            </div>
            
            <div class="admin-main">
                <?php if ($mensaje): ?>
                    <div class="message <?php echo $tipoMensaje; ?>">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Sección: Dashboard -->
                <div id="dashboard" class="seccion-content <?php echo $seccion_actual == 'dashboard' ? 'active' : ''; ?>">
                    <div class="stats-cards">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_usuarios; ?></h3>
                                <p>Usuarios Registrados</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-hotel"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_hoteles; ?></h3>
                                <p>Hoteles (<?php echo $hoteles_activos; ?> activos)</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-map-marked-alt"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_sitios; ?></h3>
                                <p>Sitios (<?php echo $sitios_activos; ?> activos)</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-bus"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_transportes; ?></h3>
                                <p>Transportes (<?php echo $transportes_disponibles; ?> disponibles)</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_eventos; ?></h3>
                                <p>Eventos (<?php echo $eventos_activos; ?> activos)</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $total_logs; ?></h3>
                                <p>Registros de Actividad</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-info-circle"></i> Resumen del Sistema</h2>
                        <p>Bienvenido al panel de administración de <?php echo $config['nombre_sistema']; ?>. Desde aquí puedes gestionar todos los aspectos del sistema.</p>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
                            <div class="info">
                                <h4><i class="fas fa-server"></i> Estado del Sistema</h4>
                                <p><strong>Modo Mantenimiento:</strong> <?php echo $config['mantenimiento'] ? 'ACTIVADO' : 'DESACTIVADO'; ?></p>
                                <p><strong>Límite de Usuarios:</strong> <?php echo $config['limite_usuarios']; ?></p>
                                <p><strong>Notificaciones:</strong> <?php echo $config['notificaciones_email'] ? 'ACTIVADAS' : 'DESACTIVADAS'; ?></p>
                            </div>
                            
                            <div class="info">
                                <h4><i class="fas fa-user-clock"></i> Actividad Reciente</h4>
                                <p><strong>Último acceso:</strong> <?php echo $_SESSION['ultimo_acceso'] ?? 'No disponible'; ?></p>
                                <p><strong>Tu IP:</strong> <?php echo $_SERVER['REMOTE_ADDR'] ?? 'No disponible'; ?></p>
                                <p><strong>Navegador:</strong> <?php echo $_SERVER['HTTP_USER_AGENT'] ?? 'No disponible'; ?></p>
                            </div>
                            
                            <div class="info">
                                <h4><i class="fas fa-chart-line"></i> Contenido Destacado</h4>
                                <p><strong>Hoteles Activos:</strong> <?php echo $hoteles_activos; ?></p>
                                <p><strong>Sitios Activos:</strong> <?php echo $sitios_activos; ?></p>
                                <p><strong>Sitios Recomendados:</strong> <?php echo $sitios_recomendados; ?></p>
                                <p><strong>Eventos Recomendados:</strong> <?php echo $eventos_recomendados; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Hoteles (existente) -->
                <div id="hoteles" class="seccion-content <?php echo $seccion_actual == 'hoteles' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Hotel</h2>
                        <form method="POST" action="" id="formHotel">
                            <input type="hidden" name="accion" value="crear_hotel">
                            
                            <div class="form-group">
                                <label for="nombre">Nombre del Hotel *</label>
                                <input type="text" id="nombre" name="nombre" required placeholder="Ej: Gran Hotel Paraíso">
                            </div>
                            
                            <div class="form-group">
                                <label for="direccion">Dirección *</label>
                                <input type="text" id="direccion" name="direccion" required placeholder="Calle, número, colonia">
                            </div>
                            
                            <div class="form-group">
                                <label for="ciudad">Ciudad *</label>
                                <input type="text" id="ciudad" name="ciudad" required placeholder="Ej: Ciudad de México">
                            </div>
                            
                            <div class="form-group">
                                <label for="pais">País</label>
                                <input type="text" id="pais" name="pais" placeholder="Ej: México">
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono">Teléfono</label>
                                <input type="text" id="telefono" name="telefono" placeholder="+52 55 1234 5678">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Correo Electrónico</label>
                                <input type="email" id="email" name="email" placeholder="contacto@hotel.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="categoria">Categoría (Estrellas)</label>
                                <select id="categoria" name="categoria">
                                    <option value="1">1 Estrella</option>
                                    <option value="2">2 Estrellas</option>
                                    <option value="3" selected>3 Estrellas</option>
                                    <option value="4">4 Estrellas</option>
                                    <option value="5">5 Estrellas</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="habitaciones">Número de Habitaciones</label>
                                <input type="number" id="habitaciones" name="habitaciones" min="1" max="1000" value="10">
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion">Descripción</label>
                                <textarea id="descripcion" name="descripcion" rows="4" placeholder="Describe las características del hotel..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="servicios">Servicios (separados por comas)</label>
                                <input type="text" id="servicios" name="servicios" placeholder="WiFi, Piscina, Restaurante, Gimnasio">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="activo" name="activo" checked>
                                    <label for="activo">Hotel Activo (visible para usuarios)</label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Hotel
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-hotel"></i> Hoteles Registrados (<?php echo count($hoteles); ?>)</h2>
                        
                        <table class="hoteles-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Ciudad</th>
                                    <th>Estrellas</th>
                                    <th>Habitaciones</th>
                                    <th>Estado</th>
                                    <th>Servicios</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hoteles as $hotel): ?>
                                    <tr>
                                        <td>#<?php echo $hotel['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($hotel['nombre']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($hotel['direccion']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($hotel['ciudad']); ?>, <?php echo htmlspecialchars($hotel['pais'] ?? ''); ?></td>
                                        <td>
                                            <span class="estrellas">
                                                <?php for ($i = 1; $i <= $hotel['categoria']; $i++): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php endfor; ?>
                                                <?php for ($i = $hotel['categoria'] + 1; $i <= 5; $i++): ?>
                                                    <i class="far fa-star"></i>
                                                <?php endfor; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $hotel['habitaciones']; ?></td>
                                        <td>
                                            <?php if ($hotel['activo']): ?>
                                                <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="servicios-tags">
                                                <?php 
                                                $servicios_mostrar = array_slice($hotel['servicios'] ?? [], 0, 3);
                                                foreach ($servicios_mostrar as $servicio): 
                                                ?>
                                                    <span class="servicio-tag"><?php echo htmlspecialchars($servicio); ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count($hotel['servicios'] ?? []) > 3): ?>
                                                    <span class="servicio-tag">+<?php echo count($hotel['servicios'] ?? []) - 3; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button onclick="editarHotel(<?php echo htmlspecialchars(json_encode($hotel)); ?>)" class="btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este hotel?');">
                                                    <input type="hidden" name="accion" value="eliminar_hotel">
                                                    <input type="hidden" name="hotel_id" value="<?php echo $hotel['id']; ?>">
                                                    <button type="submit" class="btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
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
                        <form method="POST" action="" id="formSitio">
                            <input type="hidden" name="accion" value="crear_sitio">
                            
                            <div class="form-group">
                                <label for="nombre">Nombre del Sitio *</label>
                                <input type="text" id="nombre" name="nombre" required placeholder="Ej: Malecón Turístico">
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion">Descripción *</label>
                                <textarea id="descripcion" name="descripcion" rows="3" required placeholder="Describe el sitio turístico..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="categoria">Categoría *</label>
                                <select id="categoria" name="categoria" required>
                                    <option value="">Seleccionar categoría</option>
                                    <option value="Balneario">Balneario</option>
                                    <option value="Paseo Peatonal">Paseo Peatonal</option>
                                    <option value="Sitio Religioso">Sitio Religioso</option>
                                    <option value="Monumento Histórico">Monumento Histórico</option>
                                    <option value="Parque Acuático">Parque Acuático</option>
                                    <option value="Mirador">Mirador</option>
                                    <option value="Museo">Museo</option>
                                    <option value="Turismo Rural">Turismo Rural</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="horario">Horario de Atención</label>
                                <input type="text" id="horario" name="horario" placeholder="Ej: 9:00 AM - 6:00 PM">
                            </div>
                            
                            <div class="form-group">
                                <label for="precio_entrada">Precio de Entrada ($)</label>
                                <input type="number" id="precio_entrada" name="precio_entrada" min="0" value="0" step="1000">
                                <small style="color: #666;">Ingresa 0 para entrada gratuita</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="ubicacion">Ubicación *</label>
                                <input type="text" id="ubicacion" name="ubicacion" required placeholder="Ej: Ribera del Río Magdalena">
                            </div>
                            
                            <div class="form-group">
                                <label for="actividades">Actividades (separadas por comas)</label>
                                <input type="text" id="actividades" name="actividades" placeholder="Ej: Natación, Fotografía, Caminatas, Tours">
                            </div>
                            
                            <div class="form-group">
                                <label for="calificacion">Calificación (1-5)</label>
                                <input type="number" id="calificacion" name="calificacion" min="1" max="5" step="0.1" value="4.5">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="recomendado" name="recomendado">
                                    <label for="recomendado">Sitio Recomendado (Destacado)</label>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="activo" name="activo" checked>
                                    <label for="activo">Sitio Activo (visible para usuarios)</label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Sitio
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-map-marked-alt"></i> Sitios Turísticos Registrados (<?php echo count($sitios); ?>)</h2>
                        
                        <table class="sitios-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Categoría</th>
                                    <th>Ubicación</th>
                                    <th>Precio</th>
                                    <th>Calif.</th>
                                    <th>Estado</th>
                                    <th>Actividades</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sitios as $sitio): ?>
                                    <tr>
                                        <td>#<?php echo $sitio['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sitio['nombre']); ?></strong>
                                            <?php if ($sitio['recomendado'] ?? false): ?>
                                                <br><span class="badge badge-warning">Recomendado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($sitio['categoria']); ?></td>
                                        <td><?php echo htmlspecialchars($sitio['ubicacion']); ?></td>
                                        <td>
                                            <?php if ($sitio['precio_entrada'] == 0): ?>
                                                <span class="precio-gratis">Gratis</span>
                                            <?php else: ?>
                                                $<?php echo number_format($sitio['precio_entrada'], 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?php echo $sitio['calificacion']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($sitio['activo'] ?? false): ?>
                                                <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="actividades-tags">
                                                <?php 
                                                $actividades_mostrar = array_slice($sitio['actividades'] ?? [], 0, 2);
                                                foreach ($actividades_mostrar as $actividad): 
                                                ?>
                                                    <span class="actividad-tag"><?php echo htmlspecialchars($actividad); ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count($sitio['actividades'] ?? []) > 2): ?>
                                                    <span class="actividad-tag">+<?php echo count($sitio['actividades'] ?? []) - 2; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button onclick="editarSitio(<?php echo htmlspecialchars(json_encode($sitio)); ?>)" class="btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este sitio turístico?');">
                                                    <input type="hidden" name="accion" value="eliminar_sitio">
                                                    <input type="hidden" name="sitio_id" value="<?php echo $sitio['id']; ?>">
                                                    <button type="submit" class="btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (empty($sitios)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-map-marked-alt" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay sitios turísticos registrados</h3>
                                <p>Agrega tu primer sitio usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Transportes (NUEVA) -->
                <div id="transportes" class="seccion-content <?php echo $seccion_actual == 'transportes' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Transporte</h2>
                        <form method="POST" action="" id="formTransporte">
                            <input type="hidden" name="accion" value="crear_transporte">
                            
                            <div class="form-group">
                                <label for="nombre">Nombre del Servicio *</label>
                                <input type="text" id="nombre" name="nombre" required placeholder="Ej: Transportes Rápido">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo de Transporte *</label>
                                <select id="tipo" name="tipo" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="Taxi">Taxi</option>
                                    <option value="Bus Turístico">Bus Turístico</option>
                                    <option value="Van">Van / Minibus</option>
                                    <option value="Mototaxi">Mototaxi</option>
                                    <option value="Lancha">Lancha / Barco</option>
                                    <option value="Bicicleta">Alquiler de Bicicletas</option>
                                    <option value="Carro">Alquiler de Carros</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion">Descripción</label>
                                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Describe el servicio de transporte..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono">Teléfono de Contacto</label>
                                <input type="text" id="telefono" name="telefono" placeholder="Ej: +57 311 234 5678">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Correo Electrónico</label>
                                <input type="email" id="email" name="email" placeholder="contacto@transporte.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="tarifa">Tarifa</label>
                                <input type="number" id="tarifa" name="tarifa" min="0" value="5000" step="1000">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo_tarifa">Tipo de Tarifa</label>
                                <select id="tipo_tarifa" name="tipo_tarifa">
                                    <option value="por km">Por kilómetro</option>
                                    <option value="por hora">Por hora</option>
                                    <option value="por viaje">Por viaje</option>
                                    <option value="por persona">Por persona</option>
                                    <option value="por día">Por día</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="ciudad">Ciudad *</label>
                                <input type="text" id="ciudad" name="ciudad" required placeholder="Ej: Honda">
                            </div>
                            
                            <div class="form-group">
                                <label for="destinos">Destinos / Rutas (separados por comas)</label>
                                <input type="text" id="destinos" name="destinos" placeholder="Ej: Terminal, Centro, Malecón, Peñalisa">
                            </div>
                            
                            <div class="form-group">
                                <label for="horario">Horario de Servicio</label>
                                <input type="text" id="horario" name="horario" placeholder="Ej: 24 horas o 8:00 AM - 6:00 PM">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="disponible" name="disponible" checked>
                                    <label for="disponible">Disponible (visible para usuarios)</label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Transporte
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-bus"></i> Transportes Registrados (<?php echo count($transportes); ?>)</h2>
                        
                        <table class="transportes-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                    <th>Ciudad</th>
                                    <th>Tarifa</th>
                                    <th>Contacto</th>
                                    <th>Destinos</th>
                                    <th>Disponible</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transportes as $transporte): ?>
                                    <tr>
                                        <td>#<?php echo $transporte['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($transporte['nombre']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($transporte['descripcion'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <span class="tipo-transporte"><?php echo htmlspecialchars($transporte['tipo']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($transporte['ciudad']); ?></td>
                                        <td>
                                            $<?php echo number_format($transporte['tarifa'], 0, ',', '.'); ?><br>
                                            <small><?php echo $transporte['tipo_tarifa']; ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($transporte['telefono'])): ?>
                                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($transporte['telefono']); ?><br>
                                            <?php endif; ?>
                                            <?php if (!empty($transporte['email'])): ?>
                                                <small><?php echo htmlspecialchars($transporte['email']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="destinos-tags">
                                                <?php 
                                                $destinos_mostrar = array_slice($transporte['destinos'] ?? [], 0, 2);
                                                foreach ($destinos_mostrar as $destino): 
                                                ?>
                                                    <span class="destino-tag"><?php echo htmlspecialchars($destino); ?></span>
                                                <?php endforeach; ?>
                                                <?php if (count($transporte['destinos'] ?? []) > 2): ?>
                                                    <span class="destino-tag">+<?php echo count($transporte['destinos'] ?? []) - 2; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($transporte['disponible'] ?? false): ?>
                                                <span class="badge badge-success">Disponible</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">No disponible</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button onclick="editarTransporte(<?php echo htmlspecialchars(json_encode($transporte)); ?>)" class="btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este transporte?');">
                                                    <input type="hidden" name="accion" value="eliminar_transporte">
                                                    <input type="hidden" name="transporte_id" value="<?php echo $transporte['id']; ?>">
                                                    <button type="submit" class="btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (empty($transportes)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-bus" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay transportes registrados</h3>
                                <p>Agrega tu primer servicio de transporte usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Eventos (NUEVA) -->
                <div id="eventos" class="seccion-content <?php echo $seccion_actual == 'eventos' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Evento</h2>
                        <form method="POST" action="" id="formEvento">
                            <input type="hidden" name="accion" value="crear_evento">
                            
                            <div class="form-group">
                                <label for="nombre">Nombre del Evento *</label>
                                <input type="text" id="nombre" name="nombre" required placeholder="Ej: Festival del Río">
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion">Descripción *</label>
                                <textarea id="descripcion" name="descripcion" rows="3" required placeholder="Describe el evento..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo de Evento *</label>
                                <select id="tipo" name="tipo" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="Festival">Festival</option>
                                    <option value="Feria">Feria</option>
                                    <option value="Concierto">Concierto</option>
                                    <option value="Exposición">Exposición</option>
                                    <option value="Deportivo">Evento Deportivo</option>
                                    <option value="Cultural">Evento Cultural</option>
                                    <option value="Gastronómico">Evento Gastronómico</option>
                                    <option value="Religioso">Evento Religioso</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="fecha_inicio">Fecha de Inicio *</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="fecha_fin">Fecha de Fin</label>
                                <input type="date" id="fecha_fin" name="fecha_fin">
                            </div>
                            
                            <div class="form-group">
                                <label for="hora">Horario</label>
                                <input type="text" id="hora" name="hora" placeholder="Ej: 10:00 AM - 10:00 PM">
                            </div>
                            
                            <div class="form-group">
                                <label for="lugar">Lugar *</label>
                                <input type="text" id="lugar" name="lugar" required placeholder="Ej: Malecón Turístico">
                            </div>
                            
                            <div class="form-group">
                                <label for="direccion">Dirección</label>
                                <input type="text" id="direccion" name="direccion" placeholder="Dirección completa">
                            </div>
                            
                            <div class="form-group">
                                <label for="ciudad">Ciudad *</label>
                                <input type="text" id="ciudad" name="ciudad" required placeholder="Ej: Honda">
                            </div>
                            
                            <div class="form-group">
                                <label for="precio_entrada">Precio de Entrada ($)</label>
                                <input type="number" id="precio_entrada" name="precio_entrada" min="0" value="0" step="1000">
                                <small style="color: #666;">Ingresa 0 para entrada gratuita</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="capacidad">Capacidad (personas)</label>
                                <input type="number" id="capacidad" name="capacidad" min="0" value="0" step="100">
                            </div>
                            
                            <div class="form-group">
                                <label for="organizador">Organizador</label>
                                <input type="text" id="organizador" name="organizador" placeholder="Nombre del organizador">
                            </div>
                            
                            <div class="form-group">
                                <label for="contacto">Teléfono de Contacto</label>
                                <input type="text" id="contacto" name="contacto" placeholder="Ej: +57 315 123 4567">
                            </div>
                            
                            <div class="form-group">
                                <label for="artistas">Artistas / Invitados (separados por comas)</label>
                                <input type="text" id="artistas" name="artistas" placeholder="Ej: Grupo Vallenato, Orquesta, Artista Local">
                            </div>
                            
                            <div class="form-group">
                                <label for="actividades">Actividades (separadas por comas)</label>
                                <input type="text" id="actividades" name="actividades" placeholder="Ej: Conciertos, Gastronomía, Talleres">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="recomendado" name="recomendado">
                                    <label for="recomendado">Evento Recomendado</label>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="activo" name="activo" checked>
                                    <label for="activo">Evento Activo (visible para usuarios)</label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-success">
                                <i class="fas fa-plus-circle"></i> Agregar Evento
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-calendar-alt"></i> Eventos Registrados (<?php echo count($eventos); ?>)</h2>
                        
                        <table class="eventos-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                    <th>Fechas</th>
                                    <th>Lugar</th>
                                    <th>Precio</th>
                                    <th>Capacidad</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventos as $evento): ?>
                                    <tr>
                                        <td>#<?php echo $evento['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($evento['nombre']); ?></strong>
                                            <?php if ($evento['recomendado'] ?? false): ?>
                                                <br><span class="badge badge-warning">Recomendado</span>
                                            <?php endif; ?>
                                            <br><small><?php echo htmlspecialchars(substr($evento['descripcion'], 0, 50)) . '...'; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($evento['tipo']); ?></td>
                                        <td>
                                            <?php echo date('d/m/Y', strtotime($evento['fecha_inicio'])); ?><br>
                                            <?php if (!empty($evento['fecha_fin'])): ?>
                                                <small>al <?php echo date('d/m/Y', strtotime($evento['fecha_fin'])); ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($evento['hora'])): ?>
                                                <br><small><?php echo htmlspecialchars($evento['hora']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($evento['lugar']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($evento['ciudad']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($evento['precio_entrada'] == 0): ?>
                                                <span class="precio-gratis">Gratis</span>
                                            <?php else: ?>
                                                $<?php echo number_format($evento['precio_entrada'], 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $evento['capacidad'] > 0 ? number_format($evento['capacidad'], 0, ',', '.') : 'Ilimitada'; ?></td>
                                        <td>
                                            <?php if ($evento['activo'] ?? false): ?>
                                                <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button onclick="editarEvento(<?php echo htmlspecialchars(json_encode($evento)); ?>)" class="btn-primary btn-sm">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este evento?');">
                                                    <input type="hidden" name="accion" value="eliminar_evento">
                                                    <input type="hidden" name="evento_id" value="<?php echo $evento['id']; ?>">
                                                    <button type="submit" class="btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (empty($eventos)): ?>
                            <div class="info" style="text-align: center; padding: 40px;">
                                <i class="fas fa-calendar-alt" style="font-size: 48px; color: #0dcaf0; margin-bottom: 20px;"></i>
                                <h3>No hay eventos registrados</h3>
                                <p>Agrega tu primer evento usando el formulario superior.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sección: Gestión de Usuarios (existente) -->
                <div id="usuarios" class="seccion-content <?php echo $seccion_actual == 'usuarios' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-user-plus"></i> Crear Nuevo Usuario</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="accion" value="crear_usuario">
                            <div class="form-group">
                                <label for="nombre_completo">Nombre Completo *</label>
                                <input type="text" id="nombre_completo" name="nombre_completo" required placeholder="Nombre completo del usuario">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Correo Electrónico</label>
                                <input type="email" id="email" name="email" placeholder="correo@ejemplo.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="nuevo_usuario">Nombre de Usuario *</label>
                                <input type="text" id="nuevo_usuario" name="nuevo_usuario" required placeholder="Nombre de usuario único">
                            </div>
                            
                            <div class="form-group">
                                <label for="nuevo_password">Contraseña *</label>
                                <input type="password" id="nuevo_password" name="nuevo_password" required placeholder="Mínimo 6 caracteres">
                            </div>
                            
                            <div class="form-group">
                                <label for="rol">Rol del Usuario</label>
                                <select id="rol" name="rol">
                                    <option value="usuario">Usuario Normal</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-user-plus"></i> Crear Usuario
                            </button>
                        </form>
                    </div>
                    
                    <div class="admin-section">
                        <h2><i class="fas fa-users-cog"></i> Usuarios del Sistema (<?php echo count($usuarios); ?>)</h2>
                        
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Nombre</th>
                                    <th>Rol</th>
                                    <th>Email</th>
                                    <th>Fecha Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usuario => $datos): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($usuario); ?></strong></td>
                                        <td><?php echo htmlspecialchars($datos['nombre']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $datos['rol'] === 'admin' ? 'admin' : 'user'; ?>">
                                                <?php echo $datos['rol'] === 'admin' ? 'Administrador' : 'Usuario'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($datos['email'] ?? 'No especificado'); ?></td>
                                        <td><?php echo htmlspecialchars($datos['fecha_registro'] ?? ''); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($usuario !== 'admin'): ?>
                                                    <form method="POST" action="" style="display: inline;">
                                                        <input type="hidden" name="accion" value="eliminar_usuario">
                                                        <input type="hidden" name="usuario_a_eliminar" value="<?php echo $usuario; ?>">
                                                        <button type="submit" class="btn-danger btn-sm">
                                                            <i class="fas fa-trash"></i> Eliminar
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="color: #666; font-size: 0.9rem;">Usuario del sistema</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Sección: Configuración (existente) -->
                <div id="configuracion" class="seccion-content <?php echo $seccion_actual == 'configuracion' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-cogs"></i> Configuración General</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="accion" value="actualizar_configuracion">
                            
                            <div class="form-group">
                                <label for="nombre_sistema">Nombre del Sistema</label>
                                <input type="text" id="nombre_sistema" name="nombre_sistema" value="<?php echo htmlspecialchars($config['nombre_sistema']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email_contacto">Email de Contacto</label>
                                <input type="email" id="email_contacto" name="email_contacto" value="<?php echo htmlspecialchars($config['email_contacto']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono_contacto">Teléfono de Contacto</label>
                                <input type="text" id="telefono_contacto" name="telefono_contacto" value="<?php echo htmlspecialchars($config['telefono_contacto']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="limite_usuarios">Límite de Usuarios</label>
                                <input type="number" id="limite_usuarios" name="limite_usuarios" min="1" max="1000" value="<?php echo $config['limite_usuarios']; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="color_principal">Color Principal</label>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="color-preview" id="colorPreview" style="background-color: <?php echo $config['color_principal']; ?>;"></span>
                                    <input type="color" id="color_principal" name="color_principal" value="<?php echo $config['color_principal']; ?>" style="width: 100px; padding: 0; height: 40px;">
                                    <input type="text" id="color_principal_text" value="<?php echo $config['color_principal']; ?>" style="flex: 1;" readonly>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="mantenimiento" name="mantenimiento" <?php echo $config['mantenimiento'] ? 'checked' : ''; ?>>
                                    <label for="mantenimiento">Modo Mantenimiento</label>
                                </div>
                                <small style="color: #666;">Cuando está activado, solo los administradores pueden acceder al sistema.</small>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="notificaciones_email" name="notificaciones_email" <?php echo $config['notificaciones_email'] ? 'checked' : ''; ?>>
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
                            <p>Esta operación eliminará todos los usuarios (excepto admin), hoteles, sitios turísticos, transportes, eventos, logs y restaurará la configuración a valores por defecto. Se creará un backup automáticamente.</p>
                            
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
                
                <!-- Sección: Logs del Sistema (existente) -->
                <div id="logs" class="seccion-content <?php echo $seccion_actual == 'logs' ? 'active' : ''; ?>">
                    <div class="admin-section">
                        <h2><i class="fas fa-history"></i> Registros de Actividad (<?php echo count($logs); ?>)</h2>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <div>
                                <button onclick="exportarLogs()" class="btn-primary btn-sm">
                                    <i class="fas fa-download"></i> Exportar Logs
                                </button>
                                <button onclick="limpiarLogs()" class="btn-danger btn-sm">
                                    <i class="fas fa-trash"></i> Limpiar Logs Antiguos
                                </button>
                            </div>
                            <div>
                                <input type="text" id="buscarLogs" placeholder="Buscar en logs..." style="padding: 8px; border-radius: 5px; border: 1px solid #ddd;">
                            </div>
                        </div>
                        
                        <table class="logs-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Detalles</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody id="logsBody">
                                <?php $logs_reversos = array_reverse($logs); ?>
                                <?php foreach ($logs_reversos as $log): ?>
                                    <tr class="log-row">
                                        <td><?php echo $log['id']; ?></td>
                                        <td><?php echo $log['fecha']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($log['usuario']); ?></strong></td>
                                        <td>
                                            <span class="badge" style="background: #<?php echo substr(md5($log['accion']), 0, 6); ?>; color: white;">
                                                <?php echo htmlspecialchars($log['accion']); ?>
                                            </span>
                                        </td>
                                        <td class="log-info" title="<?php echo htmlspecialchars($log['detalles']); ?>">
                                            <?php echo htmlspecialchars($log['detalles']); ?>
                                        </td>
                                        <td><code><?php echo $log['ip']; ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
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
    
    <!-- Modal para editar hotel -->
    <div id="modalEditarHotel" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('hotel')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Hotel</h2>
            
            <form method="POST" action="" id="formEditarHotel">
                <input type="hidden" name="accion" value="editar_hotel">
                <input type="hidden" name="hotel_id" id="edit_hotel_id">
                
                <div class="form-group">
                    <label for="edit_nombre">Nombre del Hotel *</label>
                    <input type="text" id="edit_nombre" name="nombre" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_direccion">Dirección *</label>
                    <input type="text" id="edit_direccion" name="direccion" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_ciudad">Ciudad *</label>
                    <input type="text" id="edit_ciudad" name="ciudad" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_pais">País</label>
                    <input type="text" id="edit_pais" name="pais">
                </div>
                
                <div class="form-group">
                    <label for="edit_telefono">Teléfono</label>
                    <input type="text" id="edit_telefono" name="telefono">
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Correo Electrónico</label>
                    <input type="email" id="edit_email" name="email">
                </div>
                
                <div class="form-group">
                    <label for="edit_categoria">Categoría (Estrellas)</label>
                    <select id="edit_categoria" name="categoria">
                        <option value="1">1 Estrella</option>
                        <option value="2">2 Estrellas</option>
                        <option value="3">3 Estrellas</option>
                        <option value="4">4 Estrellas</option>
                        <option value="5">5 Estrellas</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_habitaciones">Número de Habitaciones</label>
                    <input type="number" id="edit_habitaciones" name="habitaciones" min="1" max="1000">
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_servicios">Servicios (separados por comas)</label>
                    <input type="text" id="edit_servicios" name="servicios" placeholder="WiFi, Piscina, Restaurante, Gimnasio">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_activo" name="activo">
                        <label for="edit_activo">Hotel Activo</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal para editar sitio turístico -->
    <div id="modalEditarSitio" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('sitio')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Sitio Turístico</h2>
            
            <form method="POST" action="" id="formEditarSitio">
                <input type="hidden" name="accion" value="editar_sitio">
                <input type="hidden" name="sitio_id" id="edit_sitio_id">
                
                <div class="form-group">
                    <label for="edit_nombre">Nombre del Sitio *</label>
                    <input type="text" id="edit_nombre" name="nombre" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción *</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_categoria">Categoría *</label>
                    <select id="edit_categoria" name="categoria" required>
                        <option value="Balneario">Balneario</option>
                        <option value="Paseo Peatonal">Paseo Peatonal</option>
                        <option value="Sitio Religioso">Sitio Religioso</option>
                        <option value="Monumento Histórico">Monumento Histórico</option>
                        <option value="Parque Acuático">Parque Acuático</option>
                        <option value="Mirador">Mirador</option>
                        <option value="Museo">Museo</option>
                        <option value="Turismo Rural">Turismo Rural</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_horario">Horario de Atención</label>
                    <input type="text" id="edit_horario" name="horario">
                </div>
                
                <div class="form-group">
                    <label for="edit_precio_entrada">Precio de Entrada ($)</label>
                    <input type="number" id="edit_precio_entrada" name="precio_entrada" min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label for="edit_ubicacion">Ubicación *</label>
                    <input type="text" id="edit_ubicacion" name="ubicacion" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_actividades">Actividades (separadas por comas)</label>
                    <input type="text" id="edit_actividades" name="actividades" placeholder="Ej: Natación, Fotografía, Caminatas">
                </div>
                
                <div class="form-group">
                    <label for="edit_calificacion">Calificación (1-5)</label>
                    <input type="number" id="edit_calificacion" name="calificacion" min="1" max="5" step="0.1">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_recomendado" name="recomendado">
                        <label for="edit_recomendado">Sitio Recomendado</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_activo" name="activo">
                        <label for="edit_activo">Sitio Activo</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal para editar transporte (NUEVO) -->
    <div id="modalEditarTransporte" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('transporte')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Transporte</h2>
            
            <form method="POST" action="" id="formEditarTransporte">
                <input type="hidden" name="accion" value="editar_transporte">
                <input type="hidden" name="transporte_id" id="edit_transporte_id">
                
                <div class="form-group">
                    <label for="edit_nombre">Nombre del Servicio *</label>
                    <input type="text" id="edit_nombre" name="nombre" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_tipo">Tipo de Transporte *</label>
                    <select id="edit_tipo" name="tipo" required>
                        <option value="Taxi">Taxi</option>
                        <option value="Bus Turístico">Bus Turístico</option>
                        <option value="Van">Van / Minibus</option>
                        <option value="Mototaxi">Mototaxi</option>
                        <option value="Lancha">Lancha / Barco</option>
                        <option value="Bicicleta">Alquiler de Bicicletas</option>
                        <option value="Carro">Alquiler de Carros</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_telefono">Teléfono de Contacto</label>
                    <input type="text" id="edit_telefono" name="telefono">
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Correo Electrónico</label>
                    <input type="email" id="edit_email" name="email">
                </div>
                
                <div class="form-group">
                    <label for="edit_tarifa">Tarifa</label>
                    <input type="number" id="edit_tarifa" name="tarifa" min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label for="edit_tipo_tarifa">Tipo de Tarifa</label>
                    <select id="edit_tipo_tarifa" name="tipo_tarifa">
                        <option value="por km">Por kilómetro</option>
                        <option value="por hora">Por hora</option>
                        <option value="por viaje">Por viaje</option>
                        <option value="por persona">Por persona</option>
                        <option value="por día">Por día</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_ciudad">Ciudad *</label>
                    <input type="text" id="edit_ciudad" name="ciudad" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_destinos">Destinos / Rutas (separados por comas)</label>
                    <input type="text" id="edit_destinos" name="destinos" placeholder="Ej: Terminal, Centro, Malecón, Peñalisa">
                </div>
                
                <div class="form-group">
                    <label for="edit_horario">Horario de Servicio</label>
                    <input type="text" id="edit_horario" name="horario">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_disponible" name="disponible">
                        <label for="edit_disponible">Disponible</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal para editar evento (NUEVO) -->
    <div id="modalEditarEvento" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal('evento')">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Evento</h2>
            
            <form method="POST" action="" id="formEditarEvento">
                <input type="hidden" name="accion" value="editar_evento">
                <input type="hidden" name="evento_id" id="edit_evento_id">
                
                <div class="form-group">
                    <label for="edit_nombre">Nombre del Evento *</label>
                    <input type="text" id="edit_nombre" name="nombre" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_descripcion">Descripción *</label>
                    <textarea id="edit_descripcion" name="descripcion" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_tipo">Tipo de Evento *</label>
                    <select id="edit_tipo" name="tipo" required>
                        <option value="Festival">Festival</option>
                        <option value="Feria">Feria</option>
                        <option value="Concierto">Concierto</option>
                        <option value="Exposición">Exposición</option>
                        <option value="Deportivo">Evento Deportivo</option>
                        <option value="Cultural">Evento Cultural</option>
                        <option value="Gastronómico">Evento Gastronómico</option>
                        <option value="Religioso">Evento Religioso</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_fecha_inicio">Fecha de Inicio *</label>
                    <input type="date" id="edit_fecha_inicio" name="fecha_inicio" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_fecha_fin">Fecha de Fin</label>
                    <input type="date" id="edit_fecha_fin" name="fecha_fin">
                </div>
                
                <div class="form-group">
                    <label for="edit_hora">Horario</label>
                    <input type="text" id="edit_hora" name="hora">
                </div>
                
                <div class="form-group">
                    <label for="edit_lugar">Lugar *</label>
                    <input type="text" id="edit_lugar" name="lugar" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_direccion">Dirección</label>
                    <input type="text" id="edit_direccion" name="direccion">
                </div>
                
                <div class="form-group">
                    <label for="edit_ciudad">Ciudad *</label>
                    <input type="text" id="edit_ciudad" name="ciudad" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_precio_entrada">Precio de Entrada ($)</label>
                    <input type="number" id="edit_precio_entrada" name="precio_entrada" min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label for="edit_capacidad">Capacidad (personas)</label>
                    <input type="number" id="edit_capacidad" name="capacidad" min="0" step="100">
                </div>
                
                <div class="form-group">
                    <label for="edit_organizador">Organizador</label>
                    <input type="text" id="edit_organizador" name="organizador">
                </div>
                
                <div class="form-group">
                    <label for="edit_contacto">Teléfono de Contacto</label>
                    <input type="text" id="edit_contacto" name="contacto">
                </div>
                
                <div class="form-group">
                    <label for="edit_artistas">Artistas / Invitados (separados por comas)</label>
                    <input type="text" id="edit_artistas" name="artistas">
                </div>
                
                <div class="form-group">
                    <label for="edit_actividades">Actividades (separadas por comas)</label>
                    <input type="text" id="edit_actividades" name="actividades">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_recomendado" name="recomendado">
                        <label for="edit_recomendado">Evento Recomendado</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_activo" name="activo">
                        <label for="edit_activo">Evento Activo</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Navegación entre secciones
        document.querySelectorAll('.admin-menu a').forEach(link => {
            link.addEventListener('click', function(e) {
                if (this.getAttribute('href').includes('seccion=')) {
                    e.preventDefault();
                    
                    document.querySelectorAll('.admin-menu a').forEach(a => a.classList.remove('active'));
                    this.classList.add('active');
                    
                    document.querySelectorAll('.seccion-content').forEach(seccion => {
                        seccion.classList.remove('active');
                    });
                    
                    const seccionId = this.getAttribute('href').split('seccion=')[1];
                    document.getElementById(seccionId).classList.add('active');
                    
                    history.pushState(null, '', `?seccion=${seccionId}`);
                }
            });
        });
        
        // Control del color picker
        const colorInput = document.getElementById('color_principal');
        if (colorInput) {
            const colorText = document.getElementById('color_principal_text');
            const colorPreview = document.getElementById('colorPreview');
            
            colorInput.addEventListener('input', function() {
                colorText.value = this.value;
                colorPreview.style.backgroundColor = this.value;
            });
        }
        
        // Función para editar hotel
        function editarHotel(hotel) {
            document.getElementById('edit_hotel_id').value = hotel.id;
            document.getElementById('edit_nombre').value = hotel.nombre;
            document.getElementById('edit_direccion').value = hotel.direccion;
            document.getElementById('edit_ciudad').value = hotel.ciudad;
            document.getElementById('edit_pais').value = hotel.pais || '';
            document.getElementById('edit_telefono').value = hotel.telefono || '';
            document.getElementById('edit_email').value = hotel.email || '';
            document.getElementById('edit_categoria').value = hotel.categoria;
            document.getElementById('edit_habitaciones').value = hotel.habitaciones;
            document.getElementById('edit_descripcion').value = hotel.descripcion || '';
            document.getElementById('edit_servicios').value = hotel.servicios ? hotel.servicios.join(', ') : '';
            document.getElementById('edit_activo').checked = hotel.activo || false;
            
            document.getElementById('modalEditarHotel').style.display = 'block';
        }
        
        // Función para editar sitio
        function editarSitio(sitio) {
            document.getElementById('edit_sitio_id').value = sitio.id;
            document.getElementById('edit_nombre').value = sitio.nombre;
            document.getElementById('edit_descripcion').value = sitio.descripcion || '';
            document.getElementById('edit_categoria').value = sitio.categoria;
            document.getElementById('edit_horario').value = sitio.horario || '';
            document.getElementById('edit_precio_entrada').value = sitio.precio_entrada;
            document.getElementById('edit_ubicacion').value = sitio.ubicacion;
            document.getElementById('edit_actividades').value = sitio.actividades ? sitio.actividades.join(', ') : '';
            document.getElementById('edit_calificacion').value = sitio.calificacion;
            document.getElementById('edit_recomendado').checked = sitio.recomendado || false;
            document.getElementById('edit_activo').checked = sitio.activo || false;
            
            document.getElementById('modalEditarSitio').style.display = 'block';
        }
        
        // Función para editar transporte (NUEVA)
        function editarTransporte(transporte) {
            document.getElementById('edit_transporte_id').value = transporte.id;
            document.getElementById('edit_nombre').value = transporte.nombre;
            document.getElementById('edit_tipo').value = transporte.tipo;
            document.getElementById('edit_descripcion').value = transporte.descripcion || '';
            document.getElementById('edit_telefono').value = transporte.telefono || '';
            document.getElementById('edit_email').value = transporte.email || '';
            document.getElementById('edit_tarifa').value = transporte.tarifa;
            document.getElementById('edit_tipo_tarifa').value = transporte.tipo_tarifa;
            document.getElementById('edit_ciudad').value = transporte.ciudad;
            document.getElementById('edit_destinos').value = transporte.destinos ? transporte.destinos.join(', ') : '';
            document.getElementById('edit_horario').value = transporte.horario || '';
            document.getElementById('edit_disponible').checked = transporte.disponible || false;
            
            document.getElementById('modalEditarTransporte').style.display = 'block';
        }
        
        // Función para editar evento (NUEVA)
        function editarEvento(evento) {
            document.getElementById('edit_evento_id').value = evento.id;
            document.getElementById('edit_nombre').value = evento.nombre;
            document.getElementById('edit_descripcion').value = evento.descripcion;
            document.getElementById('edit_tipo').value = evento.tipo;
            document.getElementById('edit_fecha_inicio').value = evento.fecha_inicio;
            document.getElementById('edit_fecha_fin').value = evento.fecha_fin || '';
            document.getElementById('edit_hora').value = evento.hora || '';
            document.getElementById('edit_lugar').value = evento.lugar;
            document.getElementById('edit_direccion').value = evento.direccion || '';
            document.getElementById('edit_ciudad').value = evento.ciudad;
            document.getElementById('edit_precio_entrada').value = evento.precio_entrada;
            document.getElementById('edit_capacidad').value = evento.capacidad;
            document.getElementById('edit_organizador').value = evento.organizador || '';
            document.getElementById('edit_contacto').value = evento.contacto || '';
            document.getElementById('edit_artistas').value = evento.artistas ? evento.artistas.join(', ') : '';
            document.getElementById('edit_actividades').value = evento.actividades ? evento.actividades.join(', ') : '';
            document.getElementById('edit_recomendado').checked = evento.recomendado || false;
            document.getElementById('edit_activo').checked = evento.activo || false;
            
            document.getElementById('modalEditarEvento').style.display = 'block';
        }
        
        function cerrarModal(tipo) {
            if (tipo === 'hotel') {
                document.getElementById('modalEditarHotel').style.display = 'none';
            } else if (tipo === 'sitio') {
                document.getElementById('modalEditarSitio').style.display = 'none';
            } else if (tipo === 'transporte') {
                document.getElementById('modalEditarTransporte').style.display = 'none';
            } else if (tipo === 'evento') {
                document.getElementById('modalEditarEvento').style.display = 'none';
            }
        }
        
        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modals = [
                'modalEditarHotel',
                'modalEditarSitio',
                'modalEditarTransporte',
                'modalEditarEvento'
            ];
            
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
        
        // Búsqueda en logs
        document.getElementById('buscarLogs')?.addEventListener('input', function(e) {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#logsBody .log-row');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        
        // Exportar logs
        function exportarLogs() {
            const logs = <?php echo json_encode(array_reverse($logs) ?? []); ?>;
            const csv = convertToCSV(logs);
            downloadCSV(csv, 'logs_sistema_' + new Date().toISOString().split('T')[0] + '.csv');
        }
        
        function convertToCSV(objArray) {
            const array = typeof objArray !== 'object' ? JSON.parse(objArray) : objArray;
            let str = 'ID,Fecha,Usuario,Acción,Detalles,IP\r\n';
            
            for (let i = 0; i < array.length; i++) {
                let line = '';
                line += array[i].id + ',';
                line += '"' + array[i].fecha + '",';
                line += '"' + array[i].usuario + '",';
                line += '"' + array[i].accion + '",';
                line += '"' + (array[i].detalles || '').replace(/"/g, '""') + '",';
                line += array[i].ip;
                str += line + '\r\n';
            }
            return str;
        }
        
        function downloadCSV(csv, filename) {
            const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('hidden', '');
            a.setAttribute('href', url);
            a.setAttribute('download', filename);
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }
        
        // Limpiar logs antiguos
        function limpiarLogs() {
            if (confirm('¿Desea eliminar los logs con más de 30 días?')) {
                alert('En un sistema real, esta función eliminaría los logs antiguos.\nPor ahora, presiona F5 para recargar la página.');
            }
        }
        
        // Manejar el botón de retroceso/avance del navegador
        window.addEventListener('popstate', function() {
            const params = new URLSearchParams(window.location.search);
            const seccion = params.get('seccion') || 'dashboard';
            
            document.querySelectorAll('.admin-menu a').forEach(a => {
                a.classList.remove('active');
                if (a.getAttribute('href').includes(`seccion=${seccion}`)) {
                    a.classList.add('active');
                }
            });
            
            document.querySelectorAll('.seccion-content').forEach(s => {
                s.classList.remove('active');
            });
            document.getElementById(seccion).classList.add('active');
        });
        
        // Inicializar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            const seccion = params.get('seccion') || 'dashboard';
            document.getElementById(seccion).classList.add('active');
        });
    </script>
</body>
</html>