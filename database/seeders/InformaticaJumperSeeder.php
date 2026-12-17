<?php

namespace Database\Seeders;

use App\Models\ClassExercise;
use App\Models\CourseExercise;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class InformaticaJumperSeeder extends Seeder
{
    public function run(): void
    {
        $courseId = 5;
        $base = base_path('docs/informatica/AULAS INFORMÁTICA BÁSICA');

        $trackMap = [
            'Word' => ['slug' => 'word', 'label' => 'Word'],
            'Excel' => ['slug' => 'excel', 'label' => 'Excel'],
            'Power Point' => ['slug' => 'powerpoint', 'label' => 'PowerPoint'],
        ];

        Storage::disk('public')->makeDirectory('exercises/prompts');

        foreach ($trackMap as $dirName => $meta) {
            $trackDir = $base . DIRECTORY_SEPARATOR . $dirName;
            if (! is_dir($trackDir)) {
                $this->command?->warn("Pasta não encontrada: {$trackDir}");
                continue;
            }
            $aulas = array_values(array_filter(scandir($trackDir) ?: [], function ($n) use ($trackDir) {
                return $n !== '.' && $n !== '..' && is_dir($trackDir . DIRECTORY_SEPARATOR . $n);
            }));

            // Aula N first (numeric), then Avaliações/Prova at the end
            usort($aulas, function ($a, $b) {
                $na = $this->aulaNumber($a);
                $nb = $this->aulaNumber($b);
                if ($na !== $nb) {
                    return $na <=> $nb;
                }
                return strcmp($a, $b);
            });

            $position = 0;
            foreach ($aulas as $aula) {
                $aulaDir = $trackDir . DIRECTORY_SEPARATOR . $aula;
                $files = array_values(array_filter(scandir($aulaDir) ?: [], function ($n) use ($aulaDir) {
                    $full = $aulaDir . DIRECTORY_SEPARATOR . $n;
                    return is_file($full) && $n[0] !== '~' && ! str_starts_with($n, '~$');
                }));
                if (! $files) {
                    continue;
                }

                $slug = $meta['slug'] . '-' . $this->slugify($aula);
                $zipName = 'informatica-' . $slug . '.zip';
                $zipRelative = 'exercises/prompts/' . $zipName;
                $this->makeZip($aulaDir, $files, Storage::disk('public')->path($zipRelative));

                $title = $meta['label'] . ' – ' . $aula;
                $fileList = implode(', ', $files);
                $guide = $this->pickGuide($files);

                $exercise = ClassExercise::where('title', $title)->first();
                $payload = [
                    'description' => "Trilha {$meta['label']} • {$aula} • Curso Informática Jumper SFS. Arquivos de apoio: {$fileList}.",
                    'type' => 'file_upload',
                    'instructions' => "1) Baixe o material de apoio (ZIP com o guia \"{$guide}\" + arquivos de trabalho).\n"
                        . "2) Siga o passo a passo do guia {$guide} no {$meta['label']} (digite, formate, salve como pedido).\n"
                        . "3) Salve o arquivo final na sua pasta e suba aqui pelo botão \"Enviar arquivo\" para concluir a {$aula}.\n"
                        . "4) Ao concluir, a próxima aula da trilha {$meta['label']} é desbloqueada automaticamente.",
                    'attachment_path' => $zipRelative,
                    'attachment_name' => $zipName,
                    'points' => 10,
                ];
                if ($exercise) {
                    $exercise->update($payload);
                } else {
                    $exercise = ClassExercise::create(array_merge(['title' => $title], $payload));
                }

                CourseExercise::updateOrCreate(
                    ['course_id' => $courseId, 'class_exercise_id' => $exercise->id],
                    ['track' => $meta['slug'], 'position' => $position]
                );
                $position++;

                $this->command?->info("OK {$title} (track={$meta['slug']} pos=" . ($position - 1) . ')');
            }
        }
    }

    private function aulaNumber(string $name): int
    {
        if (preg_match('/aula\s*(\d+)/i', $name, $m)) {
            return (int) $m[1];
        }
        return 9999; // Avaliações / Prova Final vão para o fim da trilha
    }

    private function slugify(string $name): string
    {
        $s = mb_strtolower($name, 'UTF-8');
        $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim($s ?? 'aula', '-');
    }

    private function pickGuide(array $files): string
    {
        foreach ($files as $f) {
            if (str_ends_with(mb_strtolower($f), '.pdf')) {
                return $f;
            }
        }
        return $files[0];
    }

    private function makeZip(string $dir, array $files, string $destPath): void
    {
        @mkdir(dirname($destPath), 0777, true);
        $zip = new ZipArchive();
        if ($zip->open($destPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return;
        }
        foreach ($files as $f) {
            $zip->addFile($dir . DIRECTORY_SEPARATOR . $f, $f);
        }
        $zip->close();
    }
}
