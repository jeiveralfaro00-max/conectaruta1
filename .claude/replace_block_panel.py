from pathlib import Path
import re
path = Path(r"03_vistas/conductor/panel.php")
text = path.read_text(encoding="utf-8")
pattern = re.compile(r"<h6 class=\"text-muted\">Calificaci.n</h6>\s*\n\s*<h2><?= \$estadisticas\['calificacion.*?\?>", re.DOTALL)
text, n = pattern.subn("<h6 class=\"text-muted\">Calificación</h6>\n                        <h2><?= $estadisticas['calificacion_promedio'] ? number_format($estadisticas['calificacion_promedio'], 1) : 'N/A' ?></h2>", text, count=1)
if not n:
    raise SystemExit('no match')
path.write_text(text, encoding="utf-8")
