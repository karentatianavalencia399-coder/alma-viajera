/**
 * canal_flotante.js
 * ------------------------------------------------------------------
 * Controla la burbuja flotante y el panel deslizante del canal de
 * podcast "Zona Origen". El video solo se pide y se incrusta la
 * primera vez que el usuario abre el panel (lazy-load), para no
 * cargar YouTube de entrada en cada página.
 * ------------------------------------------------------------------
 */
window.CanalFlotante = (function () {

    var apiUrl = 'api/canal_video.php';
    var yaCargado = false;

    function init(opciones) {
        opciones = opciones || {};
        if (opciones.apiUrl) apiUrl = opciones.apiUrl;

        var bubble  = document.getElementById('cf-bubble');
        var overlay = document.getElementById('cf-overlay');
        var panel   = document.getElementById('cf-panel');
        var cerrar  = document.getElementById('cf-cerrar');

        if (!bubble || !panel) return;

        function abrir() {
            panel.classList.add('cf-open');
            overlay.classList.add('cf-open');
            if (!yaCargado) cargarVideo();
        }

        function cerrarPanel() {
            panel.classList.remove('cf-open');
            overlay.classList.remove('cf-open');
        }

        bubble.addEventListener('click', abrir);
        overlay.addEventListener('click', cerrarPanel);
        if (cerrar) cerrar.addEventListener('click', cerrarPanel);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarPanel();
        });
    }

    function cargarVideo() {
        yaCargado = true;
        var wrap   = document.getElementById('cf-video-wrap');
        var nombre = document.getElementById('cf-canal-nombre');

        fetch(apiUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.videoId) {
                    wrap.innerHTML =
                        '<iframe src="https://www.youtube.com/embed/' + data.videoId + '?rel=0" ' +
                        'title="Zona Origen" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" ' +
                        'allowfullscreen></iframe>';
                    if (nombre && data.canalNombre) nombre.textContent = data.canalNombre;
                } else {
                    wrap.innerHTML =
                        '<div class="cf-cargando" style="position:static;padding:24px 20px;">' +
                        'No pudimos cargar el video automáticamente.<br>' +
                        '<a href="https://www.youtube.com/@ZonaOrigen2026/videos" target="_blank" rel="noopener">Ver canal en YouTube</a>' +
                        '</div>';
                }
            })
            .catch(function () {
                wrap.innerHTML = '<div class="cf-cargando" style="position:static;padding:24px 20px;">Hubo un error cargando el video.</div>';
            });
    }

    return { init: init };
})();
