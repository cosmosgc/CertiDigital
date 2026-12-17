<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentLinkRequest;
use App\Models\User;
use App\Services\StudentLinkService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudentLinkController extends Controller
{
    public function __construct(private readonly StudentLinkService $links)
    {
    }

    /** Student self-claim: logged user claims a student record by document_id. */
    public function claim(Request $request)
    {
        $data = $request->validate([
            'document_id' => 'required|string|max:50',
            'birth_date' => 'nullable|date',
        ]);

        $user = $request->user();
        abort_unless($user, 401);

        if ($this->links->studentFor($user)) {
            return response()->json(['message' => 'User already linked to a student.'], 422);
        }

        $query = Student::where('document_id', $data['document_id']);
        if (! empty($data['birth_date'])) {
            $query->whereDate('birth_date', $data['birth_date']);
        }
        $student = $query->first();

        if (! $student) {
            return response()->json(['message' => 'Student record not found. Check document and birth date.'], 404);
        }

        if ($student->user_id) {
            return response()->json(['message' => 'This student record is already linked to another account.'], 422);
        }

        // exact e-mail match => auto-approve instantly
        if ($student->email && $user->email && strtolower($student->email) === strtolower($user->email)) {
            $this->links->link($user, $student);
            return response()->json(['status' => 'approved', 'student' => $student->fresh()], Response::HTTP_OK);
        }

        $existing = StudentLinkRequest::where('user_id', $user->id)
            ->where('student_id', $student->id)
            ->where('status', StudentLinkRequest::STATUS_PENDING)
            ->first();

        if ($existing) {
            return response()->json($existing, Response::HTTP_OK);
        }

        $claim = StudentLinkRequest::create([
            'student_id' => $student->id,
            'user_id' => $user->id,
            'document_id_input' => $data['document_id'],
            'status' => StudentLinkRequest::STATUS_PENDING,
        ]);

        return response()->json($claim, Response::HTTP_CREATED);
    }

    public function myStatus(Request $request)
    {
        $user = $request->user();
        $student = $this->links->studentFor($user);
        $pending = StudentLinkRequest::with('student')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'student' => $student,
            'requests' => $pending,
        ], Response::HTTP_OK);
    }

    /** Admin: list pending claims. */
    public function index(Request $request)
    {
        $query = StudentLinkRequest::with(['student', 'user'])->orderByDesc('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where('document_id_input', 'like', $like)
                    ->orWhereHas('user', function ($u) use ($like) {
                        $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    })
                    ->orWhereHas('student', function ($s) use ($like) {
                        $s->where('full_name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('document_id', 'like', $like);
                    });
            });
        }

        return response()->json($query->paginate(20), Response::HTTP_OK);
    }

    /** Admin: approve / reject a claim. */
    public function review(Request $request, StudentLinkRequest $linkRequest)
    {
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'review_note' => 'nullable|string|max:1000',
        ]);

        if ($data['action'] === 'approve') {
            $user = User::findOrFail($linkRequest->user_id);
            $student = Student::findOrFail($linkRequest->student_id);
            $this->links->link($user, $student, $request->user());
            $linkRequest->update([
                'status' => StudentLinkRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);
            // reject other pending requests from same user
            StudentLinkRequest::where('user_id', $user->id)
                ->where('status', StudentLinkRequest::STATUS_PENDING)
                ->whereKeyNot($linkRequest->id)
                ->update(['status' => StudentLinkRequest::STATUS_REJECTED, 'reviewed_at' => now()]);
        } else {
            $linkRequest->update([
                'status' => StudentLinkRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);
        }

        return response()->json($linkRequest->fresh()->load(['student', 'user']), Response::HTTP_OK);
    }

    /** Admin: manually link/unlink a user <-> student. */
    public function manualLink(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'student_id' => 'required|exists:students,id',
        ]);

        $user = User::findOrFail($data['user_id']);
        $student = Student::findOrFail($data['student_id']);

        if ($student->user_id && (int) $student->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Student already linked to another user.'], 422);
        }

        $this->links->link($user, $student, $request->user());

        return response()->json($student->fresh()->load('user'), Response::HTTP_OK);
    }

    public function unlink(Student $student)
    {
        $this->links->unlink($student);

        return response()->json($student->fresh(), Response::HTTP_OK);
    }
}
