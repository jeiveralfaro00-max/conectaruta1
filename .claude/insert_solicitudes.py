from pathlib import Path
import re
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
marker = "<!-- Estad"
idx = text.find(marker)
if idx == -1:
    raise SystemExit('marker not found')
# find end of stats row (first occurrence after marker of '</div>\n\n        <div class="row">' maybe). We'll locate the first occurrence of '\n        <div class="row">\n            <!-- Pr' etc.
needle = '<div class="row">\n            <!-- Pr'
pos = text.find(needle)
if pos == -1:
    raise SystemExit('needle not found')
insert_pos = pos
snippet = '''        <!-- Solicitudes en tiempo real -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-bell"></i> Solicitudes de pasajeros</h5>
                <button class="btn btn-light btn-sm" onclick="cargarSolicitudesPendientes()">
                    <i class="fas fa-sync-alt"></i> Actualizar
                </button>
            </div>
            <div class="card-body" id="solicitudes-list">
                <div class="text-center text-muted py-3">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 mb-0">Cargando solicitudes...</p>
                </div>
            </div>
        </div>

'''
new_text = text[:insert_pos] + snippet + text[insert_pos:]
path.write_text(new_text, encoding='utf-8')
