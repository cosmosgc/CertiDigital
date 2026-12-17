<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudentController extends Controller
{
    /**
     * Display a listing of students with related courses and certificates.
     */
    public function index(Request $request)
    {
        $query = Student::with(['courses', 'certificates', 'user']);

        if ($search = $request->query('search')) {
            $search = '%' . $search . '%';
            $query->where('full_name', 'like', $search)
                ->orWhere('email', 'like', $search)
                ->orWhere('document_id', 'like', $search);
        }

        // Allow callers to request a larger page. `per_page=0` returns the
        // whole list unpaginated so the UI can render every student.
        $perPage = $request->query('per_page');

        if ($perPage !== null && is_numeric($perPage) && (int) $perPage === 0) {
            $students = $query->get();

            return response()->json(['data' => $students], Response::HTTP_OK);
        }

        $perPage = ($perPage !== null && is_numeric($perPage)) ? (int) $perPage : 15;
        $perPage = $perPage > 0 ? min($perPage, 500) : 15;
        $students = $query->paginate($perPage);

        return response()->json($students, Response::HTTP_OK);
    }

    /**
     * Store a newly created student in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:students,email',
            'document_id' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
        ]);

        $student = Student::create($data);

        return response()->json($student, Response::HTTP_CREATED);
    }

    /**
     * Display the specified student details with related courses and certificates.
     */
    public function show(Student $student)
    {
        $student->load(['courses', 'certificates']);

        return response()->json($student, Response::HTTP_OK);
    }

    /**
     * Display detailed information about a student with complete related data (courses, certificates, enrollments, annotations).
     */
    public function detail(Student $student)
    {
        $student->load([
            'courses',
            'certificates',
            'enrollments.course',
            'enrollments.courseClass.instructor',
            'enrollments.trimesterGrades',
            'annotations.courseClass.course',
            'annotations.attendanceRecord.attendance',
        ]);

        return response()->json($student, Response::HTTP_OK);
    }

    /**
     * Update the specified student in storage.
     */
    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'full_name' => 'sometimes|required|string|max:255',
            'email' => 'nullable|email|unique:students,email,' . $student->id,
            'document_id' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
        ]);

        $student->update($data);

        return response()->json($student, Response::HTTP_OK);
    }

    /**
     * Remove the specified student from storage.
     */
    public function destroy(Student $student)
    {
        $student->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
