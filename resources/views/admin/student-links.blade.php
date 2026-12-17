@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-6 sm:px-6 lg:px-8">
  <h1 class="text-2xl font-semibold">{{ __('Pedidos de vínculo aluno ↔ usuário') }}</h1>
  <p class="text-sm text-gray-500">{{ __('Aprove ou rejeite auto-cadastros. Também vincule manualmente abaixo.') }}</p>

  <div class="mt-4 flex flex-wrap gap-2">
    <input id="fSearch" type="text" placeholder="{{ __('Buscar por nome, e-mail ou documento') }}" class="rounded-xl border-gray-300 w-72">
    <select id="fStatus" class="rounded-xl border-gray-300">
      <option value="">{{ __('Todos') }}</option>
      <option value="pending" selected>{{ __('Pendentes') }}</option>
      <option value="approved">{{ __('Aprovados') }}</option>
      <option value="rejected">{{ __('Rejeitados') }}</option>
    </select>
    <button id="btnF" class="rounded-xl bg-indigo-600 px-4 py-2 text-white text-sm">{{ __('Filtrar') }}</button>
  </div>
  <div id="reqs" class="mt-4 space-y-2"></div>

  <div class="mt-8 rounded-2xl bg-white p-5 ring-1 ring-gray-200">
    <h2 class="font-semibold">{{ __('Vínculo manual') }}</h2>
    <p class="text-xs text-gray-500 mt-1">{{ __('Busque o usuário e o aluno por nome, e-mail ou documento — não é preciso saber os IDs.') }}</p>

    <div class="mt-3 grid gap-4 sm:grid-cols-2">
      <div class="relative">
        <label class="block text-sm font-medium text-gray-700">{{ __('Usuário') }}</label>
        <input id="mUserSearch" type="text" autocomplete="off"
               placeholder="{{ __('Buscar usuário por nome ou e-mail') }}"
               class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">
        <input id="mUser" type="hidden">
        <div id="mUserResults" class="hidden absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-gray-200 bg-white shadow-lg"></div>
        <p id="mUserPicked" class="mt-1 text-xs text-emerald-700"></p>
      </div>

      <div class="relative">
        <label class="block text-sm font-medium text-gray-700">{{ __('Aluno') }}</label>
        <input id="mStudentSearch" type="text" autocomplete="off"
               placeholder="{{ __('Buscar aluno por nome, e-mail ou documento') }}"
               class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">
        <input id="mStudent" type="hidden">
        <div id="mStudentResults" class="hidden absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-gray-200 bg-white shadow-lg"></div>
        <p id="mStudentPicked" class="mt-1 text-xs text-emerald-700"></p>
      </div>
    </div>

    <div class="mt-3 flex gap-2">
      <button id="btnLink" class="rounded-xl bg-emerald-600 px-4 py-2 text-white text-sm">{{ __('Vincular') }}</button>
      <button id="btnClear" class="rounded-xl bg-white px-4 py-2 text-gray-700 text-sm ring-1 ring-gray-300">{{ __('Limpar') }}</button>
    </div>
  </div>
</div>
<script>
const token = document.querySelector('meta[name="csrf-token"]').content;
const uid = @json(auth()->id());

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function debounce(fn, ms = 250) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

/* ------------------------------------------------------------------ */
/* Link requests list (with search + status filter)                    */
/* ------------------------------------------------------------------ */
async function load() {
  const status = document.getElementById('fStatus').value;
  const q = document.getElementById('fSearch').value.trim();
  const params = new URLSearchParams();
  if (status) params.set('status', status);
  if (q) params.set('search', q);

  const r = await fetch(`{{ route('api.student-link-requests.index') }}?${params.toString()}`, { headers: { Accept: 'application/json' } });
  const j = await r.json();
  document.getElementById('reqs').innerHTML = (j.data || []).map(q => `
    <div class="rounded-xl bg-white p-4 ring-1 ring-gray-200 flex justify-between items-center">
      <div>
        <p class="font-medium">#${q.id} • ${escapeHtml(q.user?.name)} (${escapeHtml(q.user?.email)}) → ${escapeHtml(q.student?.full_name)} (${escapeHtml(q.student?.document_id || '-')})</p>
        <p class="text-xs text-gray-500">${escapeHtml(q.status)} • doc informado: ${escapeHtml(q.document_id_input || '-')}</p>
      </div>
      <div class="flex gap-2">${q.status === 'pending' ? `<button data-ok="${q.id}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-white text-sm">Aprovar</button><button data-no="${q.id}" class="rounded-lg bg-red-100 px-3 py-1.5 text-red-700 text-sm">Rejeitar</button>` : ''}</div>
    </div>`).join('') || '<p class="text-gray-500">Nada aqui.</p>';
}

document.getElementById('btnF').onclick = load;
document.getElementById('fSearch').addEventListener('keydown', e => { if (e.key === 'Enter') load(); });

document.getElementById('reqs').addEventListener('click', async e => {
  const ok = e.target.closest('[data-ok]');
  const no = e.target.closest('[data-no]');
  const id = ok?.dataset.ok || no?.dataset.no;
  if (!id) return;
  await fetch(`{{ url('/api/student-link-requests') }}/${id}/review`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' },
    body: JSON.stringify({ action: ok ? 'approve' : 'reject', user_id: uid })
  });
  load();
});

/* ------------------------------------------------------------------ */
/* Manual link — searchable user + student pickers                     */
/* ------------------------------------------------------------------ */
function wirePicker({ searchId, resultsId, hiddenId, pickedId, url, label, value }) {
  const input = document.getElementById(searchId);
  const results = document.getElementById(resultsId);
  const hidden = document.getElementById(hiddenId);
  const picked = document.getElementById(pickedId);
  let items = [];

  const close = () => { results.classList.add('hidden'); results.innerHTML = ''; };
  const open = () => results.classList.remove('hidden');

  async function run() {
    const res = await fetch(url(input.value.trim()), { headers: { Accept: 'application/json' } });
    const data = await res.json();
    items = (data.data || data || []).slice(0, 20);

    if (!items.length) {
      results.innerHTML = `<div class="px-3 py-2 text-sm text-gray-500">{{ __('Nenhum resultado.') }}</div>`;
      open();
      return;
    }

    results.innerHTML = items.map(item => `
      <button type="button" data-id="${item.id}" class="block w-full px-3 py-2 text-left text-sm hover:bg-gray-50">${escapeHtml(label(item))}</button>`).join('');
    open();
  }

  input.addEventListener('input', debounce(() => { hidden.value = ''; picked.textContent = ''; run(); }));
  input.addEventListener('focus', run);

  results.addEventListener('click', e => {
    const btn = e.target.closest('button[data-id]');
    if (!btn) return;
    const item = items.find(i => String(i.id) === btn.dataset.id);
    hidden.value = btn.dataset.id;
    input.value = item ? value(item) : btn.textContent.trim();
    picked.textContent = item ? '✓ ' + label(item) : '';
    close();
  });

  document.addEventListener('click', e => {
    if (!results.contains(e.target) && e.target !== input) close();
  });
}

wirePicker({
  searchId: 'mUserSearch',
  resultsId: 'mUserResults',
  hiddenId: 'mUser',
  pickedId: 'mUserPicked',
  url: q => `{{ route('api.admin.users') }}?` + new URLSearchParams(q ? { q } : {}).toString(),
  label: u => `${u.name} (${u.email})`,
  value: u => u.name,
});

wirePicker({
  searchId: 'mStudentSearch',
  resultsId: 'mStudentResults',
  hiddenId: 'mStudent',
  pickedId: 'mStudentPicked',
  url: q => `{{ route('api.students.index') }}?per_page=10&` + new URLSearchParams(q ? { search: q } : {}).toString(),
  label: s => `${s.full_name} (${s.document_id || s.email || '-'})`,
  value: s => s.full_name,
});

document.getElementById('btnLink').onclick = async () => {
  const userId = Number(document.getElementById('mUser').value);
  const studentId = Number(document.getElementById('mStudent').value);

  if (!userId || !studentId) {
    alert(@json(__('Selecione um usuário e um aluno na busca.')));
    return;
  }

  const r = await fetch('{{ route('api.student-links.manual-link') }}', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' },
    body: JSON.stringify({ user_id: userId, student_id: studentId })
  });
  alert(r.ok ? @json(__('Vinculado!')) : ((await r.json()).message || @json(__('Erro'))));
  if (r.ok) resetPickers();
};

document.getElementById('btnClear').onclick = resetPickers;

function resetPickers() {
  ['mUser', 'mStudent'].forEach(id => document.getElementById(id).value = '');
  ['mUserSearch', 'mStudentSearch'].forEach(id => document.getElementById(id).value = '');
  ['mUserPicked', 'mStudentPicked'].forEach(id => document.getElementById(id).textContent = '');
}

load();
</script>
@endsection
