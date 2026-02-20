# marketing.futurecampus (MVP scaffold)

This repository contains an MVP-oriented rendering architecture scaffold for a multi-tenant marketing content generator.

## Goals covered

- Multi-tenant ownership via `tenant_id`.
- Deterministic render hashing (`same input => same hash`).
- Render cache-first flow (`never regenerate duplicates`).
- Thin controller, service-based rendering pipeline.
- Async-ready interface (`renderNow` and `enqueueRender`).

## Current layout

- `app/Http/Controllers/RenderController.php`
- `app/Services/RenderService.php`
- `app/Services/RenderHashService.php`
- `app/Services/AssetPathSanitizer.php`
- `app/Services/Renderers/FfmpegRenderer.php`

## Notes

- Coordinates remain ratio-based (`0..1`) and are validated as such.
- Controller does not contain ffmpeg command logic.
- ffmpeg text args are escaped before shell usage.
- Paths are sanitized for Windows/Linux compatibility.
