<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\CourseEnrollment;
use App\Models\Instructor;
use App\Models\ScheduleEvent;
use App\Models\Student;
use App\Models\User;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index()
    {
        // Ensure base roles exist so they can be assigned from the UI.
        foreach (['admin', 'instructor', 'student'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $stats = [
            'users' => User::count(),
            'admins' => User::role('admin')->count(),
            'students' => Student::count(),
            'instructors' => Instructor::count(),
            'courses' => Course::count(),
            'classes' => CourseClass::count(),
            'enrollments' => CourseEnrollment::count(),
            'certificates' => Certificate::count(),
            'events' => ScheduleEvent::count(),
            'roles' => Role::count(),
        ];

        $sections = [
            [
                'title' => 'Usuários e papéis',
                'description' => 'Promova usuários a admin, instructor ou student. Gerencie acessos.',
                'route' => 'admin.users.index',
                'count' => $stats['users'],
                'cta' => 'Gerenciar usuários',
            ],
            [
                'title' => 'Alunos',
                'description' => 'Cadastro, detalhes e vínculos aluno ↔ usuário.',
                'route' => 'students.index',
                'count' => $stats['students'],
                'cta' => 'Ver alunos',
            ],
            [
                'title' => 'Vínculos aluno ↔ usuário',
                'description' => 'Aprove solicitações e vínculos manuais de acesso do portal.',
                'route' => 'admin.student-links.index',
                'count' => null,
                'cta' => 'Ver vínculos',
            ],
            [
                'title' => 'Pedidos de matrícula',
                'description' => 'Aprove pedidos de entrada em turmas (cria o aluno se necessário).',
                'route' => 'admin.course-class-requests.index',
                'count' => \App\Models\CourseClassRequest::where('status', 'pending')->count(),
                'cta' => 'Ver pedidos',
            ],
            [
                'title' => 'Instrutores',
                'description' => 'Cadastro de instrutores, contratos e pagamentos.',
                'route' => 'instructors.index',
                'count' => $stats['instructors'],
                'cta' => 'Ver instrutores',
            ],
            [
                'title' => 'Cursos',
                'description' => 'Catálogo de cursos, carga horária e banco de exercícios.',
                'route' => 'courses.index',
                'count' => $stats['courses'],
                'cta' => 'Ver cursos',
            ],
            [
                'title' => 'Turmas',
                'description' => 'Turmas, matrículas, presenças e relatórios de desempenho.',
                'route' => 'course-classes.index',
                'count' => $stats['classes'],
                'cta' => 'Ver turmas',
            ],
            [
                'title' => 'Exercícios',
                'description' => 'Exercícios por aula, roteiros e correções.',
                'route' => 'exercises.index',
                'count' => null,
                'cta' => 'Ver exercícios',
            ],
            [
                'title' => 'Certificados',
                'description' => 'Emissão, listagem e impressão de certificados.',
                'route' => 'certificates.index',
                'count' => $stats['certificates'],
                'cta' => 'Ver certificados',
            ],
            [
                'title' => 'Agenda',
                'description' => 'Eventos, aulas semanais e gerenciamento da agenda.',
                'route' => 'schedule-events.manage',
                'count' => $stats['events'],
                'cta' => 'Gerenciar agenda',
            ],
            [
                'title' => 'Financeiro',
                'description' => 'Relatórios, contratos de instrutores e pagamentos.',
                'route' => 'financial.reports',
                'count' => null,
                'cta' => 'Ver financeiro',
            ],
            [
                'title' => 'Config. Certificados',
                'description' => 'Modelo, assinatura e textos do certificado.',
                'route' => 'certificate-settings.edit',
                'count' => null,
                'cta' => 'Configurar',
            ],
            [
                'title' => 'Assistente IA',
                'description' => 'Chat com LLM + ferramentas MCP (admin).',
                'route' => 'ai.chat.index',
                'count' => null,
                'cta' => 'Abrir assistente',
            ],
        ];

        $roles = Role::withCount('users')->orderBy('name')->get();

        return view('admin.dashboard', compact('stats', 'sections', 'roles'));
    }
}
