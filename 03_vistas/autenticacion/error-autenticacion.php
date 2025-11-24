<?php
/**
 * Página de Error de Autenticación
 * Muestra diferentes tipos de errores de forma moderna y atractiva
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Obtener tipo de error desde URL
$tipo_error = $_GET['tipo'] ?? 'general';
$mensaje_error = $_GET['mensaje'] ?? 'Ha ocurrido un error inesperado';

// Mapeo de tipos de error a sus configuraciones
$errores = [
    'acceso_no_autorizado' => [
        'titulo' => 'Acceso No Autorizado',
        'icono' => 'fa-ban',
        'color' => '#dc2626',
        'descripcion' => 'No tienes permisos para acceder a esta sección.',
        'accion_texto' => 'Ir al inicio',
        'accion_url' => URL_APP . '/login'
    ],
    'sesion_expirada' => [
        'titulo' => 'Sesión Expirada',
        'icono' => 'fa-clock',
        'color' => '#f59e0b',
        'descripcion' => 'Tu sesión ha expirado por inactividad. Por favor, inicia sesión nuevamente.',
        'accion_texto' => 'Iniciar Sesión',
        'accion_url' => URL_APP . '/login'
    ],
    'cuenta_no_verificada' => [
        'titulo' => 'Cuenta No Verificada',
        'icono' => 'fa-envelope',
        'color' => '#3b82f6',
        'descripcion' => 'Debes verificar tu cuenta antes de poder acceder al sistema.',
        'accion_texto' => 'Reenviar Verificación',
        'accion_url' => URL_APP . '/recuperar-contrasena'
    ],
    'cuenta_suspendida' => [
        'titulo' => 'Cuenta Suspendida',
        'icono' => 'fa-pause-circle',
        'color' => '#6b7280',
        'descripcion' => 'Tu cuenta ha sido suspendida temporalmente. Contacta al soporte.',
        'accion_texto' => 'Contactar Soporte',
        'accion_url' => 'mailto:soporte@conectaruta.com'
    ],
    'general' => [
        'titulo' => 'Error de Autenticación',
        'icono' => 'fa-exclamation-triangle',
        'color' => '#ef4444',
        'descripcion' => $mensaje_error,
        'accion_texto' => 'Ir al inicio',
        'accion_url' => URL_APP . '/login'
    ]
];

// Obtener configuración del error actual
$error_config = $errores[$tipo_error] ?? $errores['general'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($error_config['titulo']) ?> - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            padding: 20px;
        }

        /* Animated background */
        .bg-error {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .error-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.3;
            animation: error-float 25s infinite ease-in-out;
        }

        .error-shape1 {
            width: 350px;
            height: 350px;
            background: #ff6b6b;
            top: -175px;
            left: -175px;
            animation-delay: 0s;
        }

        .error-shape2 {
            width: 450px;
            height: 450px;
            background: #4ecdc4;
            bottom: -225px;
            right: -225px;
            animation-delay: 8s;
        }

        .error-shape3 {
            width: 300px;
            height: 300px;
            background: #ffe66d;
            top: 40%;
            left: 55%;
            animation-delay: 16s;
        }

        @keyframes error-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(120px, -110px) rotate(90deg); }
            50% { transform: translate(-110px, 120px) rotate(180deg); }
            75% { transform: translate(80px, 80px) rotate(270deg); }
        }

        .contenedor-error {
            position: relative;
            z-index: 10;
            max-width: 600px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow:
                0 25px 60px rgba(0, 0, 0, 0.15),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 0 0 1px rgba(255, 255, 255, 0.2);
            transform: translateY(0);
            animation: errorSlideUp 0.6s ease-out;
        }

        @keyframes errorSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .error-header {
            background: linear-gradient(135deg, <?= $error_config['color'] ?> 0%, <?= $error_config['color'] ?>dd 100%);
            padding: 60px 40px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .error-header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            pointer-events: none;
        }

        .error-icon {
            font-size: 80px;
            margin-bottom: 20px;
            display: block;
            animation: icon-bounce 2s infinite;
        }

        @keyframes icon-bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .error-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 16px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .error-code {
            font-size: 14px;
            opacity: 0.8;
            font-family: 'Courier New', monospace;
            background: rgba(255, 255, 255, 0.1);
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 16px;
        }

        .error-body {
            padding: 50px 40px;
            text-align: center;
        }

        .error-description {
            font-size: 18px;
            color: #4a5568;
            line-height: 1.6;
            margin-bottom: 40px;
        }

        .error-actions {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .btn-primary-error {
            width: 100%;
            padding: 16px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary-error::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary-error:hover::before {
            left: 100%;
        }

        .btn-primary-error:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-primary-error:active {
            transform: translateY(0);
        }

        .btn-secondary-error {
            width: 100%;
            padding: 14px 24px;
            background: transparent;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            color: #667eea;
            font-weight: 500;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-secondary-error:hover {
            background: rgba(102, 126, 234, 0.05);
            border-color: #667eea;
            transform: translateY(-1px);
        }

        .error-suggestions {
            margin-top: 40px;
            padding: 24px;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 12px;
            border-left: 3px solid #667eea;
        }

        .suggestions-title {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .suggestions-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .suggestions-list li {
            padding: 8px 0;
            font-size: 14px;
            color: #718096;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .suggestions-list li::before {
            content: "→";
            color: #667eea;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .contenedor-error {
                width: 95%;
                margin: 20px auto;
            }
            .error-header {
                padding: 40px 20px;
            }
            .error-body {
                padding: 40px 20px;
            }
            .error-title {
                font-size: 28px;
            }
            .error-icon {
                font-size: 64px;
            }
        }
    </style>
</head>
<body>
    <!-- Animated background -->
    <div class="bg-error">
        <div class="error-shape error-shape1"></div>
        <div class="error-shape error-shape2"></div>
        <div class="error-shape error-shape3"></div>
    </div>

    <div class="container">
        <div class="contenedor-error">
            <div class="error-header">
                <i class="fas <?= $error_config['icono'] ?> error-icon"></i>
                <div class="error-title"><?= htmlspecialchars($error_config['titulo']) ?></div>
                <?php if ($tipo_error !== 'general'): ?>
                    <div class="error-code">ERROR: <?= strtoupper($tipo_error) ?></div>
                <?php endif; ?>
            </div>

            <div class="error-body">
                <div class="error-description">
                    <?= htmlspecialchars($error_config['descripcion']) ?>
                </div>

                <div class="error-actions">
                    <a href="<?= $error_config['accion_url'] ?>" class="btn-primary-error">
                        <i class="fas fa-arrow-left"></i>
                        <?= htmlspecialchars($error_config['accion_texto']) ?>
                    </a>

                    <a href="<?= URL_APP ?>/login" class="btn-secondary-error">
                        <i class="fas fa-home"></i>
                        Página Principal
                    </a>
                </div>

                <div class="error-suggestions">
                    <div class="suggestions-title">
                        <i class="fas fa-lightbulb"></i>
                        Sugerencias
                    </div>
                    <ul class="suggestions-list">
                        <?php if ($tipo_error === 'sesion_expirada'): ?>
                            <li>Verifica que tu conexión sea estable</li>
                            <li>Intenta recordar tus credenciales correctas</li>
                            <li>Considera usar la opción "Recordarme"</li>
                        <?php elseif ($tipo_error === 'acceso_no_autorizado'): ?>
                            <li>Verifica que tienes los permisos necesarios</li>
                            <li>Contacta al administrador si crees que es un error</li>
                            <li>Asegúrate de haber iniciado sesión correctamente</li>
                        <?php elseif ($tipo_error === 'cuenta_no_verificada'): ?>
                            <li>Revisa tu bandeja de entrada o mensajes</li>
                            <li>Verifica que el correo no esté en spam</li>
                            <li>Solicita un nuevo código de verificación</li>
                        <?php else: ?>
                            <li>Verifica tu conexión a internet</li>
                            <li>Intenta recargar la página</li>
                            <li>Contacta al soporte si el problema persiste</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animación de entrada mejorada
        document.addEventListener('DOMContentLoaded', function() {
            // Agregar efecto de escritura al código de error
            const errorCode = document.querySelector('.error-code');
            if (errorCode) {
                let text = errorCode.textContent;
                errorCode.textContent = '';
                let index = 0;

                const typeWriter = () => {
                    if (index < text.length) {
                        errorCode.textContent += text.charAt(index);
                        index++;
                        setTimeout(typeWriter, 100);
                    }
                };

                setTimeout(typeWriter, 500);
            }

            // Efecto parallax al mover el mouse
            document.addEventListener('mousemove', (e) => {
                const shapes = document.querySelectorAll('.error-shape');
                const x = e.clientX / window.innerWidth;
                const y = e.clientY / window.innerHeight;

                shapes.forEach((shape, index) => {
                    const speed = (index + 1) * 0.5;
                    const xOffset = (x - 0.5) * speed;
                    const yOffset = (y - 0.5) * speed;

                    shape.style.transform = `translate(${xOffset}px, ${yOffset}px)`;
                });
            });
        });

        // Redirección automática después de 10 segundos para errores no críticos
        <?php if (in_array($tipo_error, ['sesion_expirada', 'general'])): ?>
        setTimeout(() => {
            window.location.href = '<?= $error_config['accion_url'] ?>';
        }, 10000);
        <?php endif; ?>
    </script>
</body>
</html>