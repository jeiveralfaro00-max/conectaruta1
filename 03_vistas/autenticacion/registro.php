<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (estaLogueado()) {
    redirigirAPanelCorrecto();
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - ConectaRuta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Manrope', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            background: radial-gradient(circle at 10% 10%, rgba(70,111,255,0.12), transparent 24%),
                        radial-gradient(circle at 90% 20%, rgba(14,22,58,0.28), transparent 30%),
                        #0b1024;
        }
        .contenedor-registro {
            position: relative;
            z-index: 10;
            max-width: 1000px;
            width: 100%;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 14px 44px rgba(4, 9, 30, 0.38);
            animation: slideUp 0.4s ease-out;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }
        .registro-header {
            background: linear-gradient(160deg, #0f1b3a 0%, #162a52 100%);
            padding: 42px;
            text-align: center;
            color: white;
        }
        .registro-logo { font-size: 32px; font-weight: 800; letter-spacing: -0.5px; }
        .registro-title { font-size: 26px; font-weight: 800; margin-top: 8px; }
        .registro-subtitle { font-size: 15px; opacity: 0.9; }
        .registro-body { padding: 42px; }
        .role-tabs { display: flex; gap: 10px; margin-bottom: 18px; }
        .role-tab { flex: 1; padding: 12px; border-radius: 12px; border: 2px solid #e2e8f0; background: #f8fafc; font-weight: 800; cursor: pointer; text-align: center; }
        .role-tab.active { border-color: #4f6bff; background: linear-gradient(135deg, rgba(79,107,255,0.08), rgba(35,59,128,0.05)); color: #0f1b3a; box-shadow: 0 6px 18px rgba(4,9,30,0.12); }
        .form-group-registro { margin-bottom: 16px; }
        .form-label-registro { display: block; margin-bottom: 8px; font-weight: 800; color: #1f2a44; font-size: 13px; letter-spacing: 0.5px; }
        .form-control-registro { width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; background: #f8fafc; transition: all 0.25s; }
        .form-control-registro:focus { border-color: #4f6bff; box-shadow: 0 0 0 3px rgba(79, 107, 255, 0.16); outline: none; background: white; }
        .btn-registro { width: 100%; padding: 15px; background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); border: none; border-radius: 12px; color: white; font-weight: 800; font-size: 16px; cursor: pointer; transition: all 0.2s; letter-spacing: 0.5px; }
        .btn-registro:hover { transform: translateY(-1px); box-shadow: 0 8px 22px rgba(35,59,128,0.35); }
        .terminos-checkbox { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; color: #4a5568; margin: 12px 0 16px 0; }
        .terminos-checkbox input[type="checkbox"] { width: 18px; height: 18px; margin-top: 2px; accent-color: #4f6bff; }
        .terminos-checkbox a { color: #4f6bff; text-decoration: none; font-weight: 700; }
        .login-link { text-align: center; margin-top: 16px; font-size: 14px; color: #4a5568; }
        .login-link a { color: #233b80; text-decoration: none; font-weight: 800; }
        .alert-registro { border-radius: 12px; border: none; padding: 14px; margin-bottom: 16px; }
        .alert-danger-registro { background: linear-gradient(135deg, #feb2b2 0%, #fc8181 100%); color: #742a2a; }
        .google-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: auto; padding: 12px 16px; border-radius: 12px; border: 2px solid #e2e8f0; background: white; color: #0f1b3a; font-weight: 800; transition: all 0.2s; text-decoration: none; }
        .google-btn:hover { box-shadow: 0 6px 18px rgba(4, 9, 30, 0.12); }
        .quick-links { display: flex; justify-content: space-between; margin-top: 12px; font-size: 13px; }
        .footer { margin-top: 16px; padding: 14px; border-top: 1px solid #e2e8f0; color: #4a5568; font-size: 13px; text-align: center; }
        .footer a { color: #233b80; font-weight: 800; text-decoration: none; }
        @media (max-width: 768px) { body { padding: 16px; } .registro-body { padding: 30px 22px; } .quick-links { flex-direction: column; gap: 8px; } }
    </style>
</head>
<body>
    <div class="contenedor-registro">
        <div class="registro-header">
            <div class="registro-logo">ConectaRuta</div>
            <div class="registro-title">Crea tu cuenta</div>
            <div class="registro-subtitle">Elige si viajas como pasajero o publicas rutas como conductor</div>
        </div>

        <div class="registro-body">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert-registro alert-danger-registro">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <div class="role-tabs">
                <button class="role-tab active" data-role="pasajero">Registrarme como pasajero</button>
                <button class="role-tab" data-role="conductor">Registrarme como conductor</button>
            </div>

            <div style="margin-bottom: 14px; text-align: center;">
                <a href="<?= URL_APP ?>/login-google" class="google-btn">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google" style="width: 20px; height: 20px;">
                    Registrarte con Google
                </a>
            </div>

            <form action="<?= URL_APP ?>/procesar-registro" method="POST" id="formRegistro">
                <input type="hidden" name="tipo_usuario" id="tipo_usuario" value="pasajero">

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group-registro">
                            <label class="form-label-registro">Nombre</label>
                            <input type="text" name="nombre" class="form-control-registro" placeholder="Tu nombre" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group-registro">
                            <label class="form-label-registro">Apellido</label>
                            <input type="text" name="apellido" class="form-control-registro" placeholder="Tu apellido" required>
                        </div>
                    </div>
                </div>

                <div class="form-group-registro">
                    <label class="form-label-registro">Correo electronico</label>
                    <input type="email" name="email" class="form-control-registro" placeholder="ejemplo@correo.com" required>
                </div>

                <div class="form-group-registro">
                    <label class="form-label-registro">Telefono</label>
                    <input type="tel" name="telefono" class="form-control-registro" placeholder="3001234567" pattern="3[0-9]{9}" required>
                </div>

                <div id="extraConductor" style="display:none;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group-registro">
                                <label class="form-label-registro">Vehiculo (marca/modelo)</label>
                                <input type="text" name="vehiculo" class="form-control-registro" placeholder="Ej: Chevrolet Sail">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group-registro">
                                <label class="form-label-registro">Placa</label>
                                <input type="text" name="placa" class="form-control-registro" placeholder="ABC123">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-registro">
                    <label class="form-label-registro">Contrasena</label>
                    <input type="password" name="contrasena" class="form-control-registro" placeholder="********" minlength="8" required>
                </div>

                <div class="form-group-registro">
                    <label class="form-label-registro">Confirmar contrasena</label>
                    <input type="password" name="confirmar_contrasena" class="form-control-registro" placeholder="********" minlength="8" required>
                </div>

                <div class="terminos-checkbox">
                    <input type="checkbox" id="terminos" required>
                    <label for="terminos">
                        Acepto los <a href="#">terminos y condiciones</a> y la <a href="#">politica de privacidad</a>
                    </label>
                </div>

                <button type="submit" class="btn-registro">Crear cuenta</button>

                <div class="quick-links">
                    <span>Ya eres pasajero? <a href="<?= URL_APP ?>/login">Inicia sesion</a></span>
                    <span>Soporte: <a href="mailto:jeiveralfaro00@gmail.com">jeiveralfaro00@gmail.com</a></span>
                </div>

                <div class="login-link">
                    Ya tienes cuenta como conductor? <a href="<?= URL_APP ?>/login">Entrar al panel</a>
                </div>
            </form>
        </div>

        <div class="footer">© <?= date('Y') ?> ConectaRuta — Seguridad y comodidad en cada kilometro.</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tabs = document.querySelectorAll('.role-tab');
        const tipoInput = document.getElementById('tipo_usuario');
        const extraConductor = document.getElementById('extraConductor');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                tipoInput.value = tab.dataset.role;
                extraConductor.style.display = tab.dataset.role === 'conductor' ? 'block' : 'none';
            });
        });

        document.getElementById('formRegistro').addEventListener('submit', function(e) {
            const pass1 = document.querySelector('[name="contrasena"]').value;
            const pass2 = document.querySelector('[name="confirmar_contrasena"]').value;
            if (pass1 !== pass2) {
                e.preventDefault();
                alert('Las contrasenas no coinciden');
            }
        });
    </script>
</body>
</html>
