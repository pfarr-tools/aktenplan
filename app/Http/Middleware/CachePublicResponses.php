<?php

/*
 * Aktenplansuche
 *
 * @package aktenplan
 * @author Christoph Fischer <chris@toph.de>
 * @copyright (c) Christoph Fischer, https://christoph-fischer.de
 * @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
 * @link https://codeberg.org/pfarr.tools/aktenplan/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

namespace App\Http\Middleware;

use App\Services\AktenplanService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds revalidation headers to every public plan representation.
 *
 * The ETag is derived from the newest content change, so any import or edit
 * invalidates all cached representations automatically. Inertia XHR requests
 * are excluded: an empty 304 body would break the client-side router.
 */
class CachePublicResponses
{
    public function __construct(private readonly AktenplanService $aktenplan)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! in_array($request->method(), ['GET', 'HEAD'], true)
            || $request->header('X-Inertia')
            || ! $response->isSuccessful()) {
            return $response;
        }

        $lastModified = $this->aktenplan->lastModified();
        $etag = '"'.hash('sha256', $lastModified->toAtomString().'|'.$request->fullUrl()).'"';

        $response->setEtag($etag);
        $response->setLastModified($lastModified);
        $response->headers->set('Cache-Control', 'public, max-age=0, must-revalidate');

        // Inertia's middleware already varies on X-Inertia; keep that header.
        $vary = array_values(array_unique(array_filter(array_map(
            'trim',
            explode(',', (string) $response->headers->get('Vary', ''))
        ))));
        $vary[] = 'Accept-Encoding';
        $response->headers->set('Vary', implode(', ', $vary));

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $response;
    }
}
