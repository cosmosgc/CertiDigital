{{--
    Student self-service: request to join a course class.
    Renders the list of available classes plus the request/cancel actions.
    Safe to include on more than one page (ids are unique per page).
--}}
<section id="courseClassRequests" class="rounded-[28px] bg-white p-6 ring-1 ring-gray-200">
  <div class="flex items-center justify-between gap-2">
    <h2 class="text-xl font-semibold">{{ __('Matricular-se em uma turma') }}</h2>
    <button id="refreshClasses" class="rounded-xl border border-gray-200 px-3 py-1.5 text-sm">{{ __('Atualizar') }}</button>
  </div>
  <p class="mt-1 text-sm text-gray-500">{{ __('Escolha uma turma e envie o pedido. O administrador aprova e você é matriculado (matrícula criada automaticamente, se necessário).') }}</p>
  <div id="availableClasses" class="mt-4 grid gap-3 md:grid-cols-2"></div>
</section>
<script>
(function () {
  const availUrl = @json(route('api.course-class-requests.available'));
  const reqStoreUrl = @json(route('api.course-class-requests.store'));
  const reqCancelBase = @json(url('/api/course-class-requests'));
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const list = document.getElementById('availableClasses');
  if (!list) return;

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function classCard(c) {
    let action;
    if (c.enrolled) action = `<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">{{ __('Matriculado') }}</span>`;
    else if (c.request_status === 'pending') action = `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">{{ __('Pedido pendente') }}</span> <button data-cancel="${c.request_id}" class="ml-1 rounded-lg bg-gray-100 px-3 py-1 text-xs">{{ __('Cancelar') }}</button>`;
    else if (c.request_status === 'approved') action = `<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">{{ __('Aprovado') }}</span>`;
    else action = `<button data-request="${c.id}" class="rounded-xl bg-sky-600 px-3 py-1.5 text-white text-sm">{{ __('Solicitar matrícula') }}</button>`;
    return `<div class="rounded-2xl bg-gray-50 p-4 ring-1 ring-gray-200"><p class="text-xs uppercase text-gray-400">${esc(c.course_title || '')}</p><p class="font-semibold">${esc(c.name)}</p><p class="text-xs text-gray-500 mt-0.5">${esc(c.instructor || '')}</p><div class="mt-3">${action}</div></div>`;
  }

  async function loadAvailable() {
    const r = await fetch(availUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const j = await r.json().catch(() => ({}));
    list.innerHTML = (j.data || []).map(classCard).join('') || '<p class="text-gray-500">{{ __('Nenhuma turma disponível.') }}</p>';
  }

  list.addEventListener('click', async e => {
    const req = e.target.closest('[data-request]');
    const cancel = e.target.closest('[data-cancel]');
    if (req) {
      const r = await fetch(reqStoreUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, body: JSON.stringify({ course_class_id: Number(req.dataset.request) }) });
      const j = await r.json().catch(() => ({}));
      if (!r.ok) alert(j.message || '{{ __('Erro') }}');
      loadAvailable();
    }
    if (cancel) {
      await fetch(`${reqCancelBase}/${cancel.dataset.cancel}`, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
      loadAvailable();
    }
  });

  const refresh = document.getElementById('refreshClasses');
  if (refresh) refresh.onclick = loadAvailable;

  loadAvailable();
})();
</script>
