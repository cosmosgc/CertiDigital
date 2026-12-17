@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-6 sm:px-6 lg:px-8">
  <a href="{{ route('my.dashboard') }}" class="text-sm text-sky-600">{{ __('← Voltar') }}</a>
  <h1 class="mt-2 text-3xl font-semibold">{{ $courseClass->name }}</h1>
  <p class="text-gray-500">{{ $courseClass->course?->title }}</p>
  <div id="atts" class="mt-6 grid gap-4 md:grid-cols-2"></div>
</div>
<script>
async function load(){ const r=await fetch(`{{ route('api.my.enrollments') }}`,{headers:{Accept:'application/json'}}); const j=await r.json();
  const enr=(j.student.enrollments||[]).find(e=>String(e.course_class_id)===String(@json($courseClass->id)));
  const atts=enr?.course_class?.attendances||[];
  const totals=(j.effective_total_by_attendance||{});
  document.getElementById('atts').innerHTML=atts.map(a=>{ const total=(totals[a.id] ?? (a.attendance_exercises||[]).length); const done=Math.min((j.finished_by_attendance||{})[a.id]||0, total); const pct=total?Math.round(done/total*100):0;
    return `<div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200"><p class="font-semibold">${a.name}</p><p class="text-sm text-gray-500">${(a.attendance_date||'').slice(0,10)} • ${total} exercícios</p><div class="mt-2 h-2 rounded-full bg-gray-200"><div class="h-full rounded-full bg-sky-500" style="width:${pct}%"></div></div><p class="text-xs mt-1">${done}/${total} (${pct}%)</p><a href="{{ url('/my/classes/'.$courseClass->id.'/attendances') }}/${a.id}/exercises" class="mt-3 inline-block rounded-xl bg-sky-600 px-4 py-2 text-sm text-white">${total?'Continuar exercícios':'Ver sessão'}</a></div>`; }).join('')||'<p>Nenhuma sessão.</p>'; }
load();
</script>
@endsection
