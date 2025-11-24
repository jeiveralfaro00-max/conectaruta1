<?php
/**
 * Controlador de Comisiones - ConectaRuta
 *
 * Gestiona solicitudes de retiro, visualización de ganancias
 * y operaciones financieras de conductores
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

require_once __DIR__ . '/../01_configuracion/config.php';

class ControladorComision {

    /**
     * @var Comision Instancia del modelo de comisiones
     */
    private $comision;

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->comision = new Comision();
    }

    /**
     * Muestra el panel de ganancias del conductor
     */
    public function mostrarPanelGanancias() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        // Obtener resumen financiero
        $resumen = $this->comision->obtenerResumenFinanciero($conductorId);

        // Obtener estadísticas del mes
        $estadisticasMes = $this->comision->obtenerEstadisticasGanancias($conductorId, 'mes');

        // Obtener últimas comisiones
        $ultimasComisiones = $this->comision->obtenerHistorialComisiones($conductorId, [], 10);

        // Obtener últimos retiros
        $ultimosRetiros = $this->comision->obtenerHistorialRetiros($conductorId, 5);

        include __DIR__ . '/../03_vistas/conductor/ganancias.php';
    }

    /**
     * Muestra formulario de solicitud de retiro
     */
    public function mostrarFormularioRetiro() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        // Obtener saldo disponible
        $saldoDisponible = $this->comision->obtenerSaldoDisponible($conductorId);

        // Obtener métodos de retiro disponibles
        $metodosRetiro = [
            'banco' => 'Transferencia Bancaria',
            'nequi' => 'Nequi',
            'daviplata' => 'Daviplata'
        ];

        // Obtener información del conductor
        $sql = "SELECT nombre, email, telefono FROM usuarios WHERE id = ?";
        $conductor = $this->bd->obtenerUno($sql, [$conductorId]);

        include __DIR__ . '/../03_vistas/conductor/solicitar-retiro.php';
    }

    /**
     * Procesa solicitud de retiro
     */
    public function procesarSolicitudRetiro() {
        verificarAcceso('conductor');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        // Validar CSRF
        if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) {
            respuestaJSON(['error' => 'Token CSRF inválido'], 403);
            return;
        }

        $conductorId = $_SESSION['id_usuario'];

        // Validar datos
        $monto = floatval($_POST['monto'] ?? 0);
        $metodoRetiro = $_POST['metodo_retiro'] ?? '';

        if ($monto <= 0) {
            respuestaJSON(['error' => 'El monto debe ser mayor a cero'], 400);
            return;
        }

        if (!in_array($metodoRetiro, ['banco', 'nequi', 'daviplata'])) {
            respuestaJSON(['error' => 'Método de retiro inválido'], 400);
            return;
        }

        // Verificar saldo disponible
        $saldoDisponible = $this->comision->obtenerSaldoDisponible($conductorId);
        if ($saldoDisponible < $monto) {
            respuestaJSON(['error' => 'Saldo insuficiente'], 400);
            return;
        }

        // Preparar datos de cuenta según método
        $datosCuenta = [];

        switch ($metodoRetiro) {
            case 'banco':
                $datosCuenta = [
                    'banco' => limpiar($_POST['banco'] ?? ''),
                    'tipo_cuenta' => limpiar($_POST['tipo_cuenta'] ?? ''),
                    'numero_cuenta' => limpiar($_POST['numero_cuenta'] ?? ''),
                    'titular_cuenta' => limpiar($_POST['titular_cuenta'] ?? '')
                ];

                // Validar campos bancarios
                $camposRequeridos = ['banco', 'tipo_cuenta', 'numero_cuenta', 'titular_cuenta'];
                foreach ($camposRequeridos as $campo) {
                    if (empty($datosCuenta[$campo])) {
                        respuestaJSON(['error' => "El campo $campo es requerido"], 400);
                        return;
                    }
                }
                break;

            case 'nequi':
                $datosCuenta = [
                    'numero_celular' => limpiar($_POST['numero_celular'] ?? ''),
                    'titular' => limpiar($_POST['titular_nequi'] ?? '')
                ];

                if (empty($datosCuenta['numero_celular'])) {
                    respuestaJSON(['error' => 'El número de celular es requerido'], 400);
                    return;
                }
                break;

            case 'daviplata':
                $datosCuenta = [
                    'numero_celular' => limpiar($_POST['numero_celular_daviplata'] ?? ''),
                    'titular' => limpiar($_POST['titular_daviplata'] ?? '')
                ];

                if (empty($datosCuenta['numero_celular'])) {
                    respuestaJSON(['error' => 'El número de celular es requerido'], 400);
                    return;
                }
                break;
        }

        // Crear solicitud de retiro
        $datosRetiro = [
            'conductor_id' => $conductorId,
            'monto' => $monto,
            'metodo_retiro' => $metodoRetiro,
            'datos_cuenta' => $datosCuenta
        ];

        $retiroId = $this->comision->solicitarRetiro($datosRetiro);

        if ($retiroId) {
            respuestaJSON([
                'success' => true,
                'message' => 'Solicitud de retiro enviada exitosamente',
                'retiro_id' => $retiroId
            ]);
        } else {
            respuestaJSON(['error' => 'Error al procesar la solicitud de retiro'], 500);
        }
    }

    /**
     * Muestra historial de comisiones
     */
    public function mostrarHistorialComisiones() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        // Obtener filtros
        $filtros = [];
        if (!empty($_GET['estado'])) {
            $filtros['estado'] = limpiar($_GET['estado']);
        }
        if (!empty($_GET['fecha_desde'])) {
            $filtros['fecha_desde'] = limpiar($_GET['fecha_desde']);
        }
        if (!empty($_GET['fecha_hasta'])) {
            $filtros['fecha_hasta'] = limpiar($_GET['fecha_hasta']);
        }

        // Paginación
        $pagina = max(1, intval($_GET['pagina'] ?? 1));
        $limite = 20;
        $offset = ($pagina - 1) * $limite;

        // Obtener comisiones
        $comisiones = $this->comision->obtenerHistorialComisiones($conductorId, $filtros, $limite, $offset);

        // Obtener total para paginación
        $sql = "SELECT COUNT(*) as total FROM comisiones WHERE conductor_id = ?";
        $parametros = [$conductorId];

        if (!empty($filtros['estado'])) {
            $sql .= " AND estado = ?";
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND fecha_creacion >= ?";
            $parametros[] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND fecha_creacion <= ?";
            $parametros[] = $filtros['fecha_hasta'];
        }

        $total = $this->bd->obtenerUno($sql, $parametros)['total'];
        $totalPaginas = ceil($total / $limite);

        include __DIR__ . '/../03_vistas/conductor/historial-comisiones.php';
    }

    /**
     * Muestra historial de retiros
     */
    public function mostrarHistorialRetiros() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        // Paginación
        $pagina = max(1, intval($_GET['pagina'] ?? 1));
        $limite = 20;
        $offset = ($pagina - 1) * $limite;

        // Obtener retiros
        $retiros = $this->comision->obtenerHistorialRetiros($conductorId, $limite, $offset);

        // Obtener total para paginación
        $sql = "SELECT COUNT(*) as total FROM retiros WHERE conductor_id = ?";
        $total = $this->bd->obtenerUno($sql, [$conductorId])['total'];
        $totalPaginas = ceil($total / $limite);

        include __DIR__ . '/../03_vistas/conductor/historial-retiros.php';
    }

    /**
     * API: Obtener resumen financiero
     */
    public function apiObtenerResumenFinanciero() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        $resumen = $this->comision->obtenerResumenFinanciero($conductorId);
        $estadisticasSemana = $this->comision->obtenerEstadisticasGanancias($conductorId, 'semana');
        $estadisticasMes = $this->comision->obtenerEstadisticasGanancias($conductorId, 'mes');
        $estadisticasAño = $this->comision->obtenerEstadisticasGanancias($conductorId, 'año');

        respuestaJSON([
            'resumen' => $resumen,
            'estadisticas' => [
                'semana' => $estadisticasSemana,
                'mes' => $estadisticasMes,
                'año' => $estadisticasAño
            ]
        ]);
    }

    /**
     * API: Obtener gráfico de ganancias
     */
    public function apiObtenerGraficoGanancias() {
        verificarAcceso('conductor');

        $conductorId = $_SESSION['id_usuario'];

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        $periodo = $_GET['periodo'] ?? 'mes';

        try {
            $sql = "";
            $formatoFecha = "";

            switch ($periodo) {
                case 'semana':
                    $sql = "SELECT DATE_FORMAT(c.fecha_creacion, '%Y-%m-%d') as fecha,
                                   SUM(c.monto_neto) as ganancia
                            FROM comisiones c
                            WHERE c.conductor_id = ? AND c.estado = 'liquidada'
                            AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 WEEK)
                            GROUP BY DATE(c.fecha_creacion)
                            ORDER BY fecha";
                    break;

                case 'mes':
                    $sql = "SELECT DATE_FORMAT(c.fecha_creacion, '%Y-%m-%d') as fecha,
                                   SUM(c.monto_neto) as ganancia
                            FROM comisiones c
                            WHERE c.conductor_id = ? AND c.estado = 'liquidada'
                            AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
                            GROUP BY DATE(c.fecha_creacion)
                            ORDER BY fecha";
                    break;

                case 'año':
                    $sql = "SELECT DATE_FORMAT(c.fecha_creacion, '%Y-%m') as fecha,
                                   SUM(c.monto_neto) as ganancia
                            FROM comisiones c
                            WHERE c.conductor_id = ? AND c.estado = 'liquidada'
                            AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
                            GROUP BY YEAR(c.fecha_creacion), MONTH(c.fecha_creacion)
                            ORDER BY fecha";
                    break;

                default:
                    respuestaJSON(['error' => 'Período inválido'], 400);
                    return;
            }

            $datos = $this->bd->obtenerTodos($sql, [$conductorId]);

            respuestaJSON([
                'periodo' => $periodo,
                'datos' => $datos
            ]);

        } catch (Exception $e) {
            registrarLog("Error obteniendo gráfico ganancias: " . $e->getMessage(), 'error');
            respuestaJSON(['error' => 'Error al obtener datos del gráfico'], 500);
        }
    }

    /**
     * API: Obtener métodos de retiro disponibles
     */
    public function apiObtenerMetodosRetiro() {
        verificarAcceso('conductor');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        $metodos = [
            'banco' => [
                'nombre' => 'Transferencia Bancaria',
                'descripcion' => 'Transferencia directa a cuenta bancaria',
                'comision' => 0.5,
                'tiempo_procesamiento' => '24-48 horas',
                'campos' => [
                    'banco' => ['tipo' => 'select', 'label' => 'Banco', 'requerido' => true],
                    'tipo_cuenta' => ['tipo' => 'select', 'label' => 'Tipo de cuenta', 'requerido' => true],
                    'numero_cuenta' => ['tipo' => 'text', 'label' => 'Número de cuenta', 'requerido' => true],
                    'titular_cuenta' => ['tipo' => 'text', 'label' => 'Titular de la cuenta', 'requerido' => true]
                ]
            ],
            'nequi' => [
                'nombre' => 'Nequi',
                'descripcion' => 'Transferencia instantánea a Nequi',
                'comision' => 0.5,
                'tiempo_procesamiento' => 'Instantáneo',
                'campos' => [
                    'numero_celular' => ['tipo' => 'text', 'label' => 'Número de celular', 'requerido' => true],
                    'titular' => ['tipo' => 'text', 'label' => 'Titular', 'requerido' => false]
                ]
            ],
            'daviplata' => [
                'nombre' => 'Daviplata',
                'descripcion' => 'Transferencia instantánea a Daviplata',
                'comision' => 0.5,
                'tiempo_procesamiento' => 'Instantáneo',
                'campos' => [
                    'numero_celular' => ['tipo' => 'text', 'label' => 'Número de celular', 'requerido' => true],
                    'titular' => ['tipo' => 'text', 'label' => 'Titular', 'requerido' => false]
                ]
            ]
        ];

        respuestaJSON(['metodos' => $metodos]);
    }

    /**
     * API: Validar cuenta bancaria
     */
    public function apiValidarCuentaBancaria() {
        verificarAcceso('conductor');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        $banco = limpiar($_POST['banco'] ?? '');
        $tipoCuenta = limpiar($_POST['tipo_cuenta'] ?? '');
        $numeroCuenta = limpiar($_POST['numero_cuenta'] ?? '');

        if (empty($banco) || empty($tipoCuenta) || empty($numeroCuenta)) {
            respuestaJSON(['error' => 'Todos los campos son requeridos'], 400);
            return;
        }

        // Validaciones básicas
        $validaciones = [
            'numero_cuenta' => [
                'ahorros' => '/^\d{10,12}$/',
                'corriente' => '/^\d{10,12}$/'
            ]
        ];

        $regex = $validaciones['numero_cuenta'][$tipoCuenta] ?? null;

        if ($regex && !preg_match($regex, $numeroCuenta)) {
            respuestaJSON(['error' => 'Número de cuenta inválido'], 400);
            return;
        }

        // Simular validación con banco (en producción integrar API real)
        $valido = $this->validarCuentaConBanco($banco, $tipoCuenta, $numeroCuenta);

        if ($valido) {
            respuestaJSON([
                'success' => true,
                'message' => 'Cuenta validada exitosamente'
            ]);
        } else {
            respuestaJSON(['error' => 'No se pudo validar la cuenta'], 400);
        }
    }

    /**
     * Valida cuenta con banco (simulado)
     */
    private function validarCuentaConBanco($banco, $tipoCuenta, $numeroCuenta) {
        // En producción, aquí se integraría con APIs bancarias reales
        // Por ahora, simulamos validación básica

        // Lista de bancos válidos (simulada)
        $bancosValidos = [
            'bancolombia', 'davivienda', 'bbva', 'banco_de_bogota', 'banco_popular',
            'banco_occidente', 'citibank', 'scotiabank_colpatria', 'banco_av_villas',
            'banco_gnb_sudameris', 'banco_caja_social', 'banco_cooperativo_coopcentral'
        ];

        if (!in_array($banco, $bancosValidos)) {
            return false;
        }

        // Simular delay de validación
        usleep(500000); // 0.5 segundos

        return true;
    }

    /**
     * API: Obtener resumen para admin
     */
    public function apiObtenerResumenAdmin() {
        verificarAcceso('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            respuestaJSON(['error' => 'Método no permitido'], 405);
            return;
        }

        try {
            // Estadísticas generales
            $sql = "SELECT
                        COUNT(DISTINCT c.conductor_id) as total_conductores_activos,
                        SUM(c.monto_neto) as total_ganancias,
                        SUM(c.monto_comision) as total_comisiones,
                        AVG(c.monto_neto) as promedio_ganancia,
                        COUNT(*) as total_comisiones
                    FROM comisiones c
                    WHERE c.estado = 'liquidada'
                    AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

            $estadisticas = $this->bd->obtenerUno($sql);

            // Retiros pendientes
            $sql = "SELECT COUNT(*) as total, SUM(monto_solicitado) as monto_total
                    FROM retiros
                    WHERE estado = 'pendiente'";
            $retirosPendientes = $this->bd->obtenerUno($sql);

            // Top conductores del mes
            $sql = "SELECT u.nombre, SUM(c.monto_neto) as ganancias
                    FROM comisiones c
                    INNER JOIN usuarios u ON c.conductor_id = u.id
                    WHERE c.estado = 'liquidada'
                    AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY c.conductor_id, u.nombre
                    ORDER BY ganancias DESC
                    LIMIT 10";
            $topConductores = $this->bd->obtenerTodos($sql);

            respuestaJSON([
                'estadisticas' => $estadisticas,
                'retiros_pendientes' => $retirosPendientes,
                'top_conductores' => $topConductores
            ]);

        } catch (Exception $e) {
            registrarLog("Error obteniendo resumen admin: " . $e->getMessage(), 'error');
            respuestaJSON(['error' => 'Error al obtener resumen'], 500);
        }
    }
}

// Manejo de rutas
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    $controlador = new ControladorComision();

    $accion = $_GET['accion'] ?? 'panel';

    switch ($accion) {
        case 'panel':
            $controlador->mostrarPanelGanancias();
            break;

        case 'formulario-retiro':
            $controlador->mostrarFormularioRetiro();
            break;

        case 'procesar-retiro':
            $controlador->procesarSolicitudRetiro();
            break;

        case 'historial-comisiones':
            $controlador->mostrarHistorialComisiones();
            break;

        case 'historial-retiros':
            $controlador->mostrarHistorialRetiros();
            break;

        case 'api-resumen':
            $controlador->apiObtenerResumenFinanciero();
            break;

        case 'api-grafico':
            $controlador->apiObtenerGraficoGanancias();
            break;

        case 'api-metodos-retiro':
            $controlador->apiObtenerMetodosRetiro();
            break;

        case 'api-validar-cuenta':
            $controlador->apiValidarCuentaBancaria();
            break;

        case 'api-resumen-admin':
            $controlador->apiObtenerResumenAdmin();
            break;

        default:
            respuestaJSON(['error' => 'Acción no encontrada'], 404);
    }
}