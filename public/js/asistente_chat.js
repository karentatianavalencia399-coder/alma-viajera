/**
 * asistente_chat.js
 * ------------------------------------------------------------------
 * Asistente conversacional de Alma Viajera. Se ubica al lado del mapa
 * y permite escribir cosas como "quiero ir al parque". Busca el
 * destino con api/asistente_buscar.php, pide tu ubicación si hace
 * falta, traza la ruta con AsistenteRutas.trazarRuta() y sugiere qué
 * transporte tomar.
 *
 * Requiere que AsistenteRutas ya esté inicializado (asistente_rutas.js).
 * ------------------------------------------------------------------
 */
window.AsistenteChat = (function () {

    var buscarUrl = 'api/asistente_buscar.php';
    var elMensajes, elInput, elForm;
    var iconosTipo = {
        hotel: 'fa-hotel', sitio: 'fa-mountain-sun', evento: 'fa-calendar-days'
    };

    function init(opciones) {
        opciones = opciones || {};
        if (opciones.buscarUrl) buscarUrl = opciones.buscarUrl;
        elMensajes = document.getElementById(opciones.mensajesId || 'ac-mensajes');
        elInput    = document.getElementById(opciones.inputId || 'ac-input');
        elForm     = document.getElementById(opciones.formId || 'ac-form');

        if (elForm) {
            elForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var texto = (elInput.value || '').trim();
                if (!texto) return;
                elInput.value = '';
                enviarMensaje(texto);
            });
        }

        agregarBurbuja('asistente', '¡Hola! 👋 Cuéntame a dónde quieres ir en Girardot (ej: "quiero ir al parque", "busco un hotel", "cómo llego al museo") y te indico la ruta y el transporte que puedes tomar.');
    }

    function agregarBurbuja(quien, html) {
        if (!elMensajes) return null;
        var div = document.createElement('div');
        div.className = 'ac-burbuja ac-' + quien;
        div.innerHTML = html;
        elMensajes.appendChild(div);
        elMensajes.scrollTop = elMensajes.scrollHeight;
        return div;
    }

    function enviarMensaje(texto) {
        agregarBurbuja('usuario', escaparHtml(texto));
        var pensando = agregarBurbuja('asistente', '<i class="fas fa-ellipsis"></i> Buscando…');

        fetch(buscarUrl + '?mensaje=' + encodeURIComponent(texto))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                pensando.remove();
                if (!data.success) {
                    agregarBurbuja('asistente', data.error || 'No entendí bien, ¿puedes reformular?');
                    return;
                }
                mostrarResultados(data, texto);
            })
            .catch(function () {
                pensando.remove();
                agregarBurbuja('asistente', 'Tuve un problema de conexión buscando eso. Intenta de nuevo.');
            });
    }

    function mostrarResultados(data, textoOriginal) {
        var coincidencias = data.coincidencias || [];

        if (coincidencias.length === 0) {
            agregarBurbuja('asistente',
                'No encontré nada relacionado con "' + escaparHtml(data.consulta_interpretada || textoOriginal) + '". ' +
                'Prueba mencionando: un parque, un hotel, un museo, una iglesia o un evento.');
            return;
        }

        if (coincidencias.length === 1) {
            proponerDestino(coincidencias[0], data.transporte || []);
            return;
        }

        // Varias coincidencias: mostrar opciones para elegir
        var html = 'Encontré varias opciones, ¿cuál te sirve?<div class="ac-opciones">';
        coincidencias.forEach(function (c, i) {
            html += '<button type="button" class="ac-opcion-btn" data-idx="' + i + '">' + escaparHtml(c.nombre) + '</button>';
        });
        html += '</div>';
        var burbuja = agregarBurbuja('asistente', html);

        burbuja.querySelectorAll('.ac-opcion-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var elegido = coincidencias[parseInt(btn.dataset.idx, 10)];
                agregarBurbuja('usuario', escaparHtml(elegido.nombre));
                proponerDestino(elegido, data.transporte || []);
            });
        });
    }

    function proponerDestino(destino, transporte) {
        agregarBurbuja('asistente',
            '<b>' + escaparHtml(destino.nombre) + '</b><br>' +
            '<span class="ac-sub">' + escaparHtml(destino.dir || '') + (destino.extra ? ' · ' + escaparHtml(destino.extra) : '') + '</span>');

        if (!window.AsistenteRutas || !AsistenteRutas.tengoUbicacion()) {
            var burbuja = agregarBurbuja('asistente',
                'Para indicarte cómo llegar necesito tu ubicación. ' +
                '<button type="button" class="ac-ubicar-btn"><i class="fas fa-location-crosshairs"></i> Compartir mi ubicación</button>');
            burbuja.querySelector('.ac-ubicar-btn').addEventListener('click', function () {
                burbuja.querySelector('.ac-ubicar-btn').disabled = true;
                AsistenteRutas.pedirUbicacion(function () {
                    calcularYresponder(destino, transporte);
                });
            });
            return;
        }

        calcularYresponder(destino, transporte);
    }

    function calcularYresponder(destino, transporte) {
        agregarBurbuja('asistente', '<i class="fas fa-route"></i> Trazando la ruta hacia ' + escaparHtml(destino.nombre) + '…');

        AsistenteRutas.trazarRuta(destino, function (data, error) {
            if (!data) {
                agregarBurbuja('asistente', error || 'No pude calcular la ruta. Intenta de nuevo.');
                return;
            }

            agregarBurbuja('asistente',
                '✅ Son <b>' + data.distancia_km + ' km</b> · aprox. <b>' + data.duracion_min + ' min</b> hasta ' + escaparHtml(destino.nombre) + '. ' +
                'Ya tracé la ruta en el mapa, arriba tienes el paso a paso.');

            sugerirTransporte(transporte, data);
        });
    }

    function sugerirTransporte(transporte, datosRuta) {
        if (!transporte || transporte.length === 0) {
            agregarBurbuja('asistente', 'Por ahora no tengo registrado un servicio de transporte específico para esta zona, así que te recomiendo confirmar con un taxi local o preguntar en el punto de partida.');
            return;
        }

        var html = 'Para ese trayecto, esto es lo que tienes disponible en la ciudad:<div class="ac-transporte-lista">';
        transporte.forEach(function (t) {
            var precio = t.precio ? '$' + Number(t.precio).toLocaleString('es-CO') : 'Consultar precio';
            html += '<a href="' + t.url + '" class="ac-transporte-card">' +
                '<div class="ac-transporte-tipo"><i class="fas fa-' + iconoTransporte(t.tipo) + '"></i> ' + capitalizar(t.tipo) + '</div>' +
                '<div class="ac-transporte-empresa">' + escaparHtml(t.empresa) + '</div>' +
                '<div class="ac-transporte-detalle">' + precio + (t.frecuencia ? ' · ' + escaparHtml(t.frecuencia) : '') + '</div>' +
                '</a>';
        });
        html += '</div><span class="ac-nota">*Estas son las opciones de transporte activas registradas en Girardot; elige la que más te convenga por precio, frecuencia o cercanía a tu punto de partida.</span>';
        agregarBurbuja('asistente', html);
    }

    function iconoTransporte(tipo) {
        var map = { bus: 'bus', taxi: 'taxi', tour: 'van-shuttle', alquiler: 'car', tren: 'train', avion: 'plane', barco: 'ship', moto: 'motorcycle' };
        return map[tipo] || 'route';
    }

    function capitalizar(s) {
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
    }

    function escaparHtml(s) {
        var div = document.createElement('div');
        div.textContent = s || '';
        return div.innerHTML;
    }

    return { init: init };
})();
