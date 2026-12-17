@extends('layouts.app')

@section('content')
<style>
    :root { --ex-hue: 199; }

    /* ---- page hue per exercise number ---- */
    #exShell { transition: background-color .9s ease; }

    /* ---- current exercise pill ---- */
    #exPill {
        background: hsl(var(--ex-hue) 90% 94%);
        color: hsl(var(--ex-hue) 65% 28%);
        border-color: hsl(var(--ex-hue) 70% 80%);
        transition: background-color .5s ease, color .5s ease, border-color .5s ease;
    }
    @keyframes exPillPop {
        0%   { transform: scale(.88); }
        55%  { transform: scale(1.08); }
        100% { transform: scale(1); }
    }
    .ex-pill-pop { animation: exPillPop .5s cubic-bezier(.2,.9,.3,1); }

    /* ---- card entrance on every exercise change ---- */
    @keyframes exCardIn {
        from { opacity: 0; transform: translateY(26px) scale(.985); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .ex-card-enter { animation: exCardIn .5s cubic-bezier(.22,.9,.3,1) both; }

    /* ---- exercise number badge ---- */
    .ex-num-badge {
        background: linear-gradient(135deg, hsl(var(--ex-hue) 85% 58%), hsl(var(--ex-hue) 72% 44%));
        transition: background .5s ease;
    }
    @keyframes exBadgePop {
        0%   { opacity: 0; transform: scale(.5) rotate(-12deg); }
        70%  { opacity: 1; transform: scale(1.12) rotate(3deg); }
        100% { opacity: 1; transform: scale(1) rotate(0); }
    }
    .ex-badge-pop { animation: exBadgePop .55s cubic-bezier(.2,.9,.3,1) both; }

    /* ---- "new exercise" overlay ---- */
    #newExOverlay {
        position: fixed; inset: 0; z-index: 60;
        display: flex; align-items: center; justify-content: center;
        pointer-events: none; opacity: 0;
        transition: opacity .3s ease;
        background: radial-gradient(circle at 50% 45%, hsl(var(--ex-hue) 90% 60% / .18), transparent 62%);
    }
    #newExOverlay.is-visible { opacity: 1; }
    #newExCard {
        position: relative;
        padding: 26px 34px 22px;
        border-radius: 28px;
        text-align: center;
        color: #fff;
        background: linear-gradient(150deg, hsl(var(--ex-hue) 80% 52%), hsl(var(--ex-hue) 72% 38%));
        box-shadow: 0 30px 70px -20px hsl(var(--ex-hue) 70% 30% / .65), 0 0 0 6px hsl(var(--ex-hue) 90% 95% / .45);
        transform: scale(.85) translateY(16px);
        transition: transform .4s cubic-bezier(.16,1.1,.3,1);
    }
    #newExOverlay.is-visible #newExCard { transform: scale(1) translateY(0); }
    #newExCard .eyebrow {
        font-size: 11px; font-weight: 800; letter-spacing: .22em; text-transform: uppercase;
        opacity: .85;
    }
    #newExNum {
        display: inline-flex; align-items: center; justify-content: center;
        width: 92px; height: 92px; margin: 10px auto 4px;
        border-radius: 9999px; font-size: 46px; font-weight: 900; line-height: 1;
        background: rgba(255,255,255,.18);
        box-shadow: inset 0 0 0 2px rgba(255,255,255,.35);
    }
    #newExOverlay.is-visible #newExNum { animation: exBadgePop .6s cubic-bezier(.2,.9,.3,1) both; }
    #newExTitle { max-width: 340px; font-size: 18px; font-weight: 700; line-height: 1.25; }
    #newExMeta { margin-top: 4px; font-size: 12px; font-weight: 600; opacity: .85; }
    @keyframes exArrowBounce {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(5px); }
    }
    #newExCard .ex-arrow { display: inline-block; margin-top: 8px; font-size: 20px; animation: exArrowBounce .9s ease-in-out infinite; }

    /* ---- sparks around the overlay card ---- */
    .ex-sparks { position: absolute; inset: 0; pointer-events: none; }
    .ex-sparks span {
        position: absolute; left: 50%; top: 50%;
        width: 9px; height: 9px; border-radius: 9999px;
        background: hsl(var(--ex-hue) 85% 55%); opacity: 0;
    }
    #newExOverlay.is-visible .ex-sparks span { animation: exSpark .95s ease-out forwards; }
    .ex-sparks span:nth-child(1) { --x: -150px; --y: -80px; animation-delay: .02s; }
    .ex-sparks span:nth-child(2) { --x: 150px;  --y: -75px; animation-delay: .06s; }
    .ex-sparks span:nth-child(3) { --x: -125px; --y: 70px;  animation-delay: .04s; }
    .ex-sparks span:nth-child(4) { --x: 130px;  --y: 65px;  animation-delay: .08s; }
    .ex-sparks span:nth-child(5) { --x: 0;      --y: -125px; animation-delay: .10s; }
    .ex-sparks span:nth-child(6) { --x: -175px; --y: 0;     animation-delay: .00s; }
    .ex-sparks span:nth-child(7) { --x: 175px;  --y: 5px;   animation-delay: .05s; }
    .ex-sparks span:nth-child(8) { --x: 10px;   --y: 120px; animation-delay: .03s; }
    @keyframes exSpark {
        0%   { opacity: 0; transform: translate(-50%,-50%) scale(.25); }
        25%  { opacity: .9; }
        100% { opacity: 0; transform: translate(calc(-50% + var(--x)), calc(-50% + var(--y))) scale(.15); }
    }

    /* ---- toast feedback (submitted / track finished) ---- */
    #toast {
        position: fixed; left: 50%; bottom: 26px; z-index: 70;
        transform: translate(-50%, 26px); opacity: 0;
        transition: transform .3s cubic-bezier(.2,.9,.3,1), opacity .3s ease;
        pointer-events: none; max-width: min(92vw, 460px);
    }
    #toast.is-visible { transform: translate(-50%, 0); opacity: 1; }
    @keyframes exCheckPop {
        0%   { transform: scale(0) rotate(-30deg); }
        70%  { transform: scale(1.18) rotate(4deg); }
        100% { transform: scale(1) rotate(0); }
    }
    #toast .ex-check {
        display: inline-flex; align-items: center; justify-content: center;
        width: 30px; height: 30px; flex: 0 0 auto;
        border-radius: 9999px; background: rgba(255,255,255,.2);
        font-size: 16px; animation: exCheckPop .45s cubic-bezier(.2,.9,.3,1) both;
    }

    /* ---- "new" chip inside the card ---- */
    @keyframes exChipIn {
        from { opacity: 0; transform: translateX(-8px); }
        to   { opacity: 1; transform: translateX(0); }
    }
    .ex-chip {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 9px; border-radius: 9999px;
        font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase;
        background: hsl(var(--ex-hue) 90% 92%);
        color: hsl(var(--ex-hue) 65% 30%);
        animation: exChipIn .4s ease-out both;
    }

    #nextBtn {
        background: hsl(var(--ex-hue) 72% 44%);
        transition: background-color .5s ease;
    }

    @media (prefers-reduced-motion: reduce) {
        .ex-card-enter, .ex-badge-pop, .ex-pill-pop, #newExNum, .ex-sparks span, #toast .ex-check, .ex-chip {
            animation: none !important;
        }
        #newExCard { transition: none; }
    }
</style>

<div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
  <a href="{{ route('my.classes.show', $courseClass) }}" class="text-sm text-sky-600">{{ __('← Voltar para a turma') }}</a>

  <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-2xl font-semibold">{{ $attendance->name }}</h1>
      <p class="text-sm text-gray-500">{{ $courseClass->name }} • {{ $attendance->attendance_date?->format('d/m/Y') }}</p>
    </div>
    <div id="exPill" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold shadow-sm">
      <span class="h-2 w-2 rounded-full" style="background:hsl(var(--ex-hue) 80% 45%)"></span>
      <span id="exPillText">Carregando…</span>
    </div>
  </div>

  <div class="mt-4 rounded-2xl bg-white/90 p-4 shadow-sm ring-1 ring-gray-200 backdrop-blur">
    <div class="flex justify-between text-sm"><span id="stepLabel"></span><span id="pctLabel"></span></div>
    <div class="mt-2 h-3 overflow-hidden rounded-full bg-gray-200">
      <div id="bar" class="h-full" style="width:0%;background:linear-gradient(90deg,hsl(var(--ex-hue) 80% 55%),hsl(var(--ex-hue) 65% 42%));transition:width .6s ease, background .6s ease"></div>
    </div>
    <div id="trackTabs" class="mt-3 flex flex-wrap gap-2"></div>
    <div id="steps" class="mt-3 flex flex-wrap gap-2"></div>
  </div>

  <div id="card" class="mt-4 rounded-[24px] bg-white p-6 ring-1 ring-gray-200"></div>

  <div class="mt-4 flex justify-between">
    <button id="prevBtn" class="rounded-xl bg-white px-4 py-2 ring-1 ring-gray-300">{{ __('← Anterior') }}</button>
    <button id="nextBtn" class="rounded-xl px-4 py-2 text-white">{{ __('Próximo →') }}</button>
  </div>
</div>

{{-- Full-screen "new exercise" announcement --}}
<div id="newExOverlay" aria-hidden="true" style="display:none">
  <div id="newExCard">
    <div class="ex-sparks"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div>
    <p class="eyebrow">✨ Novo exercício</p>
    <div id="newExNum">1</div>
    <p id="newExTitle"></p>
    <p id="newExMeta"></p>
    <span class="ex-arrow">↓</span>
  </div>
</div>

{{-- Toast feedback --}}
<div id="toast" role="status" aria-live="polite"></div>

<script>
const attendanceId=@json($attendance->id);
const token=document.querySelector('meta[name="csrf-token"]').content;
const apiBase=@json(url('/api'));
const myExPageTpl=@json(route('my.exercises.show', ['exercise' => '__ID__']));
const myRoteiroTpl=@json(route('my.exercises.roteiro', ['exercise' => '__ID__']));
let data=null, idx=0, activeTrack=null;
let lastIdx=null, overlayTimer=null, toastTimer=null;

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

/* Colour per exercise number (cycles if a track is longer than the palette). */
const EX_HUES = [199, 262, 330, 20, 45, 152, 187, 280];
function hueFor(n){ return EX_HUES[(Math.max(1, n) - 1) % EX_HUES.length]; }
function applyTheme(n){
    const h = hueFor(n);
    document.documentElement.style.setProperty('--ex-hue', h);
    const shell = document.querySelector('.min-h-screen');
    if (shell) {
        shell.id = 'exShell';
        shell.style.backgroundColor = `hsl(${h} 70% 94%)`;
    }
}

async function load(){
    const r=await fetch(`${apiBase}/attendances/${attendanceId}/exercise-progress`,{credentials:'same-origin',headers:{Accept:'application/json'}});
    if(!r.ok){ document.getElementById('card').innerHTML='<p class="text-red-500">Sem vínculo ou sem matrícula.</p>'; return; }
    data=await r.json(); if(!data.steps.length){ document.getElementById('card').innerHTML='<p class="text-gray-500">Nenhum exercício nesta sessão.</p>'; return; }
    if(!activeTrack && data.tracks?.length) activeTrack=data.tracks[0].track;
    if(activeTrack && !data.steps.some(s=>s.track===activeTrack)) activeTrack=data.steps[0].track;
    idx=Math.min(idx,data.steps.length-1);
    // jump to the first open exercise of the track, unless we are already on an open one
    const current=data.steps[idx];
    const currentIsOpen=current && current.track===activeTrack && !current.locked && !current.finished;
    if(!currentIsOpen){
        const openIdx=data.steps.findIndex(s=>s.track===activeTrack && !s.locked && !s.finished);
        if(openIdx>=0) idx=openIdx;
    }
    render();
}
function trackSteps(){ return data.steps.map((s,i)=>({...s,_i:i})).filter(s=>s.track===activeTrack); }

function render(){
    const cardEl=document.getElementById('card');
    const total=data.steps.length, done=data.steps.filter(s=>s.finished).length;
    document.getElementById('bar').style.width=data.percent+'%';
    document.getElementById('pctLabel').textContent=done+'/'+total+' • '+data.percent+'%';

    const list=trackSteps();
    const posInTrack=list.findIndex(s=>s._i===idx);
    const num=posInTrack>=0?posInTrack+1:1;
    applyTheme(num);

    const changed=lastIdx!==null && lastIdx!==idx;
    lastIdx=idx;

    document.getElementById('stepLabel').textContent=`Trilha ${activeTrack} • Exercício ${posInTrack>=0?posInTrack+1:'-'} de ${list.length}`;
    const pill=document.getElementById('exPill');
    document.getElementById('exPillText').textContent=posInTrack>=0
        ? `Exercício ${num} de ${list.length} • Trilha ${activeTrack}`
        : `Trilha ${activeTrack}`;
    if(changed){ pill.classList.remove('ex-pill-pop'); void pill.offsetWidth; pill.classList.add('ex-pill-pop'); }

    document.getElementById('trackTabs').innerHTML=(data.tracks||[]).map(t=>{
        const active=t.track===activeTrack;
        return `<button data-track="${t.track}" class="rounded-full px-3 py-1 text-xs font-semibold transition ${active?'text-white shadow':'bg-white/70 text-gray-600 hover:bg-white'}" ${active?'style="background:hsl(var(--ex-hue) 72% 45%)"':''}>${t.label} ${t.finished}/${t.total}${t.percent===100?' ✓':''}</button>`;
    }).join('');

    document.getElementById('steps').innerHTML=list.map((s,k)=>{
        const active=s._i===idx;
        let cls='rounded-full px-3 py-1 text-xs font-semibold transition ', style='';
        if(s.finished){ cls+='bg-emerald-500 text-white'; }
        else if(active){ cls+='text-white shadow'; style='background:hsl(var(--ex-hue) 72% 45%)'; }
        else if(s.locked){ cls+='bg-white/60 text-gray-400 opacity-60'; }
        else { cls+='bg-white/80 text-gray-600 ring-1 ring-gray-200 hover:bg-white'; }
        return `<button data-i="${s._i}" ${s.locked?'disabled':''} title="Exercício ${k+1}" class="${cls}" style="${style}">${k+1}${s.finished?' ✓':(s.locked?' 🔒':'')}</button>`;
    }).join('');

    const st=data.steps[idx], ex=st.exercise, sub=st.submission, eff=st.effective_submission||sub;
    const badge=`<div class="ex-num-badge ${changed?'ex-badge-pop':''} flex shrink-0 flex-col items-center justify-center rounded-2xl px-4 py-3 text-white shadow-lg" title="Exercício ${num} de ${list.length}">
        <span class="text-3xl font-black leading-none">${num}</span>
        <span class="mt-1 text-[10px] font-semibold uppercase tracking-wider opacity-80">de ${list.length}</span>
    </div>`;
    const chip=changed?'<span class="ex-chip">✨ Novo</span>':'';

    let html='';
    if(st.locked){
        html=`<div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <span class="text-xs font-semibold uppercase" style="color:hsl(var(--ex-hue) 55% 45%)">${escapeHtml(st.track)} • bloqueado</span>
                <h2 class="mt-1 text-xl font-semibold">${escapeHtml(ex.title)} 🔒</h2>
                <p class="mt-2 text-sm text-gray-600">Conclua a aula anterior da trilha <b>${escapeHtml(st.track)}</b> para desbloquear esta.</p>
            </div>${badge}
        </div>`;
    } else {
        let body='';
        if(st.completed_elsewhere) body+=`<div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200">✓ Concluído em outra sessão${eff?.submitted_at ? ' em ' + String(eff.submitted_at).slice(0,10).split('-').reverse().join('/') : ''} — vale aqui também. <a class="underline" href="${myExPageTpl.replace('__ID__',ex.id)}">Ver exercício</a></div>`;
        if(ex.instructions) body+=`<div class="mt-3 rounded-xl bg-sky-50 p-3 text-sm text-sky-900" style="white-space:pre-line">${ex.instructions}</div>`;
        if(ex.guide_text) body+=`<details class="mt-3 rounded-xl bg-amber-50 p-3 text-sm ring-1 ring-amber-200"><summary class="cursor-pointer font-semibold text-amber-800">📖 Roteiro da aula (clique para ler)</summary><div class="mt-2"><a class="text-xs font-semibold text-sky-700 underline" target="_blank" href="${myRoteiroTpl.replace('__ID__',ex.id)}">↗ Abrir roteiro em página cheia (bom p/ painel lateral)</a></div><div class="mt-2 max-w-prose whitespace-pre-line leading-6 text-gray-800">${ex.guide_text}</div></details>`;
        if(ex.description) body+=`<p class="mt-2 text-sm text-gray-600">${ex.description}</p>`;
        if(ex.attachment_path) body+=`<a href="${apiBase}/attendances/${attendanceId}/exercises/${ex.id}/download-prompt" class="mt-2 inline-block text-sm text-sky-600 underline">⬇ Baixar material de apoio (${ex.attachment_name||'arquivo'})</a>`;
        if(ex.type==='multiple_choice') body+=`<div class="mt-4 space-y-2">${(ex.options||[]).map(o=>`<label class="flex gap-3 rounded-xl border p-3 cursor-pointer hover:bg-gray-50"><input type="radio" name="opt" value="${o.id}" ${sub?.selected_option_id==o.id?'checked':''} class="mt-1"><span>${o.option_text}</span></label>`).join('')}</div><button id="sendBtn" class="mt-4 rounded-xl bg-emerald-600 px-4 py-2 text-white">Responder</button>`;
        if(ex.type==='open_text') body+=`<textarea id="openAns" rows="6" class="mt-4 block w-full rounded-xl border-gray-300 shadow-sm" placeholder="Digite sua resposta...">${sub?.open_answer||''}</textarea><button id="sendBtn" class="mt-3 rounded-xl bg-emerald-600 px-4 py-2 text-white">Enviar resposta</button>`;
        if(ex.type==='file_upload'){ const upFiles=(sub?.files?.length?sub.files:(sub?.file_name?[{name:sub.file_name}]:[])); const minF=Math.max(1,Number(ex.min_files??1)); const maxF=ex.max_files!=null?Number(ex.max_files):null;
            body+=`${upFiles.length?`<div class="mt-2 rounded-xl bg-gray-50 p-3 text-sm ring-1 ring-gray-200"><p class="font-semibold">Enviados (${upFiles.length}${maxF!=null?'/'+maxF:''}${upFiles.length>=minF?' ✓ mínimo '+minF+' ok':''}):</p><ul class="mt-1 space-y-1">${upFiles.map((f,i)=>`<li>📄 ${f.name||('arquivo '+(i+1))}${sub?.id?` • <a class="text-sky-600 underline" href="${apiBase}/exercise-submissions/${sub.id}/download${f.path?'?file='+i:''}">baixar</a>`:''}</li>`).join('')}</ul></div>`:''}`
            +`${upFiles.length<minF?`<p class="mt-2 text-sm font-semibold text-amber-700">Faltam ${minF-upFiles.length} arquivo(s) para concluir (mínimo ${minF}).</p>`:''}`
            +`<input id="fileInp" type="file" multiple class="mt-3 block w-full text-sm"><textarea id="openAns" rows="3" class="mt-2 block w-full rounded-xl border-gray-300 shadow-sm" placeholder="Comentário opcional...">${sub?.open_answer||''}</textarea><button id="sendBtn" class="mt-3 rounded-xl bg-emerald-600 px-4 py-2 text-white">Enviar arquivo(s)</button>`; }
        if(ex.type==='custom_html') body+=`<div class="mt-4 rounded-xl border overflow-hidden"><iframe id="customFrame" srcdoc="${(ex.custom_html||'').replaceAll('"','&quot;')}" style="width:100%;min-height:420px;border:0"></iframe></div><p class="text-xs text-gray-500 mt-2">Exercício interativo. Ao concluir dentro do quadro, use o botão abaixo (ou o próprio exercício pode concluir via API).</p><div class="flex gap-2 mt-2"><input id="customScore" type="number" min="0" max="${ex.points}" step="0.5" placeholder="auto" class="w-28 rounded-xl border-gray-300"><button id="sendCustom" class="rounded-xl bg-emerald-600 px-4 py-2 text-white text-sm">Marcar como concluído</button></div>`;
        if(sub?.score!=null || (st.completed_elsewhere && eff?.score!=null)) body+=`<p class="mt-3 text-sm">Nota: <b>${sub?.score ?? eff.score}</b> • status: ${escapeHtml(sub?.status ?? eff.status)}</p>`;
        if(sub?.feedback || eff?.feedback) body+=`<p class="mt-1 text-sm text-gray-600">Feedback: ${escapeHtml(sub?.feedback || eff.feedback)}</p>`;
        html=`<div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider" style="color:hsl(var(--ex-hue) 60% 35%)">${escapeHtml(st.track)} • ${escapeHtml(ex.type)} • ${ex.points} pts</span>
                    ${chip}
                </div>
                <h2 class="mt-1 text-2xl font-semibold">${escapeHtml(ex.title)}</h2>
                <a class="text-xs underline" style="color:hsl(var(--ex-hue) 65% 40%)" href="${myExPageTpl.replace('__ID__',ex.id)}">Abrir página do exercício</a>
            </div>${badge}
        </div>`+body+`<div id="msg" class="mt-2 text-sm"></div>`;
    }

    cardEl.innerHTML=html;
    cardEl.classList.remove('ex-card-enter');
    void cardEl.offsetWidth;
    cardEl.classList.add('ex-card-enter');

    if(changed){
        celebrateNewExercise({number:num,total:list.length,title:ex.title,track:st.track});
    }
    bindSend(ex);
}

function celebrateNewExercise({number,total,title,track}){
    const el=document.getElementById('newExOverlay');
    document.getElementById('newExNum').textContent=number;
    document.getElementById('newExTitle').textContent=title||'';
    document.getElementById('newExMeta').textContent=`Trilha ${track} • Exercício ${number} de ${total}`;
    el.style.display='flex';
    void el.offsetWidth;
    el.classList.add('is-visible');
    clearTimeout(overlayTimer);
    overlayTimer=setTimeout(()=>{
        el.classList.remove('is-visible');
        setTimeout(()=>{ el.style.display='none'; },320);
    },1500);
}

function showToast({title,text,accent='#059669',duration=1200}){
    return new Promise(resolve=>{
        const t=document.getElementById('toast');
        t.innerHTML=`<div class="flex items-center gap-3 rounded-2xl px-5 py-3 text-white shadow-2xl" style="background:${accent}">
            <span class="ex-check">✓</span>
            <span class="min-w-0">
                <span class="block text-sm font-semibold">${escapeHtml(title)}</span>
                ${text?`<span class="block text-xs opacity-90">${escapeHtml(text)}</span>`:''}
            </span>
        </div>`;
        t.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer=setTimeout(()=>{
            t.classList.remove('is-visible');
            setTimeout(resolve,260);
        },duration);
    });
}

async function celebrateSubmit(ex){
    const isFile=ex.type==='file_upload';
    await showToast({
        title:isFile?'Arquivo(s) enviado(s)!':'Resposta enviada!',
        text:'Exercício concluído. Preparando o próximo…',
        duration:850
    });
}

function bindSend(ex){
    const btn=document.getElementById('sendBtn');
    if(btn) btn.onclick=async()=>{
        if(btn.disabled) return;
        btn.disabled=true; btn.classList.add('opacity-70');
        const label=btn.textContent; btn.textContent='Enviando…';
        try { await submitEx(ex); }
        finally {
            if(btn.isConnected){ btn.disabled=false; btn.textContent=label; btn.classList.remove('opacity-70'); }
        }
    };
    const cb=document.getElementById('sendCustom');
    if(cb) cb.onclick=async()=>{
        if(cb.disabled) return;
        cb.disabled=true; cb.classList.add('opacity-70');
        const label=cb.textContent; cb.textContent='Enviando…';
        try {
            const sc=document.getElementById('customScore')?.value||null;
            await sendJSON(ex,{result_payload:{finished_via_button:true,at:new Date().toISOString()},result_score:sc});
        } finally {
            if(cb.isConnected){ cb.disabled=false; cb.textContent=label; cb.classList.remove('opacity-70'); }
        }
    };
}

async function advance(){
    await load();
    const list=trackSteps();
    const next=list.find(s=>!s.finished && !s.locked);
    if(next){
        idx=next._i;
        render();
        return;
    }
    // No open exercise left in this track: tell the student what happened next.
    const openTracks=(data.tracks||[]).filter(t=>t.percent<100);
    const allDone=(data.tracks||[]).every(t=>t.percent>=100);
    await showToast({
        title:allDone?'🎉 Sessão concluída!':'🎉 Trilha concluída!',
        text:allDone
            ? 'Você fez todos os exercícios desta sessão.'
            : (openTracks.length ? `Você ainda tem exercícios na trilha ${openTracks[0].label}.` : ''),
        accent:`hsl(${hueFor(1)} 70% 42%)`,
        duration:2200
    });
}

async function sendJSON(ex,extra={}){ const payload={class_exercise_id:ex.id,...extra};
    const r=await fetch(`${apiBase}/attendances/${attendanceId}/exercise-submissions`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,Accept:'application/json'},body:JSON.stringify(payload)});
    const j=await r.json().catch(()=>null); const msg=document.getElementById('msg');
    if(!r.ok){ if(msg) msg.innerHTML=`<span class="text-red-600">${escapeHtml(j?.message||'Erro ao enviar')}</span>`; return; }
    await celebrateSubmit(ex);
    await advance();
}
async function submitEx(ex){ const msg=document.getElementById('msg');
    if(ex.type==='multiple_choice'){ const sel=document.querySelector('input[name=opt]:checked'); if(!sel){ if(msg) msg.innerHTML='<span class="text-red-600">Escolha uma alternativa.</span>'; return; } await sendJSON(ex,{selected_option_id:Number(sel.value)}); }
    if(ex.type==='open_text'){ const v=document.getElementById('openAns').value.trim(); if(!v){ if(msg) msg.innerHTML='<span class="text-red-600">Digite sua resposta.</span>'; return; } await sendJSON(ex,{open_answer:v}); }
    if(ex.type==='file_upload'){ const fs=document.getElementById('fileInp').files; const fd=new FormData(); fd.append('class_exercise_id',ex.id); fd.append('open_answer',document.getElementById('openAns').value); for(const f of fs) fd.append('files[]',f);
        const r=await fetch(`${apiBase}/attendances/${attendanceId}/exercise-submissions`,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-TOKEN':token,Accept:'application/json'},body:fd}); const j=await r.json().catch(()=>null);
        if(!r.ok){ await load(); const m=document.getElementById('msg'); if(m) m.innerHTML=`<span class="text-amber-700">${escapeHtml(j?.message||'Erro ao enviar')}</span>`; return; }
        await celebrateSubmit(ex);
        await advance(); } }

document.getElementById('trackTabs').addEventListener('click',e=>{ const b=e.target.closest('[data-track]'); if(!b) return; activeTrack=b.dataset.track; const list=trackSteps(); const open=list.find(s=>!s.locked && !s.finished) || list.find(s=>!s.locked); idx=(open?open._i:(list[0]?._i??0)); render(); });
document.getElementById('steps').addEventListener('click',e=>{ const b=e.target.closest('[data-i]'); if(!b||b.disabled) return; idx=Number(b.dataset.i); render(); });
document.getElementById('prevBtn').onclick=()=>{ const list=trackSteps().map(s=>s._i).sort((a,b)=>a-b); const p=list.filter(i=>i<idx).pop(); if(p!=null){ idx=p; render(); } };
document.getElementById('nextBtn').onclick=()=>{ const list=trackSteps().map(s=>s._i).sort((a,b)=>a-b); const n=list.find(i=>i>idx && !data.steps[i].locked); if(n!=null){ idx=n; render(); } };
// expose helper for custom HTML iframes: window.parent.postMessage or direct fetch
window.completeExercise=async(payload,score)=>{ const ex=data.steps[idx].exercise; await sendJSON(ex,{result_payload:payload||{},result_score:score??null}); };
load();
</script>
@endsection
