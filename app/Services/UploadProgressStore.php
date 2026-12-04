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

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Shared progress state for a single upload.
 *
 * The import runs synchronously inside the upload request, so the browser
 * cannot get progress from that response. Writing the state to the cache
 * lets a small, session-less endpoint report it while the request is still
 * running. No websocket server (soketi) is needed for just one consumer.
 */
class UploadProgressStore
{
    private const TTL_HOURS = 2;

    private const DEFAULT = [
        'lines' => [],
        'status' => null,
        'done' => false,
        'error' => null,
    ];

    public static function key(string $uploadId): string
    {
        return 'upload-progress:'.$uploadId;
    }

    public static function start(string $uploadId): void
    {
        self::put($uploadId, self::DEFAULT);
    }

    public static function append(string $uploadId, string $message): void
    {
        $progress = self::get($uploadId);

        // Only keep completed steps and the latest status line. The import
        // emits one line per row, so storing every line would make the poll
        // response grow to megabytes.
        if (str_contains($message, "\n")) {
            $progress['lines'][] = trim($message);
        } else {
            $progress['status'] = $message;
        }

        self::put($uploadId, $progress);
    }

    public static function finish(string $uploadId): void
    {
        $progress = self::get($uploadId);
        $progress['done'] = true;
        $progress['status'] = null;
        self::put($uploadId, $progress);
    }

    public static function fail(string $uploadId, string $message): void
    {
        $progress = self::get($uploadId);
        $progress['error'] = $message;
        $progress['status'] = null;
        self::put($uploadId, $progress);
    }

    public static function get(string $uploadId): array
    {
        return Cache::get(self::key($uploadId), self::DEFAULT);
    }

    private static function put(string $uploadId, array $progress): void
    {
        Cache::put(self::key($uploadId), $progress, now()->addHours(self::TTL_HOURS));
    }
}
