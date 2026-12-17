@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Administração') }}</p>
            <h2 class="text-2xl font-semibold text-slate-900">{{ __('Usuários e papéis') }}</h2>
            <p class="text-sm text-slate-500">{{ __('Busque, promova a admin/instructor/student, crie papéis e remova contas.') }}</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-900 hover:text-white">
            {{ __('← Voltar ao painel admin') }}
        </a>
    </div>

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="search" class="text-sm font-medium text-slate-700">{{ __('Buscar por nome ou e-mail') }}</label>
                <input id="search" type="text" placeholder="ex: maria@escola.com"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
            </div>
            <button id="searchBtn" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">{{ __('Buscar') }}</button>
        </div>

        <div class="mt-4 flex flex-col gap-3 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="newRole" class="text-sm font-medium text-slate-700">{{ __('Criar novo papel (ex: secretaria, financeiro)') }}</label>
                <input id="newRole" type="text" placeholder="somente minúsculas, sem espaços"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
            </div>
            <button id="createRoleBtn" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-900 hover:text-white">{{ __('Criar papel') }}</button>
        </div>

        <div class="mt-2 flex flex-wrap gap-2 text-xs text-slate-500">
            <span>{{ __('Papéis existentes:') }}</span>
            @foreach ($roles as $role)
                <span class="rounded-full bg-slate-100 px-3 py-1 font-medium ring-1 ring-slate-200">{{ $role->name }}</span>
            @endforeach
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto" id="usersTable">
                <thead>
                    <tr class="text-left text-sm text-slate-500">
                        <th class="p-2">{{ __('ID') }}</th>
                        <th class="p-2">{{ __('Nome / E-mail') }}</th>
                        <th class="p-2">{{ __('Papéis') }}</th>
                        <th class="p-2">{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="mt-4 flex items-center justify-between text-sm">
            <button id="prevPage" class="rounded-xl border px-4 py-2 font-medium hover:bg-slate-100">{{ __('← Anterior') }}</button>
            <span id="pageInfo" class="text-slate-500"></span>
            <button id="nextPage" class="rounded-xl border px-4 py-2 font-medium hover:bg-slate-100">{{ __('Próxima →') }}</button>
        </div>
    </div>
</div>

<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const currentUserId = @json(auth()->id());
const allRoles = @json($roles->pluck('name'));
const tbody = document.querySelector('#usersTable tbody');
const searchInput = document.querySelector('#search');
let currentPage = 1;

async function fetchUsers(page = 1) {
    const q = encodeURIComponent(searchInput.value.trim());
    const res = await fetch(`{{ route('api.admin.users') }}?page=${page}&q=${q}`, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-User-Id': currentUserId },
    });
    const data = await res.json();
    renderUsers(data.data || []);
    currentPage = data.current_page || 1;
    document.querySelector('#pageInfo').textContent = `Página ${data.current_page || 1} de ${data.last_page || 1} — ${data.total || 0} usuários`;
    document.querySelector('#prevPage').disabled = !data.prev_page_url;
    document.querySelector('#nextPage').disabled = !data.next_page_url;
}

function renderUsers(list) {
    tbody.innerHTML = '';
    (list || []).forEach(u => {
        const tr = document.createElement('tr');
        tr.className = 'border-t text-sm align-top';
        const userRoles = (u.roles || []).map(r => r.name);
        const isSelf = String(u.id) === String(currentUserId);
        const boxes = allRoles.map(r => `
            <label class="mr-3 inline-flex items-center gap-1.5">
                <input type="checkbox" data-role="${r}" ${userRoles.includes(r) ? 'checked' : ''} ${isSelf && r === 'admin' ? 'disabled' : ''} class="h-4 w-4 rounded" />
                <span>${r}</span>
            </label>`).join('');
        tr.innerHTML = `
            <td class="p-2 font-mono text-slate-500">${u.id}</td>
            <td class="p-2"><p class="font-semibold">${u.name}</p><p class="text-slate-500">${u.email}</p></td>
            <td class="p-2"><div class="flex flex-wrap gap-1">${boxes}</div></td>
            <td class="p-2 whitespace-nowrap">
                <button data-act="save" data-id="${u.id}" class="rounded-lg bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-500">{{ __('Salvar papéis') }}</button>
                ${isSelf ? `<span class="ml-2 text-xs text-slate-400">{{ __('você') }}</span>`
                    : `<button data-act="del" data-id="${u.id}" class="ml-2 rounded-lg border border-rose-300 px-3 py-1.5 font-semibold text-rose-600 hover:bg-rose-50">{{ __('Excluir') }}</button>`}
            </td>`;
        tbody.appendChild(tr);
    });
}

tbody.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-act]');
    if (!btn) return;
    const id = btn.dataset.id;
    const tr = btn.closest('tr');

    if (btn.dataset.act === 'save') {
        const roles = [...tr.querySelectorAll('input[type="checkbox"]:checked')].map(c => c.dataset.role);
        // disabled checked boxes (own admin) must be preserved
        tr.querySelectorAll('input[type="checkbox"]:disabled:checked').forEach(c => {
            if (!roles.includes(c.dataset.role)) roles.push(c.dataset.role);
        });
        const res = await fetch(`/api/admin/users/${id}/roles`, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-User-Id': currentUserId },
            body: JSON.stringify({ roles }),
        });
        if (res.ok) { fetchUsers(currentPage); } else {
            const err = await res.json().catch(() => ({}));
            alert(err.message || '{{ __('Falha ao salvar papéis') }}');
        }
    }

    if (btn.dataset.act === 'del') {
        if (!confirm('{{ __('Excluir este usuário?') }}')) return;
        const res = await fetch(`/api/admin/users/${id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-User-Id': currentUserId },
        });
        if (res.ok) { fetchUsers(currentPage); } else {
            const err = await res.json().catch(() => ({}));
            alert(err.message || '{{ __('Falha ao excluir') }}');
        }
    }
});

document.querySelector('#searchBtn').addEventListener('click', () => fetchUsers(1));
searchInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') fetchUsers(1); });
document.querySelector('#prevPage').addEventListener('click', () => { if (currentPage > 1) fetchUsers(currentPage - 1); });
document.querySelector('#nextPage').addEventListener('click', () => fetchUsers(currentPage + 1));

document.querySelector('#createRoleBtn').addEventListener('click', async () => {
    const name = document.querySelector('#newRole').value.trim().toLowerCase();
    if (!name) return;
    const res = await fetch(`{{ route('api.admin.roles.store') }}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-User-Id': currentUserId },
        body: JSON.stringify({ name }),
    });
    if (res.ok) { location.reload(); } else {
        const err = await res.json().catch(() => ({}));
        alert(err.message || JSON.stringify(err.errors || err) || '{{ __('Falha ao criar papel') }}');
    }
});

fetchUsers(1);
</script>
@endsection
