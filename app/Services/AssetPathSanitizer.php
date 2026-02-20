<?php

declare(strict_types=1);

namespace App\Services;

final class AssetPathSanitizer
{
    public function sanitize(string $path): string
    {
        $normalized = str_replace(['\\', '//'], '/', trim($path));

        if ($normalized === '' || str_contains($normalized, '..')) {
            throw new \InvalidArgumentException('Unsafe asset path provided.');
        }

        return $normalized;
    }
}
