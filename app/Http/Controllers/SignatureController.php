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

namespace App\Http\Controllers;

use App\Http\Requests\StoreSignatureRequest;
use App\Http\Requests\UpdateSignatureRequest;
use App\Http\Resources\SignatureResource;
use App\Models\Signature;
use App\Outputs\OutputFactory;
use App\Services\AktenplanService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SignatureController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSignatureRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * The initial HTML response contains the complete fachliche Inhalt as
     * semantic markup. Vue replaces it with the existing interactive UI on
     * mount, so both humans and crawlers receive the same information.
     */
    public function show(Request $request, Signature $signature, AktenplanService $aktenplan)
    {
        $signature->load(['keywords', 'oldSignatures']);
        $all = $aktenplan->allSignatures();
        $signature->children = $aktenplan->descendants($signature, $all);

        $query = $request->get('query', '');
        $outputs = OutputFactory::list();

        $data = $aktenplan->describe($signature, $all);
        $title = $signature->sign.' '.$signature->title.' - '.config('app.name', 'Aktenplan');
        $description = $signature->sign.' '.$signature->title.'. '.$aktenplan->description()
            .' Offizielle Quelle: '.$aktenplan->source().' (Stand '.$aktenplan->version().').';

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($data['path'])->map(fn (array $node, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $node['sign'].' '.$node['title'],
                'item' => $node['url'],
            ])->values()->all(),
        ];

        return Inertia::render('Signature/Show', compact('signature', 'query', 'outputs'))
            ->withViewData([
                'pageTitle' => $title,
                'pageDescription' => $description,
                'canonicalUrl' => $data['url'],
                'jsonLd' => $jsonLd,
                'ssrHtml' => view('partials.signature-content', ['data' => $data])->render(),
            ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Signature $signature)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSignatureRequest $request, Signature $signature)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Signature $signature)
    {
        //
    }

    /**
     * Existing live search used by the Vue UI. It shares its search logic
     * with the public /search and /search.json endpoints.
     */
    public function query($query, Request $request, AktenplanService $aktenplan)
    {
        // The live search in the UI can ask for a small result set. Without a
        // limit a short query may return thousands of signatures, which makes
        // rendering the dropdown unresponsive.
        $limit = (int) $request->query('limit', 0);
        if ($limit < 1 || $limit > 100) {
            $limit = 0;
        }

        return response()->json(SignatureResource::collection(
            $aktenplan->matchingSignatures((string) $query, $limit)
        ));
    }

    public function label(Request $request, Signature $signature, $key, $col, $row, $label, $extension)
    {
        $outputClass = OutputFactory::get($key);
        $label = $outputClass->render($request, $signature, $key, $col, $row, $label, $extension);

        return response()->download($label, basename($label));
    }

    public function showApi(Signature $signature)
    {
        $signature->load(['keywords', 'oldSignatures']);
        return response()->json((new SignatureResource($signature))->setChildren(true));
    }
}
