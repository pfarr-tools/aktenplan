<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SignatureController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});


Route::get('/az/{signature:sign}', [SignatureController::class, 'show'])->name('signature.show');
Route::get('/label/{signature:sign}_{key}_{col}_{row}_{label}.{extension}', [SignatureController::class, 'label'])->name('signature.label');

Route::name('api.')->prefix('api')->group(function() {
    Route::get('/query/{query}', [SignatureController::class, 'query'])->name('query');
});

require __DIR__.'/auth.php';
