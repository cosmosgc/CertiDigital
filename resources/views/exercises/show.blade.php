@extends('layouts.app')

@section('content')
<style>
#wrap.expanded-roteiro .below-grid { display: none; }
#wrap.expanded-roteiro #pdfFrame { height: 92vh !important; min-height: 0 !important; }
</style>
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
  <div id="wrap"><p class="text-gray-500">Carregando...</p></div>
</div>
<script>
const token = document.querySelector('meta[name="csrf-token"]').content;
const uid = @json(auth()->id());
const apiBase = @json(url('/api'));
const storageBase = @json(url('/storage'));
const coursesBase = @json(url('/courses'));
const bankUrl = @json(route('exercises.index'));
const roteiroUrl = @json(route('exercises.roteiro', ['classExercise' => $classExercise->id]));
const exId = @json($classExercise->id);
let ex = null, editing = false;
let dropIdx = [], newFiles = null;

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}
function fmtSize(b) {
    if (b == null) return '';
    const u = ['B', 'KB', 'MB', 'GB']; let i = 0;
    while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
    return ` • ${b >= 10 ? Math.round(b) : b.toFixed(1)} ${u[i]}`;
}
function filesOf(e) {
    if (Array.isArray(e.attachments) && e.attachments.length) return e.attachments;
    if (e.attachment_path) return [{ path: e.attachment_path, name: e.attachment_name }];
    return [];
}

async function load() {
    const r = await fetch(`${apiBase}/class-exercises/${exId}`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-User-Id': uid } });
    if (!r.ok) { document.getElementById('wrap').innerHTML = `<p class="text-red-500">Erro ${r.status} ao carregar.</p>`; return; }
    ex = await r.json();
    dropIdx = []; newFiles = null;
    render();
}

function guideHtml() {
    const g = ex.guide_text || '';
    if (ex.guide_pdf_path) {
        const url = `${storageBase}/${escapeHtml(ex.guide_pdf_path)}`;
        const txtOpen = !!guideHtml.open;
        const expanded = document.getElementById('wrap')?.classList.contains('expanded-roteiro');
        return `<div id="pdfWrap" class="overflow-hidden rounded-xl bg-gray-900 ring-1 ring-gray-200">
        <div class="flex flex-wrap items-center gap-4 bg-gray-900 px-4 py-2 text-sm">
            <a class="font-semibold text-sky-300 underline" target="_blank" href="${url}">⬇ Baixar PDF</a>
            <button id="pdfExpand" class="font-semibold text-white">${expanded ? '✕ Recolher' : '⤢ Expandir na página'}</button>
            <a class="font-semibold text-emerald-300 underline" target="_blank" href="${roteiroUrl}">↗ Página cheia</a>
            ${g ? `<button id="guideToggle" class="font-semibold text-purple-300">${txtOpen ? '▲ Ocultar versão texto' : '▼ Ver como texto'}</button>` : ''}
        </div>
        <iframe id="pdfFrame" src="${url}" title="Roteiro em PDF" style="width:100%;height:78vh;min-height:560px;border:0;background:#fff"></iframe></div>`
        + (g && txtOpen ? `<div class="mt-2 whitespace-pre-line text-[15px] leading-7 text-gray-800">${escapeHtml(g)}</div>` : '');
    }
    if (!g) return `<p class="text-sm text-gray-400">Sem roteiro. Rode <code>php artisan exercises:extract-guides</code> ou cole o conteúdo ao editar.</p>`;
    const long = g.length > 1800;
    const shown = long && !guideHtml.open ? g.slice(0, 1800) + '…' : g;
    return `<div class="whitespace-pre-line text-[15px] leading-7 text-gray-800">${escapeHtml(shown)}</div>`
        + (long ? `<button id="guideToggle" class="mt-2 text-sm font-semibold text-purple-700">${guideHtml.open ? '▲ Recolher roteiro' : '▼ Ler roteiro completo (' + Math.round(g.length / 1000) + 'k)'}</button>` : '');
}

function render() {
    const files = filesOf(ex);
    const opts = (ex.options || []).map(o => `<li class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"><span>${o.is_correct ? '✅' : '⬜'}</span><span>${escapeHtml(o.option_text)}</span></li>`).join('');
    const mats = files.length ? files.map((f, i) => `
        <li class="flex items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white px-4 py-3">
            <span class="text-sm"><span class="mr-2 text-lg">📎</span><b>${escapeHtml(f.name || f.path.split('/').pop())}</b><span class="text-gray-400">${fmtSize(f.size)}</span></span>
            <span class="flex shrink-0 items-center gap-2">
                <a class="rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 ring-1 ring-sky-200" target="_blank" href="${storageBase}/${escapeHtml(f.path)}">⬇ Baixar</a>
                ${editing ? `<button data-drop="${i}" class="rounded-lg bg-red-50 px-2 py-1.5 text-xs text-red-600 ring-1 ring-red-200" title="Remover ao salvar">✕</button>` : ''}
            </span>
        </li>`).join('')
        : '<li class="text-sm text-gray-400">Nenhum arquivo de apoio.</li>';
    const courses = (ex.courses || []).map(c => `
        <li class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm"><a class="font-semibold text-purple-700 hover:underline" href="${coursesBase}/${c.id}">${escapeHtml(c.title || ('Curso #' + c.id))}</a>
        <span class="ml-1 rounded-full bg-purple-100 px-2 py-0.5 text-xs">trilha ${escapeHtml(c.pivot?.track || 'geral')} • aula ${Number(c.pivot?.position ?? 0) + 1}</span></li>`).join('')
        || '<li class="text-sm text-gray-400">Não vinculado a nenhum curso.</li>';
    const atts = (ex.attendances || []).map(a => `<li class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm">${escapeHtml(a.course_class?.name || '')} • ${escapeHtml(a.name || ('#' + a.id))}</li>`).join('')
        || '<li class="text-sm text-gray-400">Nenhuma sessão vinculada.</li>';

    const editForm = editing ? `
        <div class="mt-4 space-y-3 rounded-2xl border-2 border-dashed border-purple-300 bg-purple-50/50 p-4">
            <div><label class="text-xs font-bold uppercase text-gray-500">Título</label><input id="f_title" value="${escapeHtml(ex.title || '')}" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
            <div class="grid gap-3 md:grid-cols-3">
                <div><label class="text-xs font-bold uppercase text-gray-500">Pontos</label><input id="f_points" type="number" step="0.5" min="0" value="${escapeHtml(ex.points ?? 10)}" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
                <div><label class="text-xs font-bold uppercase text-gray-500">Mín. arquivos do aluno</label><input id="f_min" type="number" min="0" max="100" value="${escapeHtml(ex.min_files ?? 1)}" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
                <div><label class="text-xs font-bold uppercase text-gray-500">Máx. arquivos (vazio = ∞)</label><input id="f_max" type="number" min="1" max="100" value="${ex.max_files ?? ''}" placeholder="∞" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
            </div>
            <div><label class="text-xs font-bold uppercase text-gray-500">Descrição curta</label><textarea id="f_desc" rows="2" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">${escapeHtml(ex.description || '')}</textarea></div>
            <div><label class="text-xs font-bold uppercase text-gray-500">Instruções ao aluno</label><textarea id="f_instr" rows="3" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">${escapeHtml(ex.instructions || '')}</textarea></div>
            <div><label class="text-xs font-bold uppercase text-gray-500">Roteiro (texto do PDF)</label><textarea id="f_guide" rows="6" class="mt-1 block w-full rounded-xl border-gray-300 font-mono text-xs shadow-sm">${escapeHtml(ex.guide_text || '')}</textarea></div>
            ${ex.type === 'custom_html' ? `<div><label class="text-xs font-bold uppercase text-gray-500">HTML/JS</label><textarea id="f_html" rows="6" class="mt-1 block w-full rounded-xl border-gray-300 font-mono text-xs shadow-sm">${escapeHtml(ex.custom_html || '')}</textarea></div>` : ''}
            <div><label class="text-xs font-bold uppercase text-gray-500">Adicionar arquivos de apoio</label><input id="f_files" type="file" multiple class="mt-1 block w-full text-sm"><p class="text-xs text-gray-500">Os marcados com ✕ acima serão removidos ao salvar.</p>
            <label class="mt-1 flex items-center gap-2 text-xs text-gray-600"><input id="f_refresh_pdf" type="checkbox" class="rounded"> Atualizar PDF do roteiro a partir dos anexos ao salvar</label></div>
            <div class="flex items-center gap-2"><span id="emsg" class="text-sm text-red-600"></span></div>
        </div>` : '';

    document.getElementById('wrap').innerHTML = `
    <div class="sticky top-0 z-10 -mx-2 flex flex-wrap items-center gap-2 rounded-2xl bg-white/95 px-4 py-3 shadow ring-1 ring-gray-200 backdrop-blur">
        <a href="${bankUrl}" class="text-sm font-semibold text-purple-700">← Banco</a>
        <span class="min-w-0 flex-1 truncate text-sm text-gray-600"><b>#${ex.id}</b> ${escapeHtml(ex.title || '')}</span>
        <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-700">${escapeHtml(ex.type || '')}</span>
        <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-600">${escapeHtml(ex.points ?? '-')} pts</span>
        ${editing
            ? `<button id="saveBtn" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">💾 Salvar</button><button id="cancelBtn" class="rounded-xl bg-white px-4 py-2 text-sm ring-1 ring-gray-300">Cancelar</button>`
            : `<button id="editBtn" class="rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white">✏️ Editar</button><button id="delBtn" class="rounded-xl bg-white px-4 py-2 text-sm text-red-600 ring-1 ring-red-200">Excluir</button>`}
    </div>

    <div class="mt-4 space-y-4">
        <section class="rounded-[24px] bg-white p-6 shadow-sm ring-1 ring-gray-200">            <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">Roteiro da aula</h2>
            <div class="mt-2">${guideHtml()}</div>
            ${ex.instructions && !editing ? `<h2 class="mt-6 text-xs font-bold uppercase tracking-widest text-gray-400">Instruções de entrega</h2><div class="mt-2 whitespace-pre-line text-[15px] leading-7 text-gray-800">${escapeHtml(ex.instructions)}</div>` : ''}
            ${ex.description && !editing ? `<p class="mt-3 text-sm text-gray-500">${escapeHtml(ex.description)}</p>` : ''}
        </section>
        <div class="below-grid grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <section class="rounded-[24px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">Materiais de apoio (${files.length})</h2>
                <ul class="mt-3 space-y-2">${mats}</ul>
                ${opts ? `<h2 class="mt-6 text-xs font-bold uppercase tracking-widest text-gray-400">Alternativas</h2><ul class="mt-2 space-y-1">${opts}</ul>` : ''}
                ${editForm}
            </section>
        </div>
        <div class="space-y-4">
            <section class="rounded-[24px] bg-white p-5 text-sm shadow-sm ring-1 ring-gray-200">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">Ficha</h2>
                <dl class="mt-2 space-y-1.5">
                    <div class="flex justify-between"><dt class="text-gray-500">Tipo</dt><dd class="font-semibold">${escapeHtml(ex.type || '-')}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Pontos</dt><dd class="font-semibold">${escapeHtml(ex.points ?? '-')}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Envios</dt><dd class="font-semibold">${ex.submissions_count ?? 0}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Média</dt><dd class="font-semibold">${ex.average_score ?? '-'}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Arquivos exigidos</dt><dd class="font-semibold">mín ${ex.min_files ?? 1}${ex.max_files != null ? ' • máx ' + ex.max_files : ''}</dd></div>
                </dl>
            </section>
            <section class="rounded-[24px] bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">Usado em (vale em todos)</h2>
                <ul class="mt-2 space-y-1.5">${courses}</ul>
                <h2 class="mt-4 text-xs font-bold uppercase tracking-widest text-gray-400">Sessões</h2>
                <ul class="mt-2 space-y-1.5">${atts}</ul>
            </section>
        </div>
        </div>
    </div>`;

    const gt = document.getElementById('guideToggle');
    if (gt) gt.onclick = () => { guideHtml.open = !guideHtml.open; render(); };
    const fsBtn = document.getElementById('pdfExpand');
    if (fsBtn) fsBtn.onclick = () => {
        document.getElementById('wrap').classList.toggle('expanded-roteiro');
        render();
        document.getElementById('pdfWrap')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    const eb = document.getElementById('editBtn'); if (eb) eb.onclick = () => { editing = true; render(); };
    const cb = document.getElementById('cancelBtn'); if (cb) cb.onclick = () => { editing = false; render(); };
    document.querySelectorAll('[data-drop]').forEach(b => b.onclick = () => {
        const i = Number(b.dataset.drop);
        if (!dropIdx.includes(i)) dropIdx.push(i);
        b.closest('li').style.opacity = '0.4';
    });
    const fi = document.getElementById('f_files'); if (fi) fi.onchange = () => { newFiles = fi.files; };
    const sb = document.getElementById('saveBtn');
    if (sb) sb.onclick = save;
    const db = document.getElementById('delBtn');
    if (db) db.onclick = async () => {
        if (!confirm(`Excluir "${ex.title}" do banco? (some de todos os cursos/sessões e apaga envios)`)) return;
        const r = await fetch(`${apiBase}/class-exercises/${exId}`, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' } });
        if (r.ok) window.location.href = bankUrl; else alert('Erro ao excluir');
    };
}

async function save() {
    const msg = document.getElementById('emsg');
    const minV = document.getElementById('f_min').value, maxV = document.getElementById('f_max').value;
    const payload = {
        title: document.getElementById('f_title').value,
        points: document.getElementById('f_points').value === '' ? null : Number(document.getElementById('f_points').value),
        min_files: minV === '' ? 0 : Number(minV),
        max_files: maxV === '' ? null : Number(maxV),
        description: document.getElementById('f_desc').value,
        instructions: document.getElementById('f_instr').value,
        guide_text: document.getElementById('f_guide').value,
        user_id: uid,
    };
    const html = document.getElementById('f_html'); if (html) payload.custom_html = html.value;
    if (document.getElementById('f_refresh_pdf')?.checked) payload.refresh_guide_pdf = true;
    let r;
    if ((newFiles && newFiles.length) || dropIdx.length) {
        const fd = new FormData();
        Object.entries(payload).forEach(([k, v]) => { if (v !== null && v !== undefined) fd.append(k, v); });
        dropIdx.forEach(i => fd.append('drop_attachments[]', i));
        if (newFiles) for (const f of newFiles) fd.append('attachments[]', f);
        fd.append('_method', 'PUT');
        fd.append('user_id', uid);
        r = await fetch(`${apiBase}/class-exercises/${exId}`, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' }, body: fd });
    } else {
        r = await fetch(`${apiBase}/class-exercises/${exId}`, { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' }, body: JSON.stringify(payload) });
    }
    if (r.ok) { editing = false; load(); }
    else { const e = await r.json().catch(() => null); if (msg) msg.textContent = e?.message || `Erro ${r.status}`; }
}
load();
</script>
@endsection
