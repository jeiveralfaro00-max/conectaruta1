<?php
/**
 * ConectaRuta - Google Maps API
 *
 * Clase para interactuar con las APIs de Google Maps
 * Geocodificación, direcciones, lugares, etc.
 */

class GoogleMapsAPI {
    private $apiKey;

    public function __construct() {
        $this->apiKey = GOOGLE_MAPS_API_KEY;
    }

    /**
     * Convierte dirección a coordenadas (Geocodificación)
     */
    public function geocodificar($direccion) {
        $url = GOOGLE_MAPS_GEOCODING_URL . '?' . http_build_query([
            'address' => $direccion,
            'key' => $this->apiKey,
            'region' => 'co',
            'language' => 'es'
        ]);

        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            return [
                'exito' => true,
                'latitud' => $respuesta['results'][0]['geometry']['location']['lat'],
                'longitud' => $respuesta['results'][0]['geometry']['location']['lng'],
                'direccion_formateada' => $respuesta['results'][0]['formatted_address'],
                'componentes' => $respuesta['results'][0]['address_components']
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error en geocodificación'
        ];
    }

    /**
     * Convierte coordenadas a dirección (Geocodificación inversa)
     */
    public function geocodificacionInversa($latitud, $longitud) {
        $url = GOOGLE_MAPS_GEOCODING_URL . '?' . http_build_query([
            'latlng' => "$latitud,$longitud",
            'key' => $this->apiKey,
            'language' => 'es'
        ]);

        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            return [
                'exito' => true,
                'direccion' => $respuesta['results'][0]['formatted_address'],
                'componentes' => $respuesta['results'][0]['address_components']
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error en geocodificación inversa'
        ];
    }

    /**
     * Obtiene ruta entre dos puntos
     */
    public function obtenerRuta($origen, $destino, $modo = 'driving') {
        $parametros = [
            'origin' => is_array($origen) ? "{$origen[0]},{$origen[1]}" : $origen,
            'destination' => is_array($destino) ? "{$destino[0]},{$destino[1]}" : $destino,
            'mode' => $modo,
            'language' => 'es',
            'region' => 'co',
            'key' => $this->apiKey
        ];

        $url = GOOGLE_MAPS_DIRECTIONS_URL . '?' . http_build_query($parametros);
        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            $ruta = $respuesta['routes'][0];
            $tramo = $ruta['legs'][0];

            return [
                'exito' => true,
                'distancia' => $tramo['distance']['text'],
                'distancia_metros' => $tramo['distance']['value'],
                'duracion' => $tramo['duration']['text'],
                'duracion_segundos' => $tramo['duration']['value'],
                'puntos' => $this->extraerPuntosRuta($ruta['overview_polyline']),
                'pasos' => $tramo['steps'],
                'origen' => [
                    'direccion' => $tramo['start_address'],
                    'coordenadas' => $tramo['start_location']
                ],
                'destino' => [
                    'direccion' => $tramo['end_address'],
                    'coordenadas' => $tramo['end_location']
                ]
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error obteniendo ruta'
        ];
    }

    /**
     * Busca lugares con autocompletado
     */
    public function autocompletarLugares($input, $tipos = ['cities']) {
        $parametros = [
            'input' => $input,
            'types' => implode('|', $tipos),
            'components' => 'country:co',
            'language' => 'es',
            'key' => $this->apiKey
        ];

        $url = GOOGLE_MAPS_PLACES_URL . '?' . http_build_query($parametros);
        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            $lugares = [];
            foreach ($respuesta['predictions'] as $prediccion) {
                $lugares[] = [
                    'descripcion' => $prediccion['description'],
                    'lugar_id' => $prediccion['place_id'],
                    'terminos' => $prediccion['structured_formatting']
                ];
            }

            return [
                'exito' => true,
                'lugares' => $lugares
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error en autocompletado'
        ];
    }

    /**
     * Obtiene detalles de un lugar específico
     */
    public function obtenerDetallesLugar($placeId) {
        $url = 'https://maps.googleapis.com/maps/api/place/details/json?' . http_build_query([
            'place_id' => $placeId,
            'fields' => 'name,formatted_address,geometry,types',
            'language' => 'es',
            'key' => $this->apiKey
        ]);

        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            $lugar = $respuesta['result'];

            return [
                'exito' => true,
                'nombre' => $lugar['name'],
                'direccion' => $lugar['formatted_address'],
                'coordenadas' => $lugar['geometry']['location'],
                'tipos' => $lugar['types']
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error obteniendo detalles del lugar'
        ];
    }

    /**
     * Calcula distancia entre múltiples puntos (Matrix API)
     */
    public function calcularMatrizDistancias($origenes, $destinos, $modo = 'driving') {
        $parametros = [
            'origins' => implode('|', array_map(function($origen) {
                return is_array($origen) ? "{$origen[0]},{$origen[1]}" : $origen;
            }, $origenes)),
            'destinations' => implode('|', array_map(function($destino) {
                return is_array($destino) ? "{$destino[0]},{$destino[1]}" : $destino;
            }, $destinos)),
            'mode' => $modo,
            'language' => 'es',
            'key' => $this->apiKey
        ];

        $url = 'https://maps.googleapis.com/maps/api/distancematrix/json?' . http_build_query($parametros);
        $respuesta = $this->hacerPeticion($url);

        if ($respuesta && isset($respuesta['status']) && $respuesta['status'] === 'OK') {
            return [
                'exito' => true,
                'filas' => $respuesta['rows']
            ];
        }

        return [
            'exito' => false,
            'error' => $respuesta['error_message'] ?? 'Error calculando matriz de distancias'
        ];
    }

    /**
     * Extrae puntos de la polyline codificada
     */
    private function extraerPuntosRuta($polyline) {
        $puntos = [];
        $coords = $this->decodificarPolyline($polyline['points']);

        foreach ($coords as $coord) {
            $puntos[] = [
                'lat' => $coord[0],
                'lng' => $coord[1]
            ];
        }

        return $puntos;
    }

    /**
     * Decodifica polyline de Google Maps
     */
    private function decodificarPolyline($polyline) {
        $puntos = [];
        $index = 0;
        $len = strlen($polyline);
        $lat = 0;
        $lng = 0;

        while ($index < $len) {
            $b = 0;
            $shift = 0;
            $result = 0;

            do {
                $b = ord(substr($polyline, $index++)) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);

            $dlat = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lat += $dlat;

            $shift = 0;
            $result = 0;

            do {
                $b = ord(substr($polyline, $index++)) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);

            $dlng = (($result & 1) ? ~($result >> 1) : ($result >> 1));
            $lng += $dlng;

            $puntos[] = [$lat * 1e-5, $lng * 1e-5];
        }

        return $puntos;
    }

    /**
     * Realiza petición HTTP a API de Google
     */
    private function hacerPeticion($url) {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'ConectaRuta/1.0'
        ]);

        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            registrarLog("Error cURL Google Maps: $error", 'error');
            return false;
        }

        if ($httpCode !== 200) {
            registrarLog("HTTP Error Google Maps: $httpCode - $url", 'error');
            return false;
        }

        $datos = json_decode($respuesta, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            registrarLog("JSON Error Google Maps: " . json_last_error_msg(), 'error');
            return false;
        }

        return $datos;
    }

    /**
     * Genera URL para embed de mapa estático
     */
    public function generarMapaEstatico($centro, $zoom = 13, $marcadores = [], $tamano = '600x400') {
        $parametros = [
            'center' => is_array($centro) ? "{$centro[0]},{$centro[1]}" : $centro,
            'zoom' => $zoom,
            'size' => $tamano,
            'maptype' => 'roadmap',
            'key' => $this->apiKey,
            'language' => 'es',
            'region' => 'co'
        ];

        // Añadir marcadores
        if (!empty($marcadores)) {
            $marcadoresParams = [];
            foreach ($marcadores as $marcador) {
                $color = $marcador['color'] ?? 'red';
                $label = $marcador['label'] ?? '';
                $coord = is_array($marcador['coordenadas']) ?
                    "{$marcador['coordenadas'][0]},{$marcador['coordenadas'][1]}" :
                    $marcador['coordenadas'];

                $marcadorStr = "color:$color";
                if ($label) $marcadorStr .= "|label:$label";
                $marcadorStr .= "|$coord";

                $marcadoresParams[] = $marcadorStr;
            }
            $parametros['markers'] = implode('|', $marcadoresParams);
        }

        return 'https://maps.googleapis.com/maps/api/staticmap?' . http_build_query($parametros);
    }

    /**
     * Valida coordenadas para Colombia
     */
    public function validarCoordenadasColombia($lat, $lng) {
        // Límites aproximados de Colombia
        $latMin = -4.23;
        $latMax = 13.39;
        $lngMin = -79.04;
        $lngMax = -66.87;

        return $lat >= $latMin && $lat <= $latMax && $lng >= $lngMin && $lng <= $lngMax;
    }

    /**
     * Obtiene coordenadas de municipios colombianos conocidos
     */
    public function obtenerCoordenadasMunicipio($municipio) {
        // Base de datos de municipios principales de Colombia
        $municipios = [
            'san estanislao' => [10.3931, -75.2312],
            'cartagena' => [10.3910, -75.4794],
            'barranquilla' => [10.9639, -74.7963],
            'santa marta' => [11.2408, -74.1990],
            'sincelejo' => [9.3047, -75.3973],
            'monteria' => [8.7479, -75.8815],
            'valledupar' => [10.4631, -73.2532],
            'turbo' => [8.0894, -76.7345],
            'sabanalarga' => [10.8378, -74.9156],
            'turbe' => [10.2425, -75.2585],
            'arjona' => [10.2744, -75.4217],
            'maria la baja' => [9.9422, -75.4167],
            'calamar' => [10.2833, -74.9333],
            'el carito' => [9.4833, -74.9667]
        ];

        $municipioLower = strtolower(trim($municipio));

        if (isset($municipios[$municipioLower])) {
            return [
                'exito' => true,
                'coordenadas' => $municipios[$municipioLower]
            ];
        }

        // Si no está en la base, intentar geocodificar
        $geocodificacion = $this->geocodificar($municipio . ', Colombia');

        if ($geocodificacion['exito']) {
            return [
                'exito' => true,
                'coordenadas' => [
                    $geocodificacion['latitud'],
                    $geocodificacion['longitud']
                ]
            ];
        }

        return [
            'exito' => false,
            'error' => 'Municipio no encontrado'
        ];
    }
}

// Función global para facilitar acceso
function obtenerGoogleMaps() {
    return new GoogleMapsAPI();
}