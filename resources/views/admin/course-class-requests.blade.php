@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-6 sm:px-6 lg:px-8">
  <h1 class="text-2xl font-semibold">{{ __('Pedidos de matrícula em turmas') }}</h1>
  <p class="text-sm text-gray-500">{{ __('Aprove ou rejeite pedidos de usuários para entrar em uma turma. Ao aprovar, o aluno é matriculado (criado a partir do usuário, se ainda não existir).') }}</p>

  <div class="mt-4 flex flex-wrap gap-2">
    <input id="fSearch" type="text" placeholder="{{ __('Buscar por usuário, aluno ou turma') }}" class="rounded-xl border-gray-300 w-72">
    <select id="fStatus" class="rounded-xl border-gray-300">
      <option value="">{{ __('Todos') }}</option>
      <option value="pending" selected>{{ __('Pendentes') }}</option>
      <option value="approved">{{ __('Aprovados') }}</option>
      <option value="rejected">{{ __('Rejeitados') }}</option>
    </select>
    <button id="btnF" class="rounded-xl bg-indigo-600 px-4 py-2 text-white text-sm">{{ __('Filtrar') }}</button>
  </div>
  <div id="reqs" class="mt-4 space-y-2"></div>
</div>
<script>
const token = document.querySelector('meta[name="csrf-token"]').content;
const uid = @json(auth()->id());

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function statusBadge(status) {
  const map = {
    pending: 'background:#fef3c7;color:#92400e',
    approved: 'background:#d1fae5;color:#065f46',
    rejected: 'background:#fee2e2;color:#991b1b'
  };
  return `<span style="${map[status] || 'background:#e5e7eb;color:#374151'}" class="rounded-full px-2 py-0.5 text-xs font-medium">${escapeHtml(status)}</span>`;
}

async function load() {
  const status = document.getElementById('fStatus').value;
  const q = document.getElementById('fSearch').value.trim();
  const params = new URLSearchParams();
  if (status) params.set('status', status);
  if (q) params.set('search', q);

  const r = await fetch(`{{ route('api.course-class-requests.index') }}?${params.toString()}`, { headers: { Accept: 'application/json' } });
  const j = await r.json();

  document.getElementById('reqs').innerHTML = (j.data || []).map(q => {
    const cls = q.course_class || {};
    const course = cls.course || {};
    const who = q.user ? `${q.user.name} (${q.user.email})` : '—';
    const studentLine = q.student
      ? `Aluno: ${q.student.full_name} #${q.student.id}`
      : `<span class="text-amber-700">{{ __('Sem aluno — será criado ao aprovar') }}</span>`;
    return `
      <div class="rounded-xl bg-white p-4 ring-1 ring-gray-200">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="font-medium">#${q.id} • ${escapeHtml(course.title || '')} → <b>${escapeHtml(cls.name || '')}</b> ${statusBadge(q.status)}</p>
            <p class="text-sm text-gray-600">${escapeHtml(who)}</p>
            <p class="text-xs text-gray-500">${studentLine}${q.note ? ' • obs: ' + escapeHtml(q.note) : ''}</p>
          </div>
          <div class="flex gap-2">
            ${q.status === 'pending' ? `<button data-ok="${q.id}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-white text-sm">Aprovar</button><button data-no="${q.id}" class="rounded-lg bg-red-100 px-3 py-1.5 text-red-700 text-sm">Rejeitar</button>` : ''}
          </div>
        </div>
      </div>`;
  }).join('') || '<p class="text-gray-500">Nada aqui.</p>';
}

document.getElementById('btnF').onclick = load;
document.getElementById('fSearch').addEventListener('keydown', e => { if (e.key === 'Enter') load(); });

document.getElementById('reqs').addEventListener('click', async e => {
  const ok = e.target.closest('[data-ok]');
  const no = e.target.closest('[data-no]');
  const id = ok?.dataset.ok || no?.dataset.no;
  if (!id) return;
  const action = ok ? 'approve' : 'reject';
  await fetch(`{{ url('/api/course-class-requests') }}/${id}/review`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': uid, Accept: 'application/json' },
    body: JSON.stringify({ action, reviewed_by: uid })
  });
  load();
});

load();
</script>
@endsection
