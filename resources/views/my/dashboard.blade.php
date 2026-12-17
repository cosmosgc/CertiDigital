@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-6 sm:px-6 lg:px-8">
  <div class="space-y-6">
    <section class="rounded-[28px] bg-gradient-to-r from-sky-700 to-indigo-700 px-6 py-8 text-white shadow-xl">
      <p class="text-xs uppercase tracking-[0.25em] text-sky-100">{{ __('Portal do aluno') }}</p>
      <h1 class="mt-2 text-3xl font-semibold">{{ __('Minhas turmas e exercícios') }}</h1>
      <p id="meLine" class="mt-2 text-sm text-sky-100/90"></p>
      <div class="mt-4 flex gap-2">
        <a href="{{ route('my.claim') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-sky-800">{{ __('Vincular minha matrícula') }}</a>
        <button id="refresh" class="rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm">{{ __('Atualizar') }}</button>
      </div>
    </section>
    <section class="grid gap-4 md:grid-cols-3">
      <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200"><p class="text-xs uppercase text-gray-400">{{ __('Turmas') }}</p><p id="cCount" class="text-3xl font-semibold">0</p></div>
      <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200"><p class="text-xs uppercase text-gray-400">{{ __('Média exercícios') }}</p><p id="avgScore" class="text-3xl font-semibold">-</p></div>
      <div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200"><p class="text-xs uppercase text-gray-400">{{ __('Pendências') }}</p><p class="text-sm text-gray-500 mt-2">{{ __('Abra a turma para ver o progresso por sessão.') }}</p></div>
    </section>
    <section id="classes" class="grid gap-4 md:grid-cols-2"></section>
    <section class="rounded-[28px] bg-white p-6 ring-1 ring-gray-200">
      <h2 class="text-xl font-semibold">{{ __('Histórico de notas') }}</h2>
      <div id="grades" class="mt-4 space-y-2 text-sm"></div>
    </section>
    @include('my.partials.course-class-requests')
  </div>
</div>
<script>
const myExTpl=@json(route('my.exercises.show', ['exercise' => '__ID__']));
function myExUrl(id){ return id ? myExTpl.replace('__ID__', id) : '#'; }
async function load(){ const r=await fetch(`{{ route('api.my.enrollments') }}`,{headers:{Accept:'application/json'}});
  if(r.status===403){ document.getElementById('meLine').textContent='Nenhuma matrícula vinculada. Use "Vincular minha matrícula".'; return; }
  const j=await r.json(); const enr=j.student.enrollments||[];
  document.getElementById('meLine').textContent=j.student.full_name+' • '+j.student.email;
  document.getElementById('cCount').textContent=enr.length;
  const clsUrl=id=>`{{ url('/my/classes') }}/${id}`;
  document.getElementById('classes').innerHTML=enr.map(e=>{ const atts=e.course_class?.attendances||[]; const fin=atts.map(a=>(j.finished_by_attendance||{})[a.id]||0); const tot=atts.reduce((s,a)=>s+((a.attendance_exercises||[]).length),0); const done=fin.reduce((s,v)=>s+v,0);
    return `<div class="rounded-2xl bg-white p-5 ring-1 ring-gray-200"><p class="text-xs text-gray-400">${e.course?.title||''}</p><p class="text-lg font-semibold">${e.course_class?.name||''}</p><p class="text-sm text-gray-500 mt-1">${done}/${tot} exercícios concluídos • ${e.progress_hours||0}h • nota ${e.grade??'-'}</p><a href="${clsUrl(e.course_class_id)}" class="mt-3 inline-block rounded-xl bg-sky-600 px-4 py-2 text-sm text-white">Abrir</a></div>`; }).join('')||'<p class="text-gray-500">Sem matrículas.</p>';
  const g=await (await fetch(`{{ route('api.my.grades') }}`,{headers:{Accept:'application/json'}})).json();
  document.getElementById('avgScore').textContent=g.average_score??'-';
  document.getElementById('grades').innerHTML=(g.submissions?.data||[]).map(s=>`<div class="flex justify-between rounded-xl bg-gray-50 px-4 py-2"><span><a class="text-sky-700 underline" href="${myExUrl(s.exercise?.id)}">${s.exercise?.title}</a> • ${s.attendance?.course_class?.name||''}</span><span class="font-semibold">${s.score??'-'} (${s.status})</span></div>`).join('')||'<p class="text-gray-500">Sem envios.</p>'; }
document.getElementById('refresh').onclick=load; load();
</script>
@endsection
