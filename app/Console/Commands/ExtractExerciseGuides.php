<?php

namespace App\Console\Commands;

use App\Models\ClassExercise;
use App\Services\ExerciseGuideService;
use Illuminate\Console\Command;

class ExtractExerciseGuides extends Command
{
    protected $signature = 'exercises:extract-guides
        {--force : extract again even when guide_text already exists}
        {--limit= : max number of exercises to process}
        {--no-pdf : skip materializing the guide PDF}';

    protected $description = 'Extract guide (PDF) text from exercise attachments into guide_text (shown as the exercise body).';

    public function handle(): int
    {
        $query = ClassExercise::query()->orderBy('id');
        if (! $this->option('force')) {
            $query->whereNull('guide_text');
        }
        if ($limit = (int) $this->option('limit')) {
            $query->limit($limit);
        }

        $done = 0;
        $skipped = 0;
        foreach ($query->get() as $exercise) {
            $pdfPath = ExerciseGuideService::locatePdf($exercise);
            if (! $pdfPath) {
                $skipped++;
                continue;
            }
            $text = ExerciseGuideService::extractText($pdfPath['path']);
            // Materialize the guide PDF into public storage so the detail
            // view can embed it (keeps images and original formatting).
            $guidePdf = null;
            if (! $this->option('no-pdf')) {
                $guidePdf = ExerciseGuideService::materializePdf($exercise, $pdfPath);
            }
            ExerciseGuideService::cleanup($pdfPath);
            if ($text === null || mb_strlen(trim($text)) < 50) {
                $this->warn("#{$exercise->id} {$exercise->title}: no readable text");
                $skipped++;
                continue;
            }
            $text = preg_replace("/\n{3,}/", "\n\n", trim($text));
            $exercise->update(array_filter([
                'guide_text' => mb_substr($text, 0, 150000),
                'guide_pdf_path' => $guidePdf,
            ], fn ($v) => $v !== null));
            $this->info("#{$exercise->id} {$exercise->title}: " . mb_strlen($text) . ' chars' . ($guidePdf ? ' +pdf' : ''));
            $done++;
        }

        $this->line("done={$done} skipped={$skipped}");

        return self::SUCCESS;
    }
}
