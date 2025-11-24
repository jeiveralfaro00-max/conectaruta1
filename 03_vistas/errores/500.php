<?php
/**
 * Página de Error 500 - ConectaRuta
 *
 * Página amigable para errores internos del servidor
 * con diseño consistente y opciones de navegación
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

// Evitar acceso directo a este archivo
if (!defined('NOMBRE_APP')) {
    header('Location: ' . URL_APP);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Error Interno del Servidor - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .error-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 600px;
            width: 100%;
        }
        .error-icon {
            font-size: 80px;
            color: #e74c3c;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }
        .error-code {
            font-size: 72px;
            font-weight: bold;
            color: #333;
            margin: 0;
            line-height: 1;
        }
        .error-title {
            font-size: 28px;
            color: #555;
            margin: 15px 0;
            font-weight: 600;
        }
        .error-message {
            font-size: 18px;
            color: #666;
            margin: 20px 0;
            line-height: 1.6;
        }
        .error-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            text-align: left;
            border-left: 4px solid #e74c3c;
        }
        .error-details h4 {
            color: #333;
            margin-bottom: 15px;
            font-size: 16px;
        }
        .error-details ul {
            margin: 0;
            padding-left: 20px;
            color: #666;
        }
        .error-details li {
            margin-bottom: 8px;
        }
        .action-buttons {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-action {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #545b62;
            transform: translateY(-2px);
        }
        .support-info {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .support-info p {
            color: #888;
            font-size: 14px;
            margin: 5px 0;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        @media (max-width: 768px) {
            .error-container {
                padding: 30px;
                margin: 10px;
            }
            .error-code {
                font-size: 60px;
            }
            .error-title {
                font-size: 24px;
            }
            .error-message {
                font-size: 16px;
            }
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            .btn-action {
                width: 100%;
                max-width: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <div class="error-code">500</div>
        <h1 class="error-title">Error Interno del Servidor</h1>

        <p class="error-message">
            Ups! Algo salió mal en nuestros servidores.<br>
            Nuestro equipo ha sido notificado y está trabajando para solucionarlo.
        </p>

        <div class="error-details">
            <h4>¿Qué puedes hacer?</h4>
            <ul>
                <li>Intenta recargar la página en unos minutos</li>
                <li>Verifica tu conexión a internet</li>
                <li>Intenta acceder a otra sección de la aplicación</li>
                <li>Si el problema persiste, contacta a soporte técnico</li>
            </ul>
        </div>

        <div class="action-buttons">
            <a href="<?= URL_APP ?>" class="btn-action btn-primary">
                <i class="fas fa-home"></i> Ir al Inicio
            </a>
            <button onclick="history.back()" class="btn-action btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver Atrás
            </button>
        </div>

        <div class="support-info">
            <p><i class="fas fa-envelope"></i> soporte@conectaruta.com</p>
            <p><i class="fas fa-phone"></i> +57 3XX XXX XXXX</p>
            <p><small>Código de referencia: <?= date('Y-m-d H:i:s') ?></small></p>
        </div>
    </div>

    <script>
        // Intentar recargar automáticamente después de 30 segundos
        setTimeout(function() {
            const confirmRecargar = confirm('¿Deseas intentar recargar la página automáticamente?');
            if (confirmRecargar) {
                window.location.reload();
            }
        }, 30000);

        // Registrar el error para análisis
        console.error('Error 500 detectado en:', {
            url: window.location.href,
            userAgent: navigator.userAgent,
            timestamp: new Date().toISOString()
        });

        // Ocultar detalles técnicos en producción
        <?php if (ENTORNO === 'produccion'): ?>
        document.addEventListener('keydown', function(e) {
            // Atajo para desarrolladores: Ctrl+Shift+D
            if (e.ctrlKey && e.shiftKey && e.key === 'D') {
                e.preventDefault();
                const details = document.querySelector('.error-details');
                details.style.display = details.style.display === 'none' ? 'block' : 'none';
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>