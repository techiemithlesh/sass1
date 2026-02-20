<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\RenderService;

/**
 * Thin controller: receives request payload and delegates orchestration.
 */
final class RenderController
{
    public function __construct(private RenderService $renderService)
    {
    }

    /**
     * @param array<string,mixed> $request
     * @return array<string,mixed>
     */
    public function generate(array $request): array
    {
        $result = $this->renderService->renderNow(
            (int) $request['template_id'],
            (int) $request['tenant_id'],
            (array) $request['overlays'],
            (array) $request['branding_data'],
            (string) ($request['output_type'] ?? 'video')
        );

        return [
            'status' => 'ok',
            'data' => $result,
        ];
    }
}
