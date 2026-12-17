<?php

namespace App\Services;

use App\Models\ClassExercise;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use ZipArchive;

/** Locate, extract and materialize guide PDFs of exercises. */
class ExerciseGuideService
{
    /** Find a readable PDF: direct attachment first, else first PDF inside a ZIP. */
    public static function locatePdf(ClassExercise $exercise): ?array
    {
        $disk = Storage::disk('public');
        foreach ($exercise->attachmentList() as $f) {
            $ext = strtolower(pathinfo($f['path'], PATHINFO_EXTENSION));
            if ($ext === 'pdf' && $disk->exists($f['path'])) {
                return ['path' => $disk->path($f['path']), 'direct' => $f['path']];
            }
        }
        foreach ($exercise->attachmentList() as $f) {
            if (strtolower(pathinfo($f['path'], PATHINFO_EXTENSION)) !== 'zip' || ! $disk->exists($f['path'])) {
                continue;
            }
            $zip = new ZipArchive();
            if ($zip->open($disk->path($f['path'])) !== true) {
                continue;
            }
            $pdfName = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name && strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf' && ! str_ends_with($name, '/')) {
                    // prefer the "read me first" guide
                    if (preg_match('/abr(a|ir)/i', $name)) {
                        $pdfName = $name;
                        break;
                    }
                    $pdfName ??= $name;
                }
            }
            if (! $pdfName) {
                $zip->close();
                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'guide') . '.pdf';
            file_put_contents($tmp, $zip->getFromName($pdfName));
            $zip->close();

            return ['path' => $tmp, 'cleanup' => function () use ($tmp) {
                @unlink($tmp);
            }];
        }

        return null;
    }

    /** Copy the guide PDF into public storage; returns its relative path. */
    public static function materializePdf(ClassExercise $exercise, array $pdfPath): ?string
    {
        $disk = Storage::disk('public');
        if (! empty($pdfPath['direct'])) {
            return $pdfPath['direct'];
        }
        if (empty($pdfPath['path']) || ! is_file($pdfPath['path'])) {
            return null;
        }
        $dest = "exercises/guides/ex-{$exercise->id}.pdf";
        $disk->put($dest, file_get_contents($pdfPath['path']));

        return $dest;
    }

    /** Extract readable text via PyMuPDF (pypdf fallback). Null when unavailable. */
    public static function extractText(string $pdfPath): ?string
    {
        $script = <<<'PY'
import sys
texts = []
try:
    import pymupdf
    doc = pymupdf.open(sys.argv[1])
    texts = [page.get_text() or '' for page in doc]
except ImportError:
    from pypdf import PdfReader
    try:
        reader = PdfReader(sys.argv[1])
        for page in reader.pages:
            try:
                texts.append(page.extract_text() or '')
            except Exception:
                texts.append('')
    except Exception as e:
        sys.stderr.write(str(e))
        sys.exit(1)
# raw UTF-8 bytes: never let the console encoding mangle accents
sys.stdout.buffer.write('\n'.join(texts).encode('utf-8', errors='replace'))
PY;
        $process = new Process(['python', '-c', $script, $pdfPath]);
        $process->setTimeout(120);
        try {
            $process->run();
        } catch (\Throwable $e) {
            return null;
        }
        if (! $process->isSuccessful()) {
            return null;
        }

        return $process->getOutput() ?: null;
    }

    public static function cleanup(array $pdfPath): void
    {
        if (is_callable($pdfPath['cleanup'] ?? null)) {
            ($pdfPath['cleanup'])();
        }
    }
}
