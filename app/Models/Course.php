<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'workload_hours',
        'modality',
    ];

    /* ==========================
       Relationships
    ========================== */

    public function enrollments()
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function classes()
    {
        return $this->hasMany(CourseClass::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'course_enrollments')
                    ->withPivot(['course_class_id', 'progress_hours', 'grade', 'completed'])
                    ->withTimestamps();
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function courseExercises()
    {
        return $this->hasMany(CourseExercise::class)->orderBy('track')->orderBy('position')->orderBy('id');
    }

    public function exercises()
    {
        return $this->belongsToMany(
            ClassExercise::class,
            'course_exercises',
            'course_id',
            'class_exercise_id'
        )->withPivot(['id', 'track', 'position'])->withTimestamps()->orderByPivot('track')->orderByPivot('position');
    }

    public function contracts()
    {
        return $this->hasMany(InstructorContract::class);
    }
}
