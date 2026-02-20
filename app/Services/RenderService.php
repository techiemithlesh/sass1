<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Renderers\FfmpegRenderer;

final class RenderService
{
    /** @var array<string,string> */
    private array $cache = [];

    public function __construct(
        private RenderHashService $hashService,
        private FfmpegRenderer $ffmpegRenderer
    ) {
    }

    /**
     * @param array<int,array<string,mixed>> $overlays
     * @param array<string,mixed> $brandingData
     * @return array<string,string|bool>
     */
    public function renderNow(
        int $templateId,
        int $tenantId,
        array $overlays,
        array $brandingData,
        string $outputType
    ): array {
        $this->validateOverlayRatios($overlays);

        $hash = $this->hashService->build($templateId, $tenantId, $overlays, $brandingData);

        if (isset($this->cache[$hash])) {
            return [
                'hash' => $hash,
                'cached' => true,
                'asset_path' => $this->cache[$hash],
            ];
        }

        $assetPath = "renders/tenant_{$tenantId}/{$hash}." . ($outputType === 'image' ? 'png' : 'mp4');

        if ($outputType === 'video') {
            // In production, this command should be passed to a worker process.
            $this->ffmpegRenderer->buildCommand('templates/base.mp4', $assetPath, $overlays);
        }

        $this->cache[$hash] = $assetPath;

        return [
            'hash' => $hash,
            'cached' => false,
            'asset_path' => $assetPath,
        ];
    }

    /**
     * Placeholder for future async flow.
     *
     * @param array<int,array<string,mixed>> $overlays
     * @param array<string,mixed> $brandingData
     */
    public function enqueueRender(
        int $templateId,
        int $tenantId,
        array $overlays,
        array $brandingData,
        string $outputType
    ): string {
        $hash = $this->hashService->build($templateId, $tenantId, $overlays, $brandingData);

        return "queued:{$outputType}:{$tenantId}:{$templateId}:{$hash}";
    }

    /**
     * @param array<int,array<string,mixed>> $overlays
     */
    private function validateOverlayRatios(array $overlays): void
    {
        foreach ($overlays as $overlay) {
            foreach (['x', 'y', 'width', 'height'] as $field) {
                if (!array_key_exists($field, $overlay)) {
                    continue;
                }

                $value = (float) $overlay[$field];
                if ($value < 0 || $value > 1) {
                    throw new \InvalidArgumentException("Overlay {$field} must be within ratio range [0,1].");
                }
            }
        }
    }
}
