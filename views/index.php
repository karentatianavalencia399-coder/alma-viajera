<?php
session_start();
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/SitioTuristico.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Emergencia.php';
require_once __DIR__ . '/../models/Transporte.php';

$db   = new Database();
$conn = $db->getConnection();

// Datos reales de BD
$hoteles  = (new Hotel())->getAll(['estado'=>'activo']);
$sitios   = (new SitioTuristico())->getAll(['estado'=>'activo']);
$eventos  = (new Evento())->getAll(['estado'=>'activo']);
$emergencias = (new Emergencia())->getAll();
$transportes = (new Transporte())->getAll(['estado'=>'activo']);

$total_hoteles  = count($hoteles);
$total_sitios   = count($sitios);
$total_eventos  = count($eventos);

// Usuario logueado
$usuario_nombre = $_SESSION['nombre'] ?? null;
$usuario_rol    = $_SESSION['rol']    ?? 'invitado';
$es_usuario     = isset($_SESSION['rol']) && $_SESSION['rol'] === 'usuario';

// Puntos para el mapa en JSON
$puntos_mapa = [];
foreach ($hoteles as $h) {
    $lat = $h['latitud']  ?? null;
    $lng = $h['longitud'] ?? null;
    $puntos_mapa[] = [
        'id'     => (int)$h['id'],
        'tipo'   => 'hotel',
        'nombre' => $h['nombre'],
        'dir'    => $h['direccion'] ?? '',
        'precio' => $h['precio_noche'] > 0 ? '$'.number_format($h['precio_noche'],0,',','.') : 'Consultar',
        'cat'    => $h['categoria'] ?? '',
        'lat'    => $lat ? (float)$lat : (4.3025 + (crc32($h['nombre']) % 100)/5000),
        'lng'    => $lng ? (float)$lng : (-74.7987 + (crc32($h['nombre'].'x') % 100)/5000),
        'img'    => !empty($h['imagen']) && $h['imagen'] !== 'hotel_default.jpg' ? '../uploads/'.$h['imagen'] : null,
        'url'    => 'hotel_detalle.php?id='.(int)$h['id'],
    ];
}
foreach ($sitios as $s) {
    $puntos_mapa[] = [
        'id'     => (int)$s['id'],
        'tipo'   => 'sitio',
        'nombre' => $s['nombre'],
        'dir'    => $s['ciudad'] ?? 'Girardot',
        'precio' => ($s['costo_entrada'] ?? 0) > 0 ? '$'.number_format($s['costo_entrada'],0,',','.') : 'Gratis',
        'cat'    => $s['tipo'] ?? '',
        'lat'    => 4.3025 + (crc32($s['nombre']) % 150)/5000,
        'lng'    => -74.7987 + (crc32($s['nombre'].'y') % 150)/5000,
        'url'    => 'sitio_detalle.php?id='.(int)$s['id'],
    ];
}
foreach ($emergencias as $em) {
    $cats = Emergencia::CATEGORIAS;
    $cat  = $cats[$em['categoria']] ?? ['label'=>$em['categoria'],'color'=>'#999'];
    $puntos_mapa[] = [
        'id'     => (int)$em['id'],
        'tipo'   => 'emergencia',
        'subtipo'=> $em['categoria'],
        'nombre' => $em['nombre'],
        'dir'    => $em['direccion'] ?? '',
        'precio' => $em['telefono']  ?? '',
        'cat'    => $cat['label'],
        'color'  => $cat['color'],
        'lat'    => $em['latitud']  ? (float)$em['latitud']  : (4.3025 + (crc32($em['nombre']) % 80)/5000),
        'lng'    => $em['longitud'] ? (float)$em['longitud'] : (-74.7987 + (crc32($em['nombre'].'z') % 80)/5000),
    ];
}
foreach ($eventos as $ev) {
    $puntos_mapa[] = [
        'id'     => (int)$ev['id'],
        'tipo'   => 'evento',
        'nombre' => $ev['titulo'],
        'dir'    => ($ev['ubicacion'] ?? '').', '.($ev['ciudad'] ?? 'Girardot'),
        'precio' => ($ev['costo'] ?? 0) > 0 ? '$'.number_format($ev['costo'],0,',','.') : 'Gratis',
        'cat'    => $ev['categoria'] ?? '',
        'lat'    => 4.3025 + (crc32($ev['titulo']) % 120)/5000,
        'lng'    => -74.7987 + (crc32($ev['titulo'].'e') % 120)/5000,
        'url'    => 'evento_detalle.php?id='.(int)$ev['id'],
    ];
}
foreach ($transportes as $t) {
    $puntos_mapa[] = [
        'id'     => (int)$t['id'],
        'tipo'   => 'transporte',
        'nombre' => $t['empresa'],
        'dir'    => trim(($t['origen'] ?? '').' → '.($t['destino'] ?? '')),
        'precio' => ($t['precio_aproximado'] ?? 0) > 0 ? '$'.number_format($t['precio_aproximado'],0,',','.') : 'Consultar',
        'cat'    => $t['tipo'] ?? '',
        'lat'    => 4.3025 + (crc32($t['empresa'].$t['id']) % 130)/5000,
        'lng'    => -74.7987 + (crc32($t['empresa'].$t['id'].'t') % 130)/5000,
        'url'    => 'transporte_detalle.php?id='.(int)$t['id'],
    ];
}

// ── Deep-link del asistente de rutas: ?ir_a=tipo:id (desde páginas de detalle) ──
$ir_a = isset($_GET['ir_a']) ? preg_replace('/[^a-z0-9_:]/i', '', $_GET['ir_a']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Yakü · Girardot</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{font-family:'Inter',-apple-system,sans-serif;background:#f4f6f8;color:#1a2e22}

/* ── NAVBAR ── */
.nav{
    background:#0F1923;
    display:flex;align-items:center;justify-content:space-between;
    padding:0 32px;height:56px;
    position:sticky;top:0;z-index:1000;
}
.nav-logo{display:flex;align-items:center;gap:10px;color:#fff;font-weight:700;font-size:16px;text-decoration:none;}
.nav-logo .sq{width:32px;height:32px;background:#27AE60;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;}
.nav-links{display:flex;gap:4px;}
.nav-links a{
    padding:6px 14px;border-radius:6px;
    color:rgba(255,255,255,0.7);font-size:13px;font-weight:500;
    text-decoration:none;transition:all .15s;
}
.nav-links a:hover{background:rgba(255,255,255,0.08);color:#fff;}
.nav-links a.active{background:rgba(39,174,96,0.2);color:#27AE60;}
.nav-links a.emerg{color:#e74c3c;}
.nav-links a.emerg:hover{background:rgba(231,76,60,0.15);}
.nav-right{display:flex;align-items:center;gap:10px;}
.nav-right-group{display:flex;align-items:center;gap:12px;}
.nav-user{font-size:13px;color:rgba(255,255,255,0.6);}
.nav-btn{
    padding:7px 16px;border-radius:7px;font-size:13px;font-weight:600;
    text-decoration:none;transition:all .15s;
}
.nav-btn.outline{border:1.5px solid rgba(255,255,255,0.2);color:#fff;}
.nav-btn.outline:hover{border-color:#27AE60;color:#27AE60;}
.nav-btn.solid{background:#27AE60;color:#fff;border:1.5px solid #27AE60;}
.nav-btn.solid:hover{background:#1e8a4a;}

/* ── MENÚ HAMBURGUESA (móvil) ── */
.nav-toggle{display:none;background:none;border:none;color:#fff;font-size:20px;cursor:pointer;padding:6px;line-height:1;}
.nav-drawer-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:1999;opacity:0;pointer-events:none;transition:opacity .2s ease;}
.nav-drawer-overlay.open{opacity:1;pointer-events:auto;}
.nav-drawer{position:fixed;top:0;bottom:0;left:0;width:270px;max-width:80vw;background:#fff;z-index:2000;transform:translateX(-100%);transition:transform .25s ease;display:flex;flex-direction:column;box-shadow:2px 0 20px rgba(0,0,0,0.2);}
.nav-drawer.open{transform:translateX(0);}
.nav-drawer-head{display:flex;align-items:center;justify-content:space-between;padding:0 16px;height:56px;background:#0F1923;flex-shrink:0;}
.nav-drawer-close{background:none;border:none;color:#fff;font-size:18px;cursor:pointer;padding:6px;}
.nav-drawer-links{display:flex;flex-direction:column;padding:10px 0;overflow-y:auto;}
.nav-drawer-links a{display:flex;align-items:center;gap:12px;padding:13px 20px;color:#1a2e22;text-decoration:none;font-size:14.5px;font-weight:500;}
.nav-drawer-links a:hover{background:#f4f9f6;}
.nav-drawer-links a.active{color:#27AE60;background:#eaf6ef;}
.nav-drawer-links a.emerg{color:#e74c3c;}
.nav-drawer-footer{border-top:1px solid #eee;padding:12px 20px 20px;display:flex;flex-direction:column;gap:10px;}
.nav-drawer-footer .nav-user{font-size:13px;color:#6B8A75;}
.nav-drawer-footer .nav-btn{text-align:center;}

/* ── HERO ── */
.hero{
    background:linear-gradient(160deg,#0F1923 0%,#1a3a2a 60%,#0e3d1e 100%);
    padding:60px 32px 50px;
    position:relative;overflow:hidden;
}
.hero::before{content:'';position:absolute;width:500px;height:500px;border-radius:50%;background:rgba(39,174,96,0.07);top:-100px;right:-100px;pointer-events:none;}
.hero-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 340px;gap:40px;align-items:center;}
.hero-eyebrow{font-size:11px;font-weight:700;letter-spacing:0.2em;color:#F5A623;text-transform:uppercase;margin-bottom:14px;}
.hero-h1{font-size:40px;font-weight:700;line-height:1.15;color:#fff;margin-bottom:16px;}
.hero-p{font-size:15px;color:rgba(255,255,255,0.65);line-height:1.7;margin-bottom:28px;}
.hero-btns{display:flex;gap:12px;flex-wrap:wrap;}
.hero-btn-p{padding:12px 24px;background:#27AE60;color:#fff;border-radius:9px;font-size:14px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:background .2s;}
.hero-btn-p:hover{background:#1e8a4a;}
.hero-btn-s{padding:12px 24px;border:1.5px solid rgba(255,255,255,0.25);color:#fff;border-radius:9px;font-size:14px;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:all .2s;}
.hero-btn-s:hover{border-color:#27AE60;color:#27AE60;}

/* Stats cards */
.hero-stats{display:flex;flex-direction:column;gap:12px;}
.stat-card{background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;}
.stat-num{font-size:32px;font-weight:700;color:#F5A623;line-height:1;}
.stat-info .lbl{font-size:13px;font-weight:600;color:#fff;}
.stat-info .sub{font-size:11px;color:rgba(255,255,255,0.4);margin-top:2px;}
.stat-platform{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,0.6);}
.stat-dot{width:8px;height:8px;border-radius:50%;background:#27AE60;flex-shrink:0;}

/* ── SECCIÓN MAPA ── */
.section{padding:48px 32px;}
.section-inner{max-width:1100px;margin:0 auto;}
.section-label{font-size:10px;font-weight:700;letter-spacing:0.2em;color:#27AE60;text-transform:uppercase;margin-bottom:10px;}
.section-title{font-size:26px;font-weight:700;color:#0D2B1B;margin-bottom:6px;}
.section-sub{font-size:14px;color:#6B8A75;margin-bottom:24px;}

#mapa{width:100%;height:480px;border-radius:14px;overflow:hidden;border:1px solid #e0ece6;box-shadow:0 4px 24px rgba(0,0,0,0.08);}

/* Leyenda mapa */
.map-leyenda{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px;}
.map-ley-item{display:flex;align-items:center;gap:6px;font-size:12px;color:#3D5A47;font-weight:500;}
.map-ley-dot{width:12px;height:12px;border-radius:50%;flex-shrink:0;}

/* ── ASISTENTE DE RUTAS ── */
.ar-barra{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;}
.ar-btn-ubicar{padding:10px 18px;background:#0F1923;color:#fff;border:none;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:background .2s;}
.ar-btn-ubicar:hover{background:#1a2a35;}
.ar-estado{font-size:13px;color:#3D5A47;}
.ar-panel{display:none;margin-top:16px;background:#f4f9f6;border:1px solid #dcece2;border-radius:12px;padding:18px 20px;}
.ar-panel.ar-visible{display:block;}
.ar-panel-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;}
.ar-panel-head h4{font-size:14px;font-weight:700;color:#0D2B1B;display:flex;align-items:center;gap:8px;}
.ar-btn-cerrar{background:none;border:none;color:#6B8A75;font-size:14px;cursor:pointer;}
#ar-resumen{display:flex;gap:18px;flex-wrap:wrap;margin-bottom:12px;}
.ar-resumen-item{font-size:13px;font-weight:600;color:#27AE60;display:flex;align-items:center;gap:6px;}
.ar-resumen-destino{font-size:13px;color:#3D5A47;}
.ar-lista-pasos{padding-left:20px;max-height:220px;overflow-y:auto;}
.ar-lista-pasos li{font-size:13px;color:#3D5A47;margin-bottom:8px;line-height:1.5;}
.ar-paso-dist{color:#94a89c;font-size:12px;}
.ar-paso-actual{color:#0D2B1B;font-weight:700;background:#eaf6ef;padding:6px 8px;border-radius:8px;list-style:none;margin-left:-8px;border-left:3px solid #27AE60;}
.ar-controles-navegacion{display:flex;gap:8px;align-items:center;margin:10px 0;}
.ar-btn-navegar{padding:8px 14px;background:#27AE60;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:background .2s;}
.ar-btn-navegar:hover{background:#1e8a4a;}
.ar-btn-navegar.ar-navegando{background:#c0392b;}
.ar-btn-navegar.ar-navegando:hover{background:#a53125;}
.ar-btn-voz{width:32px;height:32px;flex-shrink:0;border-radius:8px;border:1.5px solid #e0ece6;background:#fff;color:#3D5A47;cursor:pointer;display:none;align-items:center;justify-content:center;font-size:13px;}
.ar-btn-voz:hover{border-color:#27AE60;color:#0D2B1B;}
.lf-popup-btn{cursor:pointer;border:none;}

/* ── LAYOUT MAPA + CHAT ── */
.section-inner-mapa{max-width:1320px;}
.mapa-chat-grid{display:grid;grid-template-columns:1fr 300px;gap:16px;align-items:start;}
@media(max-width:1100px){.mapa-chat-grid{grid-template-columns:1fr 260px;}}
@media(max-width:900px){.mapa-chat-grid{grid-template-columns:1fr;}}

/* ── CHAT DEL ASISTENTE ── */
.ac-widget{background:#fff;border:1px solid #e0ece6;border-radius:14px;box-shadow:0 4px 24px rgba(0,0,0,0.08);display:flex;flex-direction:column;height:480px;overflow:hidden;}
.ac-header{background:linear-gradient(135deg,#0F1923 0%,#123625 55%,#0f4d2e 100%);color:#fff;padding:14px 16px;flex-shrink:0;position:relative;overflow:hidden;}
.ac-header::after{content:'';position:absolute;top:-50%;right:-15%;width:150px;height:150px;background:radial-gradient(circle,rgba(79,209,197,0.35),transparent 70%);pointer-events:none;}
.ac-header-top{display:flex;align-items:center;gap:10px;position:relative;z-index:1;}
.ac-header-icon{width:34px;height:34px;border-radius:10px;background:rgba(79,209,197,0.15);border:1px solid rgba(79,209,197,0.4);display:flex;align-items:center;justify-content:center;font-size:15px;color:#4FD1C5;flex-shrink:0;box-shadow:0 0 16px rgba(79,209,197,0.4);}
.ac-header-title{font-size:14.5px;font-weight:800;letter-spacing:.01em;display:flex;align-items:center;gap:9px;}
.ac-badge-ia{font-size:9px;font-weight:700;background:#4FD1C5;color:#0F1923;padding:3px 8px 3px 12px;border-radius:20px;letter-spacing:.05em;position:relative;}
.ac-badge-ia::before{content:'';position:absolute;left:5px;top:50%;width:6px;height:6px;background:#0F1923;border-radius:50%;transform:translateY(-50%);box-shadow:0 0 0 0 rgba(15,25,35,.5);animation:ac-pulse 1.6s infinite;}
.ac-header-sub{font-size:11px;color:rgba(255,255,255,0.55);margin-top:4px;position:relative;z-index:1;}
@keyframes ac-pulse{0%{box-shadow:0 0 0 0 rgba(15,25,35,.45);}70%{box-shadow:0 0 0 5px rgba(15,25,35,0);}100%{box-shadow:0 0 0 0 rgba(15,25,35,0);}}
.ac-mensajes{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;background:#f9fbfa;}
.ac-burbuja{max-width:92%;font-size:12.5px;line-height:1.5;padding:9px 12px;border-radius:12px;}
.ac-asistente{background:#fff;border:1px solid #e6f0ea;color:#1a2e22;align-self:flex-start;border-bottom-left-radius:2px;}
.ac-usuario{background:#27AE60;color:#fff;align-self:flex-end;border-bottom-right-radius:2px;}
.ac-sub{color:#6B8A75;font-size:11.5px;}
.ac-nota{display:block;color:#94a89c;font-size:11px;margin-top:6px;}
.ac-opciones{display:flex;flex-direction:column;gap:6px;margin-top:8px;}
.ac-opcion-btn{padding:7px 10px;background:#eaf6ef;border:1px solid #cdeadb;color:#0D2B1B;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;text-align:left;font-family:inherit;}
.ac-opcion-btn:hover{background:#d9f0e3;}
.ac-ubicar-btn{margin-top:8px;padding:7px 12px;background:#0F1923;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-family:inherit;}
.ac-ubicar-btn:disabled{opacity:.6;cursor:wait;}
.ac-transporte-lista{display:flex;flex-direction:column;gap:6px;margin-top:8px;}
.ac-transporte-card{display:block;padding:8px 10px;background:#f4f9f6;border:1px solid #e0ece6;border-radius:8px;text-decoration:none;color:inherit;}
.ac-transporte-card:hover{border-color:#27AE60;}
.ac-transporte-tipo{font-size:10px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#27AE60;}
.ac-transporte-empresa{font-size:12.5px;font-weight:700;color:#0D2B1B;}
.ac-transporte-detalle{font-size:11.5px;color:#6B8A75;}
.ac-form{display:flex;gap:8px;padding:10px;border-top:1px solid #ecf3ef;flex-shrink:0;background:#fff;}
.ac-input{flex:1;border:1.5px solid #e0ece6;border-radius:9px;padding:9px 12px;font-size:12.5px;font-family:inherit;outline:none;}
.ac-input:focus{border-color:#27AE60;}
.ac-send-btn{width:38px;height:38px;border-radius:9px;background:#27AE60;color:#fff;border:none;cursor:pointer;flex-shrink:0;}
.ac-send-btn:hover{background:#1e8a4a;}

/* ── FUNCIONALIDADES ── */
.feat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:24px;}
@media(max-width:900px){.feat-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:500px){.feat-grid{grid-template-columns:1fr;}}
.feat-card{background:#fff;border:1px solid #e0ece6;border-radius:12px;padding:24px 20px;text-align:center;transition:box-shadow .2s,transform .15s;}
.feat-card:hover{box-shadow:0 6px 24px rgba(0,0,0,0.09);transform:translateY(-2px);}
.feat-icon{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:22px;}
.feat-title{font-size:15px;font-weight:700;color:#0D2B1B;margin-bottom:8px;}
.feat-desc{font-size:13px;color:#6B8A75;line-height:1.6;}

/* ── BANNER INVITADO ── */
.guest-banner{background:linear-gradient(135deg,#fff8e1 0%,#fef3cd 100%);border:1.5px solid #ffe082;border-radius:12px;padding:20px 24px;display:flex;align-items:center;gap:16px;margin-top:24px;}
.guest-banner-icon{font-size:28px;color:#F5A623;flex-shrink:0;}
.guest-banner h4{font-size:15px;font-weight:700;color:#856404;margin-bottom:4px;}
.guest-banner p{font-size:13px;color:#856404;opacity:.8;}
.guest-limits{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:10px;}
.guest-limit{font-size:12px;color:#856404;display:flex;align-items:center;gap:6px;}

/* ── FOOTER ── */
.footer{background:#0F1923;color:rgba(255,255,255,0.6);padding:40px 32px 24px;}
.footer-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:32px;margin-bottom:32px;}
@media(max-width:700px){.footer-inner{grid-template-columns:1fr 1fr;}}
.footer-logo{font-size:16px;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;margin-bottom:10px;}
.footer-logo .sq{width:28px;height:28px;background:#27AE60;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:13px;}
.footer-desc{font-size:12px;line-height:1.7;}
.footer-title{font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:rgba(255,255,255,0.4);margin-bottom:12px;}
.footer-links{list-style:none;}
.footer-links li{margin-bottom:7px;}
.footer-links a{font-size:13px;color:rgba(255,255,255,0.6);text-decoration:none;transition:color .15s;}
.footer-links a:hover{color:#27AE60;}
.footer-bottom{border-top:1px solid rgba(255,255,255,0.08);padding-top:20px;display:flex;justify-content:space-between;font-size:12px;flex-wrap:wrap;gap:8px;}

/* Popup Leaflet custom */
.lf-popup{min-width:200px;}
.lf-popup-title{font-weight:700;font-size:14px;color:#0D2B1B;margin-bottom:4px;}
.lf-popup-dir{font-size:12px;color:#6B8A75;margin-bottom:8px;}
.lf-popup-badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;margin-bottom:8px;}
.lf-popup-price{font-size:13px;font-weight:600;color:#27AE60;}
.lf-popup-btn{display:inline-block;margin-top:8px;padding:6px 14px;background:#27AE60;color:#fff;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;}

@media(max-width:800px){
    .hero-inner{grid-template-columns:1fr;}
    .hero-h1{font-size:28px;}
    .nav-links{display:none;}
    .nav-toggle{display:inline-flex;}
}

/* ── ASISTENTE FLOTANTE SOBRE EL MAPA (móvil) ── */
.mapa-visual{position:relative;z-index:0;}
@media(max-width:900px){
    .ac-widget.ac-flotante{
        position:absolute;left:10px;right:10px;bottom:10px;top:auto;
        height:auto;max-height:280px;z-index:1200;
        transition:transform .25s ease, opacity .25s ease;
    }
    .ac-widget.ac-flotante .ac-header{padding:10px 12px;}
    .ac-widget.ac-flotante .ac-header-icon{width:28px;height:28px;font-size:13px;}
    .ac-widget.ac-flotante .ac-header-title{font-size:12.5px;}
    .ac-widget.ac-flotante .ac-badge-ia{font-size:8px;padding:2px 6px 2px 10px;}
    .ac-widget.ac-flotante .ac-header-sub{font-size:10px;margin-top:2px;}
    .ac-widget.ac-flotante .ac-mensajes{padding:10px;gap:8px;}
    .ac-widget.ac-flotante .ac-burbuja{font-size:11.5px;padding:7px 10px;}
    .ac-widget.ac-flotante .ac-form{padding:8px;}
    .ac-widget.ac-flotante .ac-input{padding:7px 10px;font-size:11.5px;}
    .ac-widget.ac-flotante .ac-send-btn{width:32px;height:32px;}
    .ac-widget.ac-flotante.ac-minimizado{
        transform:translateY(120%);opacity:0;pointer-events:none;
    }
}
.ac-minimizar-btn{background:none;border:none;color:rgba(255,255,255,0.85);font-size:16px;cursor:pointer;padding:4px;position:absolute;top:12px;right:12px;z-index:2;display:none;}
.ac-widget.ac-flotante .ac-minimizar-btn{display:block;}
.ac-bubble{display:none;position:absolute;right:16px;bottom:16px;width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,#0F1923 0%,#123625 55%,#0f4d2e 100%);color:#4FD1C5;border:1px solid rgba(79,209,197,0.4);font-size:20px;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,0.3);cursor:pointer;z-index:1199;}
.ac-bubble.mostrar{display:flex;}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="nav">
    <a href="../index.php" class="nav-logo">
        <img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;">
    </a>
    <div class="nav-links">
        <a href="#" class="active"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emprendimientos.php" style="color:#F5A623;"><i class="fas fa-store"></i> Emprendimientos</a>
        <a href="emergencias.php" class="emerg"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-right-group">
        <div class="nav-right">
            <?php if ($es_usuario): ?>
                <a href="../perfil/logout.php" class="nav-btn outline"><i class="fas fa-sign-out-alt"></i> Salir</a>
            <?php else: ?>
                <a href="../perfil/login.php" class="nav-btn outline">Iniciar sesión</a>
                <a href="../perfil/registro.php" class="nav-btn solid">Crear cuenta</a>
            <?php endif; ?>
        </div>
        <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Abrir menú"><i class="fas fa-bars"></i></button>
    </div>
</nav>

<!-- MENÚ LATERAL MÓVIL -->
<div class="nav-drawer-overlay" id="nav-drawer-overlay"></div>
<nav class="nav-drawer" id="nav-drawer">
    <div class="nav-drawer-head">
        <img src="../public/img/logo-yaku.png" alt="Yakü" style="height:32px;width:auto;">
        <button type="button" class="nav-drawer-close" id="nav-drawer-close" aria-label="Cerrar menú"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="nav-drawer-links">
        <a href="#" class="active"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
        <a href="eventos.php"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emprendimientos.php" style="color:#F5A623;"><i class="fas fa-store"></i> Emprendimientos</a>
        <a href="emergencias.php" class="emerg"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-drawer-footer">
        <?php if ($es_usuario): ?>
            <span class="nav-user"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?></span>
            <a href="../perfil/logout.php" class="nav-btn outline"><i class="fas fa-sign-out-alt"></i> Salir</a>
        <?php else: ?>
            <a href="../perfil/login.php" class="nav-btn outline">Iniciar sesión</a>
            <a href="../perfil/registro.php" class="nav-btn solid">Crear cuenta</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-inner">
        <div>
            <div class="hero-eyebrow">Descubre Girardot, Cundinamarca</div>
            <h1 class="hero-h1">Cada río, cada calle,<br>cada atardecer tiene<br>una historia esperándote</h1>
            <p class="hero-p">Tu compañero perfecto para explorar el corazón turístico de Cundinamarca. Sin complicaciones<?php echo !$es_usuario ? ', sin registro' : ''; ?>.</p>
            <div class="hero-btns">
                <a href="hoteles.php" class="hero-btn-p"><i class="fas fa-hotel"></i> Explorar hoteles</a>
                <a href="#mapa-section" class="hero-btn-s"><i class="fas fa-map"></i> Ver mapa</a>
            </div>
        </div>
        <div class="hero-stats">
            <div class="stat-card">
                <div class="stat-num"><?php echo $total_hoteles; ?></div>
                <div class="stat-info"><div class="lbl">Hoteles</div><div class="sub">Alojamientos disponibles</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-num"><?php echo $total_sitios; ?></div>
                <div class="stat-info"><div class="lbl">Sitios Turísticos</div><div class="sub">Lugares por descubrir</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-num"><?php echo $total_eventos; ?></div>
                <div class="stat-info"><div class="lbl">Eventos</div><div class="sub">Actividades programadas</div></div>
            </div>
            <div class="stat-platform">
                <div class="stat-dot"></div>
                <div>
                    <div style="color:#fff;font-size:12px;font-weight:600;">Plataforma oficial de turismo</div>
                    <div style="font-size:11px;">Sec. Turismo · Girardot, Cundinamarca</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MAPA -->
<section class="section" id="mapa-section" style="background:#fff;">
    <div class="section-inner section-inner-mapa">
        <div class="section-label">Mapa interactivo de Girardot</div>
        <div class="section-title">Explora los puntos de la ciudad</div>
        <div class="section-sub">Hoteles, sitios turísticos, eventos y servicios de emergencia en tiempo real</div>

        <div class="ar-barra">
            <button type="button" class="ar-btn-ubicar" id="ar-btn-ubicar"><i class="fas fa-location-crosshairs"></i> Usar mi ubicación</button>
            <span class="ar-estado" id="ar-estado">Pulsa el botón y elige un punto en el mapa para trazar la ruta.</span>
        </div>

        <div class="mapa-chat-grid">
            <div>
                <div class="mapa-visual" id="mapa-visual">
                    <div id="mapa"></div>
                </div>
                <div class="map-leyenda">
                    <div class="map-ley-item"><div class="map-ley-dot" style="background:#2980b9"></div> Hotel</div>
                    <div class="map-ley-item"><div class="map-ley-dot" style="background:#e74c3c"></div> Hospital</div>
                    <div class="map-ley-item"><div class="map-ley-dot" style="background:#27AE60"></div> Sitio / Turismo</div>
                    <div class="map-ley-item"><div class="map-ley-dot" style="background:#8e44ad"></div> Evento / Farmacia</div>
                    <div class="map-ley-item"><div class="map-ley-dot" style="background:#e67e22"></div> Transporte</div>
                </div>

                <div class="ar-panel" id="ar-panel">
                    <div class="ar-panel-head">
                        <h4><i class="fas fa-route" style="color:#27AE60;"></i> Tu ruta</h4>
                        <button type="button" class="ar-btn-cerrar" id="ar-btn-cerrar"><i class="fas fa-xmark"></i> Cerrar</button>
                    </div>
                    <div id="ar-resumen"></div>
                    <div class="ar-controles-navegacion">
                        <button type="button" class="ar-btn-navegar" id="ar-btn-navegar" style="display:none;"><i class="fas fa-location-arrow"></i> Iniciar navegación</button>
                        <button type="button" class="ar-btn-voz" id="ar-btn-voz" title="Silenciar voz"><i class="fas fa-volume-high"></i></button>
                    </div>
                    <div id="ar-pasos"></div>
                </div>
            </div>

            <div class="ac-widget">
                <div class="ac-header">
                    <div class="ac-header-top">
                        <div class="ac-header-icon"><i class="fas fa-robot"></i></div>
                        <div class="ac-header-title">Asistente de Viaje <span class="ac-badge-ia">IA</span></div>
                    </div>
                    <div class="ac-header-sub">Dime a dónde ir y te trazo la ruta 🧭</div>
                    <button type="button" class="ac-minimizar-btn" id="ac-minimizar-btn" aria-label="Minimizar asistente"><i class="fas fa-chevron-down"></i></button>
                </div>
                <div class="ac-mensajes" id="ac-mensajes"></div>
                <form class="ac-form" id="ac-form">
                    <input type="text" class="ac-input" id="ac-input" placeholder="Ej: quiero ir al parque…" autocomplete="off"/>
                    <button type="submit" class="ac-send-btn"><i class="fas fa-paper-plane"></i></button>
                </form>
            </div>
            <button type="button" class="ac-bubble" id="ac-bubble" aria-label="Abrir asistente"><i class="fas fa-robot"></i></button>
        </div>
    </div>
</section>

<!-- FUNCIONALIDADES -->
<section class="section">
    <div class="section-inner">
        <div class="section-label">Qué puedes hacer</div>
        <div class="section-title">Funcionalidades disponibles</div>
        <div class="feat-grid">
            <a href="hoteles.php" class="feat-card" style="text-decoration:none;">
                <div class="feat-icon" style="background:#e3f0fd;color:#2980b9;"><i class="fas fa-hotel"></i></div>
                <div class="feat-title">Hoteles & Alojamiento</div>
                <div class="feat-desc">Descubre los mejores alojamientos con fotos, precios y ubicaciones estratégicas.</div>
            </a>
            <a href="sitios_turisticos.php" class="feat-card" style="text-decoration:none;">
                <div class="feat-icon" style="background:#e8f5ee;color:#27AE60;"><i class="fas fa-map-marker-alt"></i></div>
                <div class="feat-title">Atracciones Turísticas</div>
                <div class="feat-desc">Conoce los lugares más populares y experiencias únicas de Girardot.</div>
            </a>
            <a href="eventos.php" class="feat-card" style="text-decoration:none;">
                <div class="feat-icon" style="background:#fef9e0;color:#856404;"><i class="fas fa-calendar-alt"></i></div>
                <div class="feat-title">Eventos & Actividades</div>
                <div class="feat-desc">Mantente informado sobre festivales culturales y actividades programadas.</div>
            </a>
            <a href="transporte.php" class="feat-card" style="text-decoration:none;">
                <div class="feat-icon" style="background:#f0e8f8;color:#8e44ad;"><i class="fas fa-bus"></i></div>
                <div class="feat-title">Transporte</div>
                <div class="feat-desc">Encuentra las mejores opciones para moverte por Girardot y alrededores.</div>
            </a>
        </div>

        <?php if (!$es_usuario): ?>
        <div class="guest-banner">
            <div class="guest-banner-icon"><i class="fas fa-triangle-exclamation"></i></div>
            <div style="flex:1;">
                <h4>Limitaciones del acceso invitado</h4>
                <div class="guest-limits">
                    <div class="guest-limit"><i class="fas fa-times-circle"></i> Sin acceso a descuentos exclusivos</div>
                    <div class="guest-limit"><i class="fas fa-times-circle"></i> No puedes guardar favoritos</div>
                    <div class="guest-limit"><i class="fas fa-times-circle"></i> Sin notificaciones personalizadas</div>
                    <div class="guest-limit"><i class="fas fa-times-circle"></i> Acceso limitado a contenido premium</div>
                </div>
            </div>
            <div>
                <a href="../perfil/registro.php" style="display:inline-flex;align-items:center;gap:7px;padding:10px 18px;background:#F5A623;color:#fff;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap;">
                    <i class="fas fa-user-plus"></i> Crear cuenta
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="footer-logo"><img src="../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></div>
            <p class="footer-desc">Plataforma oficial de turismo de la Secretaría de Turismo de Girardot, Cundinamarca.</p>
            <div style="display:flex;gap:8px;margin-top:14px;">
                <div style="width:10px;height:10px;border-radius:50%;background:#e74c3c;"></div>
                <div style="width:10px;height:10px;border-radius:50%;background:#F5A623;"></div>
                <div style="width:10px;height:10px;border-radius:50%;background:#27AE60;"></div>
                <div style="width:10px;height:10px;border-radius:50%;background:#2980b9;"></div>
            </div>
        </div>
        <div>
            <div class="footer-title">Explorar</div>
            <ul class="footer-links">
                <li><a href="hoteles.php">Hoteles</a></li>
                <li><a href="sitios_turisticos.php">Sitios Turísticos</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="transporte.php">Transporte</a></li>
                <li><a href="emergencias.php">Emergencias</a></li>
            </ul>
        </div>
        <div>
            <div class="footer-title">Contacto</div>
            <ul class="footer-links">
                <li><a href="#"><i class="fas fa-map-marker-alt"></i> Girardot, Cundinamarca</a></li>
                <li><a href="tel:+5718310000"><i class="fas fa-phone"></i> +57 (1) 831 0000</a></li>
                <li><a href="mailto:turismo@girardot.gov.co"><i class="fas fa-envelope"></i> turismo@girardot.gov.co</a></li>
            </ul>
        </div>
        <div>
            <div class="footer-title"><?php echo $es_usuario ? 'Mi cuenta' : 'Modo invitado'; ?></div>
            <?php if ($es_usuario): ?>
            <ul class="footer-links">
                <li><a href="../perfil/index.php">Mi perfil</a></li>
                <li><a href="../perfil/logout.php">Cerrar sesión</a></li>
            </ul>
            <?php else: ?>
            <p class="footer-desc">Estás explorando como invitado. Crea una cuenta para acceder a todas las funciones.</p>
            <a href="../perfil/registro.php" style="display:inline-block;margin-top:12px;padding:8px 16px;background:#27AE60;color:#fff;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;">Crear cuenta</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Yakü · Secretaría de Turismo de Girardot</span>
        <span>Plataforma oficial de turismo</span>
    </div>
</footer>

<!-- LEAFLET JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../public/js/asistente_rutas.js"></script>
<script src="../public/js/asistente_chat.js"></script>
<script>
var puntos = <?php echo json_encode($puntos_mapa, JSON_UNESCAPED_UNICODE); ?>;

// Centro de Girardot - bloqueado solo a la ciudad
var limitesGirardot = L.latLngBounds(
    L.latLng(4.255, -74.855), // SW
    L.latLng(4.355, -74.745)  // NE
);

var mapa = L.map('mapa', {
    center: [4.3025, -74.7987],
    zoom: 14,
    minZoom: 13,
    maxZoom: 18,
    maxBounds: limitesGirardot,
    maxBoundsViscosity: 1.0
});

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a>',
    maxZoom: 18
}).addTo(mapa);

// Colores por tipo
var colores = {
    hotel:      '#2980b9',
    sitio:      '#27AE60',
    evento:     '#8e44ad',
    emergencia: {
        hospital:'#e74c3c', policia:'#3498db', bomberos:'#e67e22',
        turismo:'#27AE60', farmacia:'#8e44ad', def_civil:'#856404'
    }
};

function crearIcono(color) {
    return L.divIcon({
        className: '',
        html: '<div style="width:14px;height:14px;border-radius:50%;background:'+color+';border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.3);"></div>',
        iconSize: [14,14],
        iconAnchor: [7,7]
    });
}

var marcadoresPorClave = {};

puntos.forEach(function(p, idx) {
    var color = p.color || colores[p.tipo] || '#999';
    if (p.tipo === 'emergencia' && p.subtipo) {
        color = colores.emergencia[p.subtipo] || '#999';
    }

    var badge = '<span class="lf-popup-badge" style="background:'+(color+'22')+';color:'+color+'">'+p.cat+'</span>';
    var precio = p.precio ? '<div class="lf-popup-price">'+p.precio+'</div>' : '';
    var popup  = '<div class="lf-popup">'
               + '<div class="lf-popup-title">'+p.nombre+'</div>'
               + '<div class="lf-popup-dir">'+p.dir+'</div>'
               + badge + precio
               + '<button type="button" class="lf-popup-btn" onclick="AsistenteRutas.trazarRuta({lat:'+p.lat+',lng:'+p.lng+',nombre:\''+p.nombre.replace(/'/g,"\\'")+'\'})"><i class="fas fa-route"></i> Cómo llegar</button>'
               + '</div>';

    var marker = L.marker([p.lat, p.lng], {icon: crearIcono(color)})
     .addTo(mapa)
     .bindPopup(popup);

    marcadoresPorClave[p.tipo + ':' + p.id] = { marker: marker, punto: p };
});

// ── Inicializar el Asistente de Rutas ──────────────────────────────
AsistenteRutas.init(mapa, { apiUrl: '../api/asistente_ruta.php' });
AsistenteChat.init({ buscarUrl: '../api/asistente_buscar.php' });

// ── Deep-link desde páginas de detalle: index.php?ir_a=hotel:12 ──
var irA = <?php echo json_encode($ir_a); ?>;
if (irA && marcadoresPorClave[irA]) {
    var destinoInfo = marcadoresPorClave[irA].punto;
    mapa.setView([destinoInfo.lat, destinoInfo.lng], 15);
    marcadoresPorClave[irA].marker.openPopup();
    AsistenteRutas.pedirUbicacion(function () {
        AsistenteRutas.trazarRuta({ lat: destinoInfo.lat, lng: destinoInfo.lng, nombre: destinoInfo.nombre });
    });
}

// ── MENÚ HAMBURGUESA (móvil) ─────────────────────────────
(function () {
    var toggle = document.getElementById('nav-toggle');
    var drawer = document.getElementById('nav-drawer');
    var overlay = document.getElementById('nav-drawer-overlay');
    var closeBtn = document.getElementById('nav-drawer-close');

    function abrirDrawer() { drawer.classList.add('open'); overlay.classList.add('open'); }
    function cerrarDrawer() { drawer.classList.remove('open'); overlay.classList.remove('open'); }

    if (toggle) toggle.addEventListener('click', abrirDrawer);
    if (closeBtn) closeBtn.addEventListener('click', cerrarDrawer);
    if (overlay) overlay.addEventListener('click', cerrarDrawer);
})();

// ── ASISTENTE FLOTANTE SOBRE EL MAPA (móvil) ─────────────
(function () {
    var acWidget = document.querySelector('.ac-widget');
    var acBubble = document.getElementById('ac-bubble');
    var acMinBtn = document.getElementById('ac-minimizar-btn');
    var mapaVisual = document.getElementById('mapa-visual');
    var mapaSection = document.getElementById('mapa-section');
    if (!acWidget || !acBubble || !mapaVisual || !mapaSection) return;

    var padreOriginal = acWidget.parentNode;
    var siguienteOriginal = acWidget.nextSibling; // referencia para devolverlo a su lugar
    var mq = window.matchMedia('(max-width:900px)');

    function activarModoFlotante() {
        mapaVisual.appendChild(acWidget); // el asistente pasa a vivir sobre el mapa
        mapaVisual.appendChild(acBubble);
        acWidget.classList.add('ac-flotante');
    }
    function desactivarModoFlotante() {
        acWidget.classList.remove('ac-flotante', 'ac-minimizado');
        acBubble.classList.remove('mostrar');
        if (siguienteOriginal) {
            padreOriginal.insertBefore(acWidget, siguienteOriginal);
            padreOriginal.insertBefore(acBubble, siguienteOriginal);
        } else {
            padreOriginal.appendChild(acWidget);
            padreOriginal.appendChild(acBubble);
        }
    }
    function aplicarLayout(e) {
        if (e.matches) activarModoFlotante();
        else desactivarModoFlotante();
    }
    aplicarLayout(mq);
    mq.addEventListener('change', aplicarLayout);

    // Minimizar / expandir manualmente
    if (acMinBtn) {
        acMinBtn.addEventListener('click', function () {
            acWidget.classList.add('ac-minimizado');
            acBubble.classList.add('mostrar');
        });
    }
    acBubble.addEventListener('click', function () {
        acWidget.classList.remove('ac-minimizado');
        acBubble.classList.remove('mostrar');
    });

    // Ocultar por completo al salir de la sección del mapa (solo en modo flotante)
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!acWidget.classList.contains('ac-flotante')) return;
            var visible = entry.isIntersecting;
            acWidget.style.display = visible ? '' : 'none';
            acBubble.style.display = visible ? '' : 'none';
        });
    }, { threshold: 0.15 });
    observer.observe(mapaSection);
})();
</script>
<?php include __DIR__ . '/partials/canal_flotante.php'; ?>
</body>
</html>
