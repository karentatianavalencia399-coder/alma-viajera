<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Cargar sitios turísticos desde el archivo JSON del administrador
$sitios_file = '../sitios.json'; // Ajusta la ruta según tu estructura

function cargarSitios($archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        return json_decode($contenido, true) ?: [];
    }
    return [];
}

// Cargar sitios turísticos
$sitios_turisticos = cargarSitios($sitios_file);

// Si no hay sitios, mostrar array vacío
$sitios_turisticos = $sitios_turisticos ?: [];

// Filtrar solo sitios activos para mostrar al público
$sitios_turisticos = array_filter($sitios_turisticos, function($sitio) {
    return isset($sitio['activo']) && $sitio['activo'] == true;
});

// Reindexar array después del filtro
$sitios_turisticos = array_values($sitios_turisticos);

// Eventos especiales (pueden venir de otro JSON o ser estáticos)
$eventos = [
    [
        'nombre' => 'Festival del Río',
        'fecha' => '15-17 Julio',
        'lugar' => 'Malecón Turístico',
        'descripcion' => 'Celebración con conciertos, muestras culturales y deportes acuáticos.',
        'gratuito' => true
    ],
    [
        'nombre' => 'Fiestas de San Pedro',
        'fecha' => '29 Junio',
        'lugar' => 'Plaza Principal',
        'descripcion' => 'Tradicional celebración con música, danzas y gastronomía típica.',
        'gratuito' => true
    ],
    [
        'nombre' => 'Festival de Cometas',
        'fecha' => 'Agosto',
        'lugar' => 'Cerro de la Cruz',
        'descripcion' => 'Colorido festival de cometas con competencias y shows.',
        'gratuito' => true
    ]
];

// Función para formatear precio
function formatearPrecio($precio) {
    if ($precio == 0) {
        return 'Entrada Gratuita';
    }
    return '$' . number_format($precio, 0, ',', '.');
}

// Función para mostrar estrellas de calificación
function mostrarEstrellas($calificacion) {
    $estrellas = '';
    $estrellasCompletas = floor($calificacion);
    $mediaEstrella = ($calificacion - $estrellasCompletas) >= 0.5;
    
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $estrellasCompletas) {
            $estrellas .= '<i class="fas fa-star"></i>';
        } elseif ($i == $estrellasCompletas + 1 && $mediaEstrella) {
            $estrellas .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $estrellas .= '<i class="far fa-star"></i>';
        }
    }
    
    return $estrellas;
}

// Obtener categorías únicas para el filtro
$categorias = [];
foreach ($sitios_turisticos as $sitio) {
    if (!in_array($sitio['categoria'], $categorias)) {
        $categorias[] = $sitio['categoria'];
    }
}
sort($categorias);

// Obtener ubicaciones únicas para el filtro
$ubicaciones = [];
foreach ($sitios_turisticos as $sitio) {
    if (!in_array($sitio['ubicacion'], $ubicaciones)) {
        $ubicaciones[] = $sitio['ubicacion'];
    }
}
sort($ubicaciones);

// Calcular estadísticas
$total_sitios = count($sitios_turisticos);
$sitios_recomendados = count(array_filter($sitios_turisticos, fn($s) => isset($s['recomendado']) && $s['recomendado']));
$balnearios = count(array_filter($sitios_turisticos, fn($s) => $s['categoria'] === 'Balneario'));
$miradores = count(array_filter($sitios_turisticos, fn($s) => $s['categoria'] === 'Mirador'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alma Viajera - Sitios Turísticos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #0dcaf0;
            --accent-color: #ff6b6b;
            --nature-color: #28a745;
            --light-blue: #e3f2fd;
            --dark-blue: #0b5ed7;
            --gradient-primary: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            --gradient-secondary: linear-gradient(135deg, #0dcaf0 0%, #0bb2d4 100%);
            --gradient-accent: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            --gradient-nature: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.2);
            --transition-smooth: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            z-index: -1;
        }

        /* Header Styles */
        .main-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--nature-color);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-link {
            text-decoration: none;
        }

        .logo-text {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 25px;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-links a:hover {
            background: var(--light-blue);
            color: var(--primary-color);
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: var(--gradient-nature);
            color: white;
        }

        .user-status {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 20px;
            background: var(--light-blue);
            border-radius: 25px;
            border: 2px solid var(--primary-color);
        }

        .user-status i {
            color: var(--primary-color);
            font-size: 1.2rem;
        }

        .user-status span {
            font-weight: 600;
            color: var(--primary-color);
        }

        /* Main Content */
        .tourism-container {
            max-width: 1400px;
            margin: 30px auto;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: var(--shadow-heavy);
            animation: containerEntrance 0.8s ease-out;
            position: relative;
        }
        
        .tourism-header {
            background: var(--gradient-nature);
            color: white;
            padding: 60px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .tourism-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
            opacity: 0.3;
        }
        
        .tourism-header h1 {
            font-size: 3.5rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            animation: titleGlow 3s ease-in-out infinite alternate;
        }
        
        .tourism-header p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 700px;
            margin: 0 auto 25px;
            line-height: 1.6;
        }
        
        .tourism-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            padding: 12px 30px;
            border-radius: 30px;
            margin-top: 20px;
            font-weight: 600;
            font-size: 1.1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: pulse 2s infinite;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .search-filters {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 20px;
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 200px;
        }
        
        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .filter-group select,
        .filter-group input {
            padding: 12px 15px;
            border-radius: 10px;
            border: none;
            background: white;
            font-size: 1rem;
            transition: var(--transition-smooth);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        .btn-search {
            background: white;
            color: var(--nature-color);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 23px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-search:hover {
            background: #c3e6cb;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        
        .tourism-content {
            padding: 40px;
            background: #f8fafc;
            position: relative;
        }
        
        .tourism-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-nature);
        }
        
        /* Estadísticas Rápidas */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-box {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: var(--shadow-light);
            border-left: 5px solid var(--nature-color);
        }
        
        .stat-box i {
            font-size: 2.5rem;
            color: var(--nature-color);
            margin-bottom: 15px;
        }
        
        .stat-box h3 {
            font-size: 1.8rem;
            color: #212529;
            margin-bottom: 5px;
        }
        
        .stat-box p {
            color: #6c757d;
        }
        
        /* Sección de Eventos - Modificada */
        .events-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid #e9ecef;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }

        .events-section h2 {
            text-align: center;
            font-size: 2.2rem;
            color: #2c3e50;
            margin-bottom: 30px;
            font-family: 'Montserrat', sans-serif;
            position: relative;
            padding-bottom: 15px;
        }

        .events-section h2 i {
            color: #3498db;
            margin-right: 10px;
        }

        .events-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #e74c3c);
            border-radius: 3px;
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .event-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            display: flex;
            gap: 20px;
            align-items: center;
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.03);
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: #3498db;
        }

        .event-date {
            text-align: center;
            min-width: 80px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 10px;
            border-radius: 12px;
            border: 1px solid #dee2e6;
        }

        .event-date .month {
            font-size: 1rem;
            color: #495057;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .event-date .day {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1;
        }

        .event-info {
            flex: 1;
        }

        .event-info h3 {
            font-size: 1.2rem;
            color: #2c3e50;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .event-info p {
            color: #6c757d;
            margin-bottom: 8px;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .event-location {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #3498db;
            font-size: 0.85rem;
            margin-bottom: 10px;
        }

        .event-location i {
            font-size: 0.8rem;
        }

        .free-badge {
            display: inline-block;
            background: #e74c3c;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .free-badge i {
            margin-right: 5px;
            font-size: 0.7rem;
        }
        
        /* Sección de Sitios */
        .section-title {
            text-align: center;
            margin: 60px 0 40px;
            position: relative;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            color: var(--nature-color);
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            display: inline-block;
            padding: 0 20px;
            background: #f8fafc;
            position: relative;
            z-index: 1;
        }
        
        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            top: 50%;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--nature-color), transparent);
        }
        
        .tourism-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .tourism-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            transition: var(--transition-smooth);
            position: relative;
            border: none;
        }
        
        .tourism-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-medium);
        }
        
        .tourism-image {
            height: 220px;
            width: 100%;
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            position: relative;
            overflow: hidden;
        }
        
        .tourism-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
            z-index: 1;
        }
        
        .tourism-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--gradient-nature);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .recomendado-badge {
            position: absolute;
            top: 20px;
            left: 20px;
            background: #ffc107;
            color: #212529;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .tourism-info {
            padding: 25px;
        }
        
        .tourism-header-info {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .tourism-title h3 {
            font-size: 1.4rem;
            color: #212529;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .tourism-location {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .tourism-price {
            text-align: right;
        }
        
        .price-amount {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--nature-color);
            line-height: 1;
        }
        
        .price-label {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .tourism-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .stars {
            color: #ffc107;
            font-size: 1.1rem;
        }
        
        .rating-number {
            background: var(--gradient-nature);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .tourism-description {
            color: #495057;
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        .tourism-schedule {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #495057;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }
        
        .tourism-schedule i {
            color: var(--nature-color);
        }
        
        .tourism-activities {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .activity-tag {
            background: #c3e6cb;
            color: #1e7e34;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
            border: 1px solid #28a745;
        }
        
        .activity-tag i {
            color: #1e7e34;
        }
        
        .tourism-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn-tourism {
            flex: 1;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-details {
            background: #c3e6cb;
            color: #1e7e34;
            border: 2px solid #28a745;
        }
        
        .btn-details:hover {
            background: var(--gradient-nature);
            color: white;
            transform: translateY(-3px);
        }
        
        .btn-directions {
            background: var(--gradient-nature);
            color: white;
            border: none;
        }
        
        .btn-directions:hover {
            background: var(--gradient-accent);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.3);
        }
        
        .no-sites {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #dee2e6;
        }
        
        .no-sites i {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .no-sites h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .no-sites p {
            color: #6c757d;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .guest-notice {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-radius: 15px;
            padding: 25px;
            margin: 40px 0;
            border-left: 5px solid #ffc107;
        }
        
        .guest-notice h4 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .guest-notice p {
            color: #856404;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .guest-notice a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #0d6efd;
            font-weight: 600;
            text-decoration: none;
            padding: 8px 20px;
            background: white;
            border-radius: 8px;
            transition: var(--transition-smooth);
        }
        
        .guest-notice a:hover {
            background: var(--light-blue);
            transform: translateY(-2px);
        }

        /* Recomendaciones */
        .recommendations {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-radius: 20px;
            padding: 40px;
            margin: 40px 0;
        }
        
        .recommendations h3 {
            text-align: center;
            font-size: 2rem;
            color: #1e7e34;
            margin-bottom: 30px;
        }
        
        .recommendations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .recommendation-item {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border-bottom: 5px solid var(--nature-color);
        }
        
        .recommendation-item i {
            font-size: 2.5rem;
            color: var(--nature-color);
            margin-bottom: 15px;
        }
        
        .recommendation-item h4 {
            color: #212529;
            margin-bottom: 10px;
        }
        
        .recommendation-item p {
            color: #6c757d;
            font-size: 0.95rem;
        }

        /* Footer Styles */
        .main-footer {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 60px 0 30px;
            margin-top: 50px;
            position: relative;
            overflow: hidden;
        }

        .main-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-nature);
        }

        .footer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .footer-section h3 {
            font-size: 1.4rem;
            margin-bottom: 25px;
            color: var(--nature-color);
            font-family: 'Montserrat', sans-serif;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background: var(--nature-color);
            border-radius: 2px;
        }

        .footer-section p {
            color: #b0b7c3;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #b0b7c3;
            text-decoration: none;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-links a:hover {
            color: var(--nature-color);
            transform: translateX(5px);
        }

        .footer-social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .footer-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            font-size: 1.2rem;
            transition: var(--transition-smooth);
        }

        .footer-social a:hover {
            background: var(--nature-color);
            transform: translateY(-5px);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #b0b7c3;
        }

        .contact-item i {
            color: var(--nature-color);
            font-size: 1.2rem;
            width: 25px;
        }

        .footer-bottom {
            max-width: 1400px;
            margin: 50px auto 0;
            padding: 25px 30px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: #b0b7c3;
            font-size: 0.9rem;
        }

        .copyright {
            margin-bottom: 10px;
        }

        .footer-disclaimer {
            font-size: 0.85rem;
            color: #8a93a7;
            font-style: italic;
        }
        
        @media (max-width: 1200px) {
            .tourism-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .tourism-header h1 {
                font-size: 2.8rem;
            }
            
            .tourism-content {
                padding: 30px;
            }
            
            .search-filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .btn-search {
                margin-top: 10px;
            }
            
            .header-container {
                flex-direction: column;
                gap: 20px;
                padding: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 0;
            }
            
            .tourism-header {
                padding: 40px 20px;
            }
            
            .tourism-header h1 {
                font-size: 2.2rem;
            }
            
            .tourism-header p {
                font-size: 1.1rem;
            }
            
            .tourism-content {
                padding: 20px;
            }
            
            .tourism-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .tourism-card {
                max-width: 100%;
            }
            
            .tourism-header-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .tourism-price {
                text-align: left;
            }
            
            .tourism-actions {
                flex-direction: column;
            }
            
            .events-section {
                padding: 30px 20px;
            }
            
            .events-section h2 {
                font-size: 1.8rem;
            }
            
            .event-card {
                flex-direction: column;
                text-align: center;
                padding: 20px;
            }
            
            .event-date {
                width: 100%;
                max-width: 120px;
                margin: 0 auto 15px;
            }
            
            .event-location {
                justify-content: center;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .quick-stats {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .events-section {
                padding: 25px 15px;
            }
            
            .events-section h2 {
                font-size: 1.5rem;
            }
            
            .event-card {
                padding: 15px;
            }
            
            .event-date .day {
                font-size: 1.8rem;
            }
            
            .tourism-header-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .tourism-price {
                text-align: left;
            }
            
            .activity-tag {
                font-size: 0.8rem;
                padding: 5px 10px;
            }
        }
        
        /* Animaciones */
        @keyframes containerEntrance {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes float {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }
        
        @keyframes titleGlow {
            from {
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            }
            to {
                text-shadow: 2px 2px 8px rgba(255, 255, 255, 0.3), 0 0 20px rgba(255, 255, 255, 0.2);
            }
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }
        }
        
        /* Aplicar animaciones iniciales */
        .tourism-card,
        .event-card,
        .stat-box,
        .recommendation-item {
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo-container">
                <a href="../index.php" class="logo-link">
                    <div class="logo-text">Alma Viajera</div>
                </a>
            </div>
            
            <nav class="nav-links">
                <a href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="hoteles.php">
                    <i class="fas fa-hotel"></i> Hoteles
                </a>
                <a href="sitios_turisticos.php" class="active">
                    <i class="fas fa-map-marked-alt"></i> Sitios Turísticos
                </a>
                <a href="eventos.php">
                    <i class="fas fa-calendar-alt"></i> Eventos
                </a>
                <a href="transporte.php">
                    <i class="fas fa-route"></i> Transporte
                </a>
            </nav>
            
            <div class="user-status">
                <i class="fas fa-user-clock"></i>
                <span>Modo Invitado</span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="tourism-container">
        <div class="tourism-header">
            <h1>Sitios Turísticos</h1>
            <p>Descubre los lugares más increíbles de Girardot y sus alrededores. Desde balnearios y parques acuáticos hasta miradores con vistas espectaculares.</p>
            
            <div class="search-filters">
                <div class="filter-group">
                    <label for="categoria"><i class="fas fa-tag"></i> Categoría</label>
                    <select id="categoria">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo strtolower($categoria); ?>"><?php echo $categoria; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="ubicacion"><i class="fas fa-map-marker-alt"></i> Ubicación</label>
                    <select id="ubicacion">
                        <option value="">Todas las ubicaciones</option>
                        <?php foreach ($ubicaciones as $ubicacion): ?>
                            <option value="<?php echo strtolower($ubicacion); ?>"><?php echo $ubicacion; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="precio"><i class="fas fa-dollar-sign"></i> Tipo de Entrada</label>
                    <select id="precio">
                        <option value="">Todos</option>
                        <option value="gratuito">Gratuito</option>
                        <option value="economico">Económico ($0 - $15,000)</option>
                        <option value="moderado">Moderado ($15,000 - $30,000)</option>
                        <option value="premium">Premium (+$30,000)</option>
                    </select>
                </div>
                
                <button class="btn-search" id="buscar-sitios">
                    <i class="fas fa-search"></i> Buscar Sitios
                </button>
            </div>
        </div>
        
        <div class="tourism-content">
            <!-- Estadísticas Rápidas -->
            <div class="quick-stats">
                <div class="stat-box">
                    <i class="fas fa-map-marked-alt"></i>
                    <h3><?php echo $total_sitios; ?></h3>
                    <p>Sitios Turísticos</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-star"></i>
                    <h3><?php echo $sitios_recomendados; ?></h3>
                    <p>Recomendados</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-water"></i>
                    <h3><?php echo $balnearios; ?></h3>
                    <p>Balnearios</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-mountain"></i>
                    <h3><?php echo $miradores; ?></h3>
                    <p>Miradores</p>
                </div>
            </div>
            
            <!-- Sección de Eventos Especiales -->
            <div class="events-section">
                <h2><i class="fas fa-calendar-alt"></i> Eventos y Festivales</h2>
                <div class="events-grid">
                    <?php foreach ($eventos as $evento): ?>
                    <div class="event-card">
                        <div class="event-date">
                            <div class="month"><?php echo explode(' ', $evento['fecha'])[1] ?? 'Jul'; ?></div>
                            <div class="day"><?php echo explode('-', $evento['fecha'])[0] ?? '15'; ?></div>
                        </div>
                        <div class="event-info">
                            <h3><?php echo $evento['nombre']; ?></h3>
                            <p><?php echo $evento['descripcion']; ?></p>
                            <div class="event-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo $evento['lugar']; ?>
                            </div>
                            <?php if ($evento['gratuito']): ?>
                            <div class="free-badge">
                                <i class="fas fa-gift"></i> Evento Gratuito
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Sección de Sitios Turísticos -->
            <div class="section-title">
                <h2>Lugares para Visitar</h2>
            </div>
            
            <div class="guest-notice">
                <h4><i class="fas fa-info-circle"></i> Modo Invitado - Acceso Limitado</h4>
                <p>Estás explorando los sitios turísticos en modo invitado. Para acceder a guías detalladas, horarios especiales y tours guiados, necesitas <a href="registro.php"><i class="fas fa-user-plus"></i> crear una cuenta</a> o <a href="login.php"><i class="fas fa-sign-in-alt"></i> iniciar sesión</a>.</p>
            </div>
            
            <div class="tourism-grid">
                <?php if (empty($sitios_turisticos)): ?>
                    <div class="no-sites">
                        <i class="fas fa-map-marked-alt"></i>
                        <h3>No hay sitios turísticos disponibles</h3>
                        <p>Actualmente no hay sitios turísticos registrados. Vuelve más tarde o contacta al administrador.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($sitios_turisticos as $index => $sitio): ?>
                    <div class="tourism-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                        <div class="tourism-image">
                            <!-- En un caso real, mostraría la imagen del sitio -->
                            <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #<?php echo dechex(rand(100, 200)); ?><?php echo dechex(rand(150, 200)); ?><?php echo dechex(rand(100, 150)); ?> 0%, #<?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?><?php echo dechex(rand(50, 150)); ?> 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                <?php
                                $icono = match($sitio['categoria'] ?? '') {
                                    'Balneario', 'Parque Acuático' => 'fas fa-swimming-pool',
                                    'Paseo Peatonal' => 'fas fa-walking',
                                    'Sitio Religioso' => 'fas fa-church',
                                    'Monumento Histórico' => 'fas fa-landmark',
                                    'Mirador' => 'fas fa-mountain',
                                    'Museo' => 'fas fa-university',
                                    'Turismo Rural' => 'fas fa-tree',
                                    default => 'fas fa-map-marked-alt'
                                };
                                ?>
                                <i class="<?php echo $icono; ?>"></i>
                            </div>
                            <div class="tourism-badge"><?php echo $sitio['categoria'] ?? 'Sin categoría'; ?></div>
                            <?php if (isset($sitio['recomendado']) && $sitio['recomendado']): ?>
                            <div class="recomendado-badge">
                                <i class="fas fa-thumbs-up"></i> Recomendado
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="tourism-info">
                            <div class="tourism-header-info">
                                <div class="tourism-title">
                                    <h3><?php echo htmlspecialchars($sitio['nombre']); ?></h3>
                                    <div class="tourism-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars($sitio['ubicacion']); ?></span>
                                    </div>
                                </div>
                                <div class="tourism-price">
                                    <div class="price-amount"><?php echo formatearPrecio($sitio['precio_entrada'] ?? 0); ?></div>
                                    <?php if (($sitio['precio_entrada'] ?? 0) > 0): ?>
                                    <div class="price-label">entrada general</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="tourism-rating">
                                <div class="stars"><?php echo mostrarEstrellas($sitio['calificacion'] ?? 4.0); ?></div>
                                <div class="rating-number"><?php echo number_format($sitio['calificacion'] ?? 4.0, 1); ?></div>
                            </div>
                            
                            <p class="tourism-description"><?php echo htmlspecialchars($sitio['descripcion']); ?></p>
                            
                            <div class="tourism-schedule">
                                <i class="fas fa-clock"></i>
                                <span>Horario: <?php echo htmlspecialchars($sitio['horario'] ?? 'Horario no especificado'); ?></span>
                            </div>
                            
                            <div class="tourism-activities">
                                <?php 
                                $actividades = $sitio['actividades'] ?? [];
                                foreach ($actividades as $actividad): 
                                ?>
                                <div class="activity-tag">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo htmlspecialchars($actividad); ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="tourism-actions">
                                <a href="sitio-detalle.php?id=<?php echo $sitio['id']; ?>" class="btn-tourism btn-details">
                                    <i class="fas fa-info-circle"></i> Ver Detalles
                                </a>
                                <button class="btn-tourism btn-directions" onclick="mostrarModalReserva()">
                                    <i class="fas fa-directions"></i> Cómo llegar
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Recomendaciones para tu visita -->
            <div class="recommendations">
                <h3><i class="fas fa-lightbulb"></i> Recomendaciones para tu Visita</h3>
                <div class="recommendations-grid">
                    <div class="recommendation-item">
                        <i class="fas fa-tshirt"></i>
                        <h4>Vestimenta</h4>
                        <p>Ropa fresca, traje de baño, bloqueador solar y gorro para los balnearios. Zapatos cómodos para caminar.</p>
                    </div>
                    <div class="recommendation-item">
                        <i class="fas fa-clock"></i>
                        <h4>Mejor Época</h4>
                        <p>Diciembre a Marzo y Julio son los meses con mejor clima para visitar los sitios turísticos.</p>
                    </div>
                    <div class="recommendation-item">
                        <i class="fas fa-camera"></i>
                        <h4>Fotografía</h4>
                        <p>No olvides tu cámara. Los atardeceres desde el Mirador de la Cruz son espectaculares.</p>
                    </div>
                    <div class="recommendation-item">
                        <i class="fas fa-umbrella-beach"></i>
                        <h4>Días de Sol</h4>
                        <p>Los fines de semana los balnearios están más concurridos. Visita entre semana para mayor tranquilidad.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Alma Viajera</h3>
                <p>Tu guía turística para explorar Girardot y sus alrededores. Descubre los mejores sitios, planifica tus visitas y vive experiencias inolvidables.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Enlaces Rápidos</h3>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a></li>
                    <li><a href="sitios_turisticos.php" class="active"><i class="fas fa-map-marked-alt"></i> Sitios Turísticos</a></li>
                    <li><a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a></li>
                    <li><a href="transporte.php"><i class="fas fa-route"></i> Transporte</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contacto Turístico</h3>
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Girardot, Cundinamarca, Colombia</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span>+57 321 456 7890</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>turismo@almaviajera.com</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <span>Oficina de Turismo: 8:00 AM - 6:00 PM</span>
                    </div>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Modo Invitado</h3>
                <p>Estás explorando los sitios turísticos como invitado. Para acceder a información exclusiva y tours guiados, crea tu cuenta gratuita.</p>
                <a href="registro.php" style="margin-top: 10px; padding: 10px 20px; background: var(--gradient-nature); color: white; border-radius: 8px; text-decoration: none; display: inline-block;">
                    <i class="fas fa-user-plus"></i> Crear Cuenta Gratis
                </a>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> Alma Viajera - Girardot. Todos los derechos reservados.
            </div>
            <div class="footer-disclaimer">
                <i class="fas fa-info-circle"></i> Los horarios y precios mostrados son de referencia y pueden variar.
            </div>
        </div>
    </footer>
    
    <!-- Modal para información de cómo llegar -->
    <div id="directionsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 20px; padding: 40px; max-width: 500px; width: 90%; text-align: center; box-shadow: var(--shadow-heavy);">
            <div style="font-size: 4rem; color: var(--nature-color); margin-bottom: 20px;">
                <i class="fas fa-map-signs"></i>
            </div>
            <h3 style="color: var(--nature-color); margin-bottom: 15px; font-size: 1.8rem;">¿Cómo llegar?</h3>
            <p style="color: #495057; line-height: 1.6; margin-bottom: 25px;">
                Para acceder a indicaciones detalladas, mapas interactivos y recomendaciones de rutas, necesitas tener una cuenta en Alma Viajera. Regístrate gratuitamente y disfruta de información exclusiva.
            </p>
            <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 30px;">
                <a href="registro.php" style="padding: 12px 30px; background: var(--gradient-nature); color: white; border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <i class="fas fa-user-plus"></i> Crear Cuenta Gratis
                </a>
                <a href="login.php" style="padding: 12px 30px; background: #c3e6cb; color: #1e7e34; border-radius: 10px; text-decoration: none; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px; border: 2px solid var(--nature-color);">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </a>
            </div>
            <button onclick="cerrarModal()" style="margin-top: 25px; padding: 8px 20px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer;">
                Seguir Explorando
            </button>
        </div>
    </div>
    
    <script>
        // Filtrar sitios turísticos
        document.getElementById('buscar-sitios').addEventListener('click', function() {
            const categoria = document.getElementById('categoria').value.toLowerCase();
            const ubicacion = document.getElementById('ubicacion').value.toLowerCase();
            const precio = document.getElementById('precio').value;
            
            const sitios = document.querySelectorAll('.tourism-card');
            let sitiosVisibles = 0;
            
            sitios.forEach(sitio => {
                const sitiocategoria = sitio.querySelector('.tourism-badge').textContent.toLowerCase();
                const sitioubiacion = sitio.querySelector('.tourism-location span').textContent.toLowerCase();
                const precioText = sitio.querySelector('.price-amount').textContent;
                const esGratuito = precioText.includes('Gratuita');
                let precioValor = 0;
                
                if (!esGratuito) {
                    precioValor = parseInt(precioText.replace(/[^0-9]/g, ''));
                }
                
                let mostrar = true;
                
                if (categoria && !sitiocategoria.includes(categoria)) {
                    mostrar = false;
                }
                
                if (ubicacion && !sitioubiacion.includes(ubicacion)) {
                    mostrar = false;
                }
                
                if (precio === 'gratuito' && !esGratuito) {
                    mostrar = false;
                } else if (precio === 'economico' && (esGratuito || precioValor > 15000)) {
                    mostrar = false;
                } else if (precio === 'moderado' && (precioValor < 15000 || precioValor > 30000)) {
                    mostrar = false;
                } else if (precio === 'premium' && precioValor < 30000) {
                    mostrar = false;
                }
                
                if (mostrar) {
                    sitio.style.display = 'block';
                    sitiosVisibles++;
                    sitio.style.animation = 'fadeInUp 0.6s ease forwards';
                } else {
                    sitio.style.display = 'none';
                }
            });
        });
        
        // Funciones para el modal
        function mostrarModalReserva() {
            document.getElementById('directionsModal').style.display = 'flex';
        }
        
        function cerrarModal() {
            document.getElementById('directionsModal').style.display = 'none';
        }
        
        // Cerrar modal al hacer clic fuera
        document.getElementById('directionsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarModal();
            }
        });
        
        // Animación de entrada para tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const tourismCards = document.querySelectorAll('.tourism-card');
            const eventCards = document.querySelectorAll('.event-card');
            const statBoxes = document.querySelectorAll('.stat-box');
            const recommendationItems = document.querySelectorAll('.recommendation-item');
            
            tourismCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100);
            });
            
            eventCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100 + 200);
            });
            
            statBoxes.forEach((box, index) => {
                setTimeout(() => {
                    box.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100 + 400);
            });
            
            recommendationItems.forEach((item, index) => {
                setTimeout(() => {
                    item.style.animation = `fadeInUp 0.6s ease forwards`;
                }, index * 100 + 600);
            });
            
            // Cambiar enlace activo en el header
            const currentUrl = window.location.href;
            const navLinks = document.querySelectorAll('.nav-links a');
            
            navLinks.forEach(link => {
                if (link.href === currentUrl) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>