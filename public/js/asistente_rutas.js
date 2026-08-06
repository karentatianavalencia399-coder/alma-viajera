/**
 * asistente_rutas.js
 * ------------------------------------------------------------------
 * Asistente de Rutas de Yakü.
 * Se conecta a api/asistente_ruta.php para pedir direcciones reales
 * (OSRM) desde la ubicación del usuario hasta cualquier punto del
 * mapa (hotel, sitio turístico, evento, transporte o emergencia).
 *
 * Incluye modo de NAVEGACIÓN EN VIVO: usa watchPosition para ir
 * moviendo tu marcador y recalculando la ruta mientras te desplazas,
 * hasta avisarte que llegaste.
 *
 * Requiere que exista un mapa de Leaflet ya creado y pasado a init().
 * ------------------------------------------------------------------
 */
window.AsistenteRutas = (function () {

    var mapa = null;
    var apiUrl = 'api/asistente_ruta.php';
    var origen = null;              // {lat, lng}
    var marcadorOrigen = null;
    var capaRuta = null;
    var elementos = {};             // referencias al DOM (panel, botón, estado)

    var iconoOrigen = null;

    // ── Estado de navegación en vivo ──────────────────────────────
    var watchId = null;
    var navegando = false;
    var destinoActual = null;
    var ultimaRecalcTs = 0;
    var ultimaRecalcPos = null;
    var UMBRAL_DISTANCIA_M = 25;     // recalcula si te moviste más de esto
    var UMBRAL_TIEMPO_MS = 12000;    // o si pasó más de este tiempo
    var UMBRAL_LLEGADA_M = 25;       // qué tan cerca cuenta como "llegaste"

    // ── Voz ────────────────────────────────────────────────────────
    var vozActivada = true;
    var ultimoTextoHablado = null;

    function hablar(texto) {
        if (!vozActivada || !('speechSynthesis' in window)) return;
        window.speechSynthesis.cancel();
        var u = new SpeechSynthesisUtterance(texto);
        u.lang = 'es-ES';
        u.rate = 1;
        window.speechSynthesis.speak(u);
    }

    function actualizarBotonVoz() {
        if (!elementos.botonVoz) return;
        elementos.botonVoz.innerHTML = vozActivada
            ? '<i class="fas fa-volume-high"></i>'
            : '<i class="fas fa-volume-xmark"></i>';
        elementos.botonVoz.title = vozActivada ? 'Silenciar voz' : 'Activar voz';
    }

    function init(mapaLeaflet, opciones) {
        mapa = mapaLeaflet;
        opciones = opciones || {};
        if (opciones.apiUrl) apiUrl = opciones.apiUrl;
        elementos.panel          = document.getElementById(opciones.panelId || 'ar-panel');
        elementos.botonUbicar    = document.getElementById(opciones.botonUbicarId || 'ar-btn-ubicar');
        elementos.estado         = document.getElementById(opciones.estadoId || 'ar-estado');
        elementos.pasos          = document.getElementById(opciones.pasosId || 'ar-pasos');
        elementos.resumen        = document.getElementById(opciones.resumenId || 'ar-resumen');
        elementos.botonCerrar    = document.getElementById(opciones.botonCerrarId || 'ar-btn-cerrar');
        elementos.botonNavegar   = document.getElementById(opciones.botonNavegarId || 'ar-btn-navegar');
        elementos.botonVoz       = document.getElementById(opciones.botonVozId || 'ar-btn-voz');

        iconoOrigen = L.divIcon({
            className: '',
            html: '<div style="position:relative;width:26px;height:26px;">' +
                    '<div style="position:absolute;inset:-10px;border-radius:50%;background:rgba(41,128,185,0.35);animation:ar-pulso-origen 1.6s infinite;"></div>' +
                    '<div style="position:relative;width:26px;height:26px;border-radius:50%;background:#2980b9;border:4px solid #fff;box-shadow:0 2px 10px rgba(0,0,0,0.4);"></div>' +
                  '</div>',
            iconSize: [26, 26],
            iconAnchor: [13, 13]
        });

        if (!document.getElementById('ar-estilos-origen')) {
            var estiloOrigen = document.createElement('style');
            estiloOrigen.id = 'ar-estilos-origen';
            estiloOrigen.textContent =
                '@keyframes ar-pulso-origen{0%{transform:scale(0.6);opacity:.9;}70%{transform:scale(1.8);opacity:0;}100%{opacity:0;}}' +
                '.ar-tooltip-origen{background:#0F1923;color:#fff;border:none;font-weight:700;font-size:11px;padding:3px 9px;border-radius:20px;box-shadow:0 2px 8px rgba(0,0,0,0.3);}' +
                '.ar-tooltip-origen::before{border-top-color:#0F1923;}';
            document.head.appendChild(estiloOrigen);
        }

        if (elementos.botonUbicar) {
            elementos.botonUbicar.addEventListener('click', function () { pedirUbicacion(); });
        }
        if (elementos.botonCerrar) {
            elementos.botonCerrar.addEventListener('click', cerrarRuta);
        }
        if (elementos.botonNavegar) {
            elementos.botonNavegar.addEventListener('click', function () {
                if (navegando) {
                    detenerNavegacion();
                } else if (destinoActual) {
                    iniciarNavegacion(destinoActual);
                }
            });
        }
        if (elementos.botonVoz) {
            actualizarBotonVoz();
            elementos.botonVoz.addEventListener('click', function () {
                vozActivada = !vozActivada;
                actualizarBotonVoz();
                if (!vozActivada && 'speechSynthesis' in window) window.speechSynthesis.cancel();
            });
        }
    }

    function setEstado(texto, esError) {
        if (!elementos.estado) return;
        elementos.estado.textContent = texto;
        elementos.estado.style.color = esError ? '#c0392b' : '#3D5A47';
    }

    function actualizarMarcadorOrigen(lat, lng) {
        if (marcadorOrigen) {
            marcadorOrigen.setLatLng([lat, lng]);
        } else {
            marcadorOrigen = L.marker([lat, lng], { icon: iconoOrigen, zIndexOffset: 2000 })
                .addTo(mapa)
                .bindTooltip('Tú', { permanent: true, direction: 'top', offset: [0, -14], className: 'ar-tooltip-origen' })
                .bindPopup('<b>Estás aquí</b>');
        }
        mapa.closePopup(); // que ningún popup de otro punto tape tu ubicación
    }

    function pedirUbicacion(callback) {
        if (!navigator.geolocation) {
            setEstado('Tu navegador no permite compartir ubicación.', true);
            return;
        }
        setEstado('Buscando tu ubicación…');
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                origen = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                actualizarMarcadorOrigen(origen.lat, origen.lng);
                setEstado('Ubicación encontrada. Elige un punto en el mapa y pulsa "Cómo llegar".');
                mapa.setView([origen.lat, origen.lng], 15, { animate: true });
                if (typeof callback === 'function') callback(origen);
            },
            function (err) {
                var msgs = {
                    1: 'Debes permitir el acceso a tu ubicación para usar el asistente.',
                    2: 'No se pudo determinar tu ubicación en este momento.',
                    3: 'Tardó demasiado en obtener tu ubicación, intenta de nuevo.'
                };
                setEstado(msgs[err.code] || 'No se pudo obtener tu ubicación.', true);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    }

    function trazarRuta(destino, callback, opciones) {
        // destino: {lat, lng, nombre, marker?}
        opciones = opciones || {};
        if (!origen) {
            setEstado('Primero pulsa "Usar mi ubicación".', true);
            pedirUbicacion(function () { trazarRuta(destino, callback, opciones); });
            return;
        }

        destinoActual = destino;
        if (!opciones.silencioso) {
            setEstado('Calculando la mejor ruta hacia ' + destino.nombre + '…');
        }
        if (elementos.panel) elementos.panel.classList.add('ar-visible');
        actualizarBotonNavegar();

        var params = new URLSearchParams({
            origen_lat: origen.lat,
            origen_lng: origen.lng,
            destino_lat: destino.lat,
            destino_lng: destino.lng,
            destino_nombre: destino.nombre || 'tu destino'
        });

        fetch(apiUrl + '?' + params.toString())
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) {
                    if (!opciones.silencioso) setEstado(data.error || 'No se pudo calcular la ruta.', true);
                    if (typeof callback === 'function') callback(null, data.error);
                    return;
                }
                dibujarRuta(data, destino, opciones);
                if (!opciones.silencioso) setEstado('Ruta lista. Puedes iniciar la navegación en vivo.');
                if (typeof callback === 'function') callback(data, null);
            })
            .catch(function () {
                if (!opciones.silencioso) setEstado('Error de conexión al calcular la ruta.', true);
                if (typeof callback === 'function') callback(null, 'error de conexión');
            });
    }

    function dibujarRuta(data, destino, opciones) {
        opciones = opciones || {};
        if (capaRuta) mapa.removeLayer(capaRuta);

        capaRuta = L.polyline(data.ruta, { color: '#27AE60', weight: 5, opacity: 0.85 }).addTo(mapa);

        if (opciones.enNavegacion) {
            // En navegación en vivo no reencuadramos todo el rato: seguimos al usuario, más cómodo de leer
            mapa.setView([origen.lat, origen.lng], Math.max(mapa.getZoom(), 16), { animate: true });
        } else {
            mapa.fitBounds(capaRuta.getBounds(), { padding: [40, 40] });
        }

        if (elementos.resumen) {
            elementos.resumen.innerHTML =
                '<div class="ar-resumen-item"><i class="fas fa-route"></i> ' + data.distancia_km + ' km</div>' +
                '<div class="ar-resumen-item"><i class="fas fa-clock"></i> ' + data.duracion_min + ' min aprox.</div>' +
                '<div class="ar-resumen-destino">Hacia: <b>' + data.destino_nombre + '</b></div>';
        }

        if (elementos.pasos) {
            var html = '<ol class="ar-lista-pasos">';
            data.pasos.forEach(function (p, i) {
                var claseActual = (opciones.enNavegacion && i === 0) ? ' class="ar-paso-actual"' : '';
                html += '<li' + claseActual + '>' + p.instruccion + (p.distancia_m > 0 ? ' <span class="ar-paso-dist">(' + p.distancia_m + ' m)</span>' : '') + '</li>';
            });
            html += '</ol>';
            elementos.pasos.innerHTML = html;

            if (opciones.enNavegacion && data.pasos.length) {
                var textoPaso = data.pasos[0].instruccion;
                if (textoPaso !== ultimoTextoHablado) {
                    ultimoTextoHablado = textoPaso;
                    hablar(textoPaso);
                }
            }
        }
    }

    // ── Navegación en vivo ─────────────────────────────────────────
    function distanciaMetros(a, b) {
        var R = 6371000;
        var rLat1 = a.lat * Math.PI / 180, rLat2 = b.lat * Math.PI / 180;
        var dLat = (b.lat - a.lat) * Math.PI / 180;
        var dLng = (b.lng - a.lng) * Math.PI / 180;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(rLat1) * Math.cos(rLat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }

    function iniciarNavegacion(destino) {
        if (!navigator.geolocation) {
            setEstado('Tu navegador no permite navegación en vivo.', true);
            return;
        }
        if (!destino) return;
        destinoActual = destino;

        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
        ultimaRecalcTs = 0;
        ultimaRecalcPos = null;
        ultimoTextoHablado = null;
        navegando = true;
        actualizarBotonNavegar();
        setEstado('Navegación en vivo activada. Sigue las indicaciones…');
        hablar('Navegación iniciada hacia ' + destino.nombre + '.');

        watchId = navigator.geolocation.watchPosition(
            onPosicionNavegacion,
            function (err) {
                setEstado('Se perdió la señal de ubicación (' + (err.message || 'error') + '). Reintentando…', true);
            },
            { enableHighAccuracy: true, maximumAge: 4000, timeout: 15000 }
        );
    }

    function onPosicionNavegacion(pos) {
        var nuevaPos = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        origen = nuevaPos;
        actualizarMarcadorOrigen(nuevaPos.lat, nuevaPos.lng);

        if (!destinoActual) return;

        var distAlDestino = distanciaMetros(nuevaPos, destinoActual);
        if (distAlDestino <= UMBRAL_LLEGADA_M) {
            setEstado('🎉 ¡Llegaste a ' + destinoActual.nombre + '!');
            hablar('Has llegado a ' + destinoActual.nombre + '.');
            detenerNavegacion();
            return;
        }

        var ahora = Date.now();
        var distDesdeUltimoRecalculo = ultimaRecalcPos ? distanciaMetros(nuevaPos, ultimaRecalcPos) : Infinity;
        var pasoTiempo = (ahora - ultimaRecalcTs) > UMBRAL_TIEMPO_MS;

        if (distDesdeUltimoRecalculo > UMBRAL_DISTANCIA_M || pasoTiempo) {
            ultimaRecalcTs = ahora;
            ultimaRecalcPos = nuevaPos;
            trazarRuta(destinoActual, null, { silencioso: true, enNavegacion: true });
        } else {
            // Aunque no recalculemos la ruta completa, sí seguimos al usuario en el mapa
            mapa.panTo([nuevaPos.lat, nuevaPos.lng], { animate: true });
        }
    }

    function detenerNavegacion() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        navegando = false;
        actualizarBotonNavegar();
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    }

    function actualizarBotonNavegar() {
        if (elementos.botonVoz) {
            elementos.botonVoz.style.display = destinoActual ? 'inline-flex' : 'none';
        }
        if (!elementos.botonNavegar) return;
        if (navegando) {
            elementos.botonNavegar.innerHTML = '<i class="fas fa-stop"></i> Detener';
            elementos.botonNavegar.classList.add('ar-navegando');
            elementos.botonNavegar.style.display = '';
        } else if (destinoActual) {
            elementos.botonNavegar.innerHTML = '<i class="fas fa-location-arrow"></i> Iniciar navegación';
            elementos.botonNavegar.classList.remove('ar-navegando');
            elementos.botonNavegar.style.display = '';
        } else {
            elementos.botonNavegar.style.display = 'none';
        }
    }

    function estaNavegando() {
        return navegando;
    }

    function cerrarRuta() {
        detenerNavegacion();
        destinoActual = null;
        actualizarBotonNavegar();
        if (capaRuta) { mapa.removeLayer(capaRuta); capaRuta = null; }
        if (elementos.panel) elementos.panel.classList.remove('ar-visible');
    }

    function tengoUbicacion() {
        return !!origen;
    }

    return {
        init: init,
        pedirUbicacion: pedirUbicacion,
        trazarRuta: trazarRuta,
        cerrarRuta: cerrarRuta,
        tengoUbicacion: tengoUbicacion,
        iniciarNavegacion: iniciarNavegacion,
        detenerNavegacion: detenerNavegacion,
        estaNavegando: estaNavegando
    };
})();
