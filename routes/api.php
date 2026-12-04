<?php

use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

/*
 * Session-less endpoints: the upload request holds the session lock while the
 * import runs, so status polling must not go through the web middleware group.
 */
Route::get('/upload/{uploadId}/status', [UploadController::class, 'status'])
    ->whereUuid('uploadId')
    ->middleware('signed')
    ->name('upload.status');
