<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CourseExercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'class_exercise_id',
        'track',
        'position',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function exercise()
    {
        return $this->belongsTo(ClassExercise::class, 'class_exercise_id');
    }
}
