<?php
/*
 * Aktenplansuche
 *
 * @package aktenplan
 * @author Christoph Fischer <chris@toph.de>
 * @copyright (c) Christoph Fischer, https://christoph-fischer.de
 * @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
 * @link https://codeberg.org/pfarr.tools/aktenplan/
 * @version git: $Id$
 *
 * Aktenplan is based on the Laravel framework (https://laravel.com).
 * This file may contain code created by Laravel's scaffolding functions.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\UploadController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});


Route::get('/az/{signature:sign}', [SignatureController::class, 'show'])->name('signature.show');
Route::get('/label/{signature:sign}_{key}_{col}_{row}_{label}.{extension}', [SignatureController::class, 'label'])->name('signature.label');
Route::get('/datei/{signature:sign?}', function(\App\Models\Signature $signature = null) {
    return Inertia::render('Filename', compact('signature'));
})->name('filename.wizard');

Route::get('/upload', [UploadController::class, 'show'])->name('upload.show');
Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');

Route::name('api.')->prefix('api')->group(function() {
    Route::get('/query/{query}', [SignatureController::class, 'query'])->name('query');
    Route::get('/az/{sign}', [SignatureController::class, 'showApi'])->name('signature.show');
});

require __DIR__.'/auth.php';
