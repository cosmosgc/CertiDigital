<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourseClassAttendanceExercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_class_attendance_id',
        'class_exercise_id',
        'position',
    ];

    public function attendance()
    {
        return $this->belongsTo(CourseClassAttendance::class, 'course_class_attendance_id');
    }

    public function exercise()
    {
        return $this->belongsTo(ClassExercise::class, 'class_exercise_id');
    }
}
