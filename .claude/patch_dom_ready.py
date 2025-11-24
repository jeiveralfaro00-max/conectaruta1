from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
old = "        let watchId = null;\n        let ultimaUbicacion = null;\n        let distanciaTotal = 0;\n\n        // Inicializar\n        document.addEventListener('DOMContentLoaded', () => {\n            console.log('\ufffd\u02c8. Panel conductor iniciado');\n            actualizarUI();\n        });"
if old not in text:
    print('old not found')
else:
    new = old.replace("        });", "            cargarSolicitudesPendientes();\n            setInterval(cargarSolicitudesPendientes, 10000);\n        });")
    path.write_text(text.replace(old, new, 1), encoding='utf-8')
    print('updated')
