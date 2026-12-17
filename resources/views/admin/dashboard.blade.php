<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-cyan-300">{{ __('Administração') }}</p>
                <h2 class="mt-2 text-3xl font-semibold text-white leading-tight">{{ __('Painel do administrador') }}</h2>
                <p class="mt-2 max-w-3xl text-sm text-slate-300">
                    {{ __('Gerencie usuários, papéis, cadastros acadêmicos, agenda, financeiro e configurações em um só lugar.') }}
                </p>
            </div>
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center rounded-2xl bg-cyan-500 px-5 py-3 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400">
                {{ __('Gerenciar usuários e papéis') }}
            </a>
        </div>
    </x-slot>

    <div class="min-h-screen bg-[linear-gradient(180deg,#f8fbff_0%,#eef4ff_48%,#f8fafc_100%)] py-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">

            <section class="grid gap-4 md:grid-cols-3 xl:grid-cols-5">
                @foreach (['Usuários' => $stats['users'], 'Admins' => $stats['admins'], 'Alunos' => $stats['students'], 'Instrutores' => $stats['instructors'], 'Turmas' => $stats['classes']] as $label => $value)
                    <article class="rounded-[26px] border border-white/70 bg-white/90 p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-slate-400">{{ $label }}</p>
                        <p class="mt-3 text-3xl font-semibold text-slate-900">{{ number_format($value, 0, ',', '.') }}</p>
                    </article>
                @endforeach
            </section>

            <section class="rounded-[32px] border border-white/70 bg-white/90 p-6 shadow-sm">
                <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Papéis') }}</p>
                        <h3 class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Papéis disponíveis') }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Use a página de usuários para promover/rebaixar qualquer conta.') }}</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-2xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                        {{ __('Atribuir papéis') }}
                    </a>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($roles as $role)
                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200">
                            <span class="font-semibold">{{ $role->name }}</span>
                            <span class="text-slate-500">{{ $role->users_count }} {{ __('usuários') }}</span>
                        </span>
                    @endforeach
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($sections as $section)
                    <article class="flex flex-col rounded-[28px] border border-white/70 bg-white/90 p-6 shadow-[0_20px_60px_-35px_rgba(15,23,42,0.45)]">
                        <div class="flex items-start justify-between gap-4">
                            <h3 class="text-xl font-semibold text-slate-900">{{ $section['title'] }}</h3>
                            @if (! is_null($section['count']))
                                <span class="rounded-2xl bg-slate-900 px-3 py-1 text-sm font-semibold text-white">{{ number_format($section['count'], 0, ',', '.') }}</span>
                            @endif
                        </div>
                        <p class="mt-2 flex-1 text-sm text-slate-500">{{ $section['description'] }}</p>
                        <a href="{{ route($section['route']) }}"
                           class="mt-5 inline-flex items-center justify-center rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white">
                            {{ $section['cta'] }}
                        </a>
                    </article>
                @endforeach
            </section>

        </div>
    </div>
</x-app-layout>
