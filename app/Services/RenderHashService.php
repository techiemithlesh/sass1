<?php

declare(strict_types=1);

namespace App\Services;

final class RenderHashService
{
    /**
     * Generate deterministic hash:
     * md5(template_id + tenant_id + overlays_json + branding_data_json)
     *
     * @param array<int,array<string,mixed>> $overlays
     * @param array<string,mixed> $brandingData
     */
    public function build(int $templateId, int $tenantId, array $overlays, array $brandingData): string
    {
        return md5(
            (string) $templateId
            . (string) $tenantId
            . $this->stableJson($overlays)
            . $this->stableJson($brandingData)
        );
    }

    /**
     * Stable JSON is required for cache consistency.
     *
     * @param array<mixed> $value
     */
    private function stableJson(array $value): string
    {
        $normalized = $this->ksortRecursive($value);

        return (string) json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private function ksortRecursive(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->ksortRecursive($item);
        }

        if ($this->isAssoc($value)) {
            ksort($value);
        }

        return $value;
    }

    /**
     * @param array<mixed> $value
     */
    private function isAssoc(array $value): bool
    {
        return array_keys($value) !== range(0, count($value) - 1);
    }
}
