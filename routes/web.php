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

use App\Http\Controllers\AktenplanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\UploadController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome')->withViewData([
        'pageTitle' => 'Aktenplansuche – '.config('aktenplan.publisher'),
        'pageDescription' => config('aktenplan.description'),
        'ssrHtml' => view('partials.welcome-content')->render(),
    ]);
});


/*
 * Öffentliche, lesende Zugänge für Menschen, Suchmaschinen und KI-Websuche.
 * Alle Endpoints werden aus derselben Datenbasis erzeugt und mit
 * Revalidierungs-Headers ausgeliefert (siehe CachePublicResponses).
 */
Route::middleware([
    'cache.public',
    'throttle:'.config('aktenplan.rate_limits.public_per_minute', 120).',1',
])->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
])->group(function () {
    // Full-plan exports and the index are the most expensive representations.
    Route::middleware('throttle:'.config('aktenplan.rate_limits.heavy_per_minute', 60).',1')
        ->group(function () {
            Route::get('/az', [AktenplanController::class, 'index'])->name('az.index');
            Route::get('/az/{sign}/subtree.md', [AktenplanController::class, 'subtreeMarkdown'])
                ->where('sign', '[^/]*?')->name('signature.subtree');
            Route::get('/sitemap.xml', [AktenplanController::class, 'sitemap'])->name('sitemap');
            Route::get('/aktenplan.md', [AktenplanController::class, 'fullMarkdown'])->name('aktenplan.markdown');
            Route::get('/llms-full.txt', [AktenplanController::class, 'llmsFull'])->name('llms-full.txt');
        });

    Route::get('/az/{sign}.md', [AktenplanController::class, 'signatureMarkdown'])
        ->where('sign', '[^/]*?')->name('signature.markdown');
    Route::get('/az/{sign}.json', [AktenplanController::class, 'signatureJson'])
        ->where('sign', '[^/]*?')->name('signature.json');

    Route::get('/robots.txt', [AktenplanController::class, 'robots'])->name('robots');

    Route::get('/search.json', [AktenplanController::class, 'searchJson'])->name('search.json');
    Route::get('/search', [AktenplanController::class, 'search'])->name('search');

    Route::get('/llms.txt', [AktenplanController::class, 'llms'])->name('llms.txt');

    Route::get('/az/{signature:sign}', [SignatureController::class, 'show'])->name('signature.show');
});

Route::get('/label/{signature:sign}_{key}_{col}_{row}_{label}.{extension}', [SignatureController::class, 'label'])->name('signature.label');
Route::get('/datei/{signature:sign?}', function(\App\Models\Signature $signature = null) {
    return Inertia::render('Filename', compact('signature'));
})->name('filename.wizard');

Route::get('/upload', [UploadController::class, 'show'])->name('upload.show');
Route::post('/upload', [UploadController::class, 'store'])->middleware('signed')->name('upload.store');

Route::name('api.')->prefix('api')->group(function() {
    Route::get('/query/{query}', [SignatureController::class, 'query'])->name('query');
    Route::get('/az/{sign}', [SignatureController::class, 'showApi'])->name('signature.show');
});
