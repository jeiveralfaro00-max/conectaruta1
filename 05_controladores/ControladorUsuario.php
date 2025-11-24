<?php
/**
 * Controlador de Usuario - ConectaRuta
 *
 * Gestiona todas las operaciones relacionadas con usuarios
 * siguiendo el patrón MVC
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
require_once __DIR__ . '/../01_configuracion/config.php';
require_once __DIR__ . '/../06_modelos/Usuario.php';

class ControladorUsuario {

    /**
     * Registra un nuevo usuario en el sistema
     *
     * @param array $datos Datos del usuario a registrar
     * @return array Resultado del registro
     */
    public static function registrar($datos) {
        try {
            // Validar CSRF
            Middleware::verificarCSRF();

            // Validar datos de entrada
            $errores = self::validarDatosRegistro($datos);
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'errores' => $errores,
                    'mensaje' => 'Por favor, corrija los errores en el formulario'
                ];
            }

            // Crear instancia del modelo
            $usuario = new Usuario();

            // Preparar datos para el modelo
            $datosUsuario = [
                'nombre' => Seguridad::validarEntrada($datos['nombre'], ['max_length' => 100]),
                'email' => Seguridad::validarEmail($datos['email']),
                'password' => $datos['password'],
                'telefono' => Seguridad::validarTelefono($datos['telefono'] ?? ''),
                'tipo_usuario' => $datos['tipo_usuario'] ?? 'pasajero'
            ];

            // Intentar crear usuario
            $usuarioId = $usuario->crear($datosUsuario);

            if ($usuarioId) {
                // Registrar actividad
                Middleware::registrarActividad('registro_usuario', [
                    'usuario_id' => $usuarioId,
                    'tipo_usuario' => $datosUsuario['tipo_usuario']
                ]);

                return [
                    'exito' => true,
                    'mensaje' => 'Usuario registrado exitosamente',
                    'usuario_id' => $usuarioId
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo registrar el usuario. El email ya existe o hay un error en los datos.'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error en ControladorUsuario::registrar: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error del servidor al registrar usuario'
            ];
        }
    }

    /**
     * Inicia sesión de un usuario
     *
     * @param array $datos Credenciales de login
     * @return array Resultado del login
     */
    public static function login($datos) {
        try {
            // Validar CSRF
            Middleware::verificarCSRF();

            // Validar datos de entrada
            if (empty($datos['email']) || empty($datos['password'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Email y contraseña son requeridos'
                ];
            }

            $email = Seguridad::validarEmail($datos['email']);
            if (!$email) {
                return [
                    'exito' => false,
                    'mensaje' => 'Email inválido'
                ];
            }

            // Crear instancia del modelo y autenticar
            $usuario = new Usuario();
            $resultado = $usuario->autenticar($email, $datos['password']);

            if ($resultado) {
                // Establecer sesión
                $_SESSION['id_usuario'] = $resultado['id'];
                $_SESSION['email'] = $resultado['email'];
                $_SESSION['nombre'] = $resultado['nombre'];
                $_SESSION['tipo_usuario'] = $resultado['tipo_usuario'];
                $_SESSION['foto_perfil'] = $resultado['foto_perfil'];
                $_SESSION['verificado'] = $resultado['verificado'];

                // Procesar "recordar sesión"
                if (!empty($datos['recordar'])) {
                    crearTokenRecordar($resultado['id']);
                }

                // Registrar actividad
                Middleware::registrarActividad('login', [
                    'metodo' => 'formulario'
                ]);

                return [
                    'exito' => true,
                    'mensaje' => 'Inicio de sesión exitoso',
                    'redirigir_a' => self::obtenerUrlRedireccion($resultado['tipo_usuario'])
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Email o contraseña incorrectos'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error en ControladorUsuario::login: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error del servidor al iniciar sesión'
            ];
        }
    }

    /**
     * Cierra la sesión del usuario actual
     *
     * @return void
     */
    public static function logout() {
        try {
            // Registrar actividad antes de cerrar sesión
            if (Middleware::estaAutenticado()) {
                Middleware::registrarActividad('logout');
            }

            // Usar middleware para cerrar sesión
            Middleware::cerrarSesion();

        } catch (Exception $e) {
            registrarLog("Error en ControladorUsuario::logout: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Actualiza el perfil de un usuario
     *
     * @param int $usuarioId ID del usuario
     * @param array $datos Datos a actualizar
     * @return array Resultado de la actualización
     */
    public static function actualizarPerfil($usuarioId, $datos) {
        try {
            // Verificar autenticación y permisos
            Middleware::requerirAutenticacion();

            // Solo el propio usuario o un admin puede actualizar el perfil
            if ($_SESSION['id_usuario'] != $usuarioId && !Middleware::esAdministrador()) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tiene permisos para actualizar este perfil'
                ];
            }

            // Validar CSRF
            Middleware::verificarCSRF();

            // Validar datos
            $errores = self::validarDatosActualizacion($datos);
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'errores' => $errores,
                    'mensaje' => 'Por favor, corrija los errores en el formulario'
                ];
            }

            // Preparar datos para el modelo
            $datosActualizar = [];

            if (!empty($datos['nombre'])) {
                $datosActualizar['nombre'] = Seguridad::validarEntrada($datos['nombre'], ['max_length' => 100]);
            }

            if (!empty($datos['telefono'])) {
                $datosActualizar['telefono'] = Seguridad::validarTelefono($datos['telefono']);
            }

            // Manejar subida de foto de perfil
            if (!empty($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $fotoSubida = self::subirFotoPerfil($_FILES['foto_perfil']);
                if ($fotoSubida) {
                    $datosActualizar['foto_perfil'] = $fotoSubida;
                }
            }

            // Actualizar usuario
            $usuario = new Usuario();
            $resultado = $usuario->actualizar($usuarioId, $datosActualizar);

            if ($resultado) {
                // Actualizar sesión si es el propio usuario
                if ($_SESSION['id_usuario'] == $usuarioId) {
                    if (isset($datosActualizar['nombre'])) {
                        $_SESSION['nombre'] = $datosActualizar['nombre'];
                    }
                    if (isset($datosActualizar['foto_perfil'])) {
                        $_SESSION['foto_perfil'] = $datosActualizar['foto_perfil'];
                    }
                }

                // Registrar actividad
                Middleware::registrarActividad('actualizar_perfil', [
                    'usuario_id' => $usuarioId,
                    'campos_actualizados' => array_keys($datosActualizar)
                ]);

                return [
                    'exito' => true,
                    'mensaje' => 'Perfil actualizado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo actualizar el perfil'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error en ControladorUsuario::actualizarPerfil: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error del servidor al actualizar perfil'
            ];
        }
    }

    /**
     * Cambia la contraseña de un usuario
     *
     * @param int $usuarioId ID del usuario
     * @param array $datos Datos de cambio de contraseña
     * @return array Resultado del cambio
     */
    public static function cambiarPassword($usuarioId, $datos) {
        try {
            // Verificar autenticación y permisos
            Middleware::requerirAutenticacion();

            // Solo el propio usuario o un admin puede cambiar la contraseña
            if ($_SESSION['id_usuario'] != $usuarioId && !Middleware::esAdministrador()) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tiene permisos para cambiar esta contraseña'
                ];
            }

            // Validar CSRF
            Middleware::verificarCSRF();

            // Validar datos
            $errores = self::validarCambioPassword($datos);
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'errores' => $errores,
                    'mensaje' => 'Por favor, corrija los errores en el formulario'
                ];
            }

            // Verificar contraseña actual (solo si no es admin)
            if (!Middleware::esAdministrador()) {
                $usuario = new Usuario();
                $usuarioActual = $usuario->obtenerPorId($usuarioId);

                if (!$usuarioActual || !Seguridad::verificarPassword($datos['password_actual'], $usuarioActual['password'])) {
                    return [
                        'exito' => false,
                        'mensaje' => 'La contraseña actual es incorrecta'
                    ];
                }
            }

            // Actualizar contraseña
            $usuario = new Usuario();
            $resultado = $usuario->actualizarPassword($usuarioId, $datos['nuevo_password']);

            if ($resultado) {
                // Registrar actividad
                Middleware::registrarActividad('cambiar_password', [
                    'usuario_id' => $usuarioId,
                    'cambio_por' => Middleware::esAdministrador() ? 'admin' : 'usuario'
                ]);

                return [
                    'exito' => true,
                    'mensaje' => 'Contraseña actualizada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo actualizar la contraseña'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error en ControladorUsuario::cambiarPassword: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error del servidor al actualizar contraseña'
            ];
        }
    }

    /**
     * Obtiene la URL de redirección según el tipo de usuario
     *
     * @param string $tipoUsuario Tipo de usuario
     * @return string URL de redirección
     */
    private static function obtenerUrlRedireccion($tipoUsuario) {
        switch ($tipoUsuario) {
            case 'admin':
            case 'administrador':
                return URL_APP . '/administrador/panel';
            case 'conductor':
                return URL_APP . '/conductor/panel';
            case 'pasajero':
                return URL_APP . '/pasajero/panel';
            default:
                return URL_APP . '/login';
        }
    }

    /**
     * Sube y valida una foto de perfil
     *
     * @param array $archivo Datos del archivo subido
     * @return string|false Ruta de la foto o false si hay error
     */
    private static function subirFotoPerfil($archivo) {
        try {
            // Validar tipo de archivo
            $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif'];
            $tipoMime = mime_content_type($archivo['tmp_name']);

            if (!in_array($tipoMime, $tiposPermitidos)) {
                return false;
            }

            // Validar tamaño (máximo 2MB)
            if ($archivo['size'] > 2 * 1024 * 1024) {
                return false;
            }

            // Generar nombre único
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            $nombreArchivo = 'perfil_' . uniqid() . '.' . $extension;

            // Subir archivo
            $rutaDestino = RUTA_SUBIDAS . 'perfiles/' . $nombreArchivo;

            if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                return 'perfiles/' . $nombreArchivo;
            }

            return false;

        } catch (Exception $e) {
            registrarLog("Error al subir foto de perfil: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Valida los datos de registro
     *
     * @param array $datos Datos a validar
     * @return array Lista de errores
     */
    private static function validarDatosRegistro($datos) {
        $errores = [];

        // Validar nombre
        if (empty($datos['nombre'])) {
            $errores['nombre'] = 'El nombre es requerido';
        } elseif (strlen($datos['nombre']) < 3) {
            $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres';
        } elseif (strlen($datos['nombre']) > 100) {
            $errores['nombre'] = 'El nombre no puede exceder 100 caracteres';
        }

        // Validar email
        if (empty($datos['email'])) {
            $errores['email'] = 'El email es requerido';
        } elseif (!Seguridad::validarEmail($datos['email'])) {
            $errores['email'] = 'El email no es válido';
        }

        // Validar contraseña
        if (empty($datos['password'])) {
            $errores['password'] = 'La contraseña es requerida';
        } else {
            $validacionPassword = Seguridad::validarPassword($datos['password']);
            if (!$validacionPassword['valid']) {
                $errores['password'] = implode(', ', $validacionPassword['errors']);
            }
        }

        // Validar confirmación de contraseña
        if (empty($datos['confirmar_password'])) {
            $errores['confirmar_password'] = 'Debe confirmar la contraseña';
        } elseif ($datos['password'] !== $datos['confirmar_password']) {
            $errores['confirmar_password'] = 'Las contraseñas no coinciden';
        }

        // Validar teléfono (opcional pero si se proporciona debe ser válido)
        if (!empty($datos['telefono']) && !Seguridad::validarTelefono($datos['telefono'])) {
            $errores['telefono'] = 'El teléfono no es válido (debe empezar con 3 y tener 10 dígitos)';
        }

        // Validar términos y condiciones
        if (empty($datos['terminos'])) {
            $errores['terminos'] = 'Debe aceptar los términos y condiciones';
        }

        return $errores;
    }

    /**
     * Valida los datos de actualización de perfil
     *
     * @param array $datos Datos a validar
     * @return array Lista de errores
     */
    private static function validarDatosActualizacion($datos) {
        $errores = [];

        // Validar nombre
        if (isset($datos['nombre'])) {
            if (empty($datos['nombre'])) {
                $errores['nombre'] = 'El nombre es requerido';
            } elseif (strlen($datos['nombre']) < 3) {
                $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres';
            } elseif (strlen($datos['nombre']) > 100) {
                $errores['nombre'] = 'El nombre no puede exceder 100 caracteres';
            }
        }

        // Validar teléfono (opcional)
        if (isset($datos['telefono']) && !empty($datos['telefono'])) {
            if (!Seguridad::validarTelefono($datos['telefono'])) {
                $errores['telefono'] = 'El teléfono no es válido (debe empezar con 3 y tener 10 dígitos)';
            }
        }

        return $errores;
    }

    /**
     * Valida los datos de cambio de contraseña
     *
     * @param array $datos Datos a validar
     * @return array Lista de errores
     */
    private static function validarCambioPassword($datos) {
        $errores = [];

        // Validar contraseña actual (solo para usuarios no admin)
        if (!Middleware::esAdministrador()) {
            if (empty($datos['password_actual'])) {
                $errores['password_actual'] = 'La contraseña actual es requerida';
            }
        }

        // Validar nueva contraseña
        if (empty($datos['nuevo_password'])) {
            $errores['nuevo_password'] = 'La nueva contraseña es requerida';
        } else {
            $validacionPassword = Seguridad::validarPassword($datos['nuevo_password']);
            if (!$validacionPassword['valid']) {
                $errores['nuevo_password'] = implode(', ', $validacionPassword['errors']);
            }
        }

        // Validar confirmación
        if (empty($datos['confirmar_password'])) {
            $errores['confirmar_password'] = 'Debe confirmar la nueva contraseña';
        } elseif ($datos['nuevo_password'] !== $datos['confirmar_password']) {
            $errores['confirmar_password'] = 'Las contraseñas no coinciden';
        }

        return $errores;
    }
}