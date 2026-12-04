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

namespace App\Http\Controllers;

use App\Services\AktenplanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Public, read-only endpoints for search engines, AI web search and humans.
 *
 * Every representation is generated from the current database through the
 * AktenplanService. Nothing here is manually maintained.
 */
class AktenplanController extends Controller
{
    public function __construct(private readonly AktenplanService $aktenplan)
    {
    }

    /**
     * Crawlable hierarchical index at GET /az.
     */
    public function index(): Response
    {
        return response()->view('aktenplan.index', [
            'title' => 'Aktenplan – hierarchische Übersicht',
            'pageTitle' => 'Aktenplan – hierarchische Übersicht',
            'pageDescription' => $this->aktenplan->description(),
            'canonicalUrl' => url('/az'),
            'robots' => 'index, follow',
            'nodes' => $this->aktenplan->tree(),
            'source' => $this->aktenplan->source(),
            'version' => $this->aktenplan->version(),
        ]);
    }

    /**
     * Server-rendered search results at GET /search?q=...
     */
    public function search(Request $request): Response
    {
        $query = (string) $request->query('q', '');
        $search = $this->aktenplan->search($query, $this->aktenplan->normaliseLimit($request->query('limit')));

        return response()->view('aktenplan.search', [
            'title' => $query !== '' ? 'Suche: '.$query : 'Aktenplansuche',
            'pageTitle' => $query !== '' ? 'Suche: '.$query : 'Aktenplansuche',
            'pageDescription' => 'Suche im Aktenplan der Evangelischen Landeskirche in Württemberg.',
            'robots' => 'noindex, follow',
            'search' => $search,
        ], 200, ['X-Robots-Tag' => 'noindex, follow']);
    }

    /**
     * Structured search results at GET /search.json?q=...&limit=...
     */
    public function searchJson(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $search = $this->aktenplan->search($query, $this->aktenplan->normaliseLimit($request->query('limit')));

        return response()->json($search, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Robots-Tag' => 'noindex, follow',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * A single Aktenzeichen as Markdown at GET /az/{code}.md.
     */
    public function signatureMarkdown(string $sign): Response
    {
        $signature = $this->aktenplan->findOrFail($sign);

        return response($this->aktenplan->signatureMarkdown($signature)."\n", 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    /**
     * A single Aktenzeichen as JSON at GET /az/{code}.json.
     */
    public function signatureJson(string $sign): JsonResponse
    {
        $signature = $this->aktenplan->findOrFail($sign);

        return response()->json($this->aktenplan->describe($signature), 200, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * A signature with all descendants as Markdown at GET /az/{code}/subtree.md.
     */
    public function subtreeMarkdown(string $sign): Response
    {
        $signature = $this->aktenplan->findOrFail($sign);

        return response($this->aktenplan->subtreeMarkdown($signature), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    /**
     * The complete plan as Markdown at GET /aktenplan.md.
     */
    public function fullMarkdown(): Response
    {
        return response($this->aktenplan->fullMarkdown(), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }

    /**
     * The complete plan in a language-model friendly format at /llms-full.txt.
     */
    public function llmsFull(): Response
    {
        return response($this->aktenplan->fullMarkdown(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * Compact AI documentation at GET /llms.txt.
     */
    public function llms(): Response
    {
        return response($this->aktenplan->llmsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * XML sitemap at GET /sitemap.xml.
     */
    public function sitemap(): Response
    {
        return response($this->aktenplan->sitemapXml(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    /**
     * robots.txt at GET /robots.txt.
     */
    public function robots(): Response
    {
        return response($this->aktenplan->robotsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
