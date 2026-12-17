@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="space-y-6">
        <section class="overflow-hidden rounded-[28px] bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 px-6 py-8 text-white shadow-xl">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <a href="{{ route('courses.index') }}" class="text-sm text-white/80 hover:text-white">{{ __('← Voltar para cursos') }}</a>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.25em] text-white/80">{{ __('Curso') }}</p>
                    <h1 id="courseName" class="mt-2 text-3xl font-semibold"></h1>
                    <p id="courseMeta" class="mt-3 max-w-2xl text-sm text-white/90"></p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('exercises.index') }}" class="inline-flex items-center rounded-xl bg-white px-4 py-3 text-sm font-semibold text-orange-700 shadow">{{ __('Abrir banco de exercícios') }}</a>
                    <button id="refreshButton" type="button" class="inline-flex items-center rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-sm font-semibold text-white backdrop-blur">{{ __('Atualizar dados') }}</button>
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Turmas') }}</p>
                <p id="statClasses" class="mt-3 text-3xl font-semibold text-gray-900">0</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Alunos') }}</p>
                <p id="statStudents" class="mt-3 text-3xl font-semibold text-gray-900">0</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Exercícios do curso') }}</p>
                <p id="statExercises" class="mt-3 text-3xl font-semibold text-gray-900">0</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Carga horária') }}</p>
                <p id="statWorkload" class="mt-3 text-3xl font-semibold text-gray-900">-</p>
            </div>
        </section>

        <section class="rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">{{ __('Exercícios deste curso') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Exercícios anexados aqui são herdados por todas as turmas e sessões de presença deste curso. O aluno os vê em cada sessão, junto com os exercícios próprios da sessão.') }}</p>
                </div>
            </div>
            <div class="mt-4 flex gap-2">
                <input id="bankSearch" class="flex-1 rounded-xl border-gray-300 shadow-sm" placeholder="{{ __('Buscar no banco para anexar...') }}">
                <select id="bankTrack" class="rounded-xl border-gray-300 shadow-sm" title="Trilha">
                    <option value="word">Word</option>
                    <option value="excel">Excel</option>
                    <option value="powerpoint">PowerPoint</option>
                    <option value="kids">Kids</option>
                    <option value="geral">Geral</option>
                </select>
                <button id="bankSearchBtn" type="button" class="rounded-xl bg-purple-600 px-4 py-2 text-white text-sm">{{ __('Buscar') }}</button>
            </div>
            <div id="bankResults" class="mt-3 grid gap-2 md:grid-cols-2"></div>
            <h3 class="mt-6 font-semibold text-gray-800">{{ __('Anexados ao curso (ordem dentro de cada trilha = ordem do progresso)') }}</h3>
            <p class="text-xs text-gray-500">{{ __('Cada trilha (Word, Excel, PowerPoint, Kids...) é sequencial: o aluno conclui a aula 1 para desbloquear a aula 2 da mesma trilha. Use ↑↓ para reordenar dentro da trilha e o seletor para mover de trilha.') }}</p>
            <div id="attachedList" class="mt-2 space-y-2"></div>
        </section>

        <section class="rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Turmas deste curso') }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ __('Todas as turmas herdam automaticamente os exercícios acima.') }}</p>
            <div id="classesList" class="mt-4 grid gap-3 md:grid-cols-2"></div>
        </section>
    </div>
</div>

<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const currentUserId = @json(auth()->id());
const apiBase = @json(url('/api'));
const storageBase = @json(url('/storage'));
const exPageTpl = @json(route('exercises.show', ['classExercise' => '__ID__']));
function exPageUrl(id) { return exPageTpl.replace('__ID__', id); }
const courseId = @json($course->id);
const expandedEx = new Set();
let editingLinkId = null;

function exDetailHtml(l) {
    const ex = l.exercise || {};
    if (editingLinkId === l.id) {
        return `<div data-detail="${l.id}" class="mt-2 space-y-2 rounded-xl bg-gray-50 p-3 ring-1 ring-gray-200">`
        + `<div><label class="text-xs font-semibold">Título</label><input data-f="title" value="${escapeHtml(ex.title || '')}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm"></div>`
        + `<div class="grid gap-2 md:grid-cols-2"><div><label class="text-xs font-semibold">Pontos</label><input data-f="points" type="number" step="0.5" min="0" value="${escapeHtml(ex.points ?? 10)}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm"></div>`
        + `<div><label class="text-xs font-semibold">Tipo</label><input value="${escapeHtml(ex.type || '')}" disabled class="mt-1 block w-full rounded-lg border-gray-200 bg-gray-100 text-sm text-gray-500"></div></div>`
        + `<div><label class="text-xs font-semibold">Descrição</label><textarea data-f="description" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">${escapeHtml(ex.description || '')}</textarea></div>`
        + `<div><label class="text-xs font-semibold">Instruções ao aluno</label><textarea data-f="instructions" rows="4" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm">${escapeHtml(ex.instructions || '')}</textarea></div>`
        + `<div class="flex gap-2"><button data-save-ex="${l.id}" data-ex-id="${ex.id || ''}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm text-white">Salvar</button><button data-cancel-edit class="rounded-lg bg-white px-3 py-1.5 text-sm ring-1 ring-gray-300">Cancelar</button><span data-edit-msg class="text-sm text-red-600"></span></div></div>`;
    }
    return `<div class="mt-2 rounded-xl bg-gray-50 p-3 text-sm text-gray-700 ring-1 ring-gray-200">`
        + (ex.description ? `<p><b>Descrição:</b> ${escapeHtml(ex.description)}</p>` : '')
        + (ex.instructions ? `<p class="mt-1 whitespace-pre-line"><b>Instruções:</b> ${escapeHtml(ex.instructions)}</p>` : '')
        + `<p class="mt-1 text-xs text-gray-500">Tipo: ${escapeHtml(ex.type || '-')} • ${escapeHtml(ex.points ?? '-')} pts${ex.attachment_name ? ` • <a class="text-sky-600 underline" target="_blank" href="${storageBase}/${escapeHtml(ex.attachment_path || '')}">⬇ ${escapeHtml(ex.attachment_name)}</a>` : ''}</p>`
        + `<div class="mt-2 flex gap-2"><button data-edit-ex="${l.id}" class="rounded-lg bg-white px-3 py-1.5 text-xs ring-1 ring-gray-300">Editar</button><a target="_blank" href="${exPageUrl(String(ex.id || ''))}" class="rounded-lg bg-white px-3 py-1.5 text-xs text-purple-700 ring-1 ring-gray-300">Abrir página</a><button data-del-ex="${ex.id || ''}" data-ex-title="${escapeHtml(ex.title || '')}" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs text-red-600 ring-1 ring-red-200">Excluir do banco</button></div></div>`;
}
const courseName = document.getElementById('courseName');
const courseMeta = document.getElementById('courseMeta');

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

async function fetchCourse() {
    const res = await fetch(`{{ route('api.courses.show', ['course' => '__ID__']) }}`.replace('__ID__', courseId), {
        credentials: 'same-origin', headers: { 'Accept': 'application/json' }
    });
    const course = await res.json();
    courseName.textContent = course.title || '';
    courseMeta.textContent = `${course.modality || ''} • ${course.description || ''}`.trim();
    document.getElementById('statClasses').textContent = (course.classes || []).length;
    const studentIds = new Set();
    (course.classes || []).forEach(c => (c.students || []).forEach(s => studentIds.add(s.id ?? JSON.stringify(s))));
    document.getElementById('statStudents').textContent = studentIds.size;
    document.getElementById('statExercises').textContent = course.course_exercises_count ?? (course.course_exercises || []).length;
    document.getElementById('statWorkload').textContent = course.workload_hours ? `${course.workload_hours}h` : '-';
    document.getElementById('classesList').innerHTML = (course.classes || []).map(c =>
        `<a href="{{ url('/course-classes') }}/${c.id}" class="block rounded-2xl border border-gray-200 p-4 hover:bg-gray-50"><p class="font-semibold text-gray-900">${escapeHtml(c.name)}</p><p class="mt-1 text-sm text-gray-500">${(c.students || []).length} {{ __('alunos') }}</p></a>`
    ).join('') || `<p class="text-sm text-gray-500">{{ __('Nenhuma turma neste curso.') }}</p>`;
}

const bankSearch = document.getElementById('bankSearch'), bankSearchBtn = document.getElementById('bankSearchBtn'),
    bankResults = document.getElementById('bankResults'), attachedList = document.getElementById('attachedList');
const collapsedTracks = new Set();
const TRACK_ORDER = ['word', 'excel', 'powerpoint', 'kids', 'geral'];
function sortTracks(names) {
    return names.sort((a, b) => {
        const ia = TRACK_ORDER.indexOf(a), ib = TRACK_ORDER.indexOf(b);
        if (ia !== -1 || ib !== -1) return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
        return a.localeCompare(b);
    });
}

async function loadAttached() {
    let r;
    try {
        r = await fetch(`${apiBase}/courses/${courseId}/exercises`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-User-Id': currentUserId } });
    } catch (e) {
        attachedList.innerHTML = '<p class="text-sm text-red-500">Falha de rede ao carregar exercícios.</p>';
        return;
    }
    if (!r.ok) {
        const msg = r.status === 401 ? 'Você não está logado.' : r.status === 403 ? 'Sem permissão de admin para ver os exercícios.' : `Erro ${r.status} ao carregar exercícios.`;
        attachedList.innerHTML = `<p class="text-sm text-red-500">${msg}</p>`;
        return;
    }
    const j = await r.json();
    if (!Array.isArray(j) || !j.length) {
        attachedList.innerHTML = '<p class="text-sm text-gray-500">Nenhum exercício anexado ao curso. Rode o seeder InformaticaJumperSeeder neste servidor ou anexe pelo banco abaixo.</p>';
        attachedList._byTrack = {};
        return;
    }
    const groups = {};
    (j || []).forEach(l => { (groups[l.track || 'geral'] = groups[l.track || 'geral'] || []).push(l); });
    attachedList._byTrack = groups;
    attachedList._links = j;
    renderTree();
}

function renderTree() {
    const groups = attachedList._byTrack || {};
    const tracks = sortTracks(Object.keys(groups));
    if (!tracks.length) {
        attachedList.innerHTML = '<p class="text-sm text-gray-500">Nenhum exercício anexado ao curso.</p>';
        return;
    }
    const treeCtl = `<div class="mb-2 flex gap-2 text-xs"><button id="expandAll" class="rounded-lg bg-gray-100 px-2 py-1 ring-1 ring-gray-300">Expandir tudo</button><button id="collapseAll" class="rounded-lg bg-gray-100 px-2 py-1 ring-1 ring-gray-300">Recolher tudo</button></div>`;
    attachedList.innerHTML = treeCtl + `<ul class="space-y-2">` + tracks.map(track => {
        const items = groups[track];
        const collapsed = collapsedTracks.has(track);
        const kids = items.map((l, i) => {
            const open = expandedEx.has(l.id);
            return `<li class="ml-6 rounded-xl border border-gray-200 px-3 py-2"><div class="flex items-center justify-between gap-2"><button data-expand-ex="${l.id}" title="Ver / editar" class="text-left text-sm text-gray-700 hover:text-purple-700"><span class="mr-1 text-gray-300">${open ? '▼' : '▶'}</span><b>${i + 1}.</b> ${escapeHtml(l.exercise?.title)} <span class="text-gray-400">(${escapeHtml(l.exercise?.type)} • ${escapeHtml(l.exercise?.points)} pts)</span></button><span class="flex shrink-0 items-center gap-1"><select data-track="${l.id}" title="Mover de trilha" class="rounded-lg border-gray-300 text-xs">${['word','excel','powerpoint','kids','geral'].map(t=>`<option value="${t}" ${((l.track||'geral')===t)?'selected':''}>${t}</option>`).join('')}</select><button data-up="${l.id}" data-track-up="${track}" title="Subir" class="px-2">↑</button><button data-down="${l.id}" data-track-down="${track}" title="Descer" class="px-2">↓</button><button data-detach="${l.id}" title="Desanexar" class="text-red-500 px-2">✕</button></span></div>`
            + (open ? exDetailHtml(l) : '') + `</li>`;
        }).join('');
        return `<li><button data-toggle-track="${escapeHtml(track)}" class="flex w-full items-center gap-2 rounded-xl bg-purple-50 px-3 py-2 text-left ring-1 ring-purple-100 hover:bg-purple-100"><span class="w-4 text-purple-600">${collapsed ? '▶' : '▼'}</span><span class="text-xs font-bold uppercase tracking-widest text-purple-700">Trilha: ${escapeHtml(track)}</span><span class="rounded-full bg-purple-600 px-2 py-0.5 text-xs font-semibold text-white">${items.length}</span><span class="ml-auto text-xs text-purple-400">${collapsed ? 'expandir' : 'recolher'}</span></button>` +
            (collapsed ? '' : `<ul class="mt-1 space-y-1">${kids}</ul>`) + `</li>`;
    }).join('') + `</ul>`;
}

async function searchBank() {
    const q = bankSearch.value || '';
    const r = await fetch(`${apiBase}/courses/${courseId}/bank?search=${encodeURIComponent(q)}`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-User-Id': currentUserId } });
    if (!r.ok) {
        bankResults.innerHTML = `<p class="text-sm text-red-500">Erro ${r.status} ao buscar no banco.</p>`;
        return;
    }
    const j = await r.json();
    bankResults.innerHTML = (j.data || []).map(e =>
        `<div class="rounded-xl border p-3 text-sm"><p class="font-semibold">${escapeHtml(e.title)}</p><p class="text-xs text-gray-500">${escapeHtml(e.type)} • ${escapeHtml(e.points)} pts ${e.attached ? '• ✓ anexado' : ''}</p><button data-attach="${e.id}" ${e.attached ? 'disabled class="mt-2 rounded-lg bg-gray-200 px-3 py-1.5 text-gray-500 text-xs"' : 'class="mt-2 rounded-lg bg-purple-600 px-3 py-1.5 text-white text-xs"'}>${e.attached ? 'Anexado' : 'Anexar ao curso'}</button></div>`
    ).join('');
}

bankSearchBtn.onclick = searchBank;
document.getElementById('refreshButton').onclick = () => { fetchCourse(); loadAttached(); searchBank(); };

bankResults.addEventListener('click', async e => {
    const b = e.target.closest('[data-attach]');
    if (!b) return;
    const track = (document.getElementById('bankTrack') || {}).value || 'geral';
    const r = await fetch(`${apiBase}/courses/${courseId}/exercises`, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' }, body: JSON.stringify({ class_exercise_id: Number(b.dataset.attach), track, user_id: currentUserId }) });
    if (r.ok) { loadAttached(); searchBank(); fetchCourse(); } else alert((await r.json().catch(() => null))?.message || 'Erro');
});

attachedList.addEventListener('change', async e => {
    const sel = e.target.closest('[data-track]');
    if (!sel) return;
    await fetch(`${apiBase}/courses/${courseId}/exercises/${sel.dataset.track}`, { method: 'PATCH', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' }, body: JSON.stringify({ track: sel.value, user_id: currentUserId }) });
    loadAttached();
});

attachedList.addEventListener('click', async e => {
    const tg = e.target.closest('[data-toggle-track]');
    if (tg) {
        const t = tg.dataset.toggleTrack;
        if (collapsedTracks.has(t)) collapsedTracks.delete(t); else collapsedTracks.add(t);
        renderTree();
        return;
    }
    if (e.target.closest('#expandAll')) { collapsedTracks.clear(); renderTree(); return; }
    if (e.target.closest('#collapseAll')) { Object.keys(attachedList._byTrack || {}).forEach(t => collapsedTracks.add(t)); renderTree(); return; }
    const xp = e.target.closest('[data-expand-ex]');
    if (xp) {
        const id = Number(xp.dataset.expandEx);
        if (expandedEx.has(id)) { expandedEx.delete(id); if (editingLinkId === id) editingLinkId = null; }
        else expandedEx.add(id);
        renderTree();
        return;
    }
    const ed = e.target.closest('[data-edit-ex]');
    if (ed) { editingLinkId = Number(ed.dataset.editEx); expandedEx.add(editingLinkId); renderTree(); return; }
    if (e.target.closest('[data-cancel-edit]')) { editingLinkId = null; renderTree(); return; }
    const sv = e.target.closest('[data-save-ex]');
    if (sv) {
        const box = sv.closest('[data-detail]');
        const msg = box ? box.querySelector('[data-edit-msg]') : null;
        const payload = {
            title: box.querySelector('[data-f="title"]').value,
            points: box.querySelector('[data-f="points"]').value === '' ? null : Number(box.querySelector('[data-f="points"]').value),
            description: box.querySelector('[data-f="description"]').value,
            instructions: box.querySelector('[data-f="instructions"]').value,
            user_id: currentUserId,
        };
        const r = await fetch(`${apiBase}/class-exercises/${sv.dataset.exId}`, { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' }, body: JSON.stringify(payload) });
        if (r.ok) { editingLinkId = null; loadAttached(); searchBank(); }
        else if (msg) { const err = await r.json().catch(() => null); msg.textContent = err?.message || `Erro ${r.status} ao salvar`; }
        return;
    }
    const delEx = e.target.closest('[data-del-ex]');
    if (delEx) {
        if (!delEx.dataset.exId) return;
        if (!confirm(`Excluir "${delEx.dataset.exTitle}" do BANCO? (some de todos os cursos/sessões e apaga envios)`)) return;
        const r = await fetch(`${apiBase}/class-exercises/${delEx.dataset.exId}`, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' } });
        if (r.ok) { loadAttached(); searchBank(); fetchCourse(); }
        else alert((await r.json().catch(() => null))?.message || `Erro ${r.status}`);
        return;
    }
    const det = e.target.closest('[data-detach]'), up = e.target.closest('[data-up]'), dn = e.target.closest('[data-down]');
    if (det) {
        if (!confirm('Desanexar do curso? (deixa de aparecer em todas as turmas/sessões)')) return;
        await fetch(`${apiBase}/courses/${courseId}/exercises/${det.dataset.detach}`, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' } });
        loadAttached(); searchBank(); fetchCourse();
    }
    if (up || dn) {
        const track = (up || dn).dataset.trackUp || (up || dn).dataset.trackDown;
        const group = (attachedList._byTrack || {})[track] || [];
        const ids = group.map(x => x.id);
        const id = Number((up || dn).dataset.up || (up || dn).dataset.down);
        const i = ids.indexOf(id), j2 = up ? i - 1 : i + 1;
        if (i < 0 || j2 < 0 || j2 >= ids.length) return;
        [ids[i], ids[j2]] = [ids[j2], ids[i]];
        await fetch(`${apiBase}/courses/${courseId}/exercises/reorder`, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' }, body: JSON.stringify({ ordered_ids: ids, user_id: currentUserId }) });
        loadAttached();
    }
});

fetchCourse().then(() => { loadAttached(); searchBank(); });
</script>
@endsection
