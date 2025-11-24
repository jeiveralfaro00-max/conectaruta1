<?php
require_once __DIR__ . "/../../01_configuracion/config.php";
verificarAcceso('pasajero');

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

$sqlConductores = "SELECT u.id as conductor_id, u.nombre, u.email, u.telefono, u.foto_perfil,
                   COALESCE(u.latitud, u.ultima_posicion_lat) as lat,
                   COALESCE(u.longitud, u.ultima_posicion_lng) as lng,
                   u.estado as estado_conductor,
                   ve.id as vehiculo_id, ve.marca, ve.modelo, ve.placa, ve.color, ve.anio,
                   (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_conductor,
                   (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id AND estado = 'completado') as viajes_realizados
                   FROM usuarios u
                   INNER JOIN vehiculos ve ON u.id = ve.conductor_id
                   WHERE u.tipo_usuario = 'conductor'
                   AND u.estado = 'activo'
                   AND COALESCE(u.latitud, u.ultima_posicion_lat) IS NOT NULL
                   AND COALESCE(u.longitud, u.ultima_posicion_lng) IS NOT NULL
                   ORDER BY u.estado DESC, calificacion_conductor DESC
                   LIMIT 50";
$conductores = $bd->obtenerTodos($sqlConductores);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar viaje - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css">
    <script src="<?= URL_APP ?>/08_publico/js/theme-manager.js"></script>
    <style>
        :root {
            --panel-bg: rgba(15, 23, 42, 0.95);
            --panel-border: rgba(255,255,255,0.08);
            --panel-shadow: 0 20px 60px rgba(0,0,0,0.45);
        }
        body { background: var(--bg-primary); color: var(--text-primary); }
        .ride-container { display: grid; grid-template-columns: 1.3fr 0.9fr; min-height: 100vh; }
        .map-section { position: relative; background: #020617; }
        #mapa-busqueda { width: 100%; height: 100vh; }
        .ride-panel { background: var(--panel-bg); border-left: 1px solid var(--panel-border); box-shadow: var(--panel-shadow); padding: 22px; display: flex; flex-direction: column; gap: 16px; }
        .ride-header { display: flex; align-items: center; gap: 12px; }
        .ride-header h3 { margin: 0; font-weight: 900; letter-spacing: 0.5px; }
        .card-block { background: rgba(255,255,255,0.03); border: 1px solid var(--panel-border); border-radius: 16px; padding: 16px; box-shadow: var(--shadow-sm); }
        .location-input { display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
        .location-icon { width: 42px; height: 42px; border-radius: 12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:16px; }
        .location-icon.origen { background: linear-gradient(135deg,#22c55e,#16a34a); }
        .location-icon.destino { background: linear-gradient(135deg,#ef4444,#b91c1c); }
        .location-input input { flex:1; border: 1px solid var(--panel-border); background: rgba(255,255,255,0.05); color: var(--text-primary); padding: 12px 14px; border-radius: 12px; font-weight: 600; }
        .location-input input:focus { outline: none; border-color: var(--primary-light); box-shadow: 0 0 0 3px rgba(59,130,246,0.25); }
        .map-select { display: flex; gap: 8px; margin-top: 6px; }
        .map-select button { flex:1; border:1px solid var(--panel-border); background: rgba(255,255,255,0.04); color: var(--text-primary); border-radius: 10px; padding: 10px 12px; font-weight: 800; letter-spacing: 0.3px; }
        .map-select button.active { background: var(--gradient-primary); color: var(--text-inverse); border-color: var(--primary-light); }
        .tarifa-section { background: var(--gradient-primary); color: var(--text-inverse); border-radius: 16px; padding: 18px; border: 1px solid var(--border-accent); box-shadow: var(--shadow-md); }
        .tarifa-display { display:flex; align-items:baseline; gap:6px; }
        .tarifa-display .moneda { font-size:20px; font-weight:800; }
        .tarifa-display .cantidad { font-size:40px; font-weight:900; }
        .tarifa-input-group { display:flex; gap:8px; margin-top:10px; }
        .tarifa-input-group input { flex:1; border:1px solid rgba(255,255,255,0.3); background: rgba(255,255,255,0.12); color: #fff; padding: 12px 14px; border-radius: 10px; font-weight: 700; }
        .btn-tarifa-sugerida { border:1px solid rgba(255,255,255,0.35); background: rgba(255,255,255,0.18); color:#fff; border-radius:10px; padding: 12px 14px; font-weight:800; }
        .route-info { display:none; background: rgba(255,255,255,0.03); border:1px solid var(--panel-border); border-radius:12px; padding:12px; }
        .route-info.visible { display:block; }
        .route-item { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--panel-border); }
        .btn-primary-wide { width:100%; padding:16px; font-weight:900; letter-spacing:0.5px; border-radius:12px; }
        .drivers-list { max-height:300px; overflow-y:auto; display:none; background: rgba(255,255,255,0.02); border:1px solid var(--panel-border); border-radius:12px; }
        .drivers-list.visible { display:block; }
        .driver-item { display:flex; gap:12px; padding:14px; border-bottom:1px solid var(--panel-border); cursor:pointer; }
        .driver-item.selected { border-left:4px solid var(--primary-light); background: rgba(59,130,246,0.08); }
        .driver-avatar { width:52px; height:52px; border-radius:50%; object-fit:cover; border:2px solid var(--primary-light); }
        .confirm-card { display:none; border:1px solid var(--panel-border); border-radius:12px; padding:14px; background: rgba(59,130,246,0.05); }
        .loading-overlay { position:absolute; inset:0; background: rgba(0,0,0,0.65); display:none; align-items:center; justify-content:center; backdrop-filter: blur(6px); z-index: 999; }
        .loading-overlay.visible { display:flex; }
        .spinner { width:60px; height:60px; border:4px solid rgba(255,255,255,0.2); border-top-color: var(--primary-light); border-radius:50%; animation: spin 1s linear infinite; }
        .loading-text { margin-top: 10px; color: #e5e7eb; font-weight: 800; letter-spacing: 0.3px; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .pac-container { background:#0b1024 !important; color:#e5e7eb !important; border-radius:12px !important; border:1px solid #1f2937 !important; box-shadow:0 12px 30px rgba(0,0,0,0.35) !important; z-index:9999; }
        .pac-item { padding:10px 14px !important; color:#e5e7eb !important; }
        .pac-item:hover { background:#111827 !important; }
        .pac-item-query { color:#93c5fd !important; }
        .pac-icon { filter: invert(1); }
        /* Google Maps InfoWindow: asegurar contraste de texto */
        .gm-style .gm-style-iw-d, .gm-style .gm-style-iw-c {
            color: #0f172a !important;
            font-weight: 600;
        }
        .gm-style .gm-style-iw-d a {
            color: #1d4ed8 !important;
            font-weight: 700;
            text-decoration: underline;
        }
        @media (max-width: 1024px) { .ride-container { grid-template-columns: 1fr; } #mapa-busqueda { height: 50vh; } .ride-panel { height: 50vh; overflow-y:auto; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="ride-container">
    <div class="map-section">
        <div id="mapa-busqueda"></div>
        <div class="loading-overlay" id="loading-overlay"><div class="spinner"></div><div class="loading-text">Buscando conductores en tiempo real...</div></div>
    </div>
    <div class="ride-panel">
        <div class="ride-header">
            <div class="p-2 rounded-3" style="background:var(--gradient-primary);"><i class="fas fa-location-arrow"></i></div>
            <h3>Solicitar Viaje</h3>
        </div>

        <div class="card-block">
            <small class="text-muted fw-bold text-uppercase">Ubicaciones</small>
            <div class="location-input mt-2">
                <div class="location-icon origen"><i class="fas fa-circle"></i></div>
                <input type="text" id="origen" placeholder="Mi ubicación actual o escribe una dirección">
            </div>
            <div class="location-input">
                <div class="location-icon destino"><i class="fas fa-flag"></i></div>
                <input type="text" id="destino" placeholder="¿A dónde vamos?">
            </div>
            <div class="map-select">
                <button type="button" id="btn-set-origen" class="active"><i class="fas fa-crosshairs"></i> Fijar origen en mapa</button>
                <button type="button" id="btn-set-destino"><i class="fas fa-map-marker-alt"></i> Fijar destino en mapa</button>
            </div>
        </div>

        <div class="tarifa-section">
            <h6>Tarifa del Viaje</h6>
            <div class="tarifa-display"><span class="moneda">$</span><span class="cantidad" id="tarifa-mostrada">0</span></div>
            <div class="tarifa-input-group">
                <input type="number" id="tarifa-custom" placeholder="Ingresa tu tarifa" min="0" step="500">
                <button class="btn-tarifa-sugerida" id="btn-sugerida"><i class="fas fa-lightbulb me-1"></i> Sugerida</button>
            </div>
        </div>

        <div class="route-info" id="route-info">
            <div class="route-item"><span class="text-muted"><i class="fas fa-road me-2"></i>Distancia</span><span id="route-distance">0 km</span></div>
            <div class="route-item"><span class="text-muted"><i class="fas fa-clock me-2"></i>Duración</span><span id="route-duration">0 min</span></div>
        </div>

        <button class="btn btn-primary btn-primary-wide" id="btn-buscar-conductores" onclick="buscarConductores()" disabled>
            <i class="fas fa-search me-2"></i> Buscar conductores
        </button>

        <div id="drivers-list" class="drivers-list mt-2"></div>

        <div id="solicitud-viaje-section" class="confirm-card mt-2">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0 fw-bold">Confirmar solicitud</h6>
                <button class="btn btn-sm btn-outline-light" onclick="cancelarSolicitud()">Cancelar</button>
            </div>
            <p class="mb-1" id="solicitud-conductor-nombre"></p>
            <p class="mb-1 text-muted" id="solicitud-vehiculo"></p>
            <p class="mb-1 text-muted" id="solicitud-rating"></p>
            <p class="mb-1"><strong>Origen:</strong> <span id="solicitud-origen">-</span></p>
            <p class="mb-1"><strong>Destino:</strong> <span id="solicitud-destino">-</span></p>
            <p class="mb-3"><strong>Tarifa ofrecida:</strong> $<span id="solicitud-tarifa">0</span></p>
            <button class="btn btn-success w-100" onclick="confirmarSolicitud()"><i class="fas fa-check me-2"></i>Enviar solicitud</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<script>
    let mapa, geocoder, directionsService, directionsRenderer, infoWindow;
    let usuarioPosicion = null, marcadorUsuario = null, marcadorDestino = null;
    let conductoresDisponibles = [], conductoresMarcadores = [], conductorSeleccionado = null;
    let autocompleteDestino = null, autocompleteOrigen = null;
    let selectionMode = 'destino';
    let distanciaKm = 0, duracionMin = 0;
    let conductoresData = <?= json_encode($conductores) ?> || [];
    let buscadorTimer = null;
    let buscadorDeadline = 0;
    // Tarifa ajustada: base baja en ciudad y tope en trayectos a pueblos
    const TARIFA_CONFIG = {
        base: 2500,
        porKilometro: 700,
        porMinuto: 80,
        minima: 3000,
        maximaCiudad: 15000,
        maximaRural: 20000,
        umbralRuralKm: 12, // si supera este rango tratamos como pueblo/rural
        demanda: 1.0
    };

    function initMap() {
        mapa = new google.maps.Map(document.getElementById('mapa-busqueda'), {
            center: { lat: 4.5709, lng: -74.2973 },
            zoom: 13,
            mapTypeId: 'roadmap',
            disableDefaultUI: false,
            zoomControl: true,
            streetViewControl: false,
            fullscreenControl: false,
            styles: [
                { featureType: 'landscape', elementType: 'geometry', stylers: [{ color: '#0b1024' }] },
                { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#0f172a' }] },
                { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#1e293b' }] }
            ]
        });

        geocoder = new google.maps.Geocoder();
        directionsService = new google.maps.DirectionsService();
        directionsRenderer = new google.maps.DirectionsRenderer({ suppressMarkers: true, polylineOptions: { strokeColor: '#3b82f6', strokeWeight: 5 } });
        directionsRenderer.setMap(mapa);
        infoWindow = new google.maps.InfoWindow({ maxWidth: 280 });

        const destinoInput = document.getElementById('destino');
        const origenInput = document.getElementById('origen');
        autocompleteDestino = new google.maps.places.Autocomplete(destinoInput, { componentRestrictions: { country: 'co' } });
        autocompleteOrigen = new google.maps.places.Autocomplete(origenInput, { componentRestrictions: { country: 'co' } });
        autocompleteDestino.addListener('place_changed', () => {
            const place = autocompleteDestino.getPlace();
            if (place && place.geometry) seleccionarDestino(place.geometry.location, place.formatted_address);
        });
        autocompleteOrigen.addListener('place_changed', () => {
            const place = autocompleteOrigen.getPlace();
            if (place && place.geometry) setOrigenManual(place.geometry.location, place.formatted_address);
        });

        google.maps.event.addListener(mapa, 'click', (e) => {
            if (selectionMode === 'origen') setOrigenManual(e.latLng, null);
            else seleccionarDestino(e.latLng, null);
        });

        document.getElementById('btn-set-origen').onclick = () => toggleSelection('origen');
        document.getElementById('btn-set-destino').onclick = () => toggleSelection('destino');

        obtenerUbicacionUsuario();
        cargarConductoresEnMapa();
        refrescarConductores();
        // refresco rápido para efecto "tiempo real"
        setInterval(refrescarConductores, 3000);

        document.getElementById('tarifa-custom').addEventListener('input', (e) => {
            if (e.target.value) document.getElementById('tarifa-mostrada').textContent = parseInt(e.target.value).toLocaleString('es-CO');
        });
        document.getElementById('btn-sugerida').addEventListener('click', () => {
            const base = document.getElementById('tarifa-mostrada').textContent;
            document.getElementById('tarifa-custom').value = base.replace(/[.,]/g, '');
        });
    }

    function toggleSelection(mode) {
        selectionMode = mode;
        document.getElementById('btn-set-origen').classList.toggle('active', mode === 'origen');
        document.getElementById('btn-set-destino').classList.toggle('active', mode === 'destino');
    }

    function setOrigenManual(latLng, direccion = null) {
        usuarioPosicion = { lat: latLng.lat(), lng: latLng.lng() };
        if (!marcadorUsuario) {
            marcadorUsuario = new google.maps.Marker({
                position: latLng,
                map: mapa,
                title: 'Origen',
                icon: { path: google.maps.SymbolPath.CIRCLE, scale: 12, fillColor: '#10b981', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 }
            });
        } else {
            marcadorUsuario.setPosition(latLng);
        }
        mapa.setCenter(latLng);
        mapa.setZoom(14);
        if (direccion) {
            document.getElementById('origen').value = direccion;
        } else {
            geocoder.geocode({ location: latLng }, (results, status) => {
                if (status === 'OK' && results[0]) document.getElementById('origen').value = results[0].formatted_address;
            });
        }
        if (marcadorDestino) calcularRutaYTarifa(usuarioPosicion, marcadorDestino.getPosition());
    }

    function seleccionarDestino(latLng, direccion = null) {
        if (marcadorDestino) marcadorDestino.setMap(null);
        marcadorDestino = new google.maps.Marker({
            position: latLng,
            map: mapa,
            title: 'Destino',
            icon: { path: google.maps.SymbolPath.CIRCLE, scale: 12, fillColor: '#ef4444', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 }
        });
        if (direccion) document.getElementById('destino').value = direccion;
        if (usuarioPosicion) calcularRutaYTarifa(usuarioPosicion, latLng);
        document.getElementById('btn-buscar-conductores').disabled = false;
    }

    function obtenerUbicacionUsuario() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition((pos) => {
            setOrigenManual(new google.maps.LatLng(pos.coords.latitude, pos.coords.longitude), null);
        });
    }

    function calcularRutaYTarifa(origen, destino) {
        const request = { origin: origen, destination: destino, travelMode: google.maps.TravelMode.DRIVING, unitSystem: google.maps.UnitSystem.METRIC };
        directionsService.route(request, (result, status) => {
            if (status === 'OK') {
                directionsRenderer.setDirections(result);
                const leg = result.routes[0].legs[0];
                distanciaKm = leg.distance.value / 1000;
                duracionMin = leg.duration.value / 60;
                let tarifa = TARIFA_CONFIG.base + (distanciaKm * TARIFA_CONFIG.porKilometro) + (duracionMin * TARIFA_CONFIG.porMinuto);
                tarifa *= TARIFA_CONFIG.demanda;
                tarifa = Math.max(tarifa, TARIFA_CONFIG.minima);
                // Tope por tipo de trayecto: ciudad vs pueblo/rural
                if (distanciaKm >= TARIFA_CONFIG.umbralRuralKm) {
                    tarifa = Math.min(tarifa, TARIFA_CONFIG.maximaRural);
                } else {
                    tarifa = Math.min(tarifa, TARIFA_CONFIG.maximaCiudad);
                }
                document.getElementById('tarifa-mostrada').textContent = Math.round(tarifa).toLocaleString('es-CO');
                document.getElementById('tarifa-custom').value = Math.round(tarifa);
                document.getElementById('route-distance').textContent = distanciaKm.toFixed(1) + ' km';
                document.getElementById('route-duration').textContent = Math.round(duracionMin) + ' min';
                document.getElementById('route-info').classList.add('visible');
            }
        });
    }

    function cargarConductoresEnMapa() {
        // limpiar marcadores previos
        conductoresMarcadores.forEach(m => m.setMap(null));
        conductoresMarcadores = [];

        conductoresData.forEach(conductor => {
            if (conductor.lat && conductor.lng) {
                const marker = new google.maps.Marker({
                    position: { lat: parseFloat(conductor.lat), lng: parseFloat(conductor.lng) },
                    map: mapa,
                    title: conductor.nombre,
                    icon: {
                        path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
                        scale: 6,
                        fillColor: '#3b82f6',
                        fillOpacity: 1,
                        strokeColor: '#ffffff',
                        strokeWeight: 2
                    }
                });
                marker.addListener('click', () => mostrarInfoConductor(conductor, marker));
                conductoresMarcadores.push(marker);
            }
        });
    }

    function refrescarConductores() {
        fetch('<?= URL_APP ?>/04_api/pasajero/obtener-conductores-activos.php')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    conductoresData = data.conductores || [];
                    cargarConductoresEnMapa();
                }
            })
            .catch(err => console.error('Error cargando conductores', err));
    }

    function mostrarInfoConductor(conductor, marker) {
        const foto = conductor.foto_perfil ? '<?= URL_SUBIDAS ?>' + conductor.foto_perfil : '<?= URL_APP ?>/08_publico/img/avatar-default.png';
        const contenido = `
            <div style="min-width:220px; font-family:'Segoe UI',sans-serif;">
                <div style="text-align:center; margin-bottom:8px;">
                    <img src="${foto}" style="width:60px;height:60px;border-radius:50%;object-fit:cover;border:3px solid #3b82f6;" />
                    <h6 style="margin:6px 0 2px 0;">${conductor.nombre}</h6>
                    <small style="color:#6b7280;">${conductor.marca} ${conductor.modelo} - ${conductor.placa}</small>
                </div>
                <div style="font-size:13px;color:#475569;">
                    <div><i class="fas fa-star" style="color:#f59e0b"></i> ${(conductor.calificacion_conductor || 0).toFixed(1)} · ${conductor.viajes_realizados || 0} viajes</div>
                    <div><i class="fas fa-phone"></i> ${conductor.telefono || 'N/A'}</div>
                </div>
            </div>`;
        infoWindow.setContent(contenido);
        infoWindow.open(mapa, marker);
    }

        function buscarConductores() {
        if (!usuarioPosicion || !marcadorDestino) { alert("Selecciona origen y destino"); return; }
        document.getElementById("loading-overlay").classList.add("visible");
        const btn = document.getElementById("btn-buscar-conductores");
        btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Buscando...';

        // buscar por hasta 30 segundos refrescando conductores
        buscadorDeadline = Date.now() + 30000;
        if (buscadorTimer) { clearTimeout(buscadorTimer); }
        const overlayText = document.querySelector('#loading-overlay .loading-text');

        const ciclo = () => {
            const restante = buscadorDeadline - Date.now();
            if (overlayText) overlayText.textContent = restante > 0
                ? `Buscando conductores... (${Math.ceil(restante/1000)}s)`
                : 'No hay conductores cerca ahora';

            const tarifaTexto = document.getElementById('tarifa-mostrada').textContent;
            const tarifaBase = parseInt(tarifaTexto.replace(/[$.,]/g, '')) || 0;
            conductoresDisponibles = conductoresData
                .filter(c => c.lat && c.lng)
                .map(c => {
                    const dist = calcularDistancia(usuarioPosicion.lat, usuarioPosicion.lng, parseFloat(c.lat), parseFloat(c.lng));
                    return { ...c, distancia: dist, tarifa: Math.round(tarifaBase * (1 + (dist > 5 ? 0.1 : 0))) };
                })
                .sort((a,b)=> a.distancia - b.distancia);

            mostrarListaConductores();

            if (conductoresDisponibles.length > 0 || restante <= 0) {
                document.getElementById('loading-overlay').classList.remove('visible');
                btn.disabled = false; btn.innerHTML = '<i class="fas fa-search me-2"></i> Buscar conductores';
                buscadorTimer = null;
                return;
            }
            buscadorTimer = setTimeout(ciclo, 3000);
        };

        ciclo();
    }
    function mostrarListaConductores() {
        const list = document.getElementById('drivers-list');
        if (!conductoresDisponibles.length) {
            list.innerHTML = '<div class="p-3 text-center text-muted">No hay conductores disponibles en este momento</div>';
        } else {
            list.innerHTML = conductoresDisponibles.map((c,i)=>{
                const foto = c.foto_perfil ? '<?= URL_SUBIDAS ?>'+c.foto_perfil : '<?= URL_APP ?>/08_publico/img/avatar-default.png';
                return `<div class="driver-item" onclick="seleccionarConductor(${i})">
                    <img src="${foto}" class="driver-avatar" alt="${c.nombre}" />
                    <div class="flex-grow-1">
                        <div class="fw-bold text-uppercase">${c.nombre}</div>
                        <div class="text-muted" style="font-size:12px;">${c.marca} ${c.modelo} • ${c.placa}</div>
                        <div style="font-size:12px; color:#f59e0b;"><i class="fas fa-star"></i> ${(c.calificacion_conductor||0).toFixed(1)} · ${c.viajes_realizados||0} viajes</div>
                    </div>
                    <div style="text-align:right;">
                        <div class="text-muted" style="font-size:12px;">${c.distancia.toFixed(1)} km</div>
                        <div class="fw-bold" style="color:#3b82f6;">$${c.tarifa.toLocaleString('es-CO')}</div>
                    </div>
                </div>`;
            }).join('');
        }
        list.classList.add('visible');
    }

    function seleccionarConductor(index) {
        document.querySelectorAll('.driver-item').forEach(el=>el.classList.remove('selected'));
        const items = document.querySelectorAll('.driver-item');
        if (items[index]) items[index].classList.add('selected');
        conductorSeleccionado = conductoresDisponibles[index];
        mapa.setCenter({ lat: parseFloat(conductorSeleccionado.lat), lng: parseFloat(conductorSeleccionado.lng) });
        mapa.setZoom(15);
        mostrarConfirmacionViaje();
    }

    function mostrarConfirmacionViaje() {
        if (!conductorSeleccionado) return;
        document.getElementById('solicitud-conductor-nombre').textContent = conductorSeleccionado.nombre;
        document.getElementById('solicitud-vehiculo').textContent = `${conductorSeleccionado.marca||''} ${conductorSeleccionado.modelo||''} - ${conductorSeleccionado.color||''}`;
        document.getElementById('solicitud-rating').textContent = `${(conductorSeleccionado.calificacion_conductor||0).toFixed(1)} · ${conductorSeleccionado.viajes_realizados||0} viajes`;
        document.getElementById('solicitud-origen').textContent = document.getElementById('origen').value;
        document.getElementById('solicitud-destino').textContent = document.getElementById('destino').value;
        document.getElementById('solicitud-tarifa').textContent = (document.getElementById('tarifa-custom').value||0).toLocaleString('es-CO');
        document.getElementById('solicitud-viaje-section').style.display = 'block';
        document.querySelector('.ride-panel').scrollTo(0, document.querySelector('.ride-panel').scrollHeight);
    }

    function cancelarSolicitud() {
        document.getElementById('solicitud-viaje-section').style.display = 'none';
        document.querySelectorAll('.driver-item').forEach(el=>el.classList.remove('selected'));
        conductorSeleccionado = null;
    }

    function confirmarSolicitud() {
        if (!conductorSeleccionado || !usuarioPosicion || !marcadorDestino) { alert('Selecciona conductor y ruta'); return; }
        const tarifa = parseInt(document.getElementById('tarifa-custom').value || '0');
        if (!tarifa) { alert('Ingresa una tarifa'); return; }
        const datos = {
            conductor_id: conductorSeleccionado.conductor_id,
            origen_lat: usuarioPosicion.lat,
            origen_lng: usuarioPosicion.lng,
            destino_lat: marcadorDestino.getPosition().lat(),
            destino_lng: marcadorDestino.getPosition().lng(),
            origen_direccion: document.getElementById('origen').value,
            destino_direccion: document.getElementById('destino').value,
            tarifa: tarifa,
            distancia: distanciaKm.toFixed(1),
            duracion: Math.round(duracionMin)
        };
        document.getElementById('loading-overlay').classList.add('visible');
        fetch('<?= URL_APP ?>/04_api/pasajero/solicitar-viaje.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        })
        .then(r=>r.json())
        .then(data=>{
            document.getElementById('loading-overlay').classList.remove('visible');
            if (data.success) {
                alert('Viaje solicitado. El conductor revisará tu oferta.');
                window.location.href = '<?= URL_APP ?>/pasajero/mis-reservas';
            } else {
                alert('Error al solicitar el viaje: ' + (data.error || '')); 
            }
        })
        .catch(err=>{
            document.getElementById('loading-overlay').classList.remove('visible');
            console.error(err);
            alert('Error de conexión, intenta nuevamente.');
        });
    }

    function calcularDistancia(lat1,lng1,lat2,lng2){
        const R=6371; const dLat=(lat2-lat1)*Math.PI/180; const dLng=(lng2-lng1)*Math.PI/180;
        const a=Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLng/2)**2;
        return R*2*Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    }
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&language=es&region=CO&libraries=places&callback=initMap"></script>
</body>
</html>
