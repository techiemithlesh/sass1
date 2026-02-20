<?php

declare(strict_types=1);

namespace App\Services\Renderers;

use App\Services\AssetPathSanitizer;

final class FfmpegRenderer
{
    public function __construct(private AssetPathSanitizer $pathSanitizer)
    {
    }

    /**
     * Build ffmpeg command without executing shell here.
     * Execution can be delegated to queue worker/process runner later.
     *
     * @param array<int,array<string,mixed>> $overlays
     */
    public function buildCommand(string $inputPath, string $outputPath, array $overlays): string
    {
        $safeInput = escapeshellarg($this->pathSanitizer->sanitize($inputPath));
        $safeOutput = escapeshellarg($this->pathSanitizer->sanitize($outputPath));

        $filter = $this->buildFilterComplex($overlays);
        $safeFilter = escapeshellarg($filter);

        return "ffmpeg -y -i {$safeInput} -filter_complex {$safeFilter} {$safeOutput}";
    }

    /**
     * @param array<int,array<string,mixed>> $overlays
     */
    private function buildFilterComplex(array $overlays): string
    {
        $filters = [];

        foreach ($overlays as $index => $overlay) {
            if (($overlay['type'] ?? '') !== 'text') {
                continue;
            }

            $start = (float) ($overlay['start'] ?? 0);
            $end = (float) ($overlay['end'] ?? 3);
            $text = $this->escapeFfmpegText((string) ($overlay['text'] ?? ''));

            $x = $this->ratioExpr($overlay['x'] ?? 0, 'W');
            $y = $this->ratioExpr($overlay['y'] ?? 0, 'H');

            $filters[] = "drawtext=text='{$text}':x={$x}:y={$y}:enable='between(t,{$start},{$end})'";
        }

        return implode(',', $filters);
    }

    private function escapeFfmpegText(string $text): string
    {
        return str_replace(['\\', ':', "'", ','], ['\\\\', '\\:', "\\'", '\\,'], $text);
    }

    private function ratioExpr(mixed $value, string $axis): string
    {
        $ratio = max(0.0, min(1.0, (float) $value));
        $multiplier = $axis === 'H' ? 'H' : 'W';

        // Keep ratio-based coordinate math in render stage for resolution independence.
        return sprintf('%s*%.6F', $multiplier, $ratio);
    }
}
