<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Support\CurrentTeam;
use App\Support\TenantStorage;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * Serves a tenant's uploaded portfolio image from private tenant storage.
 *
 * The `tenants` disk is private by design, so the upload is exposed through a
 * narrow route that only reads the `portfolio` category of a visible tenant and
 * only serves image MIME types. The URL uses the numeric team id so renaming a
 * tenant (which changes its slug) does not break existing portfolio images.
 */
class PublicTenantMediaController extends Controller
{
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Return one uploaded portfolio image.
     */
    public function __invoke(string $teamId, string $file): Response
    {
        $team = Team::query()->findOrFail((int) $teamId);

        abort_unless($team->isPublicPageVisible(), 404);

        CurrentTeam::activate($team);

        try {
            $contents = app(TenantStorage::class)->get('portfolio', $file);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        abort_if($contents === null || $contents === '', 404);

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream';

        abort_unless(in_array($mime, self::IMAGE_MIMES, true), 404);

        return response($contents, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
