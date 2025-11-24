from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
text = text.replace('`n', '\n')
path.write_text(text, encoding='utf-8')
