@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
  <a href="{{ route('my.dashboard') }}" class="text-sm text-sky-600">{{ __('← Voltar ao portal') }}</a>
  <div id="wrap" class="mt-2"><p class="text-gray-500">Carregando...</p></div>
</div>
<script>
const apiBase = @json(url('/api'));
const storageBase = @json(url('/storage'));
const classesBase = @json(url('/my/classes'));
const roteiroBase = @json(route('my.exercises.roteiro', ['exercise' => $exercise->id]));
const exId = @json($exercise->id);

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

async function load() {
    const r = await fetch(`${apiBase}/my/exercises/${exId}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const box = document.getElementById('wrap');
    if (r.status === 403) { box.innerHTML = '<p class="text-red-500">Este exercício não está disponível para você.</p>'; return; }
    if (!r.ok) { box.innerHTML = `<p class="text-red-500">Erro ${r.status} ao carregar.</p>`; return; }
    const j = await r.json();
    const ex = j.exercise, done = j.completed, c = j.completion;
    const where = c?.attendance?.course_class;
    const status = done
        ? `<div class="rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-200"><p class="font-semibold text-emerald-700">✓ Concluído${c?.submitted_at ? ' em ' + String(c.submitted_at).slice(0, 10).split('-').reverse().join('/') : ''}${c?.score != null ? ` • nota <b>${c.score}</b>` : ''}</p><p class="mt-1 text-sm text-emerald-600">Vale em todos os cursos que têm este exercício — inclusive futuros.${where ? ` (enviado em ${escapeHtml(where.course?.title || where.name || '')})` : ''}</p></div>`
        : `<div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200"><p class="font-semibold text-amber-700">Pendente</p><p class="mt-1 text-sm text-amber-600">Conclua em qualquer sessão abaixo — passa a valer em todos os seus cursos.</p></div>`;
    const courses = (j.my_courses || []).map(m =>
        `<li class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-sm"><span><b>${escapeHtml(m.course_title || ('Curso #' + m.course_id))}</b> <span class="ml-1 rounded-full bg-sky-100 px-2 py-0.5 text-xs">trilha ${escapeHtml(m.track || 'geral')} • aula ${Number(m.position ?? 0) + 1}</span><br><span class="text-xs text-gray-500">${escapeHtml(m.course_class_name || '')}</span></span>`
        + (m.course_class_id && m.attendance_id ? `<a class="shrink-0 rounded-xl bg-sky-600 px-3 py-1.5 text-xs text-white" href="${classesBase}/${m.course_class_id}/attendances/${m.attendance_id}/exercises">${done ? 'Revisar' : 'Continuar'}</a>` : '<span class="text-xs text-gray-400">sem sessão</span>') + `</li>`
    ).join('') || '<p class="text-sm text-gray-500">Nenhum curso atual contém este exercício.</p>';

    box.innerHTML = `
    <h1 class="text-2xl font-semibold">${escapeHtml(ex.title || '')}</h1>
    <p class="mt-1 text-sm text-gray-500">${escapeHtml(ex.type || '')} • ${escapeHtml(ex.points ?? '-')} pts</p>
    <div class="mt-4 flex flex-wrap gap-2">
        <a class="rounded-xl bg-sky-600 px-4 py-2 text-sm text-white" target="_blank" href="${roteiroBase}">↗ Roteiro em página cheia</a>
    </div>
    <div class="mt-4">${status}</div>
    <div class="mt-4 rounded-[24px] bg-white p-6 ring-1 ring-gray-200">
        ${ex.description ? `<p class="text-sm text-gray-700">${escapeHtml(ex.description)}</p>` : ''}
        ${ex.instructions ? `<div class="mt-2 rounded-xl bg-sky-50 p-3 text-sm text-sky-900 whitespace-pre-line">${escapeHtml(ex.instructions)}</div>` : ''}
        ${ex.guide_text ? `<details class="mt-3 rounded-xl bg-amber-50 p-3 text-sm ring-1 ring-amber-200" open><summary class="cursor-pointer font-semibold text-amber-800">📖 Roteiro da aula</summary><div class="mt-2 max-w-prose whitespace-pre-line leading-6 text-gray-800">${escapeHtml(ex.guide_text)}</div></details>` : ''}
        ${ex.attachment_name ? `<a class="mt-2 inline-block text-sm text-sky-600 underline" target="_blank" href="${storageBase}/${escapeHtml(ex.attachment_path || '')}">⬇ Material de apoio (${escapeHtml(ex.attachment_name)})</a>` : ''}
    </div>
    <div class="mt-4 rounded-[24px] bg-white p-6 ring-1 ring-gray-200">
        <h2 class="font-semibold">Meus cursos com este exercício</h2>
        <ul class="mt-2 space-y-2">${courses}</ul>
    </div>`;
}
load();
</script>
@endsection
