<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-300">AI + MCP</p>
            <h2 class="text-2xl font-semibold text-white">Assistente CertiDigital</h2>
            <p class="text-sm text-slate-300">
                Converse com um LLM externo usando suas ferramentas MCP.
                Modelo: <span class="font-mono">{{ $model }}</span>
                @if (!$hasKey)
                    <span class="ml-2 rounded bg-amber-500/20 px-2 py-1 text-amber-200">Sem AI_API_KEY — configure no .env</span>
                @endif
                @if ($isAdmin)
                    <span class="ml-2 rounded bg-emerald-500/20 px-2 py-1 text-emerald-200">admin: 7 tools</span>
                @else
                    <span class="ml-2 rounded bg-sky-500/20 px-2 py-1 text-sky-200">leitura: 3 tools</span>
                @endif
            </p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
        <div class="rounded-3xl border border-white/10 bg-slate-950 p-4 shadow-xl">
            <div class="mb-3 flex flex-wrap gap-2 text-xs">
                @foreach (['Quanto vou ganhar em outubro?', 'Liste minhas turmas de Informática', 'Quais presenças da turma 10?', 'Verifique o certificado CERT-123'] as $q)
                    <button data-quick="{{ $q }}" class="quick rounded-full border border-cyan-300/30 bg-cyan-500/10 px-3 py-1.5 text-cyan-100 hover:bg-cyan-500/20">{{ $q }}</button>
                @endforeach
            </div>

            <div id="msgs" class="flex h-[46vh] flex-col gap-3 overflow-y-auto rounded-2xl bg-slate-900/60 p-4 text-sm"></div>

            <div id="tools" class="mt-2 flex flex-wrap gap-1.5 text-[11px] text-slate-400">
                @foreach ($tools as $t)
                    <span class="rounded-full bg-white/5 px-2 py-1 font-mono" title="{{ $t['description'] ?? '' }}">{{ $t['name'] }}</span>
                @endforeach
            </div>

            <form id="form" class="mt-3 flex gap-2">
                <input id="input" autocomplete="off" placeholder="Pergunte… ex: quanto vou ganhar em outubro?"
                    class="flex-1 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400/50 focus:outline-none" />
                <button class="rounded-2xl bg-cyan-500 px-5 py-3 font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-50">Enviar</button>
            </form>
            <p class="mt-2 text-xs text-slate-500">As chamadas de ferramentas aparecem como badges. Clique em ⓘ para ver tempo, tokens e resposta bruta.</p>
        </div>
    </div>

    <div id="infoModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
        <div class="max-h-[85vh] w-full max-w-2xl overflow-hidden rounded-2xl bg-slate-900 shadow-2xl ring-1 ring-white/10">
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-3">
                <h3 class="font-semibold text-white">Detalhes da resposta</h3>
                <button id="infoClose" class="rounded-lg px-3 py-1 text-sm text-slate-300 hover:bg-white/10">Fechar ✕</button>
            </div>
            <div id="infoBody" class="max-h-[60vh] overflow-y-auto px-5 py-4 text-sm text-slate-200"></div>
            <div class="border-t border-white/10 px-5 py-3">
                <p class="mb-1 text-xs uppercase tracking-widest text-slate-400">Raw response (última chamada LLM)</p>
                <pre id="infoRaw" class="max-h-48 overflow-auto rounded-xl bg-black/50 p-3 font-mono text-[11px] text-emerald-200"></pre>
            </div>
        </div>
    </div>

    <script>
        const msgs = document.getElementById('msgs');
        const form = document.getElementById('form');
        const input = document.getElementById('input');
        const history = [];
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const infoModal = document.getElementById('infoModal');
        const infoBody = document.getElementById('infoBody');
        const infoRaw = document.getElementById('infoRaw');
        document.getElementById('infoClose').addEventListener('click', () => { infoModal.classList.add('hidden'); infoModal.classList.remove('flex'); });
        infoModal.addEventListener('click', e => { if (e.target === infoModal) { infoModal.classList.add('hidden'); infoModal.classList.remove('flex'); } });

        function fmtMs(ms) {
            if (ms == null) return '—';
            return ms >= 1000 ? (ms / 1000).toFixed(2) + 's' : Math.round(ms) + 'ms';
        }

        function barHtml(t) {
            if (!t || !t.total_ms) return '';
            const pct = v => Math.max(v > 0 ? 3 : 0, Math.round((v / t.total_ms) * 100));
            return `
                <div class="mt-1 flex h-2.5 w-full overflow-hidden rounded-full bg-white/10" title="LLM ${fmtMs(t.llm_ms)} • MCP ${fmtMs(t.mcp_ms)} • overhead ${fmtMs(t.overhead_ms)}">
                    <div style="width:${pct(t.llm_ms)}%" class="bg-cyan-400"></div>
                    <div style="width:${pct(t.mcp_ms)}%" class="bg-emerald-400"></div>
                    <div style="width:${pct(t.overhead_ms)}%" class="bg-violet-400"></div>
                </div>
                <div class="mt-1 flex flex-wrap gap-3 text-[11px]">
                    <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-cyan-400"></i>LLM ${fmtMs(t.llm_ms)}</span>
                    <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-emerald-400"></i>MCP ${fmtMs(t.mcp_ms)}</span>
                    <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-violet-400"></i>overhead ${fmtMs(t.overhead_ms)}</span>
                    <span class="text-slate-400">total ${fmtMs(t.total_ms)}</span>
                </div>`;
        }

        function openInfo(meta) {
            const u = meta.usage || {};
            const t = meta.timings || {};
            const rounds = (t.rounds || []).map(r =>
                `<tr class="border-t border-white/5"><td class="py-1 pr-2">#${r.round}</td><td class="py-1 pr-2">${fmtMs(r.llm_ms)}</td><td class="py-1 pr-2">${r.prompt_tokens}↑ ${r.completion_tokens}↓</td><td class="py-1 pr-2">${r.tool_calls}</td><td class="py-1">${r.finish_reason ?? ''}</td></tr>`).join('');
            const tools = (t.tools || []).map(x =>
                `<tr class="border-t border-white/5"><td class="py-1 pr-2 font-mono">${x.tool}</td><td class="py-1 pr-2">round ${x.round}</td><td class="py-1">${fmtMs(x.ms)}</td></tr>`).join('');
            const prov = t.provider ? `<dt class="text-slate-400">Provider timings</dt><dd class="font-mono text-xs">${JSON.stringify(t.provider)}</dd>` : '';
            infoBody.innerHTML = `
                <div class="grid grid-cols-2 gap-2">
                    <dt class="text-slate-400">Modelo</dt><dd class="font-mono">${meta.model ?? '—'}</dd>
                    <dt class="text-slate-400">Total (servidor)</dt><dd>${fmtMs(t.total_ms ?? meta.eval_ms)} (${t.total_ms ?? meta.eval_ms}ms)</dd>
                    <dt class="text-slate-400">LLM (prompt eval + geração)</dt><dd>${fmtMs(t.llm_ms)}</dd>
                    <dt class="text-slate-400">MCP (ferramentas)</dt><dd>${fmtMs(t.mcp_ms)}</dd>
                    <dt class="text-slate-400">Overhead PHP/rede</dt><dd>${fmtMs(t.overhead_ms)}</dd>
                    <dt class="text-slate-400">Rounds LLM</dt><dd>${meta.rounds ?? '—'}</dd>
                    <dt class="text-slate-400">Prompt tokens</dt><dd>${u.prompt_tokens ?? '—'}</dd>
                    <dt class="text-slate-400">Completion tokens</dt><dd>${u.completion_tokens ?? '—'} (reasoning: ${u.reasoning_tokens ?? '—'})</dd>
                    <dt class="text-slate-400">Total tokens</dt><dd>${u.total_tokens ?? '—'}</dd>
                    <dt class="text-slate-400">Velocidade</dt><dd>${meta.tokens_per_sec ?? '—'} tok/s (completion / tempo LLM)</dd>
                    <dt class="text-slate-400">Ferramentas</dt><dd class="font-mono text-xs">${(meta.used_tools || []).map(x => x.tool + ' (' + fmtMs(x.ms) + ')').join(', ') || '—'}</dd>
                    ${prov}
                </div>
                ${barHtml(t)}
                ${rounds ? `<p class="mb-1 mt-4 text-xs uppercase tracking-widest text-slate-400">Por round LLM</p><table class="w-full text-xs"><tr class="text-left text-slate-400"><th>Round</th><th>Tempo</th><th>Tokens</th><th>Tools</th><th>Finish</th></tr>${rounds}</table>` : ''}
                ${tools ? `<p class="mb-1 mt-4 text-xs uppercase tracking-widest text-slate-400">Por ferramenta MCP</p><table class="w-full text-xs"><tr class="text-left text-slate-400"><th>Tool</th><th>Round</th><th>Tempo</th></tr>${tools}</table>` : ''}
                <p class="mt-3 text-[11px] text-slate-500">Prompt-eval = processamento do prompt; eval = geração de tokens. Este servidor LM Studio não reporta tempos internos (stats vazio), então LLM = wall-clock HTTP por round.</p>`;
            infoRaw.textContent = meta.raw ? JSON.stringify(meta.raw, null, 2).slice(0, 12000) : '(sem raw)';
            infoModal.classList.remove('hidden'); infoModal.classList.add('flex');
        }

        function bubble(role, text, tools = [], meta = null) {
            const div = document.createElement('div');
            const mine = role === 'user';
            div.className = 'max-w-[85%] rounded-2xl px-4 py-3 whitespace-pre-wrap ' + (mine
                ? 'self-end bg-cyan-500 text-slate-950'
                : 'self-start bg-white/10 text-slate-100');
            div.textContent = text;
            msgs.appendChild(div);
            if (tools.length) {
                const w = document.createElement('div');
                w.className = 'self-start flex flex-wrap gap-1';
                tools.forEach(t => {
                    const s = document.createElement('span');
                    s.className = 'rounded-full bg-emerald-500/20 px-2 py-0.5 font-mono text-[11px] text-emerald-200';
                    s.textContent = '⚙ ' + t.tool;
                    w.appendChild(s);
                });
                msgs.appendChild(w);
            }
            if (!mine && meta) {
                const u = meta.usage || {};
                const t = meta.timings || {};
                const line = document.createElement('div');
                line.className = 'self-start w-full max-w-[85%] text-[11px] text-slate-400';
                const total = t.total_ms ?? meta.eval_ms;
                line.innerHTML = `<div class="flex flex-wrap items-center gap-2"><span>⏱ ${fmtMs(total)}</span><span>🔢 ${u.prompt_tokens ?? 0}↑ ${u.completion_tokens ?? 0}↓ = ${u.total_tokens ?? 0} tokens</span><span>⚡ ${meta.tokens_per_sec ?? '?'} tok/s</span></div>${barHtml(t)}`;
                const btn = document.createElement('button');
                btn.className = 'mt-1 rounded-full border border-white/15 px-2 py-0.5 hover:bg-white/10';
                btn.textContent = 'ⓘ detalhes';
                btn.addEventListener('click', () => openInfo(meta));
                line.appendChild(btn);
                msgs.appendChild(line);
            }
            msgs.scrollTop = msgs.scrollHeight;
        }

        async function send(text) {
            const q = (text ?? input.value).trim();
            if (!q) return;
            input.value = '';
            bubble('user', q);
            history.push({ role: 'user', content: q });
            bubble('assistant', '…');
            const typing = msgs.lastChild;
            const t0 = Date.now();
            const tick = setInterval(() => { typing.textContent = `… ${((Date.now() - t0) / 1000).toFixed(1)}s (LLM+MCP, limite 5min)`; }, 200);
            const ctrl = new AbortController();
            const killer = setTimeout(() => ctrl.abort(), 300000);
            try {
                const res = await fetch("{{ route('ai.chat') }}", {
                    method: 'POST',
                    signal: ctrl.signal,
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ messages: history.slice(-20) }),
                });
                const data = await res.json();
                clearInterval(tick); clearTimeout(killer);
                typing.remove();
                if (!res.ok) {
                    bubble('assistant', 'Erro: ' + (data.message || res.status) + (data.detail ? '\n' + data.detail.slice(0, 500) : ''));
                    return;
                }
                const meta = { usage: data.usage, eval_ms: data.eval_ms, tokens_per_sec: data.tokens_per_sec, timings: data.timings, model: data.model, rounds: data.rounds, raw: data.raw, used_tools: data.used_tools || [] };
                bubble('assistant', data.reply || '(sem resposta)', data.used_tools || [], meta);
                history.push({ role: 'assistant', content: data.reply || '' });
            } catch (e) {
                clearInterval(tick); clearTimeout(killer);
                typing.remove();
                bubble('assistant', e.name === 'AbortError' ? 'Tempo esgotado (5min). Tente uma pergunta mais simples.' : 'Falha de rede: ' + e.message);
            }
        }

        form.addEventListener('submit', e => { e.preventDefault(); send(); });
        document.querySelectorAll('.quick').forEach(b => b.addEventListener('click', () => send(b.dataset.quick)));
        bubble('assistant', 'Olá! Posso consultar cursos, turmas, presenças, certificados e ganhos via MCP. O que deseja?');
    </script>
</x-app-layout>
