<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseClassAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_class_id',
        'name',
        'attendance_date',
        'duration_hours',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'duration_hours' => 'decimal:2',
    ];

    public function courseClass()
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function records()
    {
        return $this->hasMany(CourseClassAttendanceRecord::class, 'course_class_attendance_id');
    }

    public function attendanceExercises()
    {
        return $this->hasMany(CourseClassAttendanceExercise::class, 'course_class_attendance_id')->orderBy('position')->orderBy('id');
    }

    public function exercises()
    {
        return $this->belongsToMany(
            ClassExercise::class,
            'attendance_exercises',
            'course_class_attendance_id',
            'class_exercise_id'
        )->withPivot(['id', 'position'])->withTimestamps()->orderByPivot('position');
    }

    public function exerciseSubmissions()
    {
        return $this->hasMany(ClassExerciseSubmission::class, 'course_class_attendance_id');
    }

    /**
     * Exercises inherited from the parent course (apply to every
     * class/attendance of this course). Ordered by course position.
     */
    public function courseExerciseLinks()
    {
        $courseId = $this->courseClass?->course_id
            ?? $this->courseClass()->value('course_id');

        if (! $courseId) {
            return CourseExercise::whereRaw('1 = 0');
        }

        return CourseExercise::where('course_id', $courseId)->orderBy('position')->orderBy('id');
    }
}
