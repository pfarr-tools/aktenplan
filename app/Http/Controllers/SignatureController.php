<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSignatureRequest;
use App\Http\Requests\UpdateSignatureRequest;
use App\Models\Signature;
use App\Outputs\OutputFactory;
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
            return response()->json(Signature::with(['oldSignatures', 'keywords'])
                ->where('sign', 'like', "{$query}%")
                ->orWhereHas('oldSignatures', function ($q) use ($query) {
                    $q->where('sign', 'like', "{$query}%");
                })
                ->get());
        }

        return response()->json(Signature::with(['oldSignatures', 'keywords'])
            ->where('title', 'like', "%{$query}%")
            ->orWhereHas('keywords', function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%");
            })
            ->orWhereHas('oldSignatures', function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%");
            })
            ->get());
    }

    public function label(Request $request, Signature $signature, $key, $col, $row, $label, $extension)
    {
        $outputClass = OutputFactory::get($key);
        $label = $outputClass->render($request, $signature, $key, $col, $row, $label, $extension);

        return response()->download($label, basename($label));
    }
}
