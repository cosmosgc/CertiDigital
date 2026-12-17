<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClassExerciseSubmission extends Model
{
    use HasFactory;

    public const STATUS_STARTED = 'started';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_GRADED = 'graded';

    protected $fillable = [
        'class_exercise_id',
        'course_class_attendance_id',
        'student_id',
        'selected_option_id',
        'open_answer',
        'file_path',
        'file_name',
        'files',
        'result_payload',
        'status',
        'score',
        'feedback',
        'submitted_at',
        'graded_at',
        'graded_by',
    ];

    protected $casts = [
        'result_payload' => 'array',
        'files' => 'array',
        'score' => 'decimal:2',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
    ];

    public function exercise()
    {
        return $this->belongsTo(ClassExercise::class, 'class_exercise_id');
    }

    public function attendance()
    {
        return $this->belongsTo(CourseClassAttendance::class, 'course_class_attendance_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function selectedOption()
    {
        return $this->belongsTo(ClassExerciseOption::class, 'selected_option_id');
    }

    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_GRADED], true);
    }

    /** All uploaded files, falling back to the legacy single file. */
    public function fileList(): array
    {
        $list = $this->files ?? [];
        if (! $list && $this->file_path) {
            $list = [['path' => $this->file_path, 'name' => $this->file_name, 'size' => null]];
        }
        return array_values(array_filter($list, fn ($f) => ! empty($f['path'])));
    }
}
