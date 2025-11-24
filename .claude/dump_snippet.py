from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
start = text.index("let watchId")
snippet = text[start:start+320]
print(snippet.encode('unicode_escape'))
