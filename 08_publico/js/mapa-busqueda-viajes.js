/**
 * Mapa de Búsqueda de Viajes - Google Maps Edition
 *
 * Sistema avanzado de búsqueda con autocompletado de lugares,
 * filtros geográficos y visualización de rutas
 */

class MapaBusquedaViajes {
    constructor() {
        this.mapa = null;
        this.googleMaps = null;
        this.autocompleteOrigen = null;
        this.autocompleteDestino = null;
        this.markers = [];
        this.viajesEncontrados = [];
        this.filtros = {
            origen: '',
            destino: '',
            fecha: '',
            hora: '',
            pasajeros: 1,
            precioMin: 0,
            precioMax: 100000
        };

        this.inicializar();
    }

    /**
     * Inicializa el mapa de búsqueda
     */
    async inicializar() {
        try {
            // Cargar Google Maps API
            await this.cargarGoogleMaps();

            // Inicializar mapa
            await this.inicializarMapa();

            // Configurar autocompletado
            this.configurarAutocompletado();

            // Configurar eventos
            this.configurarEventos();

            // Cargar viajes iniciales
            await this.cargarViajesIniciales();

            console.log('Mapa de búsqueda inicializado correctamente');

        } catch (error) {
            console.error('Error inicializando mapa de búsqueda:', error);
            this.mostrarError('Error al inicializar el mapa de búsqueda');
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
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places,geometry&callback=initBusquedaMap&language=es&region=CO`;

            // Definir callback global
            window.initBusquedaMap = () => {
                delete window.initBusquedaMap;
                resolve();
            };

            script.onerror = () => {
                reject(new Error('Error cargando Google Maps API para búsqueda'));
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

            const contenedorMapa = document.getElementById('mapa-busqueda-viajes');
            if (!contenedorMapa) {
                reject(new Error('Contenedor del mapa de búsqueda no encontrado'));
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
                styles: this.obtenerEstilosMapaBusqueda(),
                clickableIcons: true
            };

            // Crear mapa
            this.mapa = new google.maps.Map(contenedorMapa, opcionesMapa);
            this.googleMaps = google.maps;

            // Evento cuando mapa está listo
            google.maps.event.addListenerOnce(this.mapa, 'idle', () => {
                resolve();
            });
        });
    }

    /**
     * Obtiene estilos personalizados para el mapa de búsqueda
     */
    obtenerEstilosMapaBusqueda() {
        return [
            {
                "featureType": "administrative",
                "elementType": "geometry",
                "stylers": [{"color": "#f0f4f8"}]
            },
            {
                "featureType": "administrative",
                "elementType": "labels.text.fill",
                "stylers": [{"color": "#5d6c7b"}]
            },
            {
                "featureType": "landscape",
                "elementType": "geometry",
                "stylers": [{"color": "#f8fafc"}]
            },
            {
                "featureType": "poi",
                "elementType": "geometry",
                "stylers": [{"color": "#e1e8ed"}]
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
                "stylers": [{"color": "#6b7280"}]
            },
            {
                "featureType": "road.highway",
                "elementType": "geometry",
                "stylers": [{"color": "#dbeafe"}]
            },
            {
                "featureType": "water",
                "elementType": "geometry",
                "stylers": [{"color": "#bfdbfe"}]
            },
            {
                "featureType": "water",
                "elementType": "labels.text.fill",
                "stylers": [{"color": "#1e40af"}]
            }
        ];
    }

    /**
     * Configura autocompletado de lugares
     */
    configurarAutocompletado() {
        // Autocompletado para origen
        const inputOrigen = document.getElementById('origen-busqueda');
        if (inputOrigen) {
            this.autocompleteOrigen = new google.maps.places.Autocomplete(inputOrigen, {
                types: ['(cities)'],
                componentRestrictions: { country: 'co' },
                fields: ['place_id', 'formatted_address', 'geometry', 'name']
            });

            this.autocompleteOrigen.addListener('place_changed', () => {
                const place = this.autocompleteOrigen.getPlace();
                this.filtros.origen = place.formatted_address || place.name;
                this.actualizarMarcadorLugar(place, 'origen');
            });
        }

        // Autocompletado para destino
        const inputDestino = document.getElementById('destino-busqueda');
        if (inputDestino) {
            this.autocompleteDestino = new google.maps.places.Autocomplete(inputDestino, {
                types: ['(cities)'],
                componentRestrictions: { country: 'co' },
                fields: ['place_id', 'formatted_address', 'geometry', 'name']
            });

            this.autocompleteDestino.addListener('place_changed', () => {
                const place = this.autocompleteDestino.getPlace();
                this.filtros.destino = place.formatted_address || place.name;
                this.actualizarMarcadorLugar(place, 'destino');
            });
        }
    }

    /**
     * Actualiza marcador de lugar en el mapa
     */
    actualizarMarcadorLugar(place, tipo) {
        if (!place.geometry) {
            console.warn('El lugar seleccionado no tiene geometría:', place);
            return;
        }

        const location = place.geometry.location;

        // Eliminar marcador anterior del mismo tipo
        this.limpiarMarcadorTipo(tipo);

        // Crear icono según tipo
        const icono = this.crearIconoLugar(tipo);

        // Crear marcador
        const marcador = new google.maps.Marker({
            position: location,
            map: this.mapa,
            icon: icono,
            title: place.formatted_address || place.name,
            animation: google.maps.Animation.DROP
        });

        // Añadir información del marcador
        const infoWindow = new google.maps.InfoWindow({
            content: this.crearInfoWindowLugar(place, tipo)
        });

        marcador.addListener('click', () => {
            infoWindow.open(this.mapa, marcador);
        });

        // Guardar marcador
        this.markers.push({
            tipo: tipo,
            marcador: marcador,
            infoWindow: infoWindow
        });

        // Centrar mapa si hay ambos marcadores
        this.ajustarVistaMapa();
    }

    /**
     * Crea icono para marcador de lugar
     */
    crearIconoLugar(tipo) {
        const colores = {
            origen: '#10b981',
            destino: '#ef4444'
        };

        const iconos = {
            origen: 'fa-map-marker-alt',
            destino: 'fa-flag-checkered'
        };

        return {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="40" height="40" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="20" cy="20" r="16" fill="${colores[tipo]}" stroke="white" stroke-width="3"/>
                    <circle cx="20" cy="20" r="6" fill="white"/>
                    <text x="20" y="25" text-anchor="middle" fill="white" font-family="FontAwesome" font-size="12"></text>
                </svg>
            `),
            scaledSize: new google.maps.Size(40, 40),
            anchor: new google.maps.Point(20, 20)
        };
    }

    /**
     * Crea contenido para info window
     */
    crearInfoWindowLugar(place, tipo) {
        const etiquetas = {
            origen: 'Origen',
            destino: 'Destino'
        };

        return `
            <div style="padding: 12px; min-width: 200px; font-family: 'Segoe UI', sans-serif;">
                <h6 style="margin: 0 0 8px 0; color: ${tipo === 'origen' ? '#10b981' : '#ef4444'};">
                    <i class="fas fa-${tipo === 'origen' ? 'map-marker-alt' : 'flag-checkered'}"></i>
                    ${etiquetas[tipo]}
                </h6>
                <p style="margin: 0; font-weight: 500; color: #374151;">
                    ${place.formatted_address || place.name}
                </p>
                ${place.types ? `
                    <div style="margin-top: 8px;">
                        <small style="color: #6b7280; font-size: 11px;">
                            <i class="fas fa-info-circle"></i>
                            ${place.types[0].replace(/_/g, ' ').toUpperCase()}
                        </small>
                    </div>
                ` : ''}
            </div>
        `;
    }

    /**
     * Limpia marcador por tipo
     */
    limpiarMarcadorTipo(tipo) {
        this.markers = this.markers.filter(item => {
            if (item.tipo === tipo) {
                item.marcador.setMap(null);
                item.infoWindow.close();
                return false;
            }
            return true;
        });
    }

    /**
     * Configura eventos del mapa
     */
    configurarEventos() {
        // Evento de búsqueda
        const btnBuscar = document.getElementById('btn-buscar-viajes');
        if (btnBuscar) {
            btnBuscar.addEventListener('click', () => this.buscarViajes());
        }

        // Evento de filtros
        const selectPasajeros = document.getElementById('pasajeros-busqueda');
        if (selectPasajeros) {
            selectPasajeros.addEventListener('change', (e) => {
                this.filtros.pasajeros = parseInt(e.target.value);
            });
        }

        const inputFecha = document.getElementById('fecha-busqueda');
        if (inputFecha) {
            inputFecha.addEventListener('change', (e) => {
                this.filtros.fecha = e.target.value;
            });
        }

        const inputHora = document.getElementById('hora-busqueda');
        if (inputHora) {
            inputHora.addEventListener('change', (e) => {
                this.filtros.hora = e.target.value;
            });
        }

        // Evento de clic en mapa para obtener coordenadas
        this.mapa.addListener('click', (evento) => {
            const { lat, lng } = evento.latLng;
            console.log('Coordenadas clickeadas:', lat, lng);
            this.obtenerDireccionCoordenadas(lat, lng);
        });

        // Eventos de teclado para búsqueda rápida
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.ctrlKey) {
                e.preventDefault();
                this.buscarViajes();
            }
        });
    }

    /**
     * Obtiene dirección de coordenadas
     */
    async obtenerDireccionCoordenadas(lat, lng) {
        const geocoder = new google.maps.Geocoder();

        geocoder.geocode(
            { location: { lat, lng } },
            (results, status) => {
                if (status === 'OK' && results[0]) {
                    console.log('Dirección encontrada:', results[0].formatted_address);
                    // Aquí podrías mostrar un popup con la dirección
                }
            }
        );
    }

    /**
     * Busca viajes con los filtros actuales
     */
    async buscarViajes() {
        try {
            this.mostrarCargando(true);

            // Validar filtros
            if (!this.validarFiltros()) {
                this.mostrarCargando(false);
                return;
            }

            // Realizar búsqueda
            const respuesta = await this.realizarBusquedaAPI();

            if (respuesta.exito) {
                this.viajesEncontrados = respuesta.viajes;
                this.mostrarViajesEncontrados(respuesta.viajes);
                this.mostrarMarcadoresViajes(respuesta.viajes);
            } else {
                this.mostrarError(respuesta.error || 'Error en la búsqueda');
            }

            this.mostrarCargando(false);

        } catch (error) {
            console.error('Error buscando viajes:', error);
            this.mostrarError('Error al buscar viajes');
            this.mostrarCargando(false);
        }
    }

    /**
     * Valida los filtros de búsqueda
     */
    validarFiltros() {
        if (!this.filtros.origen) {
            this.mostrarError('Por favor selecciona un origen');
            return false;
        }

        if (!this.filtros.destino) {
            this.mostrarError('Por favor selecciona un destino');
            return false;
        }

        if (this.filtros.origen === this.filtros.destino) {
            this.mostrarError('El origen y destino no pueden ser iguales');
            return false;
        }

        return true;
    }

    /**
     * Realiza búsqueda a la API
     */
    async realizarBusquedaAPI() {
        try {
            const respuesta = await fetch(`${URL_APP}/04_api/viajes/buscar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(this.filtros)
            });

            const datos = await respuesta.json();

            return datos;

        } catch (error) {
            console.error('Error en API de búsqueda:', error);
            return {
                exito: false,
                error: 'Error de conexión'
            };
        }
    }

    /**
     * Muestra marcadores de viajes en el mapa
     */
    mostrarMarcadoresViajes(viajes) {
        // Limpiar marcadores anteriores
        this.limpiarMarcadoresViajes();

        viajes.forEach(viaje => {
            // Obtener coordenadas del origen
            this.obtenerCoordenadasDireccion(viaje.origen).then(coords => {
                if (coords) {
                    this.crearMarcadorViaje(coords, viaje, 'origen');
                }
            });

            // Obtener coordenadas del destino
            this.obtenerCoordenadasDireccion(viaje.destino).then(coords => {
                if (coords) {
                    this.crearMarcadorViaje(coords, viaje, 'destino');
                }
            });
        });
    }

    /**
     * Crea marcador de viaje
     */
    crearMarcadorViaje(posicion, viaje, tipo) {
        const icono = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="35" height="35" viewBox="0 0 35 35" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="17.5" cy="17.5" r="14" fill="#007bff" stroke="white" stroke-width="2"/>
                    <text x="17.5" y="22" text-anchor="middle" fill="white" font-family="FontAwesome" font-size="10">
                        ${tipo === 'origen' ? '' : ''}
                    </text>
                    <circle cx="17.5" cy="8" r="2" fill="#28a745">
                        <animate attributeName="r" from="2" to="6" dur="2s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="2s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            `),
            scaledSize: new google.maps.Size(35, 35),
            anchor: new google.maps.Point(17, 17)
        };

        const marcador = new google.maps.Marker({
            position: posicion,
            map: this.mapa,
            icon: icono,
            title: `${tipo === 'origen' ? 'Origen' : 'Destino'}: ${viaje[tipo]}`,
            animation: google.maps.Animation.DROP
        });

        // Crear info window con información del viaje
        const infoWindow = new google.maps.InfoWindow({
            content: this.crearInfoWindowViaje(viaje, tipo)
        });

        marcador.addListener('click', () => {
            infoWindow.open(this.mapa, marcador);
        });

        this.markers.push({
            tipo: 'viaje',
            marcador: marcador,
            infoWindow: infoWindow,
            viaje: viaje
        });
    }

    /**
     * Crea contenido para info window de viaje
     */
    crearInfoWindowViaje(viaje, tipo) {
        return `
            <div style="padding: 12px; min-width: 220px; font-family: 'Segoe UI', sans-serif;">
                <div style="display: flex; align-items: center; margin-bottom: 10px;">
                    <div style="width: 40px; height: 40px; background: #f3f4f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                        <i class="fas fa-${tipo === 'origen' ? 'map-marker-alt' : 'flag-checkered'}" style="color: #007bff;"></i>
                    </div>
                    <div>
                        <h6 style="margin: 0; color: #1f2937; font-size: 14px;">
                            ${tipo === 'origen' ? 'Origen' : 'Destino'}
                        </h6>
                        <p style="margin: 2px 0 0 0; color: #6b7280; font-size: 12px;">
                            ${viaje[tipo]}
                        </p>
                    </div>
                </div>
                <div style="border-top: 1px solid #e5e7eb; padding-top: 10px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="color: #6b7280; font-size: 12px;">Conductor:</span>
                        <span style="color: #1f2937; font-weight: 500; font-size: 12px;">${viaje.conductor_nombre}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="color: #6b7280; font-size: 12px;">Fecha:</span>
                        <span style="color: #1f2937; font-weight: 500; font-size: 12px;">${viaje.fecha_viaje}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="color: #6b7280; font-size: 12px;">Hora:</span>
                        <span style="color: #1f2937; font-weight: 500; font-size: 12px;">${viaje.hora_salida}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #6b7280; font-size: 12px;">Precio:</span>
                        <span style="color: #059669; font-weight: 600; font-size: 14px;">$${parseInt(viaje.precio_por_asiento).toLocaleString('es-CO')}</span>
                    </div>
                </div>
                <div style="margin-top: 12px; text-align: center;">
                    <button onclick="window.location.href='${URL_APP}/pasajero/detalle-viaje?id=${viaje.id}'"
                            class="btn btn-primary btn-sm" style="padding: 6px 16px; font-size: 12px;">
                        <i class="fas fa-eye"></i> Ver Detalles
                    </button>
                </div>
            </div>
        `;
    }

    /**
     * Obtiene coordenadas de una dirección
     */
    async obtenerCoordenadasDireccion(direccion) {
        return new Promise((resolve) => {
            const geocoder = new google.maps.Geocoder();

            geocoder.geocode(
                { address: direccion + ', Colombia', region: 'CO' },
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
     * Limpia marcadores de viajes
     */
    limpiarMarcadoresViajes() {
        this.markers = this.markers.filter(item => {
            if (item.tipo === 'viaje') {
                item.marcador.setMap(null);
                item.infoWindow.close();
                return false;
            }
            return true;
        });
    }

    /**
     * Ajusta vista del mapa
     */
    ajustarVistaMapa() {
        if (this.markers.length > 0) {
            const bounds = new google.maps.LatLngBounds();

            this.markers.forEach(item => {
                if (item.marcador && item.marcador.getPosition) {
                    bounds.extend(item.marcador.getPosition());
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
     * Muestra viajes encontrados en lista
     */
    mostrarViajesEncontrados(viajes) {
        const contenedorLista = document.getElementById('lista-viajes-encontrados');
        if (!contenedorLista) return;

        if (viajes.length === 0) {
            contenedorLista.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No se encontraron viajes con los filtros seleccionados
                </div>
            `;
            return;
        }

        const htmlViajes = viajes.map(viaje => `
            <div class="card-viaje-encontrado">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="mb-1">
                                <i class="fas fa-route text-primary"></i>
                                ${viaje.origen} → ${viaje.destino}
                            </h6>
                            <p class="mb-1 text-muted small">
                                <i class="fas fa-calendar"></i> ${viaje.fecha_viaje}
                                <i class="fas fa-clock ms-2"></i> ${viaje.hora_salida}
                            </p>
                            <p class="mb-0 small">
                                <i class="fas fa-user text-muted"></i> ${viaje.conductor_nombre}
                                <span class="ms-3">
                                    <i class="fas fa-users text-muted"></i> ${viaje.asientos_disponibles} cupos
                                </span>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <h4 class="text-success mb-2">$${parseInt(viaje.precio_por_asiento).toLocaleString('es-CO')}</h4>
                            <button onclick="window.location.href='${URL_APP}/pasajero/detalle-viaje?id=${viaje.id}'"
                                    class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye"></i> Ver
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        contenedorLista.innerHTML = htmlViajes;
    }

    /**
     * Carga viajes iniciales
     */
    async cargarViajesIniciales() {
        try {
            const respuesta = await this.realizarBusquedaAPI();
            if (respuesta.exito) {
                this.viajesEncontrados = respuesta.viajes;
                this.mostrarViajesEncontrados(respuesta.viajes);
            }
        } catch (error) {
            console.error('Error cargando viajes iniciales:', error);
        }
    }

    /**
     * Muestra/oculta indicador de carga
     */
    mostrarCargando(mostrar) {
        const contenedorCarga = document.getElementById('mapa-busqueda-cargando');
        if (contenedorCarga) {
            contenedorCarga.style.display = mostrar ? 'flex' : 'none';
        }
    }

    /**
     * Muestra mensaje de error
     */
    mostrarError(mensaje) {
        // Usar sistema de notificaciones si existe
        if (window.mostrarNotificacion) {
            window.mostrarNotificacion(mensaje, 'error');
        } else {
            alert(mensaje);
        }
    }

    /**
     * Exporta mapa a imagen
     */
    async exportarMapa() {
        try {
            // Implementar exportación a imagen
            console.log('Exportando mapa de búsqueda...');
        } catch (error) {
            console.error('Error exportando mapa:', error);
        }
    }
}

// Inicializar mapa cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Verificar que existe el contenedor del mapa
    const contenedorMapa = document.getElementById('mapa-busqueda-viajes');

    if (contenedorMapa) {
        window.mapaBusquedaViajes = new MapaBusquedaViajes();
    }
});

// Hacer disponible globalmente
window.MapaBusquedaViajes = MapaBusquedaViajes;