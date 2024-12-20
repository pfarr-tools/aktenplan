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
use Illuminate\Http\Request;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\Sign;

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
     */
    public function show(Request $request, Signature $signature)
    {
        $signature->load(['keywords', 'oldSignatures']);
        $signature->children = Signature::where('sign', 'like', $signature->sign . '%')->where('sign', '!=', $signature->sign)->get();
        $query = $request->get('query', '');
        $outputs = OutputFactory::list();
        return Inertia::render('Signature/Show', compact('signature', 'query', 'outputs'));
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

    public function query($query)
    {
        if (is_numeric($query)) {
            return response()->json(SignatureResource::collection(Signature::with(['oldSignatures', 'keywords'])
                ->where('sign', 'like', "{$query}%")
                ->orWhereHas('oldSignatures', function ($q) use ($query) {
                    $q->where('sign', 'like', "{$query}%");
                })
                ->get()));
        }

        return response()->json(SignatureResource::collection(Signature::with(['oldSignatures', 'keywords'])
            ->where('title', 'like', "%{$query}%")
            ->orWhere('sign', 'like', "{$query}%")
            ->orWhereHas('keywords', function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%");
            })
            ->orWhereHas('oldSignatures', function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%");
            })
            ->get()));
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
