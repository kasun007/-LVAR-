<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use GdImage;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Garment drawings like the reference screens, made by
 * scripts/placeholders/render.mjs in one batch, then saved as JPEG.
 * Needs Node and the @resvg/resvg-js dev dependency, as in the dev image.
 */
final class IllustratedPlaceholders implements PlaceholderRenderer
{
    public static function available(): bool
    {
        return (new ExecutableFinder)->find('node') !== null
            && is_dir(base_path('node_modules/@resvg/resvg-js'));
    }

    public function render(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $directory = sys_get_temp_dir().'/placeholders-'.bin2hex(random_bytes(6));

        if (! mkdir($directory) && ! is_dir($directory)) {
            throw new RuntimeException("Could not create {$directory}.");
        }

        $jobs = [];

        foreach ($requests as $index => $request) {
            $jobs[] = [
                'out' => "{$directory}/{$index}.png",
                'garment' => $request->garment,
                'view' => $request->view,
                'tone' => $request->tone,
                'ground' => $request->ground,
                'width' => $request->width,
            ];
        }

        $jobFile = "{$directory}/jobs.json";
        file_put_contents($jobFile, json_encode($jobs, JSON_THROW_ON_ERROR));

        $process = new Process(['node', base_path('scripts/placeholders/render.mjs'), $jobFile], base_path());
        $process->setTimeout(600)->mustRun();

        $paths = [];

        foreach ($jobs as $job) {
            $paths[] = $this->toJpeg($job['out']);
        }

        @unlink($jobFile);
        @rmdir($directory);

        return $paths;
    }

    /** Photographs are JPEG; a drawn PNG would be many times larger. */
    private function toJpeg(string $png): string
    {
        $image = @imagecreatefrompng($png);

        if (! $image instanceof GdImage) {
            throw new RuntimeException("The placeholder renderer did not write {$png}.");
        }

        $jpeg = substr($png, 0, -4).'.jpg';
        imagejpeg($image, $jpeg, 86);
        @unlink($png);

        return $jpeg;
    }
}
