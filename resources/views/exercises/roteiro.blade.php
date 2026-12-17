<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $exercise->title }} — Roteiro</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; font-family: system-ui, -apple-system, sans-serif; }
  body { display: flex; flex-direction: column; background: #111827; }
  .bar { display: flex; align-items: center; gap: 1rem; padding: .5rem .9rem; background: #111827; color: #e5e7f0; font-size: .85rem; }
  .bar .t { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .bar a { color: #7dd3fc; text-decoration: none; white-space: nowrap; }
  .bar a:hover { text-decoration: underline; }
  iframe { flex: 1; width: 100%; border: 0; background: #fff; min-height: 0; }
  .fallback { flex: 1; overflow: auto; background: #fff; padding: 2rem; white-space: pre-line; line-height: 1.7; color: #1f2937; }
</style>
</head>
<body>
@if(!$embed)
<div class="bar">
  <span class="t"><b>#{{ $exercise->id }}</b> {{ $exercise->title }}</span>
  @if($exercise->guide_pdf_path)
  <a target="_blank" href="{{ url('/storage/' . $exercise->guide_pdf_path) }}">⬇ Baixar PDF</a>
  @endif
  <a href="{{ $backUrl }}">← Voltar</a>
</div>
@endif
@if($exercise->guide_pdf_path && Storage::disk('public')->exists($exercise->guide_pdf_path))
<iframe src="{{ url('/storage/' . $exercise->guide_pdf_path) }}" title="Roteiro — {{ $exercise->title }}"></iframe>
@elseif($exercise->guide_text)
<div class="fallback">{{ $exercise->guide_text }}</div>
@else
<div class="fallback">Sem roteiro disponível para este exercício.</div>
@endif
</body>
</html>
