/**
 * Mapa de Seguimiento de Viajes - Google Maps Edition
 *
 * Sistema avanzado de seguimiento en tiempo real con GPS,
 * chat integrado, y notificaciones de viaje
 */

class MapaSeguimientoViaje {
    constructor(viajeId) {
        this.viajeId = viajeId;
        this.mapa = null;
        this.googleMaps = null;
        this.websocket = null;
        this.markers = {};
        this.rutas = {};
        this.infoWindow = null;
        this.viajeActual = null;
        this.ubicacionConductor = null;
        this.chatMessages = [];
        this.pasajeros = [];
        this.estaConectado = false;

        this.inicializar();
    }

    /**
     * Inicializa el mapa de seguimiento
     */
    async inicializar() {
        try {
            // Cargar Google Maps API
            await this.cargarGoogleMaps();

            // Inicializar mapa
            await this.inicializarMapa();

            // Cargar datos del viaje
            await this.cargarDatosViaje();

            // Conectar WebSocket
            this.conectarWebSocket();

            // Configurar eventos
            this.configurarEventos();

            console.log('Mapa de seguimiento inicializado correctamente');

        } catch (error) {
            console.error('Error inicializando mapa de seguimiento:', error);
            this.mostrarError('Error al inicializar el seguimiento del viaje');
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
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places,geometry&callback=initSeguimientoMap&language=es&region=CO`;

            // Definir callback global
            window.initSeguimientoMap = () => {
                delete window.initSeguimientoMap;
                resolve();
            };

            script.onerror = () => {
                reject(new Error('Error cargando Google Maps API para seguimiento'));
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

            const contenedorMapa = document.getElementById('mapa-seguimiento-viaje');
            if (!contenedorMapa) {
                reject(new Error('Contenedor del mapa de seguimiento no encontrado'));
                return;
            }

            // Configuración del mapa
            const opcionesMapa = {
                center: { lat: 4.5709, lng: -74.2973 }, // Centro de Colombia
                zoom: 13,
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
                styles: this.obtenerEstilosMapaSeguimiento(),
                gestureHandling: 'cooperative'
            };

            // Crear mapa
            this.mapa = new google.maps.Map(contenedorMapa, opcionesMapa);
            this.googleMaps = google.maps;

            // Inicializar servicios
            this.geocoder = new google.maps.Geocoder();
            this.infoWindow = new google.maps.InfoWindow();

            // Evento cuando mapa está listo
            google.maps.event.addListenerOnce(this.mapa, 'idle', () => {
                resolve();
            });
        });
    }

    /**
     * Obtiene estilos personalizados para el mapa de seguimiento
     */
    obtenerEstilosMapaSeguimiento() {
        return [
            {
                "featureType": "administrative",
                "elementType": "geometry",
                "stylers": [{"color": "#f5f5f5"}]
            },
            {
                "featureType": "landscape",
                "elementType": "geometry",
                "stylers": [{"color": "#fafafa"}]
            },
            {
                "featureType": "poi",
                "elementType": "geometry",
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
                "stylers": [{"color": "#616161"}]
            },
            {
                "featureType": "road",
                "elementType": "labels.text.stroke",
                "stylers": [{"color": "#f5f5f5"}]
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
     * Carga los datos del viaje
     */
    async cargarDatosViaje() {
        try {
            const respuesta = await fetch(`${URL_APP}/04_api/viajes/obtener/${this.viajeId}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const datos = await respuesta.json();

            if (datos.exito) {
                this.viajeActual = datos.viaje;
                this.pasajeros = datos.pasajeros || [];
                await this.mostrarViajeEnMapa();
                await this.actualizarInformacionViaje();
            } else {
                throw new Error(datos.error || 'Error cargando datos del viaje');
            }

        } catch (error) {
            console.error('Error cargando datos del viaje:', error);
            this.mostrarError('No se pudieron cargar los datos del viaje');
        }
    }

    /**
     * Muestra el viaje en el mapa
     */
    async mostrarViajeEnMapa() {
        if (!this.viajeActual) return;

        try {
            // Obtener coordenadas de origen y destino
            const coordsOrigen = await this.obtenerCoordenadasDireccion(this.viajeActual.origen);
            const coordsDestino = await this.obtenerCoordenadasDireccion(this.viajeActual.destino);

            if (coordsOrigen && coordsDestino) {
                // Añadir marcadores
                this.añadirMarcadorOrigen(coordsOrigen, this.viajeActual.origen);
                this.añadirMarcadorDestino(coordsDestino, this.viajeActual.destino);

                // Mostrar ruta
                await this.mostrarRuta(coordsOrigen, coordsDestino);

                // Ajustar vista
                this.ajustarVistaMapa();
            }

            // Añadir marcador de conductor si tiene ubicación
            if (this.viajeActual.latitud_actual && this.viajeActual.longitud_actual) {
                this.añadirMarcadorConductor(
                    this.viajeActual.latitud_actual,
                    this.viajeActual.longitud_actual,
                    this.viejeActual.conductor_nombre
                );
            }

        } catch (error) {
            console.error('Error mostrando viaje en mapa:', error);
        }
    }

    /**
     * Obtiene coordenadas de una dirección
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
                        resolve(null);
                    }
                }
            );
        });
    }

    /**
     * Añade marcador de origen
     */
    añadirMarcadorOrigen(posicion, nombre) {
        const icono = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="45" height="45" viewBox="0 0 45 45" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="22.5" cy="22.5" r="15" fill="#10b981" stroke="white" stroke-width="3"/>
                    <circle cx="22.5" cy="22.5" r="5" fill="white"/>
                    <path d="M22.5 5 L22.5 0" stroke="#10b981" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="22.5" cy="10" r="2" fill="#10b981">
                        <animate attributeName="r" from="2" to="8" dur="3s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="3s" repeatCount="indefinite"/>
                    </circle>
                    <text x="22.5" y="35" text-anchor="middle" fill="#10b981" font-family="Arial" font-size="8" font-weight="bold">INICIO</text>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(45, 45),
            anchor: new this.googleMaps.Point(22, 22)
        };

        const marcador = new this.googleMaps.Marker({
            position: posicion,
            map: this.mapa,
            icon: icono,
            title: `Origen: ${nombre}`,
            animation: this.googleMaps.Animation.DROP,
            zIndex: 1000
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent(this.crearInfoWindowLugar(nombre, 'origen'));
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['origen'] = marcador;
    }

    /**
     * Añade marcador de destino
     */
    añadirMarcadorDestino(posicion, nombre) {
        const icono = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="45" height="45" viewBox="0 0 45 45" xmlns="http://www.w3.org/2000/svg">
                    <rect x="12" y="12" width="21" height="21" rx="4" fill="#ef4444" stroke="white" stroke-width="3"/>
                    <path d="M17 17 L28 28 M28 17 L17 28" stroke="white" stroke-width="2" stroke-linecap="round"/>
                    <circle cx="22.5" cy="10" r="2" fill="#ef4444">
                        <animate attributeName="r" from="2" to="8" dur="3s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="3s" repeatCount="indefinite"/>
                    </circle>
                    <text x="22.5" y="35" text-anchor="middle" fill="#ef4444" font-family="Arial" font-size="8" font-weight="bold">FIN</text>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(45, 45),
            anchor: new this.googleMaps.Point(22, 22)
        };

        const marcador = new this.googleMaps.Marker({
            position: posicion,
            map: this.mapa,
            icon: icono,
            title: `Destino: ${nombre}`,
            animation: this.googleMaps.Animation.DROP,
            zIndex: 1000
        });

        marcador.addListener('click', () => {
            this.infoWindow.setContent(this.crearInfoWindowLugar(nombre, 'destino'));
            this.infoWindow.open(this.mapa, marcador);
        });

        this.markers['destino'] = marcador;
    }

    /**
     * Añade marcador de conductor
     */
    añadirMarcadorConductor(lat, lng, nombre) {
        this.ubicacionConductor = { lat, lng };

        const icono = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="50" height="50" viewBox="0 0 50 50" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="25" cy="25" r="20" fill="#3b82f6" stroke="white" stroke-width="3"/>
                    <path d="M17 20 Q17 17 20 17 L30 17 Q33 17 33 20 L33 30 Q33 33 30 33 L20 33 Q17 33 17 30 Z" fill="white"/>
                    <circle cx="22" cy="25" r="2" fill="#3b82f6"/>
                    <circle cx="28" cy="25" r="2" fill="#3b82f6"/>
                    <rect x="23" y="27" width="4" height="3" rx="1" fill="#3b82f6"/>
                    <circle cx="25" cy="13" r="4" fill="#10b981">
                        <animate attributeName="r" from="4" to="12" dur="2s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="2s" repeatCount="indefinite"/>
                    </circle>
                    <text x="25" y="40" text-anchor="middle" fill="#3b82f6" font-family="Arial" font-size="6" font-weight="bold">EN VIVO</text>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(50, 50),
            anchor: new this.googleMaps.Point(25, 25)
        };

        // Actualizar o crear marcador
        if (this.markers['conductor']) {
            this.markers['conductor'].setPosition({ lat, lng });
        } else {
            const marcador = new this.googleMaps.Marker({
                position: { lat, lng },
                map: this.mapa,
                icon: icono,
                title: `Conductor: ${nombre}`,
                animation: this.googleMaps.Animation.BOUNCE,
                zIndex: 2000
            });

            marcador.addListener('click', () => {
                this.infoWindow.setContent(this.crearInfoWindowConductor(nombre));
                this.infoWindow.open(this.mapa, marcador);
            });

            this.markers['conductor'] = marcador;
        }

        // Actualizar ruta si está en curso
        if (this.viejeActual.estado === 'en_curso') {
            this.actualizarRutaEnTiempoReal();
        }
    }

    /**
     * Muestra la ruta entre origen y destino
     */
    async mostrarRuta(origen, destino) {
        const directionsService = new this.googleMaps.DirectionsService();
        const directionsRenderer = new this.googleMaps.DirectionsRenderer({
            draggable: false,
            suppressMarkers: false,
            polylineOptions: {
                strokeColor: '#3b82f6',
                strokeWeight: 5,
                strokeOpacity: 0.8,
                icons: [{
                    icon: {
                        path: this.googleMaps.SymbolPath.FORWARD_CLOSED_ARROW,
                        scale: 2,
                        fillColor: '#3b82f6',
                        fillOpacity: 1,
                        strokeColor: '#1e40af',
                        strokeWeight: 1
                    },
                    offset: '50%',
                    repeat: '50px'
                }]
            }
        });

        directionsRenderer.setMap(this.mapa);

        const request = {
            origin: origen,
            destination: destino,
            travelMode: this.googleMaps.TravelMode.DRIVING,
            unitSystem: this.googleMaps.UnitSystem.METRIC,
            language: 'es',
            region: 'CO'
        };

        return new Promise((resolve) => {
            directionsService.route(request, (result, status) => {
                if (status === 'OK') {
                    directionsRenderer.setDirections(result);
                    this.rutas['principal'] = result;
                    resolve(result);
                } else {
                    console.warn('Error en ruta:', status);
                    this.mostrarRutaLineaRecta(origen, destino);
                    resolve(null);
                }
            });
        });
    }

    /**
     * Muestra ruta línea recta como fallback
     */
    mostrarRutaLineaRecta(origen, destino) {
        const ruta = new this.googleMaps.Polyline({
            path: [origen, destino],
            geodesic: true,
            strokeColor: '#3b82f6',
            strokeOpacity: 0.8,
            strokeWeight: 5,
            map: this.mapa
        });

        this.rutas['principal'] = ruta;
    }

    /**
     * Actualiza la ruta en tiempo real
     */
    actualizarRutaEnTiempoReal() {
        if (!this.ubicacionConductor || !this.markers['destino']) return;

        const destino = this.markers['destino'].getPosition();
        const rutaActualizada = new this.googleMaps.Polyline({
            path: [this.ubicacionConductor, destino],
            geodesic: true,
            strokeColor: '#10b981',
            strokeOpacity: 0.9,
            strokeWeight: 4,
            strokeDasharray: [10, 5],
            map: this.mapa
        });

        // Limpiar ruta anterior
        if (this.rutas['tiempo_real']) {
            this.rutas['tiempo_real'].setMap(null);
        }

        this.rutas['tiempo_real'] = rutaActualizada;
    }

    /**
     * Crea contenido para info window de lugar
     */
    crearInfoWindowLugar(nombre, tipo) {
        const colores = {
            origen: '#10b981',
            destino: '#ef4444'
        };

        const iconos = {
            origen: 'fa-play-circle',
            destino: 'fa-flag-checkered'
        };

        return `
            <div style="padding: 15px; min-width: 250px; font-family: 'Segoe UI', sans-serif;">
                <div style="display: flex; align-items: center; margin-bottom: 10px;">
                    <div style="width: 40px; height: 40px; background: ${colores[tipo]}; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                        <i class="fas ${iconos[tipo]}" style="color: white; font-size: 16px;"></i>
                    </div>
                    <div>
                        <h6 style="margin: 0; color: #1f2937; font-size: 16px;">${tipo === 'origen' ? 'Origen' : 'Destino'}</h6>
                        <p style="margin: 4px 0 0 0; color: #6b7280; font-size: 14px;">${nombre}</p>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Crea contenido para info window del conductor
     */
    crearInfoWindowConductor(nombre) {
        return `
            <div style="padding: 15px; min-width: 280px; font-family: 'Segoe UI', sans-serif;">
                <div style="display: flex; align-items: center; margin-bottom: 12px;">
                    <div style="width: 50px; height: 50px; background: #3b82f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                        <i class="fas fa-car" style="color: white; font-size: 20px;"></i>
                    </div>
                    <div>
                        <h6 style="margin: 0; color: #1f2937; font-size: 18px;">Conductor</h6>
                        <p style="margin: 4px 0 0 0; color: #6b7280; font-size: 14px;">${nombre}</p>
                        <div style="margin-top: 6px;">
                            <span style="display: inline-flex; align-items: center; background: #10b981; color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 600;">
                                <i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>
                                EN VIVO
                            </span>
                        </div>
                    </div>
                </div>
                <div style="border-top: 1px solid #e5e7eb; padding-top: 12px;">
                    <p style="margin: 0; color: #6b7280; font-size: 12px;">
                        <i class="fas fa-clock"></i>
                        Última actualización: ${new Date().toLocaleTimeString()}
                    </p>
                </div>
            </div>
        `;
    }

    /**
     * Ajusta la vista del mapa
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
                    top: 80,
                    right: 80,
                    bottom: 80,
                    left: 80
                });
            }
        }
    }

    /**
     * Conecta al WebSocket para actualizaciones en tiempo real
     */
    conectarWebSocket() {
        try {
            const protocolo = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const host = window.location.hostname;
            const puerto = window.location.port || '80';

            const wsUrl = `${protocolo}//${host}:8080`;

            this.websocket = new WebSocket(wsUrl);

            this.websocket.onopen = () => {
                console.log('Conectado al WebSocket de seguimiento');
                this.estaConectado = true;
                this.actualizarEstadoConexion();
                this.unirseViaje();
            };

            this.websocket.onmessage = (evento) => {
                this.procesarMensajeWebSocket(JSON.parse(evento.data));
            };

            this.websocket.onerror = (error) => {
                console.error('Error WebSocket:', error);
                this.estaConectado = false;
                this.actualizarEstadoConexion();
            };

            this.websocket.onclose = () => {
                console.log('Desconectado del WebSocket');
                this.estaConectado = false;
                this.actualizarEstadoConexion();
                setTimeout(() => this.conectarWebSocket(), 5000); // Reintentar en 5s
            };

        } catch (error) {
            console.error('Error conectando WebSocket:', error);
        }
    }

    /**
     * Se une al viaje para seguimiento
     */
    unirseViaje() {
        if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
            this.websocket.send(JSON.stringify({
                tipo: 'unirse_viaje',
                viaje_id: this.viajeId
            }));
        }
    }

    /**
     * Procesa mensajes del WebSocket
     */
    procesarMensajeWebSocket(mensaje) {
        switch (mensaje.tipo) {
            case 'ubicacion_actualizada':
                this.actualizarUbicacionConductor(mensaje);
                break;

            case 'estado_viaje':
                this.actualizarEstadoViaje(mensaje);
                break;

            case 'mensaje_chat':
                this.recibirMensajeChat(mensaje);
                break;

            case 'pasajero_unido':
                this.actualizarPasajeros(mensaje);
                break;

            case 'conexion':
                console.log('Conexión establecida:', mensaje);
                break;

            default:
                console.log('Mensaje no manejado:', mensaje);
        }
    }

    /**
     * Actualiza la ubicación del conductor
     */
    actualizarUbicacionConductor(datos) {
        const { latitud, longitud } = datos;
        this.añadirMarcadorConductor(latitud, longitud, this.viejeActual.conductor_nombre);
    }

    /**
     * Actualiza el estado del viaje
     */
    async actualizarEstadoViaje(datos) {
        if (datos.viaje) {
            this.viejeActual = { ...this.viejeActual, ...datos.viaje };
            await this.actualizarInformacionViaje();
        }
    }

    /**
     * Recibe mensaje del chat
     */
    recibirMensajeChat(mensaje) {
        this.chatMessages.push(mensaje);
        this.mostrarMensajeEnChat(mensaje);
    }

    /**
     * Muestra mensaje en el chat
     */
    mostrarMensajeEnChat(mensaje) {
        const contenedorChat = document.getElementById('chat-mensajes');
        if (!contenedorChat) return;

        const mensajeElement = document.createElement('div');
        mensajeElement.className = `chat-mensaje ${mensaje.usuario_id === this.usuarioActual?.id ? 'propio' : 'otro'}`;
        mensajeElement.innerHTML = `
            <div class="chat-usuario">${mensaje.usuario_nombre}</div>
            <div class="chat-contenido">${mensaje.contenido}</div>
            <div class="chat-tiempo">${new Date(mensaje.fecha).toLocaleTimeString()}</div>
        `;

        contenedorChat.appendChild(mensajeElement);
        contenedorChat.scrollTop = contenedorChat.scrollHeight;
    }

    /**
     * Actualiza la información del viaje en la UI
     */
    async actualizarInformacionViaje() {
        if (!this.viejeActual) return;

        // Actualizar estado
        const estadoElement = document.getElementById('viaje-estado');
        if (estadoElement) {
            estadoElement.textContent = this.viejeActual.estado.replace('_', ' ').toUpperCase();
            estadoElement.className = `badge estado-viaje-badge ${this.viejeActual.estado}`;
        }

        // Actualizar información
        const infoElement = document.getElementById('viaje-informacion');
        if (infoElement) {
            infoElement.innerHTML = `
                <div class="info-item">
                    <i class="fas fa-route"></i>
                    <span>${this.viejeActual.origen} → ${this.viejeActual.destino}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-user"></i>
                    <span>${this.viejeActual.conductor_nombre}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <span>${this.viejeActual.fecha_viaje}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <span>${this.viejeActual.hora_salida}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-users"></i>
                    <span>${this.viejeActual.asientos_ocupados}/${this.viejeActual.asientos_totales} pasajeros</span>
                </div>
            `;
        }
    }

    /**
     * Actualiza el estado de conexión
     */
    actualizarEstadoConexion() {
        const estadoElement = document.getElementById('estado-conexion');
        if (estadoElement) {
            if (this.estaConectado) {
                estadoElement.className = 'estado-conexion online';
                estadoElement.innerHTML = '<i class="fas fa-circle"></i> Conectado';
            } else {
                estadoElement.className = 'estado-conexion offline';
                estadoElement.innerHTML = '<i class="fas fa-circle"></i> Desconectado';
            }
        }
    }

    /**
     * Configura eventos
     */
    configurarEventos() {
        // Botón de enviar mensaje
        const btnEnviar = document.getElementById('btn-enviar-mensaje');
        const inputMensaje = document.getElementById('input-mensaje');

        if (btnEnviar && inputMensaje) {
            btnEnviar.addEventListener('click', () => this.enviarMensaje());
            inputMensaje.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.enviarMensaje();
                }
            });
        }

        // Botón de compartir ubicación
        const btnCompartir = document.getElementById('btn-compartir-ubicacion');
        if (btnCompartir) {
            btnCompartir.addEventListener('click', () => this.compartirUbicacion());
        }

        // Botón de emergencia
        const btnEmergencia = document.getElementById('btn-emergencia');
        if (btnEmergencia) {
            btnEmergencia.addEventListener('click', () => this.reportarEmergencia());
        }
    }

    /**
     * Envía mensaje por el chat
     */
    enviarMensaje() {
        const input = document.getElementById('input-mensaje');
        const contenido = input?.value.trim();

        if (!contenido || !this.websocket || this.websocket.readyState !== WebSocket.OPEN) {
            return;
        }

        const mensaje = {
            tipo: 'mensaje_chat',
            viaje_id: this.viajeId,
            contenido: contenido
        };

        this.websocket.send(JSON.stringify(mensaje));
        input.value = '';
    }

    /**
     * Comparte la ubicación actual
     */
    compartirUbicacion() {
        if (navigator.share && this.ubicacionConductor) {
            navigator.share({
                title: 'Mi ubicación en ConectaRuta',
                text: `Estoy en el viaje de ${this.viejeActual?.origen} a ${this.viejeActual?.destino}`,
                url: `https://maps.google.com/?q=${this.ubicacionConductor.lat},${this.ubicacionConductor.lng}`
            }).catch(error => {
                console.log('Error compartiendo:', error);
                this.copiarEnlace();
            });
        } else {
            this.copiarEnlace();
        }
    }

    /**
     * Copia el enlace al portapapeles
     */
    copiarEnlace() {
        if (this.ubicacionConductor) {
            const enlace = `https://maps.google.com/?q=${this.ubicacionConductor.lat},${this.ubicacionConductor.lng}`;
            navigator.clipboard.writeText(enlace).then(() => {
                this.mostrarNotificacion('Enlace copiado al portapapeles', 'exito');
            });
        }
    }

    /**
     * Reporta emergencia
     */
    reportarEmergencia() {
        if (confirm('¿Estás seguro de reportar una emergencia? Se notificará al conductor y a los servicios de ayuda.')) {
            // Enviar notificación de emergencia
            if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
                this.websocket.send(JSON.stringify({
                    tipo: 'emergencia',
                    viaje_id: this.viajeId,
                    mensaje: 'Emergencia reportada por pasajero'
                }));
            }

            // Llamar a emergencia (opcional)
            if (confirm('¿Deseas llamar a los servicios de emergencia?')) {
                window.location.href = 'tel:123';
            }
        }
    }

    /**
     * Muestra notificación
     */
    mostrarNotificacion(mensaje, tipo = 'info') {
        if (window.mostrarNotificacion) {
            window.mostrarNotificacion(mensaje, tipo);
        } else {
            console.log(`${tipo}: ${mensaje}`);
        }
    }

    /**
     * Muestra error
     */
    mostrarError(mensaje) {
        this.mostrarNotificacion(mensaje, 'error');
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Obtener ID del viaje de la URL
    const urlParams = new URLSearchParams(window.location.search);
    const viajeId = urlParams.get('id');

    if (viajeId) {
        window.mapaSeguimientoViaje = new MapaSeguimientoViaje(viajeId);
    }
});

// Hacer disponible globalmente
window.MapaSeguimientoViaje = MapaSeguimientoViaje;