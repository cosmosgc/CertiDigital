<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseClassRequest;
use App\Models\CourseEnrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\CourseEnrollmentProgressService;
use App\Services\StudentLinkService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CourseClassRequestController extends Controller
{
    public function __construct(
        private readonly CourseEnrollmentProgressService $progress,
        private readonly StudentLinkService $links,
    ) {
    }

    /** Student: list classes with enrollment/request state for the current user. */
    public function available(Request $request)
    {
        $user = $request->user();
        $student = $this->links->studentFor($user);

        $requestsByClass = CourseClassRequest::where('user_id', $user->id)
            ->orderByDesc('id')
            ->get()
            ->unique('course_class_id')
            ->keyBy('course_class_id');

        $enrolledClassIds = $student
            ? CourseEnrollment::where('student_id', $student->id)
                ->whereNotNull('course_class_id')
                ->pluck('course_class_id')
                ->all()
            : [];

        $classes = CourseClass::with(['course', 'instructor'])
            ->orderBy('course_id')
            ->orderBy('name')
            ->get()
            ->map(function (CourseClass $class) use ($requestsByClass, $enrolledClassIds) {
                $req = $requestsByClass->get($class->id);

                return [
                    'id' => $class->id,
                    'name' => $class->name,
                    'course_id' => $class->course_id,
                    'course_title' => $class->course?->title,
                    'instructor' => $class->instructor?->full_name,
                    'enrolled' => in_array($class->id, $enrolledClassIds, true),
                    'request_status' => $req?->status,
                    'request_id' => $req?->id,
                ];
            });

        return response()->json(['data' => $classes], Response::HTTP_OK);
    }

    /** Student: list the current user's own requests. */
    public function myRequests(Request $request)
    {
        $items = CourseClassRequest::with(['courseClass.course', 'student'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $items], Response::HTTP_OK);
    }

    /** Student: ask to join a class. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'course_class_id' => 'required|exists:course_classes,id',
            'note' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        $courseClass = CourseClass::findOrFail($data['course_class_id']);
        $student = $this->links->studentFor($user);

        if ($student && CourseEnrollment::where('student_id', $student->id)
            ->where('course_class_id', $courseClass->id)
            ->exists()) {
            return response()->json(['message' => 'Você já está matriculado nesta turma.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $existing = CourseClassRequest::where('user_id', $user->id)
            ->where('course_class_id', $courseClass->id)
            ->where('status', CourseClassRequest::STATUS_PENDING)
            ->first();

        if ($existing) {
            return response()->json($existing->load('courseClass.course'), Response::HTTP_OK);
        }

        $req = CourseClassRequest::create([
            'user_id' => $user->id,
            'student_id' => $student?->id,
            'course_class_id' => $courseClass->id,
            'note' => $data['note'] ?? null,
            'status' => CourseClassRequest::STATUS_PENDING,
        ]);

        return response()->json($req->load('courseClass.course'), Response::HTTP_CREATED);
    }

    /** Student: cancel own pending request. */
    public function cancel(Request $request, CourseClassRequest $courseClassRequest)
    {
        abort_unless((int) $courseClassRequest->user_id === (int) $request->user()->id, 403);
        abort_unless($courseClassRequest->status === CourseClassRequest::STATUS_PENDING, 422, 'Somente pedidos pendentes podem ser cancelados.');

        $courseClassRequest->delete();

        return response()->json(['deleted' => true], Response::HTTP_OK);
    }

    /** Admin: list requests with optional status/search filters. */
    public function index(Request $request)
    {
        $query = CourseClassRequest::with(['user', 'student', 'courseClass.course'])->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->whereHas('user', function ($u) use ($like) {
                    $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                })->orWhereHas('student', function ($s) use ($like) {
                    $s->where('full_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('document_id', 'like', $like);
                })->orWhereHas('courseClass', function ($c) use ($like) {
                    $c->where('name', 'like', $like)
                        ->orWhereHas('course', fn ($co) => $co->where('title', 'like', $like));
                });
            });
        }

        return response()->json($query->paginate(20), Response::HTTP_OK);
    }

    /** Admin: approve or reject a request. */
    public function review(Request $request, CourseClassRequest $courseClassRequest)
    {
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'review_note' => 'nullable|string|max:1000',
        ]);

        if ($data['action'] === 'reject') {
            $courseClassRequest->update([
                'status' => CourseClassRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);

            return response()->json(
                $courseClassRequest->fresh()->load(['user', 'student', 'courseClass.course']),
                Response::HTTP_OK
            );
        }

        $user = User::findOrFail($courseClassRequest->user_id);
        $courseClass = CourseClass::findOrFail($courseClassRequest->course_class_id);

        // Resolve the student, creating one from the user's data if needed.
        $student = $this->links->studentFor($user);
        if (! $student) {
            $student = Student::create([
                'full_name' => Str::limit($user->name, 150, ''),
                'email' => $user->email ? Str::limit($user->email, 150, '') : null,
            ]);
            $this->links->link($user, $student, $request->user());
        }

        // Enroll the student into the requested class.
        $enrollment = CourseEnrollment::where('student_id', $student->id)
            ->where('course_id', $courseClass->course_id)
            ->first();

        if ($enrollment) {
            $enrollment->update([
                'course_class_id' => $courseClass->id,
                'frozen' => false,
            ]);
        } else {
            $enrollment = CourseEnrollment::create([
                'student_id' => $student->id,
                'course_id' => $courseClass->course_id,
                'course_class_id' => $courseClass->id,
                'grade' => 6,
                'start_date' => now(),
                'progress_hours' => 0,
            ]);
        }

        $this->progress->refresh($enrollment);

        $courseClassRequest->update([
            'status' => CourseClassRequest::STATUS_APPROVED,
            'student_id' => $student->id,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        return response()->json(
            $courseClassRequest->fresh()->load(['user', 'student', 'courseClass.course']),
            Response::HTTP_OK
        );
    }
}
