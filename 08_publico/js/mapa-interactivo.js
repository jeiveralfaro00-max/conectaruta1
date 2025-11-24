/**
 * Mapa Interactivo ConectaRuta - Google Maps Edition
 *
 * Sistema de seguimiento en tiempo real con WebSocket
 * para visualización de viajes y ubicaciones usando Google Maps
 */

class MapaInteractivo {
    constructor() {
        this.mapa = null;
        this.googleMaps = null;
        this.websocket = null;
        this.markers = {};
        this.rutas = {};
        this.usuarioId = null;
        this.viajeActual = null;
        this.ubicacionUsuario = null;
        this.directionsService = null;
        this.directionsRenderer = null;
        this.placesService = null;
        this.geocoder = null;
        this.infoWindow = null;

        this.inicializar();
    }

    /**
     * Inicializa el mapa y conexiones
     */
    async inicializar() {
        try {
            // Cargar Google Maps API
            await this.cargarGoogleMaps();

            // Inicializar mapa
            await this.inicializarMapa();

            // Obtener ubicación del usuario
            await this.obtenerUbicacionUsuario();

            // Conectar WebSocket
            this.conectarWebSocket();

            // Configurar eventos
            this.configurarEventos();

            console.log('Mapa interactivo Google Maps inicializado correctamente');

        } catch (error) {
            console.error('Error inicializando mapa:', error);
            this.mostrarError('Error al inicializar el mapa interactivo');
        }
    }

    /**
     * Carga la API de Google Maps
     */
    async cargarGoogleMaps() {
        return new Promise((resolve, reject) => {
            // Verificar si Google Maps ya está cargado
            if (typeof google !== 'undefined' && google.maps) {
                resolve();
                return;
            }

            // Crear script para cargar Google Maps
            const script = document.createElement('script');
            script.async = true;
            script.defer = true;

            const apiKey = 'AIzaSyCc237o8tr59IMSYHs9jjFhNVoJkr7nElA';
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places,geometry&callback=initMap&language=es&region=CO`;

            // Definir callback global
            window.initMap = () => {
                delete window.initMap;
                resolve();
            };

            script.onerror = () => {
                reject(new Error('Error cargando Google Maps API'));
            };

            document.head.appendChild(script);
        });
    }

    /**
     * Inicializa el mapa de Google Maps
     */
    async inicializarMapa() {
        return new Promise((resolve, reject) => {
            // Verificar que Google Maps está cargado
            if (typeof google === 'undefined' || !google.maps) {
                reject(new Error('Google Maps no está cargado'));
                return;
            }

            const contenedorMapa = document.getElementById('mapa-interactivo');
            if (!contenedorMapa) {
                reject(new Error('Contenedor del mapa no encontrado'));
                return;
            }

            // Configuración del mapa
            const opcionesMapa = {
                center: { lat: 4.5709, lng: -74.2973 }, // Centro de Colombia
                zoom: 6,
                zoomControl: true,
                mapTypeControl: true,
                streetViewControl: false,
                fullscreenControl: true,
                mapTypeControlOptions: {
                    style: google.maps.MapTypeControlStyle.HORIZONTAL_BAR,
                    position: google.maps.ControlPosition.TOP_RIGHT
                },
                zoomControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER
                },
                styles: this.obtenerEstilosMapaPersonalizados()
            };

            // Crear mapa
            this.mapa = new google.maps.Map(contenedorMapa, opcionesMapa);
            this.googleMaps = google.maps;

            // Inicializar servicios
            this.directionsService = new google.maps.DirectionsService();
            this.directionsRenderer = new google.maps.DirectionsRenderer({
                draggable: false,
                suppressMarkers: false,
                polylineOptions: {
                    strokeColor: '#007bff',
                    strokeWeight: 4,
                    strokeOpacity: 0.8
                }
            });
            this.directionsRenderer.setMap(this.mapa);

            this.placesService = new google.maps.places.PlacesService(this.mapa);
            this.geocoder = new google.maps.Geocoder();
            this.infoWindow = new google.maps.InfoWindow();

            // Evento cuando mapa está listo
            google.maps.event.addListenerOnce(this.mapa, 'idle', () => {
                resolve();
            });
        });
    }

    /**
     * Obtiene estilos personalizados para el mapa
     */
    obtenerEstilosMapaPersonalizados() {
        return [
            {
                "featureType": "administrative",
                "elementType": "geometry",
                "stylers": [{"color": "#f7f7f7"}]
            },
            {
                "featureType": "administrative",
                "elementType": "labels.text.fill",
                "stylers": [{"color": "#6b6b6b"}]
            },
            {
                "featureType": "landscape",
                "elementType": "geometry",
                "stylers": [{"color": "#f5f5f5"}]
            },
            {
                "featureType": "poi",
                "elementType": "geometry",
                "stylers": [{"color": "#eeeeee"}]
            },
            {
                "featureType": "poi",
                "elementType": "labels.text",
                "stylers": [{"visibility": "off"}]
            },
            {
                "featureType": "road",
                "elementType": "geometry",
                "stylers": [{"color": "#ffffff"}]
            },
            {
                "featureType": "road",
                "elementType": "labels.text.fill",
                "stylers": [{"color": "#6b6b6b"}]
            },
            {
                "featureType": "water",
                "elementType": "geometry",
                "stylers": [{"color": "#c9e5f6"}]
            },
            {
                "featureType": "water",
                "elementType": "labels.text.fill",
                "stylers": [{"color": "#9e9e9e"}]
            }
        ];
    }

    /**
     * Obtiene la ubicación actual del usuario
     */
    async obtenerUbicacionUsuario() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocalización no soportada'));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const { latitude, longitude } = position.coords;
                    this.ubicacionUsuario = { lat: latitude, lng: longitude };

                    // Centrar mapa en ubicación del usuario
                    this.mapa.setCenter({ lat: latitude, lng: longitude });
                    this.mapa.setZoom(13);

                    // Añadir marcador de usuario
                    this.añadirMarcadorUsuario(latitude, longitude);

                    resolve();
                },
                (error) => {
                    console.warn('Error obteniendo ubicación:', error);
                    resolve(); // Continuar sin ubicación
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 300000 // 5 minutos
                }
            );
        });
    }

    /**
     * Añade marcador de ubicación del usuario
     */
    añadirMarcadorUsuario(lat, lng) {
        const iconoUsuario = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="30" height="30" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="15" cy="15" r="10" fill="#28a745" stroke="white" stroke-width="3"/>
                    <circle cx="15" cy="15" r="3" fill="white"/>
                    <circle cx="15" cy="15" r="15" fill="#28a745" opacity="0.3">
                        <animate attributeName="r" from="10" to="20" dur="2s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="0.5" to="0" dur="2s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(30, 30),
            anchor: new this.googleMaps.Point(15, 15)
        };

        const marcador = new this.googleMaps.Marker({
            position: { lat, lng },
            map: this.mapa,
            icon: iconoUsuario,
            title: 'Tu ubicación actual',
            animation: this.googleMaps.Animation.DROP
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent('<div style="padding: 10px;"><strong>Tu ubicación actual</strong></div>');
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['usuario'] = marcador;
    }

    /**
     * Conecta al servidor WebSocket
     */
    conectarWebSocket() {
        try {
            const protocolo = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const host = window.location.hostname;
            const puerto = window.location.port || '80';

            // Para desarrollo, usar el puerto de WebSocket
            const wsUrl = `${protocolo}//${host}:8080`;

            this.websocket = new WebSocket(wsUrl);

            this.websocket.onopen = () => {
                console.log('Conectado al servidor WebSocket');
                this.autenticarWebSocket();
            };

            this.websocket.onmessage = (evento) => {
                this.procesarMensajeWebSocket(JSON.parse(evento.data));
            };

            this.websocket.onerror = (error) => {
                console.error('Error WebSocket:', error);
                this.mostrarAdvertencia('Error de conexión en tiempo real');
            };

            this.websocket.onclose = () => {
                console.log('Desconectado del servidor WebSocket');
                setTimeout(() => this.conectarWebSocket(), 5000); // Reintentar en 5s
            };

        } catch (error) {
            console.error('Error conectando WebSocket:', error);
        }
    }

    /**
     * Autentica en WebSocket
     */
    autenticarWebSocket() {
        // Obtener token de sesión o cookie
        const token = this.obtenerTokenAutenticacion();

        if (token) {
            this.enviarMensajeWebSocket({
                tipo: 'autenticar',
                token: token
            });
        }
    }

    /**
     * Obtiene token de autenticación
     */
    obtenerTokenAutenticacion() {
        // Intentar obtener de cookie primero
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
            const [nombre, valor] = cookie.trim().split('=');
            if (nombre === 'recordar_token') {
                return valor;
            }
        }

        // Si no hay cookie, generar token temporal
        return 'temp_' + Date.now() + '_' + Math.random().toString(36);
    }

    /**
     * Envía mensaje por WebSocket
     */
    enviarMensajeWebSocket(datos) {
        if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
            this.websocket.send(JSON.stringify(datos));
        }
    }

    /**
     * Procesa mensaje recibido por WebSocket
     */
    procesarMensajeWebSocket(mensaje) {
        switch (mensaje.tipo) {
            case 'conexion':
                console.log('Conexión establecida:', mensaje);
                break;

            case 'autenticacion_exitosa':
                console.log('Autenticación exitosa:', mensaje.usuario);
                this.usuarioId = mensaje.usuario.id;
                break;

            case 'estado_viaje':
                this.actualizarEstadoViaje(mensaje.viaje, mensaje.pasajeros);
                break;

            case 'ubicacion_actualizada':
                this.actualizarUbicacionConductor(mensaje);
                break;

            case 'usuario_unido':
                this.notificarUsuarioUnido(mensaje);
                break;

            case 'usuario_abandono':
                this.notificarUsuarioAbandono(mensaje);
                break;

            case 'mensaje_chat':
                this.mostrarMensajeChat(mensaje);
                break;

            case 'error':
                this.mostrarError(mensaje.mensaje);
                break;

            default:
                console.log('Mensaje no manejado:', mensaje);
        }
    }

    /**
     * Se une a un viaje para seguimiento
     */
    unirseViaje(viajeId) {
        if (!this.websocket || this.websocket.readyState !== WebSocket.OPEN) {
            this.mostrarError('No hay conexión en tiempo real');
            return;
        }

        this.viajeActual = viajeId;

        this.enviarMensajeWebSocket({
            tipo: 'unirse_viaje',
            viaje_id: viajeId
        });
    }

    /**
     * Abandona seguimiento de viaje
     */
    abandonarViaje() {
        if (this.viajeActual) {
            this.enviarMensajeWebSocket({
                tipo: 'abandonar_viaje',
                viaje_id: this.viajeActual
            });

            this.viajeActual = null;
            this.limpiarMapa();
        }
    }

    /**
     * Actualiza estado del viaje en el mapa
     */
    async actualizarEstadoViaje(viaje, pasajeros) {
        try {
            // Limpiar marcadores anteriores del viaje
            this.limpiarMarcadoresViaje();

            // Obtener coordenadas de origen y destino
            const coordsOrigen = await this.obtenerCoordenadasDireccion(viaje.origen);
            const coordsDestino = await this.obtenerCoordenadasDireccion(viaje.destino);

            if (coordsOrigen && coordsDestino) {
                // Añadir marcadores de origen y destino
                this.añadirMarcadorOrigen(coordsOrigen.lat, coordsOrigen.lng, viaje.origen);
                this.añadirMarcadorDestino(coordsDestino.lat, coordsDestino.lng, viaje.destino);

                // Dibujar ruta entre origen y destino
                await this.dibujarRutaGoogleMaps(coordsOrigen, coordsDestino);

                // Añadir marcador de conductor si tiene ubicación
                if (viaje.latitud_actual && viaje.longitud_actual) {
                    this.añadirMarcadorConductor(viaje.latitud_actual, viaje.longitud_actual, viaje.conductor_nombre);
                }
            }

            // Ajustar vista del mapa
            this.ajustarVistaMapa();

        } catch (error) {
            console.error('Error actualizando estado viaje:', error);
        }
    }

    /**
     * Obtiene coordenadas de una dirección usando Google Geocoder
     */
    async obtenerCoordenadasDireccion(direccion) {
        return new Promise((resolve) => {
            this.geocoder.geocode(
                {
                    address: direccion + ', Colombia',
                    region: 'CO'
                },
                (results, status) => {
                    if (status === 'OK' && results[0]) {
                        const location = results[0].geometry.location;
                        resolve({
                            lat: location.lat(),
                            lng: location.lng()
                        });
                    } else {
                        console.warn('Geocodificación fallida para:', direccion, status);
                        resolve(null);
                    }
                }
            );
        });
    }

    /**
     * Actualiza ubicación del conductor
     */
    actualizarUbicacionConductor(datos) {
        try {
            const { latitud, longitud } = datos;

            // Actualizar o crear marcador del conductor
            if (this.markers['conductor']) {
                this.markers['conductor'].setPosition({ lat: latitud, lng: longitud });
            } else {
                this.añadirMarcadorConductor(latitud, longitud, 'Conductor');
            }

            // Actualizar ruta si está en curso
            if (this.viajeActual) {
                this.actualizarRutaEnCurso(latitud, longitud);
            }

        } catch (error) {
            console.error('Error actualizando ubicación conductor:', error);
        }
    }

    /**
     * Añade marcador de origen
     */
    añadirMarcadorOrigen(lat, lng, nombre) {
        const iconoOrigen = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="40" height="40" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="20" cy="20" r="12" fill="#007bff" stroke="white" stroke-width="3"/>
                    <circle cx="20" cy="20" r="4" fill="white"/>
                    <path d="M20 8 L20 2" stroke="#007bff" stroke-width="3" stroke-linecap="round"/>
                    <path d="M20 32 L20 38" stroke="#007bff" stroke-width="3" stroke-linecap="round"/>
                    <path d="M8 20 L2 20" stroke="#007bff" stroke-width="3" stroke-linecap="round"/>
                    <path d="M32 20 L38 20" stroke="#007bff" stroke-width="3" stroke-linecap="round"/>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(40, 40),
            anchor: new this.googleMaps.Point(20, 20)
        };

        const marcador = new this.googleMaps.Marker({
            position: { lat, lng },
            map: this.mapa,
            icon: iconoOrigen,
            title: `Origen: ${nombre}`,
            animation: this.googleMaps.Animation.DROP
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent(`
                <div style="padding: 10px; min-width: 200px;">
                    <h6 style="margin: 0 0 8px 0; color: #007bff;">
                        <i class="fas fa-map-marker-alt"></i> Origen
                    </h6>
                    <p style="margin: 0; font-weight: 500;">${nombre}</p>
                </div>
            `);
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['origen'] = marcador;
    }

    /**
     * Añade marcador de destino
     */
    añadirMarcadorDestino(lat, lng, nombre) {
        const iconoDestino = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="40" height="40" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                    <rect x="10" y="10" width="20" height="20" rx="3" fill="#dc3545" stroke="white" stroke-width="3"/>
                    <path d="M15 15 L25 25 M25 15 L15 25" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <path d="M20 5 L20 10" stroke="#dc3545" stroke-width="2" stroke-linecap="round"/>
                    <path d="M20 30 L20 35" stroke="#dc3545" stroke-width="2" stroke-linecap="round"/>
                    <path d="M5 20 L10 20" stroke="#dc3545" stroke-width="2" stroke-linecap="round"/>
                    <path d="M30 20 L35 20" stroke="#dc3545" stroke-width="2" stroke-linecap="round"/>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(40, 40),
            anchor: new this.googleMaps.Point(20, 20)
        };

        const marcador = new this.googleMaps.Marker({
            position: { lat, lng },
            map: this.mapa,
            icon: iconoDestino,
            title: `Destino: ${nombre}`,
            animation: this.googleMaps.Animation.DROP
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent(`
                <div style="padding: 10px; min-width: 200px;">
                    <h6 style="margin: 0 0 8px 0; color: #dc3545;">
                        <i class="fas fa-flag-checkered"></i> Destino
                    </h6>
                    <p style="margin: 0; font-weight: 500;">${nombre}</p>
                </div>
            `);
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['destino'] = marcador;
    }

    /**
     * Añade marcador de conductor
     */
    añadirMarcadorConductor(lat, lng, nombre) {
        const iconoConductor = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="45" height="45" viewBox="0 0 45 45" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="22.5" cy="22.5" r="18" fill="#6c757d" stroke="white" stroke-width="3"/>
                    <path d="M15 18 Q15 15 18 15 L27 15 Q30 15 30 18 L30 27 Q30 30 27 30 L18 30 Q15 30 15 27 Z" fill="white"/>
                    <circle cx="19" cy="22" r="2" fill="#6c757d"/>
                    <circle cx="26" cy="22" r="2" fill="#6c757d"/>
                    <rect x="21" y="24" width="3" height="3" rx="1" fill="#6c757d"/>
                    <circle cx="22.5" cy="12" r="3" fill="#28a745">
                        <animate attributeName="r" from="3" to="8" dur="2s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="2s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(45, 45),
            anchor: new this.googleMaps.Point(22, 22)
        };

        const marcador = new this.googleMaps.Marker({
            position: { lat, lng },
            map: this.mapa,
            icon: iconoConductor,
            title: `Conductor: ${nombre}`,
            animation: this.googleMaps.Animation.BOUNCE
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent(`
                <div style="padding: 10px; min-width: 200px;">
                    <h6 style="margin: 0 0 8px 0; color: #6c757d;">
                        <i class="fas fa-car"></i> Conductor
                    </h6>
                    <p style="margin: 0; font-weight: 500;">${nombre}</p>
                    <p style="margin: 4px 0 0 0; font-size: 12px; color: #666;">
                        <i class="fas fa-circle" style="color: #28a745; font-size: 8px;"></i> En movimiento
                    </p>
                </div>
            `);
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['conductor'] = marcador;
    }

    /**
     * Dibuja ruta usando Google Maps Directions API
     */
    async dibujarRutaGoogleMaps(origen, destino) {
        return new Promise((resolve) => {
            const request = {
                origin: origen,
                destination: destino,
                travelMode: this.googleMaps.TravelMode.DRIVING,
                unitSystem: this.googleMaps.UnitSystem.METRIC,
                language: 'es',
                region: 'CO',
                avoidTolls: false,
                avoidHighways: false
            };

            this.directionsService.route(request, (result, status) => {
                if (status === 'OK') {
                    this.directionsRenderer.setDirections(result);
                    this.rutas['principal'] = result;
                    resolve(result);
                } else {
                    console.warn('Error en ruta:', status);
                    // Si falla la API, dibujar línea recta
                    this.dibujarRutaLineaRecta(origen, destino);
                    resolve(null);
                }
            });
        });
    }

    /**
     * Dibuja ruta línea recta como fallback
     */
    dibujarRutaLineaRecta(origen, destino) {
        const rutaLinea = new this.googleMaps.Polyline({
            path: [origen, destino],
            geodesic: true,
            strokeColor: '#007bff',
            strokeOpacity: 0.8,
            strokeWeight: 4,
            map: this.mapa
        });

        this.rutas['principal'] = rutaLinea;
    }

    /**
     * Dibuja ruta en el mapa (legacy)
     */
    dibujarRuta(coordenadas) {
        try {
            // Limpiar ruta anterior
            if (this.rutas['principal']) {
                if (this.rutas['principal'].setMap) {
                    this.rutas['principal'].setMap(null);
                } else if (this.directionsRenderer) {
                    this.directionsRenderer.setDirections({ routes: [] });
                }
            }

            const puntos = coordenadas.map(coord => ({
                lat: coord.lat,
                lng: coord.lng
            }));

            const ruta = new this.googleMaps.Polyline({
                path: puntos,
                geodesic: true,
                strokeColor: '#007bff',
                strokeOpacity: 0.8,
                strokeWeight: 4,
                map: this.mapa
            });

            this.rutas['principal'] = ruta;

        } catch (error) {
            console.error('Error dibujando ruta:', error);
        }
    }

    /**
     * Actualiza ruta en curso
     */
    actualizarRutaEnCurso(lat, lng) {
        try {
            // Crear ruta desde la posición actual del conductor hasta el destino
            if (this.markers['destino']) {
                const destino = this.markers['destino'].getPosition();
                this.dibujarRutaLineaRecta({ lat, lng }, destino);
            }

            // Actualizar información del marcador del conductor
            if (this.markers['conductor']) {
                const marcador = this.markers['conductor'];
                const infoContent = marcador.getTitle();

                // Añadir timestamp de última actualización
                this.infoWindow.setContent(`
                    ${infoContent}
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #eee;">
                        <small style="color: #666;">
                            <i class="fas fa-clock"></i>
                            Última actualización: ${new Date().toLocaleTimeString()}
                        </small>
                    </div>
                `);
            }
        } catch (error) {
            console.error('Error actualizando ruta en curso:', error);
        }
    }

    /**
     * Ajusta vista del mapa para mostrar todos los elementos
     */
    ajustarVistaMapa() {
        const marcadores = Object.values(this.markers);

        if (marcadores.length > 0) {
            const bounds = new this.googleMaps.LatLngBounds();

            marcadores.forEach(marcador => {
                if (marcador && marcador.getPosition) {
                    bounds.extend(marcador.getPosition());
                }
            });

            if (!bounds.isEmpty()) {
                this.mapa.fitBounds(bounds, {
                    top: 50,
                    right: 50,
                    bottom: 50,
                    left: 50
                });
            }
        }
    }

    /**
     * Limpia marcadores del viaje
     */
    limpiarMarcadoresViaje() {
        const marcadoresViaje = ['origen', 'destino', 'conductor'];

        marcadoresViaje.forEach(tipo => {
            if (this.markers[tipo]) {
                this.markers[tipo].setMap(null);
                delete this.markers[tipo];
            }
        });
    }

    /**
     * Limpia todo el mapa
     */
    limpiarMapa() {
        // Limpiar marcadores
        Object.values(this.markers).forEach(marcador => {
            if (marcador && marcador.setMap) {
                marcador.setMap(null);
            }
        });
        this.markers = {};

        // Limpiar rutas
        Object.values(this.rutas).forEach(ruta => {
            if (ruta && ruta.setMap) {
                ruta.setMap(null);
            } else if (this.directionsRenderer) {
                this.directionsRenderer.setDirections({ routes: [] });
            }
        });
        this.rutas = {};

        // Cerrar info window
        if (this.infoWindow) {
            this.infoWindow.close();
        }
    }

    /**
     * Envía heartbeat para mantener conexión
     */
    iniciarHeartbeat() {
        setInterval(() => {
            this.enviarMensajeWebSocket({
                tipo: 'heartbeat'
            });
        }, 30000); // Cada 30 segundos
    }

    /**
     * Configura eventos del mapa
     */
    configurarEventos() {
        // Evento de clic en mapa
        this.mapa.on('click', (evento) => {
            const { lat, lng } = evento.latlng;
            console.log('Clic en mapa:', lat, lng);
        });

        // Iniciar heartbeat
        this.iniciarHeartbeat();

        // Manejar cierre de pestaña
        window.addEventListener('beforeunload', () => {
            this.abandonarViaje();
        });
    }

    /**
     * Muestra notificación de usuario unido
     */
    notificarUsuarioUnido(datos) {
        this.mostrarNotificacion(`${datos.usuario.nombre} se unió al viaje`, 'info');
    }

    /**
     * Muestra notificación de usuario abandonó
     */
    notificarUsuarioAbandono(datos) {
        this.mostrarNotificacion('Un usuario abandonó el viaje', 'warning');
    }

    /**
     * Muestra mensaje de chat
     */
    mostrarMensajeChat(mensaje) {
        // Implementar visualización de mensajes chat
        console.log('Mensaje chat:', mensaje);
    }

    /**
     * Muestra error
     */
    mostrarError(mensaje) {
        console.error('Error:', mensaje);

        // Mostrar notificación si existe sistema de notificaciones
        if (window.mostrarNotificacion) {
            window.mostrarNotificacion(mensaje, 'error');
        }
    }

    /**
     * Muestra advertencia
     */
    mostrarAdvertencia(mensaje) {
        console.warn('Advertencia:', mensaje);

        if (window.mostrarNotificacion) {
            window.mostrarNotificacion(mensaje, 'warning');
        }
    }

    /**
     * Muestra notificación
     */
    mostrarNotificacion(mensaje, tipo = 'info') {
        if (window.mostrarNotificacion) {
            window.mostrarNotificacion(mensaje, tipo);
        }
    }

    /**
     * Obtiene información del mapa
     */
    obtenerInformacionMapa() {
        return {
            centro: this.mapa.getCenter(),
            zoom: this.mapa.getZoom(),
            bounds: this.mapa.getBounds(),
            marcadores: Object.keys(this.markers).length,
            rutas: Object.keys(this.rutas).length
        };
    }

    /**
     * Exporta mapa a imagen
     */
    async exportarImagen() {
        try {
            // Implementar exportación a imagen
            // Podría usar leaflet-image o html2canvas
            console.log('Exportando mapa a imagen...');
        } catch (error) {
            console.error('Error exportando imagen:', error);
        }
    }
}

// Inicializar mapa cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Verificar que existe el contenedor del mapa
    const contenedorMapa = document.getElementById('mapa-interactivo');

    if (contenedorMapa) {
        window.mapaInteractivo = new MapaInteractivo();
    }
});

// Hacer disponible globalmente
window.MapaInteractivo = MapaInteractivo;