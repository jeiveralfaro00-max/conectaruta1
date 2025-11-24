<?php
require_once __DIR__ . '/../../01_configuracion/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ConectaRuta - Viajes intermunicipales seguros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            background: #0b1024;
            color: #0f1b3a;
            overflow-x: hidden;
        }
        a { text-decoration: none; }
        header { position: sticky; top: 0; z-index: 30; background: rgba(11, 16, 36, 0.92); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(255,255,255,0.06); box-shadow: 0 10px 30px rgba(0,0,0,0.35); }
        .nav-wrap { max-width: 1200px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; color: white; position: relative; }
        .brand { font-weight: 800; letter-spacing: -0.5px; display: flex; align-items: center; gap: 10px; text-transform: uppercase; }
        .brand .logo-mark { width: 34px; height: 34px; border-radius: 12px; background: linear-gradient(145deg, #4f6bff 0%, #233b80 100%); color: white; display: grid; place-items: center; font-weight: 900; letter-spacing: -1px; box-shadow: 0 10px 20px rgba(0,0,0,0.35); }
        .brand span.logo-dot { width: 12px; height: 12px; border-radius: 50%; background: linear-gradient(135deg, #4f6bff, #8fb3ff); display: inline-block; box-shadow: 0 0 14px rgba(79,107,255,0.9); }
        nav ul { list-style: none; display: flex; gap: 14px; margin: 0; padding: 0; align-items: center; }
        nav li { position: relative; }
        nav button, nav a { background: none; border: none; color: white; font-weight: 700; cursor: pointer; font-size: 14px; transition: color 0.2s, transform 0.2s; }
        nav button:hover, nav a:hover { color: #a8b5ff; transform: translateY(-2px); }
        .dropdown { position: absolute; top: 42px; left: 0; min-width: 200px; background: linear-gradient(160deg, #0f1b3a 0%, #0e203f 100%); border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; box-shadow: 0 16px 36px rgba(0,0,0,0.35); display: none; padding: 10px 0; opacity: 0; transform: translateY(8px); transition: opacity 0.2s, transform 0.2s; pointer-events: none; }
        .dropdown a { display: block; padding: 10px 14px; color: #e5e9ff; font-weight: 600; transition: background 0.2s, padding-left 0.2s; }
        .dropdown a:hover { background: rgba(79,107,255,0.12); color: white; }
        nav li:hover .dropdown { display: block; opacity: 1; transform: translateY(0); pointer-events: auto; }
        .nav-actions { display: flex; gap: 10px; align-items: center; }
        .btn-ghost { border: 1px solid rgba(255,255,255,0.35); color: white; padding: 10px 14px; border-radius: 12px; font-weight: 800; transition: transform 0.2s, box-shadow 0.2s; }
        .btn-primary { background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); color: white; padding: 10px 16px; border-radius: 12px; font-weight: 800; border: none; transition: transform 0.2s, box-shadow 0.2s; }
        .btn-primary:hover, .btn-ghost:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(0,0,0,0.25); }
        .hero { max-width: 1200px; margin: 0 auto; padding: 70px 18px 60px 18px; color: white; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px,1fr)); gap: 30px; align-items: center; }
        .hero h1 { font-size: 40px; margin: 0 0 14px 0; line-height: 1.2; animation: fadeUp 0.6s ease-out; }
        .hero p { color: #d6ddff; font-size: 16px; margin: 0 0 20px 0; animation: fadeUp 0.7s ease-out; }
        .cta-group { display: flex; gap: 12px; flex-wrap: wrap; animation: fadeUp 0.75s ease-out; }
        .tag { display: inline-flex; padding: 6px 10px; border-radius: 999px; background: rgba(79,107,255,0.16); color: #a8b5ff; font-weight: 800; font-size: 12px; margin-bottom: 14px; animation: fadeUp 0.55s ease-out; }
        .card-stack { display: grid; gap: 12px; }
        .card { background: #11183a; border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; padding: 16px; color: white; box-shadow: 0 10px 26px rgba(0,0,0,0.28); animation: floatCard 6s ease-in-out infinite; }
        @keyframes floatCard { 0% { transform: translateY(0); } 50% { transform: translateY(-6px); } 100% { transform: translateY(0); } }
        .card strong { display: block; font-size: 18px; margin-bottom: 8px; }
        .card span { color: #c7d0ea; font-size: 14px; }
        .section { max-width: 1200px; margin: 0 auto; padding: 36px 18px; }
        .section h2 { color: white; margin: 0 0 12px 0; font-size: 26px; }
        .section p.lead { color: #c7d0ea; margin: 0 0 14px 0; font-weight: 700; }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px,1fr)); gap: 14px; margin-top: 10px; }
        .feature { background: #0f1b3a; border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; padding: 16px; color: #e5e9ff; transition: transform 0.2s, box-shadow 0.2s; }
        .feature:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.25); }
        .feature h3 { margin: 8px 0; color: white; font-size: 17px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap: 12px; margin-top: 16px; }
        .stat { background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); color: white; padding: 16px; border-radius: 14px; box-shadow: 0 12px 30px rgba(0,0,0,0.25); }
        .stat strong { display: block; font-size: 26px; }
        .preview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px,1fr)); gap: 14px; margin-top: 10px; }
        .preview-card { background: white; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; transition: transform 0.2s, box-shadow 0.2s; }
        .preview-card:hover { transform: translateY(-3px); box-shadow: 0 12px 32px rgba(0,0,0,0.2); }
        .preview-card img { width: 100%; height: 180px; object-fit: cover; }
        .preview-card .body { padding: 14px; }
        .preview-card h4 { margin: 0 0 6px 0; color: #0f1b3a; }
        .preview-card p { margin: 0; color: #4a5568; font-size: 14px; }
        .modal-help { position: fixed; inset: 0; background: rgba(0,0,0,0.65); display: none; align-items: center; justify-content: center; z-index: 50; backdrop-filter: blur(6px); }
        .modal-help.active { display: flex; }
        .modal-card { background: #0f1b3a; border: 1px solid rgba(255,255,255,0.12); border-radius: 18px; padding: 18px; width: min(90vw, 560px); color: #e5e9ff; box-shadow: 0 16px 38px rgba(0,0,0,0.35); position: relative; }
        .modal-card h3 { margin: 0 0 10px 0; color: white; }
        .modal-card textarea { width: 100%; min-height: 100px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 12px; font-family: 'Manrope', sans-serif; }
        .modal-card button { margin-top: 10px; background: linear-gradient(135deg, #4f6bff 0%, #233b80 100%); color: white; border: none; border-radius: 12px; padding: 10px 14px; font-weight: 800; box-shadow: 0 8px 20px rgba(0,0,0,0.25); cursor: pointer; }
        .modal-card .chat-log { margin-top: 12px; background: #11183a; border-radius: 12px; padding: 12px; min-height: 120px; max-height: 320px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; }
        .chat-bubble { padding: 10px 12px; border-radius: 12px; max-width: 90%; }
        .chat-user { align-self: flex-end; background: #4f6bff; color: white; }
        .chat-bot { align-self: flex-start; background: #1c254a; color: #e5e9ff; }
        .modal-card .close { position: absolute; top: 10px; right: 12px; background: none; border: none; color: #e5e9ff; font-size: 18px; cursor: pointer; }
        .footer { background: linear-gradient(160deg, #0f1b3a 0%, #162a52 100%); color: #c7d0ea; padding: 32px 18px; margin-top: 30px; box-shadow: 0 -8px 24px rgba(0,0,0,0.25); position: relative; overflow: hidden; }
        .footer::before { content: ''; position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(79,107,255,0.08); bottom: -80px; right: -60px; filter: blur(20px); }
        .footer .footer-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px,1fr)); gap: 16px; position: relative; z-index: 2; }
        .footer h4 { margin: 0 0 8px 0; color: white; font-weight: 800; }
        .footer a { color: #c7d0ea; text-decoration: none; transition: color 0.2s, transform 0.2s; display: inline-block; }
        .footer a:hover { color: #ffffff; transform: translateX(2px); }
        .footer small { display: block; margin-top: 8px; }
        .live-map { background: #0f1b3a; border: 1px solid rgba(255,255,255,0.06); border-radius: 18px; padding: 18px; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px,1fr)); gap: 14px; box-shadow: 0 12px 28px rgba(0,0,0,0.25); }
        .live-map__text h3 { color: white; margin: 6px 0; }
        .live-map__chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0; padding: 0; list-style: none; }
        .live-map__chips li { background: rgba(255,255,255,0.06); color: #e5e9ff; padding: 8px 10px; border-radius: 12px; font-size: 13px; }
        .map-box { position: relative; width: 100%; height: 320px; border-radius: 16px; overflow: hidden; box-shadow: 0 12px 28px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.08); background: #ffffff; transition: opacity 0.25s; }
        .map-box.hidden { opacity: 0; pointer-events: none; }
        #map { width: 100%; height: 100%; }
        #map-error { display: none; color: #0f1b3a; padding: 12px; font-size: 13px; text-align: center; }
        .map-toggle { position: absolute; top: 10px; right: 10px; z-index: 2; }
        .map-toggle button { background: rgba(15,27,58,0.85); color: white; border: 1px solid rgba(255,255,255,0.2); border-radius: 50px; padding: 8px 12px; font-weight: 800; box-shadow: 0 10px 20px rgba(0,0,0,0.25); cursor: pointer; transition: transform 0.2s, box-shadow 0.2s, background 0.2s; font-size: 12px; }
        .map-toggle button:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0,0,0,0.35); background: rgba(15,27,58,0.95); }
        .hamburger { display: none; background: none; border: 1px solid rgba(255,255,255,0.3); border-radius: 10px; padding: 8px 10px; color: white; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 900px) {
            nav ul { display: none; position: absolute; top: 58px; left: 0; right: 0; background: #0f1b3a; padding: 12px 18px; flex-direction: column; gap: 10px; border-bottom: 1px solid rgba(255,255,255,0.08); }
            nav ul.open { display: flex; }
            nav li:hover .dropdown { position: static; display: block; box-shadow: none; border: none; background: transparent; }
            .dropdown a { padding-left: 6px; }
            .hamburger { display: inline-flex; }
            .nav-actions { display: none; }
            .map-box { height: 260px; }
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-wrap">
            <div class="brand"><div class="logo-mark">CR</div><span class="logo-dot"></span> ConectaRuta</div>
            <button class="hamburger" id="hamburger">Menu</button>
            <nav>
                <ul id="navMenu">
                    <li>
                        <a class="nav-trigger" href="#conductores" data-target="conductores">Conductores</a>
                        <div class="dropdown" data-menu="conductores">
                            <a href="<?= URL_APP ?>/registro">Registrarme como conductor</a>
                            <a href="<?= URL_APP ?>/login">Publicar viaje</a>
                            <a href="<?= URL_APP ?>/login">Ver reservas</a>
                            <a href="<?= URL_APP ?>/login">Centro de seguridad</a>
                        </div>
                    </li>
                    <li>
                        <a class="nav-trigger" href="#empresas" data-target="empresas">Empresas</a>
                        <div class="dropdown" data-menu="empresas">
                            <a href="#empresas">Rutas corporativas</a>
                            <a href="#empresas">Pagos centralizados</a>
                            <a href="admin:jeiveralfaro00@gmail.com">Contactar soporte</a>
                        </div>
                    </li>
                    <li>
                        <a class="nav-trigger" href="#pasajeros" data-target="pasajeros">Pasajeros</a>
                        <div class="dropdown" data-menu="pasajeros">
                            <a href="<?= URL_APP ?>/login">Buscar viajes</a>
                            <a href="#destacados">Viajes destacados</a>
                            <a href="<?= URL_APP ?>/login">Historial y favoritos</a>
                        </div>
                    </li>
                    <li>
                        <a class="nav-trigger" href="#ayuda" data-target="ayuda">Ayuda</a>
                        <div class="dropdown" data-menu="ayuda">
                            <a href="mailto:jeiveralfaro00@gmail.com">Soporte: jeiveralfaro00@gmail.com</a>
                            <a href="#" id="openGuide">Guia rapida</a>
                            <a href="#" id="openHelp">Asistente en vivo </a>
                            <a href="<?= URL_APP ?>/asistente">Chat completo</a>
                        </div>
                    </li>
                </ul>
            </nav>
            <div class="nav-actions">
                <a class="btn-ghost" href="<?= URL_APP ?>/login">Iniciar sesion</a>
                <a class="btn-primary" href="<?= URL_APP ?>/registro">Registrate</a>
            </div>
        </div>
    </header>

    <section class="hero">
        <div>
            <div class="tag">Movilidad intermunicipal segura</div>
            <h1>Movemos ciudades con conductores verificados y seguimiento en vivo.</h1>
            <p>Reserva en minutos, paga como prefieras y comparte tu ruta. Inspirado en las mejores experiencias urbanas, adaptado al transporte intermunicipal.</p>
            <div class="cta-group">
                <a class="btn-primary" href="<?= URL_APP ?>/registro">Comenzar ahora</a>
                <a class="btn-ghost" style="border-color:#4f6bff; color:#4f6bff;" href="<?= URL_APP ?>/login">Ya tengo cuenta</a>
            </div>
        </div>
        <div class="card-stack">
            <div class="card">
                <strong>Seguimiento en vivo</strong>
                <span>Comparte tu ubicacion y recibe alertas durante todo el trayecto.</span>
            </div>
            <div class="card">
                <strong>Pagos flexibles</strong>
                <span>Nequi, tarjeta, efectivo o pasarela integrada con confirmacion inmediata.</span>
            </div>
            <div class="card">
                <strong>Conductores verificados</strong>
                <span>Documentos y reputacion revisados para cada viaje.</span>
            </div>
        </div>
    </section>

    <section class="section">
        <h2>Conectando municipios de Bolívar</h2>
        <p class="lead">Desde la region Caribe hacia todos los municipios de Bolívar en una red segura, flexible y transparente.</p>
        <div class="feature-grid">
            <div class="feature">
                <h3>Calidad visible</h3>
                <p>Perfil de conductor, vehiculo y calificaciones antes de reservar.</p>
            </div>
            <div class="feature">
                <h3>Precios claros</h3>
                <p>Verifica el valor total antes de confirmar, sin sorpresas.</p>
            </div>
            <div class="feature">
                <h3>Rutas inteligentes</h3>
                <p>Optimiza paradas y horarios para llenar asientos y reducir costos.</p>
            </div>
            <div class="feature">
                <h3>Soporte en ruta</h3>
                <p>Boton de ayuda y canal directo con nuestro equipo en caso de incidentes.</p>
            </div>
        </div>
    </section>

    <section class="section" id="destacados">
        <h2>Viajes destacados en tiempo real</h2>
        <p class="lead">Actualizamos en vivo las rutas mas activas de la comunidad.</p>
        <div class="preview-grid" id="gridViajes"></div>
    </section>

    <section class="section" id="cobertura">
        <div class="live-map">
            <div class="live-map__text">
                <div class="tag" style="background: rgba(79,107,255,0.2); color:#a8b5ff;">Cobertura en vivo</div>
                <h3>Ubicacion y cobertura en tiempo real</h3>
                <p class="lead">Monitoreamos conductores verificados en los principales corredores de Bolivar y municipios cercanos.</p>
                <ul class="live-map__chips">
                    <li>Conductores activos</li>
                    <li>Rutas intermunicipales</li>
                    <li>Alertas de seguridad</li>
                    <li>Actualizacion en vivo</li>
                </ul>
                <div class="cta-group">
                    <a class="btn-primary" href="<?= URL_APP ?>/login">Ver viajes en vivo</a>
                    <button class="btn-ghost" style="border-color:#4f6bff; color:#4f6bff;" id="mapToggleBtn">Ocultar mapa</button>
                </div>
            </div>
            <div class="live-map__canvas">
                <div class="map-box" id="mapBox">
                    <div class="map-toggle" style="display:none;"><button aria-label="Mostrar u ocultar mapa">Ocultar mapa</button></div>
                    <div id="map"></div>
                    <div id="map-error">No se pudo cargar el mapa. Verifica la clave de Google Maps.</div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="empresas">
        <h2>En numeros</h2>
        <div class="stats">
            <div class="stat"><strong>+10k</strong>Usuarios listos para viajar</div>
            <div class="stat"><strong>4.8/5</strong>Calificacion promedio conductores</div>
            <div class="stat"><strong>24/7</strong>Soporte y monitoreo activo</div>
            <div class="stat"><strong>6</strong>Ciudades cubiertas y creciendo</div>
        </div>
    </section>

    <section class="section" id="conductores">
        <div class="feature-grid">
            <div class="feature" style="grid-column: span 2;">
                <h3>Para conductores</h3>
                <p>Publica tus rutas, cobra de forma segura y monitorea reservas en tiempo real.</p>
                <a class="btn-primary" href="<?= URL_APP ?>/registro" style="display:inline-block; margin-top:10px;">Registrarme como conductor</a>
            </div>
            <div class="feature" style="grid-column: span 2;">
                <h3>Para empresas</h3>
                <p>Coordina traslados intermunicipales de tu equipo con control de costos y reportes.</p>
                <a class="btn-ghost" href="mailto:jeiveralfaro00@gmail.com" style="display:inline-block; margin-top:10px; border-color:#4f6bff; color:#4f6bff;">Contactar soporte</a>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-grid">
            <div>
                <h4>ConectaRuta</h4>
                <small>Movilidad intermunicipal segura y transparente.</small>
            </div>
            <div>
                <h4>Pasajeros</h4>
                <a href="<?= URL_APP ?>/login">Buscar viajes</a><br>
                <a href="<?= URL_APP ?>/login">Historial y favoritos</a>
            </div>
            <div>
                <h4>Conductores</h4>
                <a href="<?= URL_APP ?>/registro">Registrarme</a><br>
                <a href="<?= URL_APP ?>/login">Publicar ruta</a>
            </div>
            <div>
                <h4>Soporte</h4>
                <a href="mailto:jeiveralfaro00@gmail.com">jeiveralfaro00@gmail.com</a><br>
                <small>Respuesta prioritaria 24/7</small>
            </div>
        </div>
        <div style="text-align:center; margin-top:12px;">© <?= date('Y') ?> ConectaRuta — Seguridad y comodidad en cada kilometro.</div>
    </footer>

    <div class="modal-help" id="helpModal">
        <div class="modal-card">
            <button class="close" id="helpClose">×</button>
            <h3>Asistente ConectaRuta</h3>
            <textarea id="helpQuestion" placeholder="Escribe tu pregunta sobre rutas, pagos o soporte..."></textarea>
            <button id="helpSend">Preguntar</button>
            <div class="chat-log" id="chatLog"></div>
        </div>
    </div>

    <div class="modal-help" id="guideModal">
        <div class="modal-card">
            <button class="close" id="guideClose">×</button>
            <h3>Guia rapida</h3>
            <div class="response" style="background:#11183a;">
                <strong>Como pasajero:</strong><br>
                1) Crea tu cuenta o inicia sesion.<br>
                2) Busca viajes disponibles o destacados.<br>
                3) Reserva y paga (Nequi, tarjeta o efectivo).<br>
                4) Sigue tu ruta en vivo y califica al conductor.<br><br>
                <strong>Como conductor:</strong><br>
                1) Registra tu cuenta como conductor.<br>
                2) Publica tu ruta y horarios.<br>
                3) Acepta reservas y cobra de forma segura.<br>
                4) Mantente activo en el mapa y revisa calificaciones.<br><br>
                <strong>Soporte:</strong><br>
                Correo: jeiveralfaro00@gmail.com (24/7).
            </div>
        </div>
    </div>

    <script>
        // Menu toggles
        const hamburger = document.getElementById('hamburger');
        const navMenu = document.getElementById('navMenu');
        hamburger.addEventListener('click', () => { navMenu.classList.toggle('open'); });
        document.querySelectorAll('.nav-trigger').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const target = btn.dataset.target;
                document.querySelectorAll('.dropdown').forEach(dd => {
                    if (dd.dataset.menu === target) {
                        const isOpen = dd.style.display === 'block';
                        dd.style.display = isOpen ? 'none' : 'block';
                        dd.style.opacity = isOpen ? '0' : '1';
                        dd.style.transform = isOpen ? 'translateY(8px)' : 'translateY(0)';
                        dd.style.pointerEvents = isOpen ? 'none' : 'auto';
                    } else {
                        dd.style.display = 'none'; dd.style.opacity = '0'; dd.style.pointerEvents = 'none';
                    }
                });
                if (window.innerWidth > 900) { e.preventDefault(); }
            });
        });

        // Viajes destacados simulados en tiempo real
        const viajes = [
            { ruta: 'Cartagena → Turbaco', hora: '07:00', precio: 12000, asientos: 3, img: 'https://lh6.googleusercontent.com/proxy/BTAr6q0OVYqg2TMoApyMi-LrnluwYFMbcuXkwYuQs47UR_-d5q_XngdbP_MFmVFxNyAr82cwL1z2EWSza3dScqnb2JujRbcAX-fBp3DO' },
            { ruta: 'Cartagena → San Estanislao', hora: '06:30', precio: 15000, asientos: 2, img: 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS05V8-K9IobnbSXhsEF2Xrm_OShTkYwkHNEA&s' },
            { ruta: 'Cartagena → Santa Rosa de Lima', hora: '08:15', precio: 13000, asientos: 4, img: 'https://www.puebliandoencolombia.xyz/wp-content/uploads/2024/12/05-Santa-Rosa-de-Lima-01-iglesia.jpg' },
            { ruta: 'Cartagena → Arjona', hora: '05:50', precio: 14000, asientos: 1, img: 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTKGTWm7hJNp5iPdeckDPp-9V9NZSXRTeL-qw&s' }
        ];
        const gridViajes = document.getElementById('gridViajes');
        function renderViajes() {
            gridViajes.innerHTML = '';
            viajes.forEach(v => {
                const card = document.createElement('div');
                card.className = 'preview-card';
                card.innerHTML = `
                    <img src="${v.img}" alt="${v.ruta}">
                    <div class="body">
                        <h4>${v.ruta}</h4>
                        <p>Salida ${v.hora} · Desde $${v.precio.toLocaleString()} · ${v.asientos} asientos</p>
                    </div>
                `;
                gridViajes.appendChild(card);
            });
        }
        setInterval(() => {
            const i = Math.floor(Math.random() * viajes.length);
            viajes[i].asientos = Math.max(0, viajes[i].asientos - 1 + Math.round(Math.random()));
            renderViajes();
        }, 7000);
        renderViajes();

        // Google Maps mostrando conductores activos
        function initMap() {
            const mapEl = document.getElementById('map');
            const errEl = document.getElementById('map-error');
            if (!mapEl) return;
            try {
                const map = new google.maps.Map(mapEl, {
                    center: { lat: 10.39, lng: -75.32 },
                    zoom: 10,
                    styles: [
                        { elementType: 'geometry', stylers: [{color: '#f8fafc'}] },
                        { elementType: 'labels.text.fill', stylers: [{color: '#1f2a44'}] },
                        { elementType: 'labels.text.stroke', stylers: [{color: '#ffffff'}] },
                        { featureType: 'road', elementType: 'geometry', stylers: [{color: '#d9e2ec'}] },
                        { featureType: 'road', elementType: 'labels.icon', stylers: [{visibility: 'off'}] },
                        { featureType: 'water', stylers: [{color: '#e3f2fd'}] },
                        { featureType: 'poi', stylers: [{visibility: 'off'}] }
                    ],
                    disableDefaultUI: true,
                });
                const conductores = [
                    { pos: {lat: 10.39, lng: -75.48}, info: 'Conductor Cartagena' },
                    { pos: {lat: 10.33, lng: -75.41}, info: 'Conductor Turbaco' },
                    { pos: {lat: 10.39, lng: -75.15}, info: 'Conductor San Estanislao' },
                    { pos: {lat: 10.44, lng: -75.37}, info: 'Conductor Santa Rosa de Lima' },
                    { pos: {lat: 10.25, lng: -75.34}, info: 'Conductor Arjona' }
                ];
                const markers = conductores.map(c => new google.maps.Marker({
                    position: c.pos,
                    map,
                    title: c.info,
                    icon: { path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: '#4f6bff', fillOpacity: 1, strokeWeight: 2, strokeColor: '#ffffff' }
                }));
                // Simular movimiento suave
                setInterval(() => {
                    markers.forEach((m, idx) => {
                        const deltaLat = (Math.random() - 0.5) * 0.01;
                        const deltaLng = (Math.random() - 0.5) * 0.01;
                        const pos = conductores[idx].pos;
                        const newPos = { lat: pos.lat + deltaLat, lng: pos.lng + deltaLng };
                        m.setPosition(newPos);
                        conductores[idx].pos = newPos;
                    });
                }, 5000);
                errEl.style.display = 'none';
            } catch (e) {
                errEl.style.display = 'block';
            }
        }
        window.initMap = initMap;
        // Fallback si Maps falla en cargar
        setTimeout(() => {
            if (typeof google === 'undefined' || !google.maps) {
                document.getElementById('map-error').style.display = 'block';
            }
        }, 4000);

        // Toggle mapa
        const mapBox = document.getElementById('mapBox');
        const mapToggleBtn = document.getElementById('mapToggleBtn');
        if (mapToggleBtn && mapBox) {
            mapToggleBtn.addEventListener('click', () => {
                mapBox.classList.toggle('hidden');
                mapToggleBtn.textContent = mapBox.classList.contains('hidden') ? 'Mostrar mapa' : 'Ocultar mapa';
            });
        }
    </script>
    <script src="<?= URL_APP ?>/08_publico/js/ayuda.js"></script>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&callback=initMap" async defer></script>
</body>
</html>
