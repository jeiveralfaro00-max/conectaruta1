<?php
/**
 * Crear Viaje - Conductor (MAPA Y GEOLOCALIZACIÓN CORREGIDOS)
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

$sqlVehiculos = "SELECT * FROM vehiculos WHERE conductor_id = ? AND estado = 'activo'";
$vehiculos = $bd->obtenerTodos($sqlVehiculos, [$usuario['id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $origen = limpiar($_POST['origen']);
    $destino = limpiar($_POST['destino']);
    $fechaViaje = limpiar($_POST['fecha_viaje']);
    $horaSalida = limpiar($_POST['hora_salida']);
    $asientosTotales = (int)limpiar($_POST['asientos_totales']);
    $precio = (float)limpiar($_POST['precio']);
    $vehiculoId = !empty($_POST['vehiculo_id']) ? (int)limpiar($_POST['vehiculo_id']) : null;
    $descripcion = limpiar($_POST['descripcion'] ?? '');
    $puntoEncuentro = limpiar($_POST['punto_encuentro'] ?? '');
    
    $errores = [];
    
    if (empty($origen)) $errores[] = 'El origen es obligatorio';
    if (empty($destino)) $errores[] = 'El destino es obligatorio';
    if ($origen === $destino) $errores[] = 'El origen y destino no pueden ser iguales';
    if (empty($fechaViaje)) $errores[] = 'La fecha es obligatoria';
    if ($fechaViaje < date('Y-m-d')) $errores[] = 'La fecha no puede ser anterior a hoy';
    if (empty($horaSalida)) $errores[] = 'La hora de salida es obligatoria';
    if ($asientosTotales < 1 || $asientosTotales > 6) $errores[] = 'Los asientos deben estar entre 1 y 6';
    if ($precio < 1000) $errores[] = 'El precio mínimo es $1,000';
    
    if (empty($errores)) {
        try {
            $sql = "INSERT INTO viajes (conductor_id, origen, destino, fecha_viaje, hora_salida, 
                    asientos_totales, asientos_disponibles, precio, vehiculo_id, descripcion, 
                    punto_encuentro, estado) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
            
            $bd->ejecutar($sql, [
                $usuario['id'], $origen, $destino, $fechaViaje, $horaSalida,
                $asientosTotales, $asientosTotales, $precio, $vehiculoId, 
                $descripcion, $puntoEncuentro
            ]);
            
            registrarLog("Viaje creado - Conductor: {$usuario['id']}", 'info');
            $_SESSION['mensaje_exito'] = 'Viaje creado exitosamente';
            redirigir('/conductor/mis-viajes.php');
            
        } catch (Exception $e) {
            $errores[] = 'Error al crear el viaje';
        }
    }
}

$titulo = 'Crear Viaje';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1e3a8a;
            --secondary: #3b82f6;
            --accent: #60a5fa;
            --success: #10b981;
            --danger: #ef4444;
            --gradient: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            --shadow: 0 4px 20px rgba(30, 58, 138, 0.15);
        }

        * { box-sizing: border-box; }
        
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(30, 58, 138, 0.2);
            overflow: hidden;
        }

        .card-header {
            background: var(--gradient) !important;
            border: none;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.3rem;
        }

        .card-body { padding: 2rem; }

        .form-section {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .form-section h5 {
            color: var(--primary);
            margin-bottom: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .form-section h5 i {
            width: 40px;
            height: 40px;
            background: var(--gradient);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .form-label { color: var(--primary); font-weight: 600; }

        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(30, 58, 138, 0.15);
        }

        .mapa-container {
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 2rem;
            border: 2px solid rgba(30, 58, 138, 0.2);
            position: relative;
            min-height: 500px;
        }

        #mapa-crear-viaje {
            height: 500px;
            width: 100%;
            background: #f0f0f0;
        }

        .mapa-spinner {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            z-index: 999;
        }

        .spinner-border {
            color: var(--primary);
            width: 3rem;
            height: 3rem;
        }

        .mapa-controls {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 1001;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .mapa-btn {
            background: white;
            border: 2px solid var(--primary);
            color: var(--primary);
            border-radius: 12px;
            padding: 10px 14px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .mapa-btn:hover {
            background: var(--gradient);
            color: white;
            transform: translateY(-2px);
        }

        .mapa-btn.active {
            background: var(--gradient);
            color: white;
        }

        .ubicacion-box {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            border: 2px solid var(--success);
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
            display: none;
        }

        .ubicacion-box.show { display: block; }

        .ubicacion-box h6 {
            color: var(--success);
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.4);
        }

        .alert {
            border: none;
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            min-width: 280px;
            max-width: 400px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @media (max-width: 768px) {
            #mapa-crear-viaje { height: 350px; }
            .mapa-btn { padding: 8px 10px; font-size: 0.8rem; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card shadow">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-plus-circle"></i> <?= $titulo ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($errores) && !empty($errores)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <strong>Errores:</strong>
                                <ul class="mb-0 mt-2">
                                    <?php foreach ($errores as $error): ?>
                                        <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <!-- Ruta -->
                            <div class="form-section">
                                <h5><i class="fas fa-route"></i> Información de Ruta</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Origen *</label>
                                        <input type="text" name="origen" class="form-control" id="input-origen"
                                               value="<?= $_POST['origen'] ?? '' ?>" placeholder="Ej: Cartagena" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Destino *</label>
                                        <input type="text" name="destino" class="form-control" id="input-destino"
                                               value="<?= $_POST['destino'] ?? '' ?>" placeholder="Ej: Barranquilla" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fecha *</label>
                                        <input type="date" name="fecha_viaje" class="form-control" 
                                               value="<?= $_POST['fecha_viaje'] ?? '' ?>"
                                               min="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Hora de salida *</label>
                                        <input type="time" name="hora_salida" class="form-control" 
                                               value="<?= $_POST['hora_salida'] ?? '' ?>" required>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Punto de encuentro (opcional)</label>
                                        <input type="text" name="punto_encuentro" class="form-control" 
                                               value="<?= $_POST['punto_encuentro'] ?? '' ?>"
                                               placeholder="Ej: Centro Comercial">
                                    </div>
                                </div>
                            </div>

                            <!-- Mapa -->
                            <div class="form-section">
                                <h5><i class="fas fa-map-marked-alt"></i> Seleccionar en Mapa</h5>
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <button type="button" class="mapa-btn w-100" id="btn-origen" onclick="modo='origen'; actualizarBotones()">
                                            <i class="fas fa-map-marker-alt"></i> Origen
                                        </button>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" class="mapa-btn w-100" id="btn-destino" onclick="modo='destino'; actualizarBotones()">
                                            <i class="fas fa-flag"></i> Destino
                                        </button>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" class="mapa-btn w-100" onclick="miUbicacion()">
                                            <i class="fas fa-location-arrow"></i> Mi Ubicación
                                        </button>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" class="mapa-btn w-100" onclick="limpiarMapa()">
                                            <i class="fas fa-eraser"></i> Limpiar
                                        </button>
                                    </div>
                                </div>

                                <div class="mapa-container">
                                    <div id="mapa-crear-viaje"></div>
                                    <div class="mapa-spinner" id="spinner">
                                        <div class="spinner-border" role="status"></div>
                                        <p class="mt-2 text-muted">Cargando mapa...</p>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="ubicacion-box" id="origen-box">
                                            <h6>📍 Origen Seleccionado</h6>
                                            <p class="mb-0" id="origen-texto"></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ubicacion-box" id="destino-box">
                                            <h6>🚩 Destino Seleccionado</h6>
                                            <p class="mb-0" id="destino-texto"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Capacidad y Precio -->
                            <div class="form-section">
                                <h5><i class="fas fa-users"></i> Capacidad y Precio</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Asientos *</label>
                                        <input type="number" name="asientos_totales" class="form-control" 
                                               value="<?= $_POST['asientos_totales'] ?? '4' ?>"
                                               min="1" max="6" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Precio por asiento *</label>
                                        <input type="number" name="precio" class="form-control" 
                                               value="<?= $_POST['precio'] ?? '' ?>"
                                               min="1000" step="1000" placeholder="1000" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Vehículo -->
                            <div class="form-section">
                                <h5><i class="fas fa-car"></i> Vehículo</h5>
                                <select name="vehiculo_id" class="form-select">
                                    <option value="">Sin vehículo específico</option>
                                    <?php foreach ($vehiculos as $v): ?>
                                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['marca'] . ' ' . $v['modelo']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Descripción -->
                            <div class="form-section">
                                <h5><i class="fas fa-comment"></i> Descripción (opcional)</h5>
                                <textarea name="descripcion" class="form-control" rows="3" 
                                          placeholder="Ej: Viaje directo, acepto mascotas..."><?= $_POST['descripcion'] ?? '' ?></textarea>
                            </div>

                            <!-- Botones -->
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-check"></i> Crear Viaje
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <a href="panel.php" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places&language=es&region=CO"></script>

    <script>
        let mapa = null;
        let geocoder = null;
        let marcadores = { origen: null, destino: null };
        let modo = null;

        // Esperar a que Google Maps esté listo
        function inicializarMapa() {
            if (typeof google === 'undefined' || !google.maps) {
                setTimeout(inicializarMapa, 500);
                return;
            }

            const elemento = document.getElementById('mapa-crear-viaje');
            if (!elemento) return;

            mapa = new google.maps.Map(elemento, {
                center: { lat: 10.3931, lng: -75.4794 },
                zoom: 12,
                mapTypeId: 'roadmap'
            });

            geocoder = new google.maps.Geocoder();

            // Ocultar spinner
            document.getElementById('spinner').style.display = 'none';

            // Event listeners
            mapa.addListener('click', (e) => hacerClick(e.latLng));

            // Autocomplete
            agregarAutocomplete('input-origen', 'origen');
            agregarAutocomplete('input-destino', 'destino');

            miUbicacion();
        }

        function agregarAutocomplete(inputId, tipo) {
            const input = document.getElementById(inputId);
            const autocomplete = new google.maps.places.Autocomplete(input, {
                componentRestrictions: { country: 'co' }
            });
            autocomplete.addListener('place_changed', () => {
                const place = autocomplete.getPlace();
                if (place.geometry) {
                    marcar(tipo, place.geometry.location);
                    mapa.setCenter(place.geometry.location);
                    mapa.setZoom(14);
                }
            });
        }

        function hacerClick(latLng) {
            if (!modo) {
                mostrar('Selecciona Origen o Destino primero', 'warning');
                return;
            }
            marcar(modo, latLng);
        }

        function marcar(tipo, latLng) {
            if (marcadores[tipo]) {
                marcadores[tipo].setPosition(latLng);
            } else {
                marcadores[tipo] = new google.maps.Marker({
                    map: mapa,
                    position: latLng,
                    icon: tipo === 'origen' ? 
                        'http://maps.google.com/mapfiles/ms/icons/green-dot.png' : 
                        'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
                });
            }

            geocoder.geocode({ location: latLng }, (results) => {
                if (results[0]) {
                    const dir = results[0].formatted_address;
                    document.getElementById(`input-${tipo}`).value = dir;
                    document.getElementById(`${tipo}-texto`).textContent = dir;
                    document.getElementById(`${tipo}-box`).classList.add('show');
                }
            });
        }

        function miUbicacion() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((pos) => {
                    const latLng = new google.maps.LatLng(pos.coords.latitude, pos.coords.longitude);
                    mapa.setCenter(latLng);
                    mapa.setZoom(14);
                    mostrar('Ubicación obtenida', 'success');
                }, () => mostrar('Permiso de ubicación denegado', 'danger'));
            }
        }

        function limpiarMapa() {
            marcadores.origen?.setMap(null);
            marcadores.destino?.setMap(null);
            marcadores = { origen: null, destino: null };
            document.getElementById('input-origen').value = '';
            document.getElementById('input-destino').value = '';
            document.getElementById('origen-box').classList.remove('show');
            document.getElementById('destino-box').classList.remove('show');
        }

        function actualizarBotones() {
            document.getElementById('btn-origen').classList.toggle('active', modo === 'origen');
            document.getElementById('btn-destino').classList.toggle('active', modo === 'destino');
            mostrar(`Modo ${modo}. Haz clic en el mapa`, 'info');
        }

        function mostrar(msg, tipo = 'info') {
            const div = document.createElement('div');
            div.className = `toast-notification alert alert-${tipo}`;
            div.innerHTML = msg;
            document.body.appendChild(div);
            setTimeout(() => div.remove(), 3000);
        }

        document.addEventListener('DOMContentLoaded', inicializarMapa);
    </script>
</body>
</html>