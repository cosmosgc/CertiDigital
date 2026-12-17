@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-6 sm:px-6 lg:px-8">
  <div class="space-y-6">
    <section class="rounded-[28px] bg-gradient-to-r from-sky-700 to-indigo-700 px-6 py-8 text-white shadow-xl">
      <p class="text-xs uppercase tracking-[0.25em] text-sky-100">{{ __('Portal do aluno') }}</p>
      <h1 class="mt-2 text-3xl font-semibold">{{ __('Pedir matrícula em turmas') }}</h1>
      <p class="mt-2 text-sm text-sky-100/90">{{ __('Escolha uma turma disponível e envie o pedido de matrícula. A secretaria analisa e, ao aprovar, você é matriculado automaticamente.') }}</p>
      <div class="mt-4 flex gap-2">
        <a href="{{ route('my.dashboard') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-sky-800">{{ __('← Minhas turmas') }}</a>
      </div>
    </section>

    @include('my.partials.course-class-requests')
  </div>
</div>
@endsection
