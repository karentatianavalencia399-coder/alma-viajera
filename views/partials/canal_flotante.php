<?php
/**
 * views/partials/canal_flotante.php
 * ------------------------------------------------------------------
 * Tarjeta flotante del canal de YouTube "Zona Origen" (podcast).
 * Muestra la miniatura real del último video + título + canal.
 * Al hacer clic (en la miniatura o el título) abre un panel deslizante
 * lateral con el video incrustado, sin salir de la aplicación.
 * El botón "Suscribirse" sí abre YouTube (es lo único que puede
 * hacerse solo ahí). Se puede cerrar con la X, y vuelve a aparecer
 * al entrar de nuevo o cambiar de página.
 *
 * CSS y JS van incrustados aquí mismo (no en archivos externos) para
 * que el widget nunca dependa de que el navegador encuentre
 * correctamente otras rutas — lo único que tiene que funcionar es
 * este único include.
 *
 * Incluir justo antes de </body> en cualquier vista donde deba
 * aparecer:  <?php include __DIR__ . '/partials/canal_flotante.php'; ?>
 * ------------------------------------------------------------------
 */

// La URL de la API es relativa a la página del navegador (siempre en views/*.php),
// por eso siempre sube un nivel para llegar a la carpeta api/ en la raíz del proyecto.
$cf_api_url = '../api/canal_video.php';
$canal_url_videos    = 'https://www.youtube.com/@ZonaOrigen2026/videos';
$canal_url_suscribir = 'https://www.youtube.com/@ZonaOrigen2026?sub_confirmation=1';
?>
<style>
/* Tarjeta flotante compacta */
.cf-card{position:fixed;bottom:20px;right:20px;width:216px;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 8px 28px rgba(0,0,0,0.22);z-index:99998;font-family:'Inter',-apple-system,sans-serif;border:1px solid rgba(0,0,0,0.06);animation:cf-aparecer .35s ease;}
@keyframes cf-aparecer{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
.cf-card-cerrar{position:absolute;top:6px;right:6px;width:20px;height:20px;border-radius:50%;background:rgba(0,0,0,0.55);color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;cursor:pointer;z-index:2;border:none;}
.cf-card-cerrar:hover{background:rgba(0,0,0,0.75);}
.cf-card-thumb{position:relative;width:100%;padding-top:56.25%;background:#0F1923 center/cover no-repeat;cursor:pointer;}
.cf-card-thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;}
.cf-card-play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:none;border:none;padding:0;cursor:pointer;z-index:1;}
.cf-card-play span{width:34px;height:34px;border-radius:50%;background:rgba(0,0,0,0.55);color:#F5A623;display:flex;align-items:center;justify-content:center;font-size:13px;border:1.5px solid rgba(245,166,35,0.6);transition:transform .15s;}
.cf-card-play:hover span{transform:scale(1.08);}
.cf-card-body{padding:9px 10px 10px;cursor:pointer;}
.cf-card-titulo{font-size:11.5px;font-weight:700;color:#0D2B1B;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:8px;min-height:29px;}
.cf-card-canal{display:flex;align-items:center;justify-content:space-between;gap:6px;}
.cf-card-canal-info{display:flex;align-items:center;gap:5px;min-width:0;}
.cf-card-avatar{width:20px;height:20px;border-radius:50%;background:linear-gradient(135deg,#0F1923,#3a2a0f);border:1px solid #F5A623;display:flex;align-items:center;justify-content:center;color:#F5A623;font-size:9px;flex-shrink:0;}
.cf-card-nombre{font-size:10px;color:#6B8A75;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.cf-card-suscribir{flex-shrink:0;background:#F5A623;color:#0F1923;font-size:9.5px;font-weight:800;padding:5px 9px;border-radius:20px;text-decoration:none;white-space:nowrap;}
.cf-card-suscribir:hover{background:#e0951c;}

/* Panel deslizante con el reproductor */
.cf-overlay{position:fixed;inset:0;background:rgba(15,25,35,0.45);z-index:99996;opacity:0;pointer-events:none;transition:opacity .25s;}
.cf-overlay.cf-open{opacity:1;pointer-events:auto;}
.cf-panel{position:fixed;top:0;right:0;height:100vh;width:380px;max-width:92vw;background:#fff;z-index:99997;box-shadow:-8px 0 32px rgba(0,0,0,0.25);transform:translateX(100%);transition:transform .3s ease;display:flex;flex-direction:column;font-family:'Inter',-apple-system,sans-serif;}
.cf-panel.cf-open{transform:translateX(0);}
.cf-panel-head{background:linear-gradient(135deg,#0F1923 0%,#3a2a0f 100%);padding:16px;display:flex;align-items:center;justify-content:space-between;color:#fff;flex-shrink:0;}
.cf-panel-canal{display:flex;align-items:center;gap:10px;}
.cf-avatar{width:40px;height:40px;border-radius:50%;background:rgba(245,166,35,0.15);border:1px solid rgba(245,166,35,0.5);display:flex;align-items:center;justify-content:center;color:#F5A623;font-size:16px;flex-shrink:0;}
.cf-canal-nombre{font-size:14px;font-weight:800;}
.cf-canal-sub{font-size:11px;color:rgba(255,255,255,0.6);margin-top:2px;}
.cf-cerrar{background:none;border:none;color:rgba(255,255,255,0.7);font-size:16px;cursor:pointer;padding:4px;}
.cf-cerrar:hover{color:#fff;}
.cf-video-wrap{position:relative;width:100%;padding-top:56.25%;background:#000;flex-shrink:0;}
.cf-video-wrap iframe{position:absolute;inset:0;width:100%;height:100%;border:0;}
.cf-cargando{position:absolute;inset:0;display:flex;flex-direction:column;gap:8px;align-items:center;justify-content:center;color:#fff;font-size:12.5px;text-align:center;padding:0 20px;}
.cf-cargando a{color:#F5A623;font-weight:600;}
.cf-acciones{padding:16px;display:flex;flex-direction:column;gap:10px;overflow-y:auto;flex:1;}
.cf-categorias-titulo{font-size:11px;font-weight:700;color:#6B8A75;text-transform:uppercase;letter-spacing:.05em;margin-top:4px;}
.cf-categorias{display:flex;flex-wrap:wrap;gap:8px;}
.cf-cat-chip{padding:7px 13px;border-radius:20px;border:1.5px solid #e0ece6;background:#fff;color:#3D5A47;font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;transition:all .15s;}
.cf-cat-chip:hover{border-color:#F5A623;color:#0F1923;}
.cf-cat-chip.cf-cat-activo{background:#F5A623;border-color:#F5A623;color:#0F1923;}
.cf-cat-resultados{display:flex;flex-direction:column;gap:8px;}
.cf-cat-video{display:flex;gap:8px;padding:6px;border-radius:9px;cursor:pointer;transition:background .15s;text-align:left;background:none;border:none;font-family:inherit;width:100%;}
.cf-cat-video:hover{background:#f4f9f6;}
.cf-cat-video.cf-cat-video-activo{background:#fff4e0;}
.cf-cat-video-thumb{width:64px;height:36px;flex-shrink:0;border-radius:6px;overflow:hidden;background:#0F1923;position:relative;}
.cf-cat-video-thumb img{width:100%;height:100%;object-fit:cover;}
.cf-cat-video-thumb .cf-cat-video-badge{position:absolute;inset:0;background:rgba(15,25,35,0.55);display:none;align-items:center;justify-content:center;color:#F5A623;font-size:12px;}
.cf-cat-video.cf-cat-video-activo .cf-cat-video-badge{display:flex;}
.cf-cat-video-titulo{font-size:11.5px;font-weight:600;color:#0D2B1B;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.cf-cat-video.cf-cat-video-activo .cf-cat-video-titulo{color:#0F1923;font-weight:700;}
.cf-cat-video-reproduciendo{display:none;font-size:9.5px;font-weight:700;color:#e0951c;letter-spacing:.03em;text-transform:uppercase;margin-top:2px;}
.cf-cat-video.cf-cat-video-activo .cf-cat-video-reproduciendo{display:block;}
.cf-cat-estado{font-size:12px;color:#6B8A75;padding:6px 2px;}
.cf-cat-estado a{color:#F5A623;font-weight:600;}
.cf-btn-suscribir{background:#F5A623;color:#0F1923;text-align:center;padding:12px;border-radius:10px;font-weight:800;font-size:13px;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:8px;transition:background .15s;}
.cf-btn-suscribir:hover{background:#e0951c;}
.cf-btn-canal{text-align:center;padding:10px;border:1.5px solid #e0ece6;border-radius:10px;font-size:12.5px;color:#3D5A47;text-decoration:none;font-weight:600;display:flex;align-items:center;justify-content:center;gap:6px;transition:border-color .15s,color .15s;}
.cf-btn-canal:hover{border-color:#F5A623;color:#0F1923;}

@media(max-width:480px){
    .cf-card{width:172px;bottom:16px;right:12px;}
    .cf-card-titulo{font-size:10.5px;min-height:26px;}
    .cf-panel{width:100%;max-width:100%;}
}
</style>

<div class="cf-card" id="cf-card">
    <button type="button" class="cf-card-cerrar" id="cf-card-cerrar" aria-label="Cerrar">✕</button>
    <div class="cf-card-thumb" id="cf-card-thumb" style="background-color:#0F1923;">
        <button type="button" class="cf-card-play" id="cf-card-play-btn" aria-label="Reproducir o pausar"><span><i class="fas fa-play" id="cf-card-play-icon"></i></span></button>
    </div>
    <div class="cf-card-body" id="cf-card-body">
        <div class="cf-card-titulo" id="cf-card-titulo">Zona Origen · Podcast de Girardot</div>
        <div class="cf-card-canal">
            <div class="cf-card-canal-info">
                <div class="cf-card-avatar"><i class="fas fa-podcast"></i></div>
                <div class="cf-card-nombre" id="cf-card-nombre">Zona Origen</div>
            </div>
            <a href="<?php echo $canal_url_suscribir; ?>" target="_blank" rel="noopener" class="cf-card-suscribir" onclick="event.stopPropagation();">Suscribirse</a>
        </div>
    </div>
</div>

<div class="cf-overlay" id="cf-overlay"></div>

<aside class="cf-panel" id="cf-panel">
    <div class="cf-panel-head">
        <div class="cf-panel-canal">
            <div class="cf-avatar"><i class="fas fa-podcast"></i></div>
            <div>
                <div class="cf-canal-nombre" id="cf-canal-nombre">Zona Origen</div>
                <div class="cf-canal-sub">Podcast de Girardot</div>
            </div>
        </div>
        <button type="button" class="cf-cerrar" id="cf-cerrar" aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
    </div>

    <div class="cf-video-wrap" id="cf-video-wrap">
        <div class="cf-cargando"><i class="fas fa-circle-notch fa-spin"></i> Cargando video…</div>
    </div>

    <div class="cf-acciones">
        <a href="<?php echo $canal_url_suscribir; ?>" target="_blank" rel="noopener" class="cf-btn-suscribir">
            <i class="fab fa-youtube"></i> Suscribirse en YouTube
        </a>
        <a href="<?php echo $canal_url_videos; ?>" target="_blank" rel="noopener" class="cf-btn-canal">
            Ver todos los episodios <i class="fas fa-arrow-up-right-from-square"></i>
        </a>

        <div class="cf-categorias-titulo">Categorías</div>
        <div class="cf-categorias" id="cf-categorias">
            <?php
            // Categorías por defecto (edítalas aquí: 'Nombre visible' => 'término de búsqueda en el canal')
            $cf_categorias = [
                'Historias'     => 'historias',
                'Música'        => 'música',
                'Entrevistas'   => 'entrevistas',
                'Curiosidades'  => 'curiosidades',
            ];
            foreach ($cf_categorias as $nombreCat => $terminoCat):
            ?>
            <button type="button" class="cf-cat-chip" data-buscar="<?php echo htmlspecialchars($terminoCat); ?>">
                <?php echo htmlspecialchars($nombreCat); ?>
            </button>
            <?php endforeach; ?>
        </div>

        <div class="cf-cat-resultados" id="cf-cat-resultados"></div>

    </div>
</aside>

<script>
(function () {
    var apiUrl = <?php echo json_encode($cf_api_url); ?>;
    var datosVideo = null;
    var videoActual = null; // { videoId, titulo } - lo último que se reprodujo, para no perderlo al reabrir el panel
    var reproduciendo = true; // el video arranca en autoplay, así que empieza en "reproduciendo"

    function iniciar() {
        var card        = document.getElementById('cf-card');
        var cardCerrar  = document.getElementById('cf-card-cerrar');
        var cardThumb   = document.getElementById('cf-card-thumb');
        var cardBody    = document.getElementById('cf-card-body');
        var cardPlayBtn = document.getElementById('cf-card-play-btn');
        var overlay     = document.getElementById('cf-overlay');
        var panel       = document.getElementById('cf-panel');
        var cerrar      = document.getElementById('cf-cerrar');
        var categorias  = document.getElementById('cf-categorias');
        var cerradaManualmente = false;
        if (!card || !panel) return;

        function abrirPanel() {
            panel.classList.add('cf-open');
            overlay.classList.add('cf-open');
            card.style.display = 'none'; // la tarjeta chica no se ve mientras el panel grande está abierto
            cargarReproductor();
        }
        function cerrarPanel() {
            panel.classList.remove('cf-open');
            overlay.classList.remove('cf-open');
            if (!cerradaManualmente) card.style.display = ''; // vuelve a aparecer la tarjeta chica
        }
        function ocultarCard() {
            cerradaManualmente = true;
            card.style.display = 'none';
        }

        cardThumb.addEventListener('click', abrirPanel);
        cardBody.addEventListener('click', abrirPanel);
        cardCerrar.addEventListener('click', function (e) { e.stopPropagation(); ocultarCard(); });
        overlay.addEventListener('click', cerrarPanel);
        if (cerrar) cerrar.addEventListener('click', cerrarPanel);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrarPanel(); });

        if (cardPlayBtn) {
            cardPlayBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                var iframe = document.querySelector('#cf-video-wrap iframe');
                if (!iframe) {
                    // Todavía no hay video cargado: abrir el panel lo carga y lo reproduce
                    abrirPanel();
                    return;
                }
                enviarComandoVideo(iframe, reproduciendo ? 'pauseVideo' : 'playVideo');
                reproduciendo = !reproduciendo;
                actualizarIconoPlay();
            });
        }

        if (categorias) {
            categorias.querySelectorAll('.cf-cat-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    categorias.querySelectorAll('.cf-cat-chip').forEach(function (c) { c.classList.remove('cf-cat-activo'); });
                    chip.classList.add('cf-cat-activo');
                    buscarVideosCategoria(chip.dataset.buscar || '');
                });
            });
        }

        cargarDatosTarjeta();
    }

    function buscarVideosCategoria(termino) {
        var contenedor = document.getElementById('cf-cat-resultados');
        if (!contenedor) return;
        contenedor.innerHTML = '<div class="cf-cat-estado"><i class="fas fa-circle-notch fa-spin"></i> Buscando videos…</div>';

        var apiCategoriaUrl = apiUrl.replace('canal_video.php', 'canal_categoria.php');

        fetch(apiCategoriaUrl + '?q=' + encodeURIComponent(termino))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success || !data.videos || data.videos.length === 0) {
                    contenedor.innerHTML = '<div class="cf-cat-estado">No encontré videos de "' + termino + '" todavía. ' +
                        '<a href="https://www.youtube.com/@ZonaOrigen2026/search?query=' + encodeURIComponent(termino) + '" target="_blank" rel="noopener">Buscar en YouTube</a></div>';
                    return;
                }
                var html = '';
                data.videos.forEach(function (v) {
                    html += '<button type="button" class="cf-cat-video" data-video-id="' + v.videoId + '">' +
                        '<div class="cf-cat-video-thumb"><img src="' + v.thumb + '" alt=""><div class="cf-cat-video-badge"><i class="fas fa-volume-high"></i></div></div>' +
                        '<div><div class="cf-cat-video-titulo">' + (v.titulo || 'Ver episodio') + '</div>' +
                        '<div class="cf-cat-video-reproduciendo"><i class="fas fa-play"></i> Reproduciendo ahora</div></div>' +
                        '</button>';
                });
                contenedor.innerHTML = html;
                contenedor.querySelectorAll('.cf-cat-video').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var video = data.videos.filter(function (v) { return v.videoId === btn.dataset.videoId; })[0];
                        marcarVideoActivo(btn.dataset.videoId);
                        reproducirVideo(btn.dataset.videoId, video ? video.titulo : null);
                    });
                });
            })
            .catch(function () {
                contenedor.innerHTML = '<div class="cf-cat-estado">Hubo un error buscando videos de esta categoría.</div>';
            });
    }

    /** Envía un comando (playVideo/pauseVideo) al reproductor de YouTube vía postMessage */
    function enviarComandoVideo(iframe, funcName) {
        try {
            iframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: funcName, args: [] }), '*');
        } catch (e) { /* si falla, simplemente no se pudo controlar el iframe */ }
    }

    function actualizarIconoPlay() {
        var icono = document.getElementById('cf-card-play-icon');
        if (!icono) return;
        icono.classList.toggle('fa-play', !reproduciendo);
        icono.classList.toggle('fa-pause', reproduciendo);
    }

    function marcarVideoActivo(videoId) {
        var contenedor = document.getElementById('cf-cat-resultados');
        if (!contenedor) return;
        contenedor.querySelectorAll('.cf-cat-video').forEach(function (btn) {
            btn.classList.toggle('cf-cat-video-activo', btn.dataset.videoId === videoId);
        });
    }

    /** Actualiza la tarjeta chica flotante para que refleje lo que está sonando ahora mismo */
    function actualizarTarjetaConVideoActual(videoId, titulo) {
        var thumb  = document.getElementById('cf-card-thumb');
        var tituloEl = document.getElementById('cf-card-titulo');
        if (thumb && videoId) thumb.style.backgroundImage = "url('https://img.youtube.com/vi/" + videoId + "/mqdefault.jpg')";
        if (tituloEl && titulo) tituloEl.textContent = titulo;
    }

    function reproducirVideo(videoId, titulo) {
        var wrap = document.getElementById('cf-video-wrap');
        if (!wrap || !videoId) return;
        wrap.innerHTML = '<iframe src="https://www.youtube.com/embed/' + videoId + '?rel=0&autoplay=1&enablejsapi=1" ' +
            'title="Zona Origen" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
        wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        reproduciendo = true;
        actualizarIconoPlay();
        videoActual = { videoId: videoId, titulo: titulo || null };
        actualizarTarjetaConVideoActual(videoId, titulo);
    }

    function cargarDatosTarjeta() {
        var thumb  = document.getElementById('cf-card-thumb');
        var titulo = document.getElementById('cf-card-titulo');
        var nombre = document.getElementById('cf-card-nombre');

        fetch(apiUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                datosVideo = data;
                if (data.success && data.videoId) {
                    thumb.style.backgroundImage = "url('https://img.youtube.com/vi/" + data.videoId + "/mqdefault.jpg')";
                }
                if (data.titulo) titulo.textContent = data.titulo;
                if (data.canalNombre) nombre.textContent = data.canalNombre;
            })
            .catch(function () { /* la tarjeta se queda con los valores por defecto */ });
    }

    function cargarReproductor() {
        var wrap   = document.getElementById('cf-video-wrap');
        var nombre = document.getElementById('cf-canal-nombre');

        if (videoActual && videoActual.videoId) {
            wrap.innerHTML = '<iframe src="https://www.youtube.com/embed/' + videoActual.videoId + '?rel=0&autoplay=1&enablejsapi=1" ' +
                'title="Zona Origen" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
            reproduciendo = true;
            actualizarIconoPlay();
            return;
        }

        if (datosVideo && datosVideo.success && datosVideo.videoId) {
            wrap.innerHTML = '<iframe src="https://www.youtube.com/embed/' + datosVideo.videoId + '?rel=0&autoplay=1&enablejsapi=1" ' +
                'title="Zona Origen" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
            if (nombre && datosVideo.canalNombre) nombre.textContent = datosVideo.canalNombre;
            reproduciendo = true;
            actualizarIconoPlay();
            videoActual = { videoId: datosVideo.videoId, titulo: datosVideo.titulo || null };
            return;
        }

        fetch(apiUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                datosVideo = data;
                if (data.success && data.videoId) {
                    wrap.innerHTML = '<iframe src="https://www.youtube.com/embed/' + data.videoId + '?rel=0&autoplay=1&enablejsapi=1" ' +
                        'title="Zona Origen" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                    if (nombre && data.canalNombre) nombre.textContent = data.canalNombre;
                    reproduciendo = true;
                    actualizarIconoPlay();
                    videoActual = { videoId: data.videoId, titulo: data.titulo || null };
                } else {
                    wrap.innerHTML = '<div class="cf-cargando" style="position:static;padding:24px 20px;">No pudimos cargar el video automáticamente.<br>' +
                        '<a href="https://www.youtube.com/@ZonaOrigen2026/videos" target="_blank" rel="noopener">Ver canal en YouTube</a></div>';
                }
            })
            .catch(function () {
                wrap.innerHTML = '<div class="cf-cargando" style="position:static;padding:24px 20px;">Hubo un error cargando el video.</div>';
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
</script>
