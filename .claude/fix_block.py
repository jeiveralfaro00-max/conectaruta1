from pathlib import Path
import re
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
pattern = re.compile(r"<small class=\"text-muted d-block mb-2\"><i class=\"fas fa-map-pin\"></i> .*?:</small>\s*<div id=\"ubicacion-actual\" class=\"gps-info\">\s*<i class=\"fas fa-question-circle\"></i> .*?\s*</div>", re.S)
new = '''<small class="text-muted d-block mb-2"><i class="fas fa-map-pin"></i> Ubicación:</small>
                                <div id="ubicacion-actual" class="gps-info">
                                    <i class="fas fa-question-circle"></i> Sin ubicación
                                </div>'''
text, n = pattern.subn(new, text, count=1)
if not n:
    raise SystemExit('pattern not found')
path.write_text(text, encoding='utf-8')
