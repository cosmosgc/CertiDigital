<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'email',
        'document_id',
        'user_id',
        'birth_date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function linkRequests()
    {
        return $this->hasMany(StudentLinkRequest::class);
    }

    public function exerciseSubmissions()
    {
        return $this->hasMany(ClassExerciseSubmission::class);
    }

    protected $casts = [
        'birth_date' => 'date',
    ];

    /* ==========================
       Relationships
    ========================== */

    public function enrollments()
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')
                    ->withPivot(['course_class_id', 'progress_hours', 'grade', 'completed'])
                    ->withTimestamps();
    }

    public function classEnrollments()
    {
        return $this->belongsToMany(CourseClass::class, 'course_enrollments')
            ->withPivot(['course_id', 'progress_hours', 'grade', 'completed'])
            ->withTimestamps();
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function annotations()
    {
        return $this->hasMany(StudentAnnotation::class)->orderByDesc('annotation_date')->orderByDesc('id');
    }

    public function billings()
    {
        return $this->hasMany(StudentBilling::class)->orderByDesc('reference_month');
    }
}
