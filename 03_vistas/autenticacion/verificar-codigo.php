<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (estaLogueado()) {
    redirigirAPanelCorrecto();
    exit;
}

$metodo = $_GET['metodo'] ?? 'email';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Código - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-y: scroll;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            z-index: -2;
        }

        .bg-verificar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
        }

        .verificar-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.3;
            animation: verificar-float 20s infinite ease-in-out;
        }

        .verificar-shape1 {
            width: 300px;
            height: 300px;
            background: #ff6b6b;
            top: -150px;
            left: -150px;
        }

        .verificar-shape2 {
            width: 400px;
            height: 400px;
            background: #4ecdc4;
            bottom: -200px;
            right: -200px;
            animation-delay: 6s;
        }

        .verificar-shape3 {
            width: 280px;
            height: 280px;
            background: #ffe66d;
            top: 45%;
            left: 60%;
            animation-delay: 12s;
        }

        @keyframes verificar-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(80px, -100px) rotate(90deg); }
            50% { transform: translate(-100px, 80px) rotate(180deg); }
            75% { transform: translate(60px, 60px) rotate(270deg); }
        }

        .contenedor-verificar {
            position: relative;
            z-index: 10;
            max-width: 500px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
            animation: verificarSlideUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0 auto;
        }

        @keyframes verificarSlideUp {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .verificar-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .icon-shield {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
            animation: shield-pulse 3s infinite;
        }

        @keyframes shield-pulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
        }

        .verificar-title {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .verificar-subtitle {
            font-size: 16px;
            opacity: 0.9;
        }

        .verificar-body {
            padding: 40px;
        }

        .form-label-verificar {
            display: block;
            margin-bottom: 16px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: center;
        }

        .codigo-input-group {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .codigo-input {
            width: 50px;
            height: 60px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            transition: all 0.3s;
            background: #f7fafc;
            color: #2d3748;
        }

        .codigo-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            outline: none;
            background: white;
            transform: scale(1.05);
        }

        .codigo-help {
            font-size: 13px;
            color: #718096;
            text-align: center;
            margin-bottom: 32px;
            padding: 16px;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 12px;
            border-left: 3px solid #f59e0b;
        }

        .btn-verificar {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-verificar:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .action-links {
            text-align: center;
            margin-top: 32px;
        }

        .action-links p {
            font-size: 14px;
            color: #718096;
            margin-bottom: 16px;
        }

        .btn-reenviar {
            background: none;
            border: none;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            padding: 8px 16px;
            border-radius: 8px;
            display: inline-block;
        }

        .btn-reenviar:hover {
            color: #764ba2;
            background: rgba(102, 126, 234, 0.05);
        }

        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .alert-verificar {
            border-radius: 12px;
            border: none;
            padding: 16px;
            margin-bottom: 24px;
        }

        .alert-danger-verificar {
            background: linear-gradient(135deg, #feb2b2 0%, #fc8181 100%);
            color: #742a2a;
        }

        @media (max-width: 768px) {
            .contenedor-verificar {
                width: 95%;
            }
            .verificar-body {
                padding: 30px 20px;
            }
            .codigo-input {
                width: 45px;
                height: 55px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-verificar">
        <div class="verificar-shape verificar-shape1"></div>
        <div class="verificar-shape verificar-shape2"></div>
        <div class="verificar-shape verificar-shape3"></div>
    </div>

    <div class="contenedor-verificar">
        <div class="verificar-header">
            <i class="fas fa-shield-alt icon-shield"></i>
            <div class="verificar-title">Verificar Código</div>
            <div class="verificar-subtitle">
                <?php if ($metodo === 'email'): ?>
                    Te hemos enviado un código de 6 dígitos a tu correo electrónico
                <?php else: ?>
                    Te hemos enviado un código de 6 dígitos a tu teléfono móvil
                <?php endif; ?>
            </div>
        </div>

        <div class="verificar-body">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert-verificar alert-danger-verificar">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($_GET['error']) ?>
                </div>
            <?php endif; ?>

            <form action="<?= URL_APP ?>/procesar-verificacion-codigo" method="POST" id="formCodigo">
                <input type="hidden" name="codigo_completo" id="codigo_completo" value="">
                <input type="hidden" name="metodo" value="<?= htmlspecialchars($metodo) ?>">

                <label class="form-label-verificar">Ingresa el código de 6 dígitos</label>
                <div class="codigo-input-group">
                    <input type="text" name="codigo1" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo1">
                    <input type="text" name="codigo2" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo2">
                    <input type="text" name="codigo3" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo3">
                    <input type="text" name="codigo4" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo4">
                    <input type="text" name="codigo5" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo5">
                    <input type="text" name="codigo6" class="codigo-input" maxlength="1" pattern="[0-9]" required id="codigo6">
                </div>

                <div class="codigo-help">
                    <i class="fas fa-clock"></i>
                    <strong>Tiempo restante:</strong> <span id="timer">60:00</span><br>
                    El código expirará en 1 hora
                </div>

                <button type="submit" class="btn-verificar">
                    <i class="fas fa-check"></i> Verificar Código
                </button>
            </form>

            <div class="action-links">
                <p>¿No recibiste el código?</p>
                <button type="button" class="btn-reenviar" onclick="reenviarCodigo()">
                    <i class="fas fa-redo"></i> Reenviar código
                </button>
            </div>

            <div class="action-links">
                <a href="<?= URL_APP ?>/recuperar-contrasena" class="back-link">
                    <i class="fas fa-arrow-left"></i> Intentar con otro método
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const inputs = document.querySelectorAll('.codigo-input');

        inputs.forEach((input, i) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (input.value.length === 1 && i < inputs.length - 1) {
                    inputs[i + 1].focus();
                }
                actualizarCodigo();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && i > 0) {
                    inputs[i - 1].focus();
                }
            });
        });

        function actualizarCodigo() {
            const codigo = Array.from(inputs).map(i => i.value).join('');
            document.getElementById('codigo_completo').value = codigo;
        }

        function reenviarCodigo() {
            window.location.href = '<?= URL_APP ?>/recuperar-contrasena?reenviar=1&metodo=<?= urlencode($metodo) ?>';
        }

        // Temporizador
        let tiempoRestante = 3600;
        setInterval(() => {
            tiempoRestante--;
            const min = Math.floor(tiempoRestante / 60);
            const seg = tiempoRestante % 60;
            document.getElementById('timer').textContent = `${min}:${seg.toString().padStart(2, '0')}`;
        }, 1000);

        document.getElementById('codigo1').focus();
    </script>
</body>
</html>