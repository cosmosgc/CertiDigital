@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
  <div class="space-y-6">
    <section class="rounded-[28px] bg-gradient-to-r from-violet-700 via-purple-700 to-fuchsia-700 px-6 py-8 text-white shadow-xl">
      <p class="text-xs font-semibold uppercase tracking-[0.25em] text-purple-100">{{ __('Banco de exercícios') }}</p>
      <h1 class="mt-2 text-3xl font-semibold">{{ __('Exercícios reutilizáveis') }}</h1>
      <p class="mt-2 text-sm text-purple-100/90">{{ __('Crie uma vez e anexe a várias sessões de presença. Tipos: múltipla escolha, texto aberto, envio de arquivo e HTML/JS personalizado.') }}</p>
    </section>

    <section class="rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
      <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex gap-2">
          <input id="searchInput" class="rounded-xl border-gray-300 shadow-sm" placeholder="{{ __('Buscar...') }}">
          <select id="typeFilter" class="rounded-xl border-gray-300 shadow-sm">
            <option value="">{{ __('Todos os tipos') }}</option>
            <option value="multiple_choice">{{ __('Múltipla escolha') }}</option>
            <option value="open_text">{{ __('Texto aberto') }}</option>
            <option value="file_upload">{{ __('Envio de arquivo') }}</option>
            <option value="custom_html">{{ __('HTML/JS') }}</option>
          </select>
          <button id="searchBtn" class="rounded-xl bg-purple-600 px-4 py-2 text-white text-sm">{{ __('Buscar') }}</button>
        </div>
        <button id="newBtn" class="rounded-xl bg-emerald-600 px-4 py-2 text-white text-sm font-semibold">{{ __('+ Novo exercício') }}</button>
      </div>
      <div id="list" class="mt-6 grid gap-4 md:grid-cols-2"></div>
    </section>

    <section id="formSection" class="hidden rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
      <h2 id="formTitle" class="text-xl font-semibold">{{ __('Novo exercício') }}</h2>
      <form id="exForm" class="mt-4 grid gap-4 lg:grid-cols-2">
        <input type="hidden" name="id">
        <div class="lg:col-span-2"><label class="text-sm font-medium">{{ __('Título') }} *</label><input name="title" required class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
        <div><label class="text-sm font-medium">{{ __('Tipo') }} *</label>
          <select name="type" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">
            <option value="multiple_choice">{{ __('Múltipla escolha (auto)') }}</option>
            <option value="open_text">{{ __('Texto aberto (manual)') }}</option>
            <option value="file_upload">{{ __('Download + envio de arquivo') }}</option>
            <option value="custom_html">{{ __('HTML/JS personalizado') }}</option>
          </select>
        </div>
        <div><label class="text-sm font-medium">{{ __('Pontos') }}</label><input type="number" step="0.5" min="0" name="points" value="10" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
        <div class="grid grid-cols-2 gap-2">
          <div><label class="text-sm font-medium">{{ __('Mín. arquivos') }}</label><input type="number" min="0" max="100" name="min_files" value="1" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
          <div><label class="text-sm font-medium">{{ __('Máx. (vazio = ∞)') }}</label><input type="number" min="1" max="100" name="max_files" placeholder="∞" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></div>
        </div>
        <div class="lg:col-span-2"><label class="text-sm font-medium">{{ __('Descrição') }}</label><textarea name="description" rows="2" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></textarea></div>
        <div class="lg:col-span-2"><label class="text-sm font-medium">{{ __('Instruções ao aluno') }}</label><textarea name="instructions" rows="3" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></textarea></div>
        <div class="lg:col-span-2"><label class="text-sm font-medium">{{ __('Arquivos de apoio (download, pode anexar vários)') }}</label><input type="file" name="attachments" multiple class="mt-1 block w-full text-sm"><p class="text-xs text-gray-500">{{ __('Opcional: PDFs/enunciados que o aluno baixa antes de responder. Ao editar, novos arquivos são acrescentados aos existentes.') }}</p></div>
        <div class="lg:col-span-2" id="optionsWrap"><label class="text-sm font-medium">{{ __('Alternativas (marque a(s) correta(s))') }}</label><div id="optionsList" class="mt-2 space-y-2"></div><button type="button" id="addOption" class="mt-2 rounded-xl bg-gray-100 px-3 py-1.5 text-sm ring-1 ring-gray-300">{{ __('+ alternativa') }}</button></div>
        <div class="lg:col-span-2 hidden" id="customWrap"><label class="text-sm font-medium">{{ __('HTML/JS do exercício') }}</label>
          <textarea name="custom_html" rows="8" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm font-mono text-xs" placeholder="<h3>...</h3><script>fetch(.../exercise-submissions,{method:'POST',body:JSON.stringify({class_exercise_id:ID,result_payload:{...},result_score:8})})</script>"></textarea>
          <p class="text-xs text-gray-500 mt-1">{{ __('Use fetch POST para /api/attendances/{attendance}/exercise-submissions com class_exercise_id + result_payload/result_score para concluir via API.') }}</p>
        </div>
        <div class="lg:col-span-2 flex gap-2">
          <button class="rounded-xl bg-purple-600 px-4 py-2 text-white">{{ __('Salvar') }}</button>
          <button type="button" id="cancelBtn" class="rounded-xl bg-white px-4 py-2 ring-1 ring-gray-300">{{ __('Cancelar') }}</button>
        </div>
      </form>
    </section>
  </div>
</div>
<script>
const token=document.querySelector('meta[name="csrf-token"]').content, uid=@json(auth()->id());
const apiBase=@json(url('/api'));
const exPageTpl=@json(route('exercises.show', ['classExercise' => '__ID__']));
const list=document.getElementById('list'), formSection=document.getElementById('formSection'), exForm=document.getElementById('exForm');
const typeSel=exForm.type, optionsWrap=document.getElementById('optionsWrap'), customWrap=document.getElementById('customWrap'), optionsList=document.getElementById('optionsList');
function syncType(){ optionsWrap.classList.toggle('hidden', typeSel.value!=='multiple_choice'); customWrap.classList.toggle('hidden', typeSel.value!=='custom_html'); }
typeSel.addEventListener('change',syncType); syncType();
function optRow(v='',c=false){ const d=document.createElement('div'); d.className='flex gap-2 items-center'; d.innerHTML=`<input class="opt-check h-5 w-5" type="checkbox" ${c?'checked':''}><input class="opt-text flex-1 rounded-xl border-gray-300 shadow-sm" value="${v.replaceAll('"','&quot;')}"><button type="button" class="opt-del text-red-500">✕</button>`; d.querySelector('.opt-del').onclick=()=>d.remove(); return d; }
document.getElementById('addOption').onclick=()=>optionsList.appendChild(optRow());
async function load(){ const s=document.getElementById('searchInput').value, t=document.getElementById('typeFilter').value;
  let r;
  try {
    r=await fetch(`${apiBase}/class-exercises?search=${encodeURIComponent(s)}&type=${encodeURIComponent(t)}`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':uid}});
  } catch(e){ list.innerHTML='<p class="text-red-500">Falha de rede ao carregar exercícios.</p>'; return; }
  if(!r.ok){ list.innerHTML=`<p class="text-red-500">${r.status===401?'Você não está logado.':r.status===403?'Sem permissão de admin.':`Erro ${r.status} ao carregar.`}</p>`; return; }
  const j=await r.json();
  list.innerHTML=(j.data||[]).map(e=>`<div class="rounded-2xl border p-4"><div class="flex justify-between"><div><p class="font-semibold">${e.title}</p><p class="text-xs text-gray-500">${e.type} • ${e.points} pts • ${e.submissions_count??0} envios</p></div><span class="text-xs bg-purple-100 rounded-full px-2 py-1">${e.type}</span></div><p class="text-sm text-gray-600 mt-2">${(e.description||'').slice(0,120)}</p><div class="mt-3 flex gap-2"><a href="${exPageTpl.replace('__ID__',e.id)}" class="rounded-lg bg-white px-3 py-1.5 text-sm ring-1 ring-gray-300">Ver</a><button data-edit="${e.id}" class="rounded-lg bg-white px-3 py-1.5 text-sm ring-1 ring-gray-300">Editar</button><button data-del="${e.id}" class="rounded-lg bg-red-50 px-3 py-1.5 text-sm text-red-600 ring-1 ring-red-200">Excluir</button></div></div>`).join('')||'<p class="text-gray-500">Nenhum exercício.</p>'; }
document.getElementById('searchBtn').onclick=load;
document.getElementById('newBtn').onclick=()=>{ exForm.reset(); exForm.id.value=''; optionsList.innerHTML=''; optionsList.appendChild(optRow()); document.getElementById('formTitle').textContent='Novo exercício'; formSection.classList.remove('hidden'); formSection.scrollIntoView({behavior:'smooth'}); };
document.getElementById('cancelBtn').onclick=()=>formSection.classList.add('hidden');
list.addEventListener('click', async e=>{ const eb=e.target.closest('[data-edit]'), db=e.target.closest('[data-del]');
  if(eb){ const r=await fetch(`${apiBase}/class-exercises/${eb.dataset.edit}`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':uid}}); const ex=await r.json();
    exForm.reset(); exForm.id.value=ex.id; exForm.title.value=ex.title; exForm.type.value=ex.type; exForm.points.value=ex.points; exForm.min_files.value=ex.min_files??1; exForm.max_files.value=ex.max_files??''; exForm.description.value=ex.description||''; exForm.instructions.value=ex.instructions||''; if(exForm.custom_html) exForm.custom_html.value=ex.custom_html||'';
    optionsList.innerHTML=''; (ex.options||[]).forEach(o=>optionsList.appendChild(optRow(o.option_text,o.is_correct))); if(!(ex.options||[]).length) optionsList.appendChild(optRow());
    syncType(); document.getElementById('formTitle').textContent='Editar #'+ex.id; formSection.classList.remove('hidden'); formSection.scrollIntoView({behavior:'smooth'}); }
  if(db && confirm('Excluir?')){ await fetch(`${apiBase}/class-exercises/${db.dataset.del}`,{method:'DELETE',credentials:'same-origin',headers:{'X-CSRF-TOKEN':token,'X-User-Id':uid,Accept:'application/json'}}); load(); } });
exForm.addEventListener('submit', async e=>{ e.preventDefault(); const fd=new FormData(exForm);
  const opts=[...optionsList.querySelectorAll('div')].map(d=>({option_text:d.querySelector('.opt-text').value,is_correct:d.querySelector('.opt-check').checked})).filter(o=>o.option_text.trim());
  fd.delete('options'); // we send JSON for non-file fields; if attachment present use FormData differently
  const isEdit=!!exForm.id.value;
  const payload={title:fd.get('title'),description:fd.get('description'),type:fd.get('type'),instructions:fd.get('instructions'),custom_html:fd.get('custom_html'),points:fd.get('points'),min_files:fd.get('min_files')===''?0:Number(fd.get('min_files')),max_files:fd.get('max_files')===''?null:Number(fd.get('max_files')),options:opts,user_id:uid};
  let res;
  const fileInput=exForm.querySelector('input[name=attachments]');
  if(fileInput.files.length){ const mfd=new FormData(); Object.entries(payload).forEach(([k,v])=>{ if(k==='options') mfd.append(k,JSON.stringify(v)); else if(v!==null&&v!==undefined&&v!=='') mfd.append(k,v); }); for(const f of fileInput.files) mfd.append('attachments[]',f);
    res=await fetch(isEdit?`${apiBase}/class-exercises/${exForm.id.value}`:`${apiBase}/class-exercises`,{method:isEdit?'PUT':'POST',credentials:'same-origin',headers:{'X-CSRF-TOKEN':token,'X-User-Id':uid,Accept:'application/json'},body:(()=>{ if(isEdit){ mfd.append('_method','PUT'); return mfd;} return mfd; })()});
    // Laravel PUT with FormData: use POST + _method
    if(isEdit){ res=await fetch(`${apiBase}/class-exercises/${exForm.id.value}`,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-TOKEN':token,'X-User-Id':uid,Accept:'application/json'},body:mfd}); }
  } else { res=await fetch(isEdit?`${apiBase}/class-exercises/${exForm.id.value}`:`${apiBase}/class-exercises`,{method:isEdit?'PUT':'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-User-Id':uid,Accept:'application/json'},body:JSON.stringify(payload)}); }
  if(res.ok){ formSection.classList.add('hidden'); load(); } else { const err=await res.json().catch(()=>null); alert(err?.message||'Erro ao salvar'); } });
load();
</script>
@endsection
