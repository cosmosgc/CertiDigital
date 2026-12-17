@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <div class="space-y-6">
        <section class="overflow-hidden rounded-[28px] bg-gradient-to-r from-cyan-700 via-sky-700 to-blue-700 px-6 py-8 text-white shadow-xl">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <a href="{{ route('course-classes.show', $courseClass) }}" class="text-sm text-cyan-100/90 hover:text-white">{{ __('Voltar para a turma') }}</a>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.25em] text-cyan-100">{{ __('Sessão de presença') }}</p>
                    <h1 id="attendanceName" class="mt-2 text-3xl font-semibold"></h1>
                    <p id="attendanceMeta" class="mt-3 max-w-2xl text-sm text-cyan-50/90"></p>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if(!request()->boolean('guest'))
                        <button id="openSessionModalButton" type="button" class="inline-flex items-center rounded-xl bg-white px-4 py-3 text-sm font-semibold text-cyan-800 shadow">{{ __('Editar sessão') }}</button>
                    @endif
                    <a href="{{ route('course-classes.manage', $courseClass) }}" class="inline-flex items-center rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-sm font-semibold text-white backdrop-blur">{{ __('Gerenciar turma') }}</a>
                    <button id="refreshButton" type="button" class="inline-flex items-center rounded-xl border border-white/25 bg-white/10 px-4 py-3 text-sm font-semibold text-white backdrop-blur">{{ __('Atualizar dados') }}</button>
                </div>
            </div>
        </section>

        @if(request()->boolean('guest'))
            <section class="rounded-[24px] border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                <strong>{{ __('Modo somente leitura.') }}</strong>
                {{ __('Esta sessão foi aberta como convidado; alterações de presença, edição, exclusão e anotações estão desativadas.') }}
            </section>
        @endif

        <section class="grid gap-4 md:grid-cols-5">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Turma') }}</p>
                <p id="className" class="mt-3 text-lg font-semibold text-gray-900"></p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Curso') }}</p>
                <p id="courseTitle" class="mt-3 text-lg font-semibold text-gray-900"></p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Horas da sessão') }}</p>
                <p id="attendanceHours" class="mt-3 text-3xl font-semibold text-gray-900">0h</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Presentes') }}</p>
                <p id="attendanceCount" class="mt-3 text-3xl font-semibold text-gray-900">0</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Presença x faltas') }}</p>
                <p id="attendancePercentage" class="mt-3 text-2xl font-semibold text-gray-900">0% / 0%</p>
                <p id="attendancePercentageMeta" class="mt-2 text-sm text-gray-500">0 {{ __('presentes') }} • 0 {{ __('ausentes') }}</p>
            </div>
        </section>

        {{-- Gerenciar presença: full width --}}
        <section class="rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">{{ __('Gerenciar presença') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ request()->boolean('guest') ? __('Visualização somente leitura da presença nesta sessão.') : __('Clique em cada aluno para alternar entre presente e ausente nesta sessão.') }}
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input id="rosterSearch" type="text" placeholder="{{ __('Buscar aluno...') }}" class="rounded-xl border-gray-300 shadow-sm text-sm sm:w-56">
                    <select id="rosterFilter" class="rounded-xl border-gray-300 text-sm">
                        <option value="all">{{ __('Todos') }}</option>
                        <option value="present">{{ __('Presentes') }}</option>
                        <option value="absent">{{ __('Ausentes') }}</option>
                    </select>
                </div>
            </div>
            <p id="rosterCount" class="mt-3 text-sm text-gray-500"></p>
            <div id="attendanceRoster" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
        </section>

        {{-- Ver como aluno --}}
        <section class="rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">{{ __('Ver como aluno') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Selecione um aluno para visualizar a sessão exatamente como ele vê: exercícios, progresso e respostas enviadas (somente leitura).') }}</p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select id="previewStudent" class="min-w-64 rounded-xl border-gray-300 shadow-sm text-sm">
                        <option value="">{{ __('Selecione um aluno...') }}</option>
                    </select>
                </div>
            </div>

            <div id="previewPresence" class="mt-4 hidden rounded-2xl px-4 py-3 text-sm ring-1"></div>

            <div id="previewEmpty" class="mt-4 rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                {{ __('Escolha um aluno acima para pré-visualizar os exercícios dele nesta sessão.') }}
            </div>

            <div id="previewBody" class="mt-4 hidden">
                <div class="rounded-2xl bg-gray-50 p-4 ring-1 ring-gray-200">
                    <div class="flex justify-between text-sm text-gray-700"><span id="previewStepLabel"></span><span id="previewPctLabel" class="font-semibold"></span></div>
                    <div class="mt-2 h-3 overflow-hidden rounded-full bg-gray-200"><div id="previewBar" class="h-full bg-gradient-to-r from-sky-500 to-emerald-500" style="width:0%"></div></div>
                    <div id="previewTracks" class="mt-3 flex flex-wrap gap-2"></div>
                    <div id="previewSteps" class="mt-2 flex flex-wrap gap-2"></div>
                </div>
                <div id="previewCard" class="mt-4 rounded-[24px] bg-white p-6 ring-1 ring-gray-200"></div>
                <div class="mt-4 flex justify-between">
                    <button id="previewPrevBtn" type="button" class="rounded-xl bg-white px-4 py-2 text-sm ring-1 ring-gray-300">{{ __('← Anterior') }}</button>
                    <button id="previewNextBtn" type="button" class="rounded-xl bg-sky-600 px-4 py-2 text-sm text-white">{{ __('Próximo →') }}</button>
                </div>
            </div>
        </section>

        <section class="{{ request()->boolean('guest') ? 'hidden' : '' }} rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">{{ __('Exercícios desta sessão') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Exercícios do curso aparecem automaticamente em todas as sessões. Anexe abaixo apenas os exercícios extras desta sessão.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3 text-sm">
                    <a id="manageCourseExercisesLink" href="#" class="text-sm text-amber-600 underline">{{ __('Gerenciar exercícios do curso') }}</a>
                    <a href="{{ route('exercises.index') }}" class="text-sm text-purple-600 underline">{{ __('Abrir banco de exercícios') }}</a>
                </div>
            </div>
            <div id="inheritedBox" class="mt-4 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200">
                <h3 class="font-semibold text-amber-900">{{ __('Herdados do curso (automático)') }}</h3>
                <div id="inheritedList" class="mt-2 space-y-2"></div>
            </div>
            <div class="mt-4 flex gap-2">
                <input id="bankSearch" class="flex-1 rounded-xl border-gray-300 shadow-sm" placeholder="{{ __('Buscar no banco para anexar...') }}">
                <button id="bankSearchBtn" type="button" class="rounded-xl bg-purple-600 px-4 py-2 text-white text-sm">{{ __('Buscar') }}</button>
            </div>
            <div id="bankResults" class="mt-3 grid gap-2 md:grid-cols-2"></div>
            <h3 class="mt-6 font-semibold text-gray-800">{{ __('Extras desta sessão (ordem após os herdados)') }}</h3>
            <div id="attachedList" class="mt-2 space-y-2"></div>
            <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <h3 class="font-semibold text-gray-800">{{ __('Submissões / correção') }}</h3>
                <p class="text-xs text-gray-500">{{ __('Filtre por aluno ou use o aluno da pré-visualização.') }}</p>
            </div>
            <div class="mt-2 flex flex-wrap gap-2 text-sm">
                <select id="subStudent" class="rounded-xl border-gray-300"><option value="">{{ __('Todos os alunos') }}</option></select>
                <select id="subStatus" class="rounded-xl border-gray-300"><option value="">{{ __('Todos') }}</option><option value="submitted">{{ __('Aguardando correção') }}</option><option value="graded">{{ __('Corrigidos') }}</option><option value="started">{{ __('Iniciados') }}</option></select>
                <button id="subReload" type="button" class="rounded-xl bg-white px-3 py-2 ring-1 ring-gray-300">{{ __('Recarregar') }}</button>
                <button id="subUsePreview" type="button" class="rounded-xl bg-sky-50 px-3 py-2 text-sky-700 ring-1 ring-sky-200">{{ __('Usar aluno da pré-visualização') }}</button>
            </div>
            <div id="subList" class="mt-3 space-y-2 text-sm"></div>
        </section>

        <section class="{{ request()->boolean('guest') ? 'hidden' : '' }} rounded-[28px] bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900">{{ __('Nova anotação de aluno') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Selecione um aluno presente nesta sessão para registrar uma anotação já vinculada ao registro de presença.') }}</p>
                </div>
                <div id="annotationContext" class="rounded-2xl bg-sky-50 px-4 py-3 text-sm text-sky-800 ring-1 ring-sky-100">
                    {{ __('Nenhum aluno selecionado.') }}
                </div>
            </div>

            <form id="annotationForm" class="mt-6 grid gap-4 lg:grid-cols-[0.9fr,1.1fr]">
                <div class="grid gap-4">
                    <div>
                        <label for="annotationStudent" class="block text-sm font-medium text-gray-700">{{ __('Aluno') }}</label>
                        <select id="annotationStudent" name="student_id" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></select>
                    </div>
                    <div>
                        <label for="annotationDate" class="block text-sm font-medium text-gray-700">{{ __('Data') }}</label>
                        <input id="annotationDate" name="annotation_date" type="date" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm" />
                    </div>
                    <div>
                        <label for="annotationWarningLevel" class="block text-sm font-medium text-gray-700">{{ __('Nível de alerta') }}</label>
                        <select id="annotationWarningLevel" name="warning_level" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></select>
                    </div>
                </div>
                <div class="grid gap-4">
                    <div>
                        <label for="annotationNotes" class="block text-sm font-medium text-gray-700">{{ __('Anotação') }}</label>
                        <textarea id="annotationNotes" name="notes" rows="6" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2 text-white">{{ __('Salvar anotação') }}</button>
                        <button type="button" id="clearAnnotationButton" class="rounded-xl bg-white px-4 py-2 text-gray-700 ring-1 ring-gray-300">{{ __('Limpar') }}</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
</div>

{{-- Editar sessão: modal --}}
@if(!request()->boolean('guest'))
<div id="sessionModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div id="sessionModalBackdrop" class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-lg rounded-[24px] bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">{{ __('Editar sessão') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Atualize nome, data e duração da sessão. O progresso dos alunos será recalculado automaticamente.') }}</p>
            </div>
            <button id="closeSessionModalButton" type="button" class="rounded-xl bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-200">✕</button>
        </div>
        <form id="attendanceForm" class="mt-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">{{ __('Nome') }}</label>
                <input type="text" name="name" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm" placeholder="{{ __('Padrão: Attendance #ID') }}">
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Data') }}</label>
                    <input type="date" name="attendance_date" value="{{ $courseClassAttendance->attendance_date ? \Illuminate\Support\Carbon::parse($courseClassAttendance->attendance_date)->format('Y-m-d') : '' }}" required class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">{{ __('Horas') }}</label>
                    <input type="number" min="0.25" step="0.25" name="duration_hours" value="1" class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm">
                </div>
            </div>
            <div class="flex flex-wrap justify-between gap-3 pt-2">
                <button type="button" id="deleteAttendanceButton" class="rounded-xl bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-100">{{ __('Excluir sessão') }}</button>
                <div class="flex gap-3">
                    <button type="button" id="cancelSessionModalButton" class="rounded-xl bg-white px-4 py-2 text-sm text-gray-700 ring-1 ring-gray-300">{{ __('Cancelar') }}</button>
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Salvar sessão') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@else
<form id="attendanceForm" class="hidden"><input type="hidden" name="name"><input type="hidden" name="attendance_date"><input type="hidden" name="duration_hours"></form>
<button id="deleteAttendanceButton" type="button" class="hidden"></button>
@endif

<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const currentUserId = @json(auth()->id());
const apiBase = @json(url('/api'));
const isGuestMode = @json(request()->boolean('guest'));
const classId = @json($courseClass->id);
const attendanceId = @json($courseClassAttendance->id);
const attendanceName = document.getElementById('attendanceName');
const attendanceMeta = document.getElementById('attendanceMeta');
const className = document.getElementById('className');
const courseTitle = document.getElementById('courseTitle');
const attendanceHours = document.getElementById('attendanceHours');
const attendanceCount = document.getElementById('attendanceCount');
const attendancePercentage = document.getElementById('attendancePercentage');
const attendancePercentageMeta = document.getElementById('attendancePercentageMeta');
const attendanceForm = document.getElementById('attendanceForm');
const attendanceRoster = document.getElementById('attendanceRoster');
const deleteAttendanceButton = document.getElementById('deleteAttendanceButton');
const refreshButton = document.getElementById('refreshButton');
const rosterSearch = document.getElementById('rosterSearch');
const rosterFilter = document.getElementById('rosterFilter');
const rosterCount = document.getElementById('rosterCount');
const annotationForm = document.getElementById('annotationForm');
const annotationStudent = document.getElementById('annotationStudent');
const annotationDate = document.getElementById('annotationDate');
const annotationWarningLevel = document.getElementById('annotationWarningLevel');
const annotationNotes = document.getElementById('annotationNotes');
const annotationContext = document.getElementById('annotationContext');
const clearAnnotationButton = document.getElementById('clearAnnotationButton');
const classShowUrl = @json(route('course-classes.show', $courseClass));
const studentAnnotationStoreUrl = @json(route('api.student-annotations.store'));

let classData = null;
let attendanceData = null;

const warningLabels = [
    @json(__('0 - Nota simples')),
    @json(__('1 - Observação leve')),
    @json(__('2 - Atenção')),
    @json(__('3 - Advertência séria')),
    @json(__('4 - Advertência grave')),
];
annotationDate.value = new Date().toISOString().slice(0, 10);
function formatHours(value) {
    const numeric = Number(value ?? 0);
    return `${numeric % 1 === 0 ? numeric.toFixed(0) : numeric.toFixed(2)}h`;
}

function formatDateInputValue(value) {
    if (!value) return '';

    return String(value).slice(0, 10);
}

function getAttendance() {
    return (classData?.attendances || []).find(attendance => String(attendance.id) === String(attendanceId)) || null;
}

function getAttendanceRecordMap() {
    return new Map((attendanceData?.records || []).map(record => [String(record.student_id), record]));
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function populateAnnotationWarningLevels() {
    annotationWarningLevel.innerHTML = warningLabels.map((label, index) => `
        <option value="${index}">${label}</option>
    `).join('');
}

function getAnnotationStudentOptions() {
    const attendanceRecordMap = getAttendanceRecordMap();

    return (classData?.enrollments || [])
        .map(enrollment => {
            const record = attendanceRecordMap.get(String(enrollment.student_id));

            if (!record) {
                return null;
            }

            return {
                studentId: enrollment.student_id,
                recordId: record.id,
                label: `${enrollment.student?.full_name || ''} • ${enrollment.student?.email || ''}`,
            };
        })
        .filter(Boolean)
        .sort((left, right) => left.label.localeCompare(right.label));
}

function renderAnnotationStudentOptions(selectedStudentId = '') {
    const options = getAnnotationStudentOptions();

    annotationStudent.innerHTML = `
        <option value="">{{ __('Selecione um aluno presente') }}</option>
        ${options.map(option => `
            <option value="${option.studentId}" data-record-id="${option.recordId}" ${String(option.studentId) === String(selectedStudentId) ? 'selected' : ''}>
                ${escapeHtml(option.label)}
            </option>
        `).join('')}
    `;

    updateAnnotationContext();
}

function updateAnnotationContext() {
    const selectedOption = annotationStudent.selectedOptions[0];
    const recordId = selectedOption?.dataset.recordId;
    const studentLabel = selectedOption?.textContent?.trim();

    if (!recordId) {
        annotationContext.textContent = @json(__('Nenhum aluno selecionado.'));
        return;
    }

    annotationContext.textContent = `${studentLabel} • {{ __('Registro de presença') }} #${recordId}`;
}

function selectAnnotationTarget(studentId, recordId) {
    const targetOption = Array.from(annotationStudent.options).find(option => (
        String(option.value) === String(studentId) && String(option.dataset.recordId) === String(recordId)
    ));

    if (!targetOption) {
        return;
    }

    annotationStudent.value = String(studentId);
    updateAnnotationContext();
    annotationNotes.focus();
    annotationForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function resetAnnotationForm() {
    annotationForm.reset();
    annotationDate.value = new Date().toISOString().slice(0, 10);
    annotationWarningLevel.value = '0';
    renderAnnotationStudentOptions('');
}

function getProgressPercent(hours, workload) {
    const workloadValue = Number(workload ?? 0);

    if (!workloadValue) return 0;

    return Math.min(100, Math.round((Number(hours ?? 0) / workloadValue) * 100));
}

function getAttendanceRatio(presentCount, totalCount) {
    if (!totalCount) {
        return { presentPercent: 0, absentPercent: 0 };
    }

    const presentPercent = Math.round((presentCount / totalCount) * 100);

    return {
        presentPercent,
        absentPercent: 100 - presentPercent,
    };
}

async function fetchAttendanceData() {
    const res = await fetch(`{{ route("api.course-classes.show", ["course_class" => "__ID__"]) }}`.replace('__ID__', classId), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    });

    classData = await res.json();
    attendanceData = getAttendance();

    if (!attendanceData) {
        window.location.href = classShowUrl;
        return;
    }

    renderAttendance();
}

// ---- Session modal ----
const sessionModal = document.getElementById('sessionModal');
function openSessionModal() {
    if (!sessionModal) return;
    sessionModal.classList.remove('hidden');
    sessionModal.classList.add('flex');
}
function closeSessionModal() {
    if (!sessionModal) return;
    sessionModal.classList.add('hidden');
    sessionModal.classList.remove('flex');
}
document.getElementById('openSessionModalButton')?.addEventListener('click', openSessionModal);
document.getElementById('closeSessionModalButton')?.addEventListener('click', closeSessionModal);
document.getElementById('cancelSessionModalButton')?.addEventListener('click', closeSessionModal);
document.getElementById('sessionModalBackdrop')?.addEventListener('click', closeSessionModal);
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSessionModal(); });

function renderAttendance() {
    className.textContent = classData.name;
    courseTitle.textContent = classData.course?.title || '';
    attendanceName.textContent = attendanceData.name;
    attendanceMeta.textContent = `${formatDateInputValue(attendanceData.attendance_date)} • ${formatHours(attendanceData.duration_hours)}`;
    attendanceHours.textContent = formatHours(attendanceData.duration_hours);
    if (attendanceForm.name) attendanceForm.name.value = attendanceData.name ?? '';
    if (attendanceForm.attendance_date) attendanceForm.attendance_date.value = formatDateInputValue(attendanceData.attendance_date);
    if (attendanceForm.duration_hours) attendanceForm.duration_hours.value = attendanceData.duration_hours ?? 1;
    renderAnnotationStudentOptions(annotationStudent.value);
    renderStudentSelectors();

    const enrollments = classData?.enrollments || [];
    const attendanceRecordMap = getAttendanceRecordMap();
    const workloadHours = Number(classData?.course?.workload_hours ?? 0);
    const presentCount = attendanceData.records?.length || 0;
    const absentCount = Math.max(enrollments.length - presentCount, 0);
    const { presentPercent, absentPercent } = getAttendanceRatio(presentCount, enrollments.length);

    attendanceCount.textContent = presentCount;
    attendancePercentage.textContent = `${presentPercent}% / ${absentPercent}%`;
    attendancePercentageMeta.textContent = `${presentCount} {{ __('presentes') }} • ${absentCount} {{ __('ausentes') }}`;

    if (!enrollments.length) {
        attendancePercentage.textContent = '0% / 0%';
        attendancePercentageMeta.textContent = `0 {{ __('presentes') }} • 0 {{ __('ausentes') }}`;
        attendanceRoster.innerHTML = `
            <div class="col-span-full rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-gray-500">
                {{ __('Nenhum aluno está matriculado nesta turma.') }}
            </div>
        `;
        if (rosterCount) rosterCount.textContent = '';
        return;
    }

    renderRoster();
}

function filteredEnrollments() {
    const enrollments = classData?.enrollments || [];
    const recordMap = getAttendanceRecordMap();
    const q = (rosterSearch?.value || '').toLowerCase().trim();
    const f = rosterFilter?.value || 'all';
    return enrollments.filter(en => {
        const present = recordMap.has(String(en.student_id));
        if (f === 'present' && !present) return false;
        if (f === 'absent' && present) return false;
        if (q) {
            const hay = `${en.student?.full_name || ''} ${en.student?.email || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
}

function renderRoster() {
    const enrollments = classData?.enrollments || [];
    const list = filteredEnrollments();
    const attendanceRecordMap = getAttendanceRecordMap();
    const workloadHours = Number(classData?.course?.workload_hours ?? 0);

    if (rosterCount) {
        const presentTotal = attendanceData.records?.length || 0;
        rosterCount.textContent = `${list.length} / ${enrollments.length} {{ __('alunos exibidos') }} • ${presentTotal} {{ __('presentes') }}`;
    }

    if (!list.length) {
        attendanceRoster.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-gray-500">{{ __('Nenhum aluno corresponde ao filtro.') }}</div>`;
        return;
    }

    attendanceRoster.innerHTML = list.map(enrollment => {
        const record = attendanceRecordMap.get(String(enrollment.student_id));
        const present = Boolean(record);
        const progressHours = Number(enrollment.progress_hours ?? 0);
        const progressPercent = getProgressPercent(progressHours, workloadHours);
        const grade = record?.grade ?? '';

        return `
            <div
                class="attendanceToggle relative w-full rounded-2xl border p-4 pr-24 text-left transition ${isGuestMode ? 'cursor-default' : 'cursor-pointer'} ${present ? 'border-emerald-300 bg-emerald-50 hover:bg-emerald-100/70' : 'border-gray-200 bg-white hover:bg-gray-50'}"
                data-student-id="${enrollment.student_id}"
                data-record-id="${record?.id ?? ''}"
            >
                <span class="absolute right-4 top-4 rounded-full px-3 py-1 text-xs font-semibold ${present ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700'}">
                    ${present ? @json(__('Presente')) : @json(__('Ausente'))}
                </span>
                <div class="min-w-0">
                    <div class="pr-2">
                        <p class="text-base font-semibold text-gray-900">${escapeHtml(enrollment.student?.full_name || '')}</p>
                        <p class="mt-1 break-all text-sm text-gray-500">${escapeHtml(enrollment.student?.email || '')}</p>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                    <span class="text-gray-500">{{ __('Progresso atual') }}</span>
                    <span class="font-medium text-gray-900">${formatHours(progressHours)} (${progressPercent}%)</span>
                </div>
                <div class="mt-3 flex items-center gap-3 ${isGuestMode ? 'hidden' : ''}">
                    <label class="text-xs font-medium text-gray-600">{{ __('Nota') }}</label>
                    <input type="number" min="0" max="100" step="0.01" class="gradeInput block w-24 rounded-lg border-gray-300 shadow-sm text-sm" data-student-id="${enrollment.student_id}" value="${escapeHtml(grade)}" ${present ? '' : 'disabled'}>
                </div>
                <div class="mt-3 flex flex-wrap justify-end gap-2">
                    <button type="button" class="previewAsButton rounded-xl bg-white px-3 py-2 text-xs font-semibold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-50" data-student-id="${enrollment.student_id}">
                        {{ __('Ver como aluno') }}
                    </button>
                    ${!isGuestMode && present ? `
                        <button
                            type="button"
                            class="openAnnotationButton rounded-xl bg-sky-600 px-3 py-2 text-sm font-medium text-white"
                            data-student-id="${enrollment.student_id}"
                            data-record-id="${record.id}"
                        >
                            {{ __('Anotar ocorrência') }}
                        </button>
                    ` : (!isGuestMode && !present ? `<span class="w-full text-right text-xs text-gray-400">{{ __('Crie o registro de presença para anotar nesta sessão.') }}</span>` : '')}
                </div>
            </div>
        `;
    }).join('');
}

rosterSearch?.addEventListener('input', renderRoster);
rosterFilter?.addEventListener('change', renderRoster);

// ---- Ver como aluno (read-only preview) ----
const previewStudent = document.getElementById('previewStudent');
const previewEmpty = document.getElementById('previewEmpty');
const previewBody = document.getElementById('previewBody');
const previewPresence = document.getElementById('previewPresence');
const previewCard = document.getElementById('previewCard');
const previewStepsEl = document.getElementById('previewSteps');
const previewTracksEl = document.getElementById('previewTracks');
const previewBar = document.getElementById('previewBar');
const previewStepLabel = document.getElementById('previewStepLabel');
const previewPctLabel = document.getElementById('previewPctLabel');
const subStudent = document.getElementById('subStudent');
let previewData = null;
let previewIdx = 0;
let previewTrack = null;

function renderStudentSelectors() {
    const enrollments = [...(classData?.enrollments || [])].sort((a, b) =>
        String(a.student?.full_name || '').localeCompare(String(b.student?.full_name || '')));
    const recordMap = getAttendanceRecordMap();
    const keepPreview = previewStudent.value;
    const keepSub = subStudent ? subStudent.value : '';

    previewStudent.innerHTML = `<option value="">{{ __('Selecione um aluno...') }}</option>` + enrollments.map(en =>
        `<option value="${en.student_id}" ${String(en.student_id) === String(keepPreview) ? 'selected' : ''}>${escapeHtml(en.student?.full_name || ('#'+en.student_id))} ${recordMap.has(String(en.student_id)) ? '• ' + @json(__('presente')) : '• ' + @json(__('ausente'))}</option>`
    ).join('');

    if (subStudent) {
        subStudent.innerHTML = `<option value="">{{ __('Todos os alunos') }}</option>` + enrollments.map(en =>
            `<option value="${en.student_id}" ${String(en.student_id) === String(keepSub) ? 'selected' : ''}>${escapeHtml(en.student?.full_name || ('#'+en.student_id))}</option>`
        ).join('');
    }
}

async function loadPreview(studentId) {
    if (!studentId) {
        previewData = null;
        previewEmpty.classList.remove('hidden');
        previewBody.classList.add('hidden');
        previewPresence.classList.add('hidden');
        return;
    }
    const recordMap = getAttendanceRecordMap();
    const record = recordMap.get(String(studentId));
    const enrollment = (classData?.enrollments || []).find(e => String(e.student_id) === String(studentId));
    const label = enrollment?.student?.full_name || ('#' + studentId);

    previewPresence.classList.remove('hidden');
    if (record) {
        previewPresence.className = 'mt-4 rounded-2xl px-4 py-3 text-sm ring-1 bg-emerald-50 text-emerald-800 ring-emerald-200';
        previewPresence.textContent = `${label} • {{ __('presente nesta sessão') }} ({{ __('registro') }} #${record.id}) — {{ __('abaixo está exatamente o que ele vê em Meus exercícios') }}.`;
    } else {
        previewPresence.className = 'mt-4 rounded-2xl px-4 py-3 text-sm ring-1 bg-amber-50 text-amber-800 ring-amber-200';
        previewPresence.textContent = `${label} • {{ __('ausente nesta sessão (sem registro de presença)') }} — {{ __('os exercícios aparecem, mas o aluno ausente normalmente não realiza a sessão') }}.`;
    }

    const r = await fetch(`${apiBase}/attendances/${attendanceId}/exercise-progress?student_id=${studentId}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!r.ok) {
        previewEmpty.classList.remove('hidden');
        previewEmpty.textContent = @json(__('Não foi possível carregar o progresso deste aluno.'));
        previewBody.classList.add('hidden');
        return;
    }
    previewData = await r.json();
    previewIdx = 0;
    previewTrack = (previewData.tracks || [])[0]?.track ?? previewData.steps[0]?.track ?? null;
    // land on the first open exercise of the first track, like the student sees
    const firstOpen = previewData.steps.findIndex(s => s.track === previewTrack && !s.locked && !s.finished);
    if (firstOpen >= 0) previewIdx = firstOpen;
    previewEmpty.classList.add('hidden');
    previewBody.classList.remove('hidden');
    renderPreview();
}

function previewTrackSteps() {
    if (!previewData) return [];
    return previewData.steps.map((s, i) => ({ ...s, _i: i })).filter(s => s.track === previewTrack);
}

function renderPreview() {
    if (!previewData || !previewData.steps.length) {
        previewCard.innerHTML = `<p class="text-sm text-gray-500">{{ __('Nenhum exercício nesta sessão.') }}</p>`;
        previewStepsEl.innerHTML = '';
        if (previewTracksEl) previewTracksEl.innerHTML = '';
        previewBar.style.width = '0%';
        previewStepLabel.textContent = '';
        previewPctLabel.textContent = previewData ? `0/${previewData.total} • 0%` : '';
        return;
    }
    if (!previewData.steps.some(s => s.track === previewTrack)) previewTrack = previewData.steps[0].track;
    previewIdx = Math.max(0, Math.min(previewIdx, previewData.steps.length - 1));
    const total = previewData.steps.length;
    const done = previewData.steps.filter(s => s.finished).length;
    previewBar.style.width = previewData.percent + '%';
    previewPctLabel.textContent = `${done}/${total} • ${previewData.percent}%`;
    const list = previewTrackSteps();
    const posInTrack = list.findIndex(s => s._i === previewIdx);
    previewStepLabel.textContent = `${previewTrack} • {{ __('Exercício') }} ${posInTrack >= 0 ? posInTrack + 1 : '-'} {{ __('de') }} ${list.length}`;
    if (previewTracksEl) previewTracksEl.innerHTML = (previewData.tracks || []).map(t =>
        `<button data-track="${t.track}" class="rounded-full px-3 py-1 text-xs font-semibold ${t.track === previewTrack ? 'bg-sky-600 text-white' : 'bg-gray-100 text-gray-600'}">${t.label} ${t.finished}/${t.total}${t.percent === 100 ? ' ✓' : ''}</button>`
    ).join('');
    previewStepsEl.innerHTML = list.map((s, k) =>
        `<button data-i="${s._i}" ${s.locked ? 'disabled' : ''} class="rounded-full px-3 py-1 text-xs font-semibold ${s.finished ? 'bg-emerald-500 text-white' : (s._i === previewIdx ? 'bg-sky-600 text-white' : (s.locked ? 'bg-gray-100 text-gray-400 opacity-60' : 'bg-gray-100 text-gray-600'))}">${k + 1}${s.finished ? ' ✓' : (s.locked ? ' 🔒' : '')}</button>`
    ).join('');

    const st = previewData.steps[previewIdx], ex = st.exercise, sub = st.submission;
    if (st.locked) {
        previewCard.innerHTML = `<p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Visão do aluno (somente leitura)') }} • ${escapeHtml(st.track)}</p><h2 class="mt-1 text-xl font-semibold">${escapeHtml(ex.title)} 🔒</h2><p class="mt-2 text-sm text-gray-600">{{ __('Bloqueado para o aluno até concluir a aula anterior da trilha.') }}</p>` + previewAdminBar(ex.id, sub);
        return;
    }
    let body = '';
    if (ex.instructions) body += `<div class="rounded-xl bg-sky-50 p-3 text-sm text-sky-900">${ex.instructions}</div>`;
    if (ex.description) body += `<p class="mt-2 text-sm text-gray-600">${escapeHtml(ex.description)}</p>`;
    if (ex.attachment_path) body += `<span class="mt-2 inline-block text-sm text-gray-400">⬇ ${escapeHtml(ex.attachment_name || 'material de apoio')} ({{ __('disponível para o aluno') }})</span>`;
    if (ex.type === 'multiple_choice') {
        body += `<div class="mt-4 space-y-2">${(ex.options || []).map(o => {
            const selected = sub?.selected_option_id == o.id;
            const correct = !!o.is_correct;
            const cls = selected ? (correct ? 'border-emerald-500 bg-emerald-50' : 'border-red-400 bg-red-50') : (correct && sub?.status === 'graded' ? 'border-emerald-300 bg-emerald-50/50' : 'border-gray-200 bg-white');
            return `<div class="flex gap-3 rounded-xl border p-3 ${cls}"><input type="radio" disabled ${selected ? 'checked' : ''} class="mt-1"><span class="text-sm">${escapeHtml(o.option_text)} ${selected ? ' <b>(' + @json(__('resposta do aluno')) + ')</b>' : ''} ${correct && sub?.status === 'graded' ? ' <span class="text-emerald-600">✓</span>' : ''}</span></div>`;
        }).join('')}</div>`;
    }
    if (ex.type === 'open_text') {
        body += sub?.open_answer
            ? `<div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-800 whitespace-pre-wrap">${escapeHtml(sub.open_answer)}</div>`
            : `<p class="mt-4 text-sm italic text-gray-400">{{ __('Aluno ainda não respondeu.') }}</p>`;
    }
    if (ex.type === 'file_upload') {
        const upFiles = (sub?.files?.length ? sub.files : (sub?.file_name ? [{ name: sub.file_name }] : []));
        body += upFiles.length
            ? `<div class="mt-4 text-sm"><p>{{ __('Arquivos enviados:') }} <b>${upFiles.length}</b>${ex.min_files ? ` (mínimo ${ex.min_files})` : ''}</p><ul class="mt-1 space-y-1">${upFiles.map(f => `<li>📄 ${escapeHtml(f.name || '').trim() || '{{ __('arquivo') }}'}</li>`).join('')}</ul><p class="mt-1 text-gray-500">status: ${escapeHtml(sub.status || '')}</p></div>`
            : `<p class="mt-4 text-sm italic text-gray-400">{{ __('Nenhum arquivo enviado.') }}</p>`;
        if (sub?.open_answer) body += `<div class="mt-2 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm whitespace-pre-wrap">${escapeHtml(sub.open_answer)}</div>`;
    }
    if (ex.type === 'custom_html') {
        const payload = sub?.result_payload ? escapeHtml(JSON.stringify(sub.result_payload).slice(0, 500)) : '';
        body += sub?.result_payload
            ? `<div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 text-xs text-gray-700"><p class="font-semibold text-gray-500 uppercase tracking-wide">{{ __('Resultado interativo enviado') }}</p><pre class="mt-1 whitespace-pre-wrap">${payload}</pre></div>`
            : `<p class="mt-4 text-sm italic text-gray-400">{{ __('Exercício interativo ainda não concluído pelo aluno.') }}</p>`;
    }
    if (sub?.score != null) body += `<p class="mt-3 text-sm">{{ __('Nota:') }} <b>${escapeHtml(sub.score)}</b> • status: ${escapeHtml(sub.status || '')}</p>`;
    else if (sub) body += `<p class="mt-3 text-sm text-gray-500">status: ${escapeHtml(sub.status || '')} • {{ __('ainda sem nota') }}</p>`;
    else body += `<p class="mt-3 text-sm text-gray-400">{{ __('Sem submissão.') }}</p>`;
    if (sub?.feedback) body += `<p class="mt-1 text-sm text-gray-600">Feedback: ${escapeHtml(sub.feedback)}</p>`;

    previewCard.innerHTML = `<p class="text-xs font-semibold uppercase tracking-[0.2em] text-gray-400">{{ __('Visão do aluno (somente leitura)') }} • ${escapeHtml(ex.type)} • ${escapeHtml(ex.points)} pts ${st.finished ? '• ✓ ' + @json(__('concluído')) : '• ' + @json(__('pendente')))}</p><h2 class="mt-1 text-xl font-semibold">${escapeHtml(ex.title)}</h2>` + body + previewAdminBar(ex.id, sub);
}

function previewAdminBar(exId, sub) {
    if (isGuestMode) return '';
    const finished = !!sub && (sub.status === 'submitted' || sub.status === 'graded');
    return `<div class="mt-4 flex flex-wrap gap-2 rounded-xl bg-amber-50 p-3 ring-1 ring-amber-200">
        <span class="w-full text-xs font-bold uppercase tracking-widest text-amber-700">{{ __('Ação do instrutor') }}</span>
        ${finished
            ? `<button data-override="reopened" data-ex="${exId}" class="rounded-xl bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-300">{{ __('↩ Reabrir (voltar a pendente)') }}</button>`
            : `<button data-override="cleared" data-ex="${exId}" class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">{{ __('✓ Marcar como concluído') }}</button>`}
        <span data-override-msg class="text-xs"></span>
    </div>`;
}

previewStudent?.addEventListener('change', (e) => loadPreview(e.target.value));
previewTracksEl?.addEventListener('click', (e) => { const b = e.target.closest('[data-track]'); if (!b || !previewData) return; previewTrack = b.dataset.track; const list = previewTrackSteps(); const open = list.find(s => !s.locked); previewIdx = (open ? open._i : (list[0]?._i ?? 0)); renderPreview(); });
previewCard?.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-override]');
    if (!b || isGuestMode) return;
    const action = b.dataset.override;
    if (!confirm(action === 'cleared' ? @json(__('Marcar este exercício como concluído para o aluno?')) : @json(__('Reabrir este exercício (voltar a pendente)?'))) return;
    const msg = previewCard.querySelector('[data-override-msg]');
    const r = await fetch(`${apiBase}/course-class-attendances/${attendanceId}/progress-override`, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-User-Id': currentUserId, Accept: 'application/json' }, body: JSON.stringify({ student_id: Number(previewStudent.value), class_exercise_id: Number(b.dataset.ex), action, user_id: currentUserId }) });
    if (r.ok) { loadPreview(previewStudent.value); loadSubs(); }
    else if (msg) { const j = await r.json().catch(() => null); msg.innerHTML = `<span class="text-red-600">${escapeHtml(j?.message || ('Erro ' + r.status))}</span>`; }
});
previewStepsEl?.addEventListener('click', (e) => { const b = e.target.closest('[data-i]'); if (!b || b.disabled || !previewData) return; previewIdx = Number(b.dataset.i); renderPreview(); });
document.getElementById('previewPrevBtn')?.addEventListener('click', () => { const list = previewTrackSteps().map(s => s._i).sort((a, b) => a - b); const p = list.filter(i => i < previewIdx).pop(); if (p != null) { previewIdx = p; renderPreview(); } });
document.getElementById('previewNextBtn')?.addEventListener('click', () => { const list = previewTrackSteps().map(s => s._i).sort((a, b) => a - b); const n = list.find(i => i > previewIdx && !previewData.steps[i].locked); if (n != null) { previewIdx = n; renderPreview(); } });

attendanceForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (isGuestMode) return;

    const res = await fetch(`{{ route("api.course-class-attendances.update", ["course_class_attendance" => "__ID__"]) }}`.replace('__ID__', attendanceId), {
        method: 'PUT',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-User-Id': currentUserId,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            name: attendanceForm.name.value || null,
            attendance_date: attendanceForm.attendance_date.value,
            duration_hours: attendanceForm.duration_hours.value || 1,
            user_id: currentUserId
        })
    });

    if (res.ok) {
        closeSessionModal();
        await fetchAttendanceData();
    } else {
        const error = await res.json().catch(() => null);
        alert(error?.message || @json(__('Erro ao salvar sessão')));
    }
});

async function saveGrade(input) {
    const toggleButton = input.closest('.attendanceToggle');
    if (!toggleButton) return;

    const recordId = toggleButton.dataset.recordId;
    if (!recordId) return;

    const grade = input.value || null;
    const res = await fetch(`{{ route("api.course-class-attendance-records.update", ["course_class_attendance_record" => "__ID__"]) }}`.replace('__ID__', recordId), {
        method: 'PUT',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-User-Id': currentUserId,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ grade })
    });

    if (!res.ok) {
        alert(@json(__('Erro ao salvar nota')));
    }
}

document.addEventListener('input', (e) => {
    if (isGuestMode) return;
    const input = e.target.closest('.gradeInput');
    if (!input) return;

    clearTimeout(input._gradeTimer);
    input._gradeTimer = setTimeout(() => saveGrade(input), 500);
});

attendanceRoster.addEventListener('click', async (e) => {
    const previewBtn = e.target.closest('.previewAsButton');
    if (previewBtn) {
        e.stopPropagation();
        previewStudent.value = String(previewBtn.dataset.studentId);
        await loadPreview(previewBtn.value || previewBtn.dataset.studentId);
        document.getElementById('previewStudent').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    if (isGuestMode) return;

    const annotationButton = e.target.closest('.openAnnotationButton');
    if (annotationButton) {
        e.stopPropagation();
        selectAnnotationTarget(annotationButton.dataset.studentId, annotationButton.dataset.recordId);
        return;
    }

    const gradeInput = e.target.closest('.gradeInput');
    if (gradeInput) return;

    const toggleButton = e.target.closest('.attendanceToggle');
    if (!toggleButton) return;

    const recordId = toggleButton.dataset.recordId;
    const studentId = toggleButton.dataset.studentId;
    toggleButton.disabled = true;

    let res;

    if (recordId) {
        res = await fetch(`{{ route("api.course-class-attendance-records.destroy", ["course_class_attendance_record" => "__ID__"]) }}`.replace('__ID__', recordId), {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-User-Id': currentUserId,
                'Accept': 'application/json'
            }
        });
    } else {
        const gradeInput = toggleButton.querySelector('.gradeInput');
        const gradeValue = gradeInput ? (gradeInput.value || null) : null;

        res = await fetch(`{{ route("api.course-class-attendances.records.store", ["course_class_attendance" => "__ID__"]) }}`.replace('__ID__', attendanceId), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-User-Id': currentUserId,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                student_id: studentId,
                grade: gradeValue,
                user_id: currentUserId
            })
        });
    }

    if (res.ok) {
        await fetchAttendanceData();
        if (previewStudent.value) await loadPreview(previewStudent.value);
    } else {
        const error = await res.json().catch(() => null);
        alert(error?.message || (recordId ? @json(__('Erro ao remover presença')) : @json(__('Erro ao adicionar presença'))));
        toggleButton.disabled = false;
    }
});

deleteAttendanceButton.addEventListener('click', async () => {
    if (isGuestMode) return;

    if (!confirm(@json(__('Excluir esta sessão de presença?')))) return;

    const res = await fetch(`{{ route("api.course-class-attendances.destroy", ["course_class_attendance" => "__ID__"]) }}`.replace('__ID__', attendanceId), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': token,
            'X-User-Id': currentUserId,
            'Accept': 'application/json'
        }
    });

    if (res.ok) {
        window.location.href = classShowUrl;
    } else {
        alert(@json(__('Erro ao excluir sessão')));
    }
});

refreshButton.addEventListener('click', async () => { await fetchAttendanceData(); if (previewStudent.value) await loadPreview(previewStudent.value); });
annotationStudent.addEventListener('change', updateAnnotationContext);
clearAnnotationButton.addEventListener('click', resetAnnotationForm);
annotationForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (isGuestMode) return;

    const selectedOption = annotationStudent.selectedOptions[0];
    const recordId = selectedOption?.dataset.recordId;

    if (!annotationStudent.value || !recordId) {
        alert(@json(__('Selecione um aluno com presença registrada nesta sessão.')));
        return;
    }

    const res = await fetch(studentAnnotationStoreUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-User-Id': currentUserId,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            user_id: currentUserId,
            student_id: Number(annotationStudent.value),
            course_class_id: classId,
            course_class_attendance_record_id: Number(recordId),
            annotation_date: annotationDate.value,
            warning_level: Number(annotationWarningLevel.value),
            notes: annotationNotes.value
        })
    });

    if (res.ok) {
        resetAnnotationForm();
        alert(@json(__('Anotação salva com sucesso.')));
    } else {
        const error = await res.json().catch(() => null);
        alert(error?.message || @json(__('Erro ao salvar anotação.')));
    }
});

populateAnnotationWarningLevels();
fetchAttendanceData().then(()=>{ try{ loadAttached(); loadSubs(); searchBank(); }catch(e){} });

// ---- Exercises attach + submissions ----
const bankSearch=document.getElementById('bankSearch'), bankSearchBtn=document.getElementById('bankSearchBtn'), bankResults=document.getElementById('bankResults'), attachedList=document.getElementById('attachedList'), subList=document.getElementById('subList'), inheritedList=document.getElementById('inheritedList');
function getCourseId(){ return classData?.course?.id || classData?.course_id || null; }
async function loadAttached(){ if(isGuestMode) return;
  const courseId = getCourseId();
  const manageLink = document.getElementById('manageCourseExercisesLink');
  if (manageLink && courseId) manageLink.href = @json(url('/courses')) + `/${courseId}`;
  if (courseId) {
    try {
      const rc = await fetch(`${apiBase}/courses/${courseId}/exercises`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':currentUserId}});
      const jc = await rc.json();
      inheritedList.innerHTML=(jc||[]).map((l,i)=>`<div class="flex items-center justify-between rounded-xl border border-amber-200 bg-white px-3 py-2"><span class="text-sm"><b>${i+1}.</b> ${escapeHtml(l.exercise?.title)} <span class="text-gray-400">(${escapeHtml(l.exercise?.type)})</span> <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">curso</span></span></div>`).join('')||'<p class="text-sm text-amber-800/70">Nenhum exercício no curso. Adicione na página do curso.</p>';
    } catch(e) { inheritedList.innerHTML=''; }
  }
  const r=await fetch(`${apiBase}/course-class-attendances/${attendanceId}/exercises`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':currentUserId}}); const j=await r.json();
  attachedList.innerHTML=(j||[]).map((l,i)=>`<div class="flex items-center justify-between rounded-xl border px-3 py-2"><span class="text-sm"><b>${i+1}.</b> ${escapeHtml(l.exercise?.title)} <span class="text-gray-400">(${escapeHtml(l.exercise?.type)})</span></span><span class="flex gap-1"><button data-up="${l.id}" class="px-2">↑</button><button data-down="${l.id}" class="px-2">↓</button><button data-detach="${l.id}" class="text-red-500 px-2">✕</button></span></div>`).join('')||'<p class="text-sm text-gray-500">Nenhum exercício extra nesta sessão.</p>';
  attachedList._ids=(j||[]).map(x=>x.id); }
async function searchBank(){ if(isGuestMode) return; const q=bankSearch.value||''; const r=await fetch(`${apiBase}/course-class-attendances/${attendanceId}/bank?search=${encodeURIComponent(q)}`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':currentUserId}}); const j=await r.json();
  bankResults.innerHTML=(j.data||[]).map(e=>{
    const disabled = e.attached || e.inherited;
    const label = e.attached ? 'Anexado' : (e.inherited ? 'Herdado do curso' : 'Anexar');
    return `<div class="rounded-xl border p-3 text-sm"><p class="font-semibold">${escapeHtml(e.title)}</p><p class="text-xs text-gray-500">${escapeHtml(e.type)} • ${escapeHtml(e.points)} pts ${e.attached ? '• ✓ anexado' : ''}${e.inherited ? '• ⬆ herdado do curso' : ''}</p><button data-attach="${e.id}" ${disabled ? 'disabled class="mt-2 rounded-lg bg-gray-200 px-3 py-1.5 text-gray-500 text-xs"' : 'class="mt-2 rounded-lg bg-purple-600 px-3 py-1.5 text-white text-xs"'}>${label}</button></div>`; }).join(''); }
async function loadSubs(){ if(isGuestMode) return; const st=document.getElementById('subStatus').value; const stu=subStudent?.value || ''; const r=await fetch(`${apiBase}/course-class-attendances/${attendanceId}/exercise-submissions?status=${st}${stu ? `&student_id=${stu}` : ''}`,{credentials:'same-origin',headers:{Accept:'application/json','X-User-Id':currentUserId}}); const j=await r.json();
  subList.innerHTML=(j.data||[]).map(s=>`<div class="rounded-xl border px-3 py-2"><div class="flex flex-col gap-2 md:flex-row md:justify-between"><span><b>${escapeHtml(s.exercise?.title)}</b> • ${escapeHtml(s.student?.full_name)} • ${escapeHtml(s.status)} • nota ${s.score??'-'}</span><span class="flex flex-wrap gap-1"><input data-grade="${s.id}" type="number" min="0" step="0.5" value="${s.score??''}" class="w-20 rounded-lg border-gray-300 text-sm" placeholder="nota"><button data-save-grade="${s.id}" class="rounded-lg bg-emerald-600 px-2 py-1 text-white text-xs">Salvar</button>${s.file_path?`<a href="${apiBase}/exercise-submissions/${s.id}/download" class="rounded-lg bg-white px-2 py-1 ring-1 ring-gray-300 text-xs">⬇ arquivo</a>`:''}</span></div>${s.open_answer?`<p class="mt-1 text-gray-600">“${escapeHtml(String(s.open_answer).slice(0,300))}”</p>`:''}</div>`).join('')||'<p class="text-gray-500">Sem submissões.</p>'; }
if(bankSearchBtn){ bankSearchBtn.onclick=searchBank; loadAttached(); loadSubs(); searchBank(); document.getElementById('subReload').onclick=loadSubs; document.getElementById('subStatus').onchange=loadSubs;
  subStudent?.addEventListener('change', loadSubs);
  document.getElementById('subUsePreview')?.addEventListener('click', () => { if (previewStudent.value && subStudent) { subStudent.value = previewStudent.value; loadSubs(); } });
  bankResults.addEventListener('click', async e=>{ const b=e.target.closest('[data-attach]'); if(!b) return;
    const r=await fetch(`${apiBase}/course-class-attendances/${attendanceId}/exercises`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-User-Id':currentUserId,Accept:'application/json'},body:JSON.stringify({class_exercise_id:Number(b.dataset.attach),user_id:currentUserId})});
    if(r.ok){ loadAttached(); searchBank(); if (previewStudent.value) loadPreview(previewStudent.value); } else alert((await r.json().catch(()=>null))?.message||'Erro'); });
  attachedList.addEventListener('click', async e=>{ const det=e.target.closest('[data-detach]'); const up=e.target.closest('[data-up]'); const dn=e.target.closest('[data-down]');
    if(det){ if(!confirm('Desanexar?')) return; await fetch(`${apiBase}/course-class-attendances/${attendanceId}/exercises/${det.dataset.detach}`,{method:'DELETE',credentials:'same-origin',headers:{'X-CSRF-TOKEN':token,'X-User-Id':currentUserId,Accept:'application/json'}}); loadAttached(); if (previewStudent.value) loadPreview(previewStudent.value); }
    if(up||dn){ const ids=attachedList._ids||[]; const id=Number((up||dn).dataset.up||(up||dn).dataset.down); const i=ids.indexOf(id); const j2=up?i-1:i+1; if(i<0||j2<0||j2>=ids.length) return; [ids[i],ids[j2]]=[ids[j2],ids[i]];
      await fetch(`${apiBase}/course-class-attendances/${attendanceId}/exercises/reorder`,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-User-Id':currentUserId,Accept:'application/json'},body:JSON.stringify({ordered_ids:ids,user_id:currentUserId})}); loadAttached(); if (previewStudent.value) loadPreview(previewStudent.value); } });
  subList.addEventListener('click', async e=>{ const b=e.target.closest('[data-save-grade]'); if(!b) return; const inp=subList.querySelector(`[data-grade="${b.dataset.saveGrade}"]`);
    const r=await fetch(`${apiBase}/exercise-submissions/${b.dataset.saveGrade}/grade`,{method:'PUT',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token,'X-User-Id':currentUserId,Accept:'application/json'},body:JSON.stringify({score:inp.value===''?null:Number(inp.value),user_id:currentUserId})});
    if(r.ok) { loadSubs(); if (previewStudent.value) loadPreview(previewStudent.value); } else alert('Erro ao salvar nota'); }); }
</script>
@endsection
