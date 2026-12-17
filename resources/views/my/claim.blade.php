@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto py-6 sm:px-6 lg:px-8">
  <div class="rounded-[28px] bg-white p-6 ring-1 ring-gray-200">
    <h1 class="text-2xl font-semibold">{{ __('Vincular minha matrícula') }}</h1>
    <p class="text-sm text-gray-500 mt-1">{{ __('Informe seu documento (e data de nascimento, se souber). Se o e-mail for igual ao da secretaria, o vínculo é automático; senão vai para aprovação do admin.') }}</p>
    <div id="status" class="mt-4 text-sm"></div>
    <form id="claimForm" class="mt-4 space-y-3">
      <div><label class="text-sm font-medium">{{ __('Documento') }} *</label><input name="document_id" required class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
      <div><label class="text-sm font-medium">{{ __('Data de nascimento') }}</label><input type="date" name="birth_date" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
      <button class="rounded-xl bg-sky-600 px-4 py-2 text-white">{{ __('Solicitar vínculo') }}</button>
    </form>
  </div>
</div>
<script>
const token=document.querySelector('meta[name="csrf-token"]').content;
async function status(){ const r=await fetch(`{{ route('api.student-links.my-status') }}`,{headers:{Accept:'application/json'}}); const j=await r.json();
  document.getElementById('status').innerHTML=(j.student?`<div class="rounded-xl bg-emerald-50 p-3 text-emerald-800">Vinculado a: <b>${j.student.full_name}</b> (${j.student.email})</div>`:'<div class="rounded-xl bg-amber-50 p-3">Nenhum vínculo ainda.</div>')+((j.requests||[]).map(q=>`<div class="mt-2 text-xs">Pedido #${q.id} • aluno #${q.student_id} • ${q.status}</div>`).join('')); }
document.getElementById('claimForm').addEventListener('submit', async e=>{ e.preventDefault(); const fd=new FormData(e.target);
  const r=await fetch(`{{ route('api.student-links.claim') }}`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,Accept:'application/json'},body:JSON.stringify({document_id:fd.get('document_id'),birth_date:fd.get('birth_date')||null})});
  const j=await r.json(); if(!r.ok){ alert(j.message||'Erro'); return; }
  alert(j.status==='approved'?'Vínculo aprovado automaticamente!':'Pedido enviado para aprovação.'); status(); });
status();
</script>
@endsection
