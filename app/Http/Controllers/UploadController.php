<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessUploadedFile;
use App\Services\UploadProgressStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UploadController extends Controller
{
    public function show(Request $request)
    {
        if (!$request->hasValidSignature()) abort(403);

        $uploadId = (string) Str::uuid();
        $expires = now()->addHours(2);

        return Inertia::render('Upload', [
            'uploadId' => $uploadId,
            'uploadUrl' => URL::temporarySignedRoute('upload.store', $expires),
            'statusUrl' => URL::temporarySignedRoute('upload.status', $expires, ['uploadId' => $uploadId]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'file' => ['required', 'file', 'mimes:xlsx,xlsm,xls,csv,txt'],
        ], [
            'file.uploaded' => 'Die Datei konnte nicht hochgeladen werden. Bitte prüfe die Dateigröße (maximal 32 MB) und versuche es erneut.',
            'file.required' => 'Bitte wähle eine Datei aus.',
            'file.mimes' => 'Bitte lade eine Datei mit der Endung xlsx, xlsm, xls, csv oder txt hoch.',
            'upload_id.required' => 'Der Upload konnte nicht identifiziert werden. Bitte lade die Seite neu.',
            'upload_id.uuid' => 'Der Upload konnte nicht identifiziert werden. Bitte lade die Seite neu.',
        ]);

        $uploadId = $validated['upload_id'];
        $path = storage_path('app/'.$request->file('file')->store('uploads'));

        UploadProgressStore::start($uploadId);

        // Run the import in-process so processing does not depend on a
        // separately running queue worker. Progress is written to the shared
        // cache and picked up by the polling endpoint.
        try {
            ProcessUploadedFile::dispatchSync($path, $uploadId);
        } catch (\Throwable $exception) {
            report($exception);
            UploadProgressStore::fail($uploadId, 'Die Verarbeitung ist fehlgeschlagen.');

            return response()->json(['message' => 'Die Verarbeitung ist fehlgeschlagen.'], 500);
        }

        return response()->json(['upload_id' => $uploadId]);
    }

    public function status(string $uploadId): JsonResponse
    {
        return response()->json(UploadProgressStore::get($uploadId));
    }
}
