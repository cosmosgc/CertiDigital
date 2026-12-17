<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentLinkRequest;
use App\Models\User;

class StudentLinkService
{
    /**
     * Try to auto-link a user to a student by matching e-mail.
     * Returns the linked Student or null.
     */
    public function autoLink(User $user): ?Student
    {
        $user->loadMissing('student');

        if ($user->student) {
            $this->ensureStudentRole($user);
            return $user->student;
        }

        if (blank($user->email)) {
            return null;
        }

        $student = Student::whereNull('user_id')
            ->where('email', $user->email)
            ->first();

        if (! $student) {
            return null;
        }

        $student->user_id = $user->id;
        $student->save();

        // auto-approve any pending self-claim for the same pair
        StudentLinkRequest::where('user_id', $user->id)
            ->where('student_id', $student->id)
            ->where('status', StudentLinkRequest::STATUS_PENDING)
            ->update([
                'status' => StudentLinkRequest::STATUS_APPROVED,
                'reviewed_at' => now(),
            ]);

        $this->ensureStudentRole($user->fresh());

        return $student->fresh();
    }

    public function link(User $user, Student $student, ?User $reviewer = null): Student
    {
        // detach previous student linked to this user (1 user -> 1 student)
        Student::where('user_id', $user->id)->whereKeyNot($student->id)->update(['user_id' => null]);

        $student->user_id = $user->id;
        $student->save();

        $this->ensureStudentRole($user);

        return $student->fresh();
    }

    public function unlink(Student $student): void
    {
        $student->user_id = null;
        $student->save();
    }

    public function ensureStudentRole(User $user): void
    {
        try {
            \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'student']);
            if (! $user->hasRole('student')) {
                $user->assignRole('student');
            }
        } catch (\Throwable) {
            // roles table may not be seeded yet; ignore
        }
    }

    public function studentFor(User $user): ?Student
    {
        return Student::where('user_id', $user->id)->first();
    }
}
