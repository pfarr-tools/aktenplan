<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Jobs\ProcessUploadedFile;
use Inertia\Inertia;

class UploadController extends Controller
{
    public function show(Request $request)
    {
        if (!$request->hasValidSignature()) abort (403);
        return Inertia::render('Upload');
    }

    public function store(Request $request)
    {
        $uploadId = $request->input('upload_id');
        $path = storage_path('app/'.$request->file('file')->store('uploads'));

        // Run the import in-process so progress broadcasts do not depend on a
        // separately running queue worker.
        ProcessUploadedFile::dispatchSync($path, $uploadId);

        return response()->json(['upload_id' => $uploadId]);
    }
}
