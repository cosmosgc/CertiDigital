<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClassExercise extends Model
{
    use HasFactory;

    public const TYPES = ['multiple_choice', 'open_text', 'file_upload', 'custom_html'];

    protected $fillable = [
        'title',
        'description',
        'type',
        'instructions',
        'attachment_path',
        'attachment_name',
        'attachments',
        'guide_text',
        'guide_pdf_path',
        'min_files',
        'max_files',
        'custom_html',
        'points',
        'created_by',
    ];

    protected $casts = [
        'points' => 'decimal:2',
        'attachments' => 'array',
        'min_files' => 'integer',
        'max_files' => 'integer',
    ];

    public function options()
    {
        return $this->hasMany(ClassExerciseOption::class)->orderBy('position')->orderBy('id');
    }

    public function correctOptions()
    {
        return $this->hasMany(ClassExerciseOption::class)->where('is_correct', true);
    }

    public function attendances()
    {
        return $this->belongsToMany(
            CourseClassAttendance::class,
            'attendance_exercises',
            'class_exercise_id',
            'course_class_attendance_id'
        )->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    public function attendanceLinks()
    {
        return $this->hasMany(CourseClassAttendanceExercise::class, 'class_exercise_id');
    }

    public function courseLinks()
    {
        return $this->hasMany(CourseExercise::class, 'class_exercise_id');
    }

    public function courses()
    {
        return $this->belongsToMany(
            Course::class,
            'course_exercises',
            'class_exercise_id',
            'course_id'
        )->withPivot(['id', 'track', 'position'])->withTimestamps()->orderByPivot('track')->orderByPivot('position');
    }

    public function submissions()
    {
        return $this->hasMany(ClassExerciseSubmission::class, 'class_exercise_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isAutoGraded(): bool
    {
        return in_array($this->type, ['multiple_choice', 'custom_html'], true);
    }

    /** All support files, falling back to the legacy single attachment. */
    public function attachmentList(): array
    {
        $list = $this->attachments ?? [];
        if (! $list && $this->attachment_path) {
            $list = [['path' => $this->attachment_path, 'name' => $this->attachment_name, 'size' => null]];
        }
        return array_values(array_filter($list, fn ($f) => ! empty($f['path'])));
    }

    /** First (primary) support file, if any. */
    public function primaryAttachment(): ?array
    {
        return $this->attachmentList()[0] ?? null;
    }
}
