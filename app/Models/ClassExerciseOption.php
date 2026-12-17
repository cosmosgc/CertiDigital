<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClassExerciseOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_exercise_id',
        'option_text',
        'is_correct',
        'position',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function exercise()
    {
        return $this->belongsTo(ClassExercise::class, 'class_exercise_id');
    }
}
