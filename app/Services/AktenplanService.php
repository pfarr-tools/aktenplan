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

namespace App\Services;

use App\Models\Keyword;
use App\Models\OldSignature;
use App\Models\Signature;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Single source of truth for all public representations of the plan.
 *
 * HTML, Markdown, JSON, the sitemap and the search endpoints all use this
 * service. No representation keeps its own copy of the data.
 */
class AktenplanService
{
    /**
     * Small, explicitly documented synonym groups for common search terms.
     * This is deliberately not a full thesaurus: it only bridges spellings
     * that occur frequently in questions about the plan.
     */
    private const SYNONYMS = [
        ['aktenzeichen', 'az', 'signatur'],
        ['lizenz', 'lizenzen', 'softwarelizenz', 'softwarelizenzen'],
        ['heizung', 'heizanlage', 'heizungsanlage'],
        ['reparatur', 'reparaturen', 'instandsetzung'],
        ['austausch', 'ersatz', 'ersatzbeschaffung'],
        ['dokument', 'dokumente', 'unterlage', 'schriftgut'],
        ['pfarrhaus', 'pfarrwohnung'],
    ];

    /**
     * Returns the canonical HTML URL of a signature.
     */
    public function canonicalUrl(string $sign): string
    {
        return url('/az/'.rawurlencode($sign));
    }

    public function source(): string
    {
        return (string) config('aktenplan.source');
    }

    public function version(): string
    {
        return (string) config('aktenplan.version');
    }

    public function publisher(): string
    {
        return (string) config('aktenplan.publisher');
    }

    public function description(): string
    {
        return (string) config('aktenplan.description');
    }

    /**
     * Most recent change of any table that contains plan content. This is
     * used for Last-Modified/ETag headers and the sitemap so caches are
     * invalidated automatically whenever the data changes.
     */
    public function lastModified(): Carbon
    {
        $latest = collect([
            Signature::query()->max('updated_at'),
            Keyword::query()->max('updated_at'),
            OldSignature::query()->max('updated_at'),
        ])->filter()->max();

        return $latest ? Carbon::parse($latest) : Carbon::parse('2022-01-01 00:00:00', 'UTC');
    }

    /**
     * All signatures, naturally ordered by their Aktenzeichen.
     */
    public function allSignatures(): Collection
    {
        return Signature::with(['keywords', 'oldSignatures'])
            ->get()
            ->sort(fn (Signature $a, Signature $b) => strnatcmp($a->sign, $b->sign))
            ->values();
    }

    public function find(string $sign): ?Signature
    {
        return Signature::with(['keywords', 'oldSignatures'])
            ->where('sign', $sign)
            ->first();
    }

    public function findOrFail(string $sign): Signature
    {
        $signature = $this->find($sign);

        abort_unless($signature, 404, 'Aktenzeichen nicht gefunden');

        return $signature;
    }

    /**
     * Compact representation of a signature used inside trees and links.
     *
     * @return array{sign: string, title: string, url: string}
     */
    public function node(Signature $signature): array
    {
        return [
            'sign' => $signature->sign,
            'title' => $signature->title,
            'url' => $this->canonicalUrl($signature->sign),
        ];
    }

    /**
     * Ancestors of a signature, ordered from the top level downwards.
     *
     * @return array<int, array{sign: string, title: string, url: string}>
     */
    public function ancestors(Signature $signature, ?Collection $all = null): array
    {
        $all ??= $this->allSignatures();
        $bySign = $all->keyBy(fn (Signature $item) => $item->sign);

        $ancestors = [];
        $seen = [$signature->sign => true];
        $parentSign = $signature->parent_sign;

        while ($parentSign && $bySign->has($parentSign) && ! isset($seen[$parentSign])) {
            /** @var Signature $parent */
            $parent = $bySign->get($parentSign);
            array_unshift($ancestors, $this->node($parent));
            $seen[$parentSign] = true;
            $parentSign = $parent->parent_sign;
        }

        return $ancestors;
    }

    /**
     * Direct children (one hierarchy level below) of a signature.
     */
    public function directChildren(Signature $signature, ?Collection $all = null): Collection
    {
        $all ??= $this->allSignatures();

        return $all->filter(fn (Signature $item) => $item->parent_sign === $signature->sign)->values();
    }

    /**
     * All descendants of a signature, regardless of depth.
     */
    public function descendants(Signature $signature, ?Collection $all = null): Collection
    {
        $all ??= $this->allSignatures();
        $prefix = $signature->sign.'.';

        return $all->filter(
            fn (Signature $item) => $item->sign !== $signature->sign && str_starts_with($item->sign, $prefix)
        )->values();
    }

    /**
     * Complete fachliche Beschreibung eines Aktenzeichens.
     *
     * @return array<string, mixed>
     */
    public function describe(Signature $signature, ?Collection $all = null, bool $includeDescendants = true): array
    {
        $all ??= $this->allSignatures();
        $ancestors = $this->ancestors($signature, $all);
        $children = $this->directChildren($signature, $all);
        $descendants = $includeDescendants ? $this->descendants($signature, $all) : collect();

        // Any further content column added to the plan in the future is
        // included automatically instead of being silently omitted.
        $internal = [
            'id', 'sign', 'title', 'folder_path', 'created_at', 'updated_at',
            'prescribed_records', 'formation_keywords', 'structure_proposal',
            'filing_help', 'cross_references',
        ];
        $additional = [];
        foreach ($signature->getAttributes() as $key => $value) {
            if (in_array($key, $internal, true) || $value === null || $value === '') {
                continue;
            }
            $additional[] = [
                'label' => ucfirst(str_replace(['_', '-'], ' ', $key)),
                'value' => (string) $value,
            ];
        }

        $officialSections = [];
        foreach ([
            'Vorgegebene Akten' => $signature->prescribed_records,
            'Stichworte zur Aktenbildung' => $signature->formation_keywords,
            'Strukturvorschlag' => $signature->structure_proposal,
            'Hilfestellung bei der Anlage' => $signature->filing_help,
            'Querverweise' => $signature->cross_references,
        ] as $label => $value) {
            $entries = $this->lines($value);
            if ($entries) {
                $officialSections[] = ['label' => $label, 'lines' => $entries];
            }
        }

        return [
            'sign' => $signature->sign,
            'title' => $signature->title,
            'url' => $this->canonicalUrl($signature->sign),
            'folder_path' => $signature->folder_path,
            'parent' => $ancestors ? $ancestors[count($ancestors) - 1] : null,
            'ancestors' => $ancestors,
            'path' => array_merge($ancestors, [$this->node($signature)]),
            'children' => $children->map(fn (Signature $item) => $this->node($item))->all(),
            'descendants' => $descendants->map(fn (Signature $item) => $this->node($item))->all(),
            'keywords' => $signature->keywords->pluck('title')->filter()->values()->all(),
            'old_signatures' => $signature->oldSignatures->map(fn ($old) => [
                'sign' => $old->sign,
                'title' => $old->title,
                'folder_path' => $old->folder_path,
            ])->all(),
            'prescribed_records' => $signature->prescribed_records,
            'formation_keywords' => $signature->formation_keywords,
            'structure_proposal' => $signature->structure_proposal,
            'filing_help' => $signature->filing_help,
            'cross_references' => $signature->cross_references,
            'official_sections' => $officialSections,
            'additional_attributes' => $additional,
            'editorial_note' => 'Strukturierung, Navigation und Erläuterungen dieser Ausgabe stammen von der Aktenplansuche und sind nicht Teil des offiziellen Aktenplans.',
            'source' => $this->source(),
            'publisher' => $this->publisher(),
            'version' => $this->version(),
        ];
    }

    /**
     * Nested hierarchy used by the crawlable index.
     *
     * @return array<int, array{sign: string, title: string, url: string, children: array}>
     */
    public function tree(?Collection $all = null): array
    {
        $all ??= $this->allSignatures();
        $bySign = $all->keyBy(fn (Signature $item) => $item->sign);

        $grouped = [];
        foreach ($all as $item) {
            $parentSign = $item->parent_sign;
            $key = ($parentSign && $bySign->has($parentSign)) ? $parentSign : '';
            $grouped[$key][] = $item;
        }
        foreach ($grouped as &$items) {
            usort($items, fn (Signature $a, Signature $b) => strnatcmp($a->sign, $b->sign));
        }
        unset($items);

        $build = function (string $parentSign, int $depth) use (&$build, $grouped): array {
            if ($depth > 20) {
                return [];
            }

            $nodes = [];
            foreach ($grouped[$parentSign] ?? [] as $item) {
                $nodes[] = [
                    'sign' => $item->sign,
                    'title' => $item->title,
                    'url' => $this->canonicalUrl($item->sign),
                    'children' => $build($item->sign, $depth + 1),
                ];
            }

            return $nodes;
        };

        return $build('', 0);
    }

    /**
     * Normalise and validate a search query. Wildcards are removed so that
     * user input cannot change the meaning of the LIKE query, and both the
     * number of terms and their length are bounded.
     *
     * @return array<int, string>
     */
    protected function queryTerms(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $maxLength = (int) config('aktenplan.search.max_query_length', 200);
        $query = mb_substr($query, 0, $maxLength);
        $parts = preg_split('/\s+/u', $query) ?: [];

        $terms = [];
        foreach ($parts as $part) {
            $part = str_replace(['%', '_', '\\'], '', $part);
            if ($part !== '') {
                $terms[] = $part;
            }
        }

        return array_slice($terms, 0, 8);
    }

    /**
     * German spellings a user may type for the same concept. Produces a
     * deliberately small set of variants: hyphen/space, umlaut transliteration,
     * common plural suffixes and the documented synonym groups.
     *
     * @return array<int, string>
     */
    public function termVariants(string $term): array
    {
        $term = mb_strtolower(trim($term));
        if ($term === '' || ctype_digit($term)) {
            return $term === '' ? [] : [$term];
        }

        $variants = [$term];

        if (str_contains($term, '-')) {
            $variants[] = str_replace('-', ' ', $term);
        }
        if (str_contains($term, ' ')) {
            $variants[] = str_replace(' ', '-', $term);
        }

        $transliterated = str_replace(['ä', 'ö', 'ü', 'ß'], ['a', 'o', 'u', 'ss'], $term);
        if ($transliterated !== $term) {
            $variants[] = $transliterated;
        }

        foreach (self::SYNONYMS as $group) {
            // Do not broaden compounds that already contain a group member:
            // "Softwarelizenzen" should not turn into every "Lizenz" variant.
            $alreadySpecific = false;
            foreach ($group as $synonym) {
                if (str_contains($term, $synonym)) {
                    $alreadySpecific = true;
                    break;
                }
            }
            if ($alreadySpecific) {
                continue;
            }
            if (in_array($term, $group, true)) {
                foreach ($group as $synonym) {
                    $variants[] = $synonym;
                }
            }
        }

        // Strip frequent German plural/genitive endings. Only apply this to
        // reasonably long words to avoid meaningless short stems.
        foreach (array_values(array_unique($variants)) as $variant) {
            foreach (['ern', 'en', 'er', 'es', 'e', 's'] as $suffix) {
                if (mb_strlen($variant) < mb_strlen($suffix) + 5 || ! str_ends_with($variant, $suffix)) {
                    continue;
                }
                $stem = mb_substr($variant, 0, -mb_strlen($suffix));
                if (mb_strlen($stem) >= 4) {
                    $variants[] = $stem;
                }
            }
        }

        return array_values(array_unique(array_filter($variants)));
    }

    /**
     * Search using the same logic for every endpoint. Several terms are
     * combined with AND; a term itself may match sign, title, keyword or a
     * former Aktenzeichen, including documented word variants. Results are
     * ordered by relevance.
     */
    public function matchingSignatures(string $query, int $limit = 0): Collection
    {
        $terms = $this->queryTerms($query);
        if (! $terms) {
            return collect();
        }

        $builder = Signature::with(['keywords', 'oldSignatures']);

        foreach ($terms as $term) {
            $variants = $this->termVariants($term);
            $builder->where(function ($queryBuilder) use ($variants, $term) {
                foreach ($variants as $index => $variant) {
                    $queryBuilder->{$index === 0 ? 'where' : 'orWhere'}(function ($group) use ($variant, $term) {
                        if (ctype_digit($term)) {
                            $group->where('sign', 'like', $variant.'%')
                                ->orWhereHas('oldSignatures', fn ($q) => $q->where('sign', 'like', $variant.'%'));

                            return;
                        }

                        $needle = '%'.$variant.'%';
                        $group->where('title', 'like', $needle)
                            ->orWhere('sign', 'like', $needle)
                            ->orWhere('folder_path', 'like', $needle)
                            ->orWhereHas('keywords', fn ($q) => $q->where('title', 'like', $needle))
                            ->orWhereHas('oldSignatures', fn ($q) => $q->where('title', 'like', $needle));
                    });
                }
            });
        }

        $ranked = $builder->get()
            ->map(fn (Signature $item) => ['model' => $item, 'score' => $this->relevance($item, $terms)])
            ->sortByDesc('score')
            ->values();

        if ($limit > 0) {
            $ranked = $ranked->take($limit);
        }

        return $ranked->pluck('model')->values();
    }

    /**
     * Relevance of a signature for a set of search terms. Exact matches of
     * the Aktenzeichen rank highest, followed by prefix and text matches.
     *
     * @param array<int, string> $terms
     */
    protected function relevance(Signature $signature, array $terms): int
    {
        $sign = mb_strtolower($signature->sign);
        $title = mb_strtolower((string) $signature->title);
        $folder = mb_strtolower((string) $signature->folder_path);
        $keywords = $signature->keywords->pluck('title')->map(fn ($t) => mb_strtolower((string) $t))->all();
        $oldSigns = $signature->oldSignatures->pluck('sign')->map(fn ($t) => mb_strtolower((string) $t))->all();
        $oldTitles = $signature->oldSignatures->pluck('title')->map(fn ($t) => mb_strtolower((string) $t))->all();

        $score = 0;
        foreach ($terms as $term) {
            $best = 0;
            foreach ($this->termVariants($term) as $variant) {
                $variant = mb_strtolower($variant);
                $points = 0;

                if ($sign === $variant) {
                    $points += 100;
                } elseif (str_starts_with($sign, $variant)) {
                    $points += 50;
                } elseif (str_contains($sign, $variant)) {
                    $points += 25;
                }

                if ($title === $variant) {
                    $points += 40;
                } elseif (str_contains($title, $variant)) {
                    $points += 20;
                }

                if (in_array($variant, $keywords, true)) {
                    $points += 15;
                }
                if (in_array($variant, $oldSigns, true)) {
                    $points += 12;
                }
                if (in_array($variant, $oldTitles, true)) {
                    $points += 10;
                }
                if ($folder !== '' && str_contains($folder, $variant)) {
                    $points += 3;
                }

                $best = max($best, $points);
            }
            $score += $best;
        }

        return $score;
    }

    /**
     * Text excerpt containing the matching fields, used in search results.
     *
     * @param array<int, string> $terms
     */
    protected function excerpt(Signature $signature, array $terms): string
    {
        $parts = [];
        if ($signature->folder_path) {
            $parts[] = $signature->folder_path;
        }
        foreach ($signature->keywords->pluck('title') as $keyword) {
            $parts[] = $keyword;
        }
        foreach ($signature->oldSignatures as $old) {
            $parts[] = trim($old->sign.' '.$old->title);
        }

        $excerpt = trim(implode(' · ', array_filter($parts)));
        if ($excerpt === '') {
            return (string) $signature->title;
        }

        // Keep excerpts short, but prefer the beginning of the text.
        return mb_strlen($excerpt) > 240 ? mb_substr($excerpt, 0, 237).'…' : $excerpt;
    }

    /**
     * Search response shared by the HTML and JSON endpoints.
     *
     * @return array<string, mixed>
     */
    public function search(string $query, ?int $limit = null): array
    {
        $query = trim($query);
        $limit = $this->normaliseLimit($limit);
        $terms = $this->queryTerms($query);

        if (! $terms) {
            return [
                'query' => $query,
                'total' => 0,
                'count' => 0,
                'limit' => $limit,
                'results' => [],
            ];
        }

        $matches = $this->matchingSignatures($query);
        $total = $matches->count();
        if ($total === 0) {
            return [
                'query' => $query,
                'total' => 0,
                'count' => 0,
                'limit' => $limit,
                'results' => [],
            ];
        }

        $all = $this->allSignatures();
        $bySign = $all->keyBy(fn (Signature $item) => $item->sign);

        $results = [];
        foreach ($matches->take($limit) as $signature) {
            $results[] = [
                'sign' => $signature->sign,
                'title' => $signature->title,
                'url' => $this->canonicalUrl($signature->sign),
                'path' => collect($this->ancestors($signature, $all))
                    ->push($this->node($signature))
                    ->map(fn (array $node) => $node['sign'].' '.$node['title'])
                    ->all(),
                'parent' => $bySign->has((string) $signature->parent_sign)
                    ? $this->node($bySign->get((string) $signature->parent_sign))
                    : null,
                'keywords' => $signature->keywords->pluck('title')->filter()->values()->all(),
                'excerpt' => $this->excerpt($signature, $terms),
                'score' => $this->relevance($signature, $terms),
            ];
        }

        return [
            'query' => $query,
            'total' => $total,
            'count' => count($results),
            'limit' => $limit,
            'results' => $results,
        ];
    }

    public function normaliseLimit(mixed $limit): int
    {
        $default = (int) config('aktenplan.search.default_limit', 20);
        $max = (int) config('aktenplan.search.max_limit', 100);

        if ($limit === null || $limit === '') {
            return $default;
        }

        return max(1, min((int) $limit, $max));
    }

    /**
     * Split an official multi-line field into individual entries.
     *
     * @return array<int, string>
     */
    public function lines(?string $value): array
    {
        if (! $value) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $value) ?: []),
            fn (string $line) => $line !== ''
        ));
    }

    /**
     * Escape a value for use in Markdown text.
     */
    protected function mdText(string $value): string
    {
        return str_replace(['\\', '`', '*', '_', '[', ']', '<', '>'],
            ['\\\\', '\\`', '\\*', '\\_', '\\[', '\\]', '\\<', '\\>'], $value);
    }

    protected function mdLink(array $node): string
    {
        return '['.$this->mdText($node['sign'].' '.$node['title']).']('.$node['url'].')';
    }

    protected function heading(int $level): string
    {
        return str_repeat('#', max(1, min($level, 6)));
    }

    /**
     * Render one signature as Markdown. Descendants are rendered recursively
     * with one additional heading level.
     */
    public function signatureMarkdown(
        Signature $signature,
        int $level = 1,
        ?Collection $all = null,
        bool $includeDescendants = false
    ): string {
        $all ??= $this->allSignatures();
        $data = $this->describe($signature, $all, false);
        $sub = $this->heading($level + 1);
        $lines = [];

        $lines[] = $this->heading($level).' '.$this->mdText($signature->sign.' '.$signature->title);
        $lines[] = '';
        $lines[] = '- **Aktenzeichen:** '.$this->mdText($signature->sign);
        $lines[] = '- **Bezeichnung:** '.$this->mdText($signature->title);
        $lines[] = '- **Kanonische HTML-URL:** <'.$data['url'].'>';

        $lines[] = '';
        $lines[] = $sub.' Hierarchische Einordnung';
        $lines[] = '';
        foreach ($data['path'] as $node) {
            $lines[] = '- '.$this->mdLink($node);
        }

        if ($data['keywords']) {
            $lines[] = '';
            $lines[] = $sub.' Stichworte';
            $lines[] = '';
            foreach ($data['keywords'] as $keyword) {
                $lines[] = '- '.$this->mdText($keyword);
            }
        }

        if ($data['folder_path']) {
            $lines[] = '';
            $lines[] = $sub.' Ablagepfad';
            $lines[] = '';
            $lines[] = $this->mdText($data['folder_path']);
        }

        foreach ($data['official_sections'] as $section) {
            $lines[] = '';
            $lines[] = $sub.' '.$section['label'];
            $lines[] = '';
            foreach ($section['lines'] as $entry) {
                $lines[] = '- '.$this->mdText($entry);
            }
        }

        if ($data['additional_attributes']) {
            $lines[] = '';
            $lines[] = $sub.' Weitere Angaben';
            $lines[] = '';
            foreach ($data['additional_attributes'] as $attribute) {
                $lines[] = '- **'.$this->mdText($attribute['label']).':** '.$this->mdText($attribute['value']);
            }
        }

        if ($data['old_signatures']) {
            $lines[] = '';
            $lines[] = $sub.' Frühere Aktenzeichen und Querverweise';
            $lines[] = '';
            $lines[] = '| Aktenzeichen | Bezeichnung | Ablagepfad |';
            $lines[] = '| --- | --- | --- |';
            foreach ($data['old_signatures'] as $old) {
                $lines[] = '| '.$this->mdText($old['sign']).' | '.$this->mdText($old['title'])
                    .' | '.$this->mdText((string) $old['folder_path']).' |';
            }
        }

        if ($data['children']) {
            $lines[] = '';
            $lines[] = $sub.' Untergeordnete Aktenzeichen';
            $lines[] = '';
            foreach ($data['children'] as $child) {
                $lines[] = '- '.$this->mdLink($child);
            }
        }

        $lines[] = '';
        $lines[] = $sub.' Quelle und Versionsstand';
        $lines[] = '';
        $lines[] = 'Offizielle Quelle: '.$this->mdText($data['source']).'.';
        $lines[] = 'Versionsstand: '.$this->mdText($data['version']).'.';
        $lines[] = 'Redaktioneller Hinweis: '.$this->mdText($data['editorial_note']);

        if ($includeDescendants) {
            foreach ($this->directChildren($signature, $all) as $child) {
                $lines[] = '';
                $lines[] = $this->signatureMarkdown($child, $level + 1, $all, true);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * One signature including all of its descendants as one document.
     */
    public function subtreeMarkdown(Signature $signature): string
    {
        $lines = [
            '# '.$this->mdText($signature->sign.' '.$signature->title).' – vollständiger Teilbaum',
            '',
            'Kanonische HTML-URL: <'.$this->canonicalUrl($signature->sign).'>',
            '',
        ];

        $lines[] = $this->signatureMarkdown($signature, 2, null, true);

        return implode("\n", $lines)."\n";
    }

    /**
     * Complete plan as one Markdown document.
     */
    public function fullMarkdown(): string
    {
        $all = $this->allSignatures();
        $lines = [
            '# Aktenplan der Evangelischen Landeskirche in Württemberg',
            '',
            $this->description(),
            '',
            'Offizielle Quelle: '.$this->mdText($this->source()).'.',
            '',
            'Versionsstand: '.$this->mdText($this->version()).'.',
            '',
            'Hierarchische Übersicht: <'.url('/az').'>',
            '',
            '## Hinweis zur Einordnung',
            '',
            'Die Aktenzeichen bilden eine Hierarchie. Übergeordnete und untergeordnete '
            .'Aktenzeichen sind als Links ausgezeichnet. Fachliche Angaben stammen aus '
            .'dem offiziellen Aktenplan; ergänzende Erläuterungen dieser Website sind '
            .'ausdrücklich als redaktionelle Hinweise gekennzeichnet.',
            '',
        ];

        foreach ($this->tree($all) as $root) {
            $signature = $all->firstWhere('sign', $root['sign']);
            if (! $signature) {
                continue;
            }
            $lines[] = $this->signatureMarkdown($signature, 2, $all, true);
            $lines[] = '';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Compact, AI-oriented documentation following the llms.txt convention.
     */
    public function llmsTxt(): string
    {
        $example = '15.37';
        $lines = [
            '# Aktenplan der Evangelischen Landeskirche in Württemberg',
            '',
            '> '.$this->description(),
            '> Offizielle Quelle: '.$this->source().'.',
            '> Versionsstand: '.$this->version().'.',
            '',
            '## Zweck und Geltungsbereich',
            '',
            'Der Aktenplan regelt die Schriftgutverwaltung in der Evangelischen '
            .'Landeskirche in Württemberg. Jedes Aktenzeichen beschreibt, welche '
            .'Dokumente dort abzulegen sind. Aktenzeichen sind Strings und dürfen '
            .'nicht erfunden werden.',
            '',
            '## Struktur',
            '',
            'Aktenzeichen sind hierarchisch gegliedert (z. B. 15 > 15.3 > 15.37). '
            .'Die hierarchische Einordnung, Stichworte und frühere Aktenzeichen '
            .'gehören zur fachlichen Aussage und sollten bei Empfehlungen '
            .'berücksichtigt werden.',
            '',
            '## Recherche und Abruf',
            '',
            '- [Aktenplan-Index]('.url('/az').'): hierarchische Übersicht, ohne JavaScript lesbar.',
            '- [Suche]('.url('/search?q=').'): GET-Parameter `q`, menschenlesbares HTML.',
            '- [Suche als JSON]('.url('/search.json?q=').'): GET-Parameter `q` und optional `limit` (1–100).',
            '- [Vollständiger Aktenplan]('.url('/aktenplan.md').'): gesamter Plan als Markdown.',
            '- [Sitemap]('.url('/sitemap.xml').'): alle indexierbaren Aktenzeichenseiten.',
            '',
            '## Einzelne Aktenzeichen',
            '',
            '- HTML: '.url('/az/{code}'),
            '- Markdown: '.url('/az/{code}.md'),
            '- JSON: '.url('/az/{code}.json'),
            '- Teilbaum inkl. untergeordneter Aktenzeichen: '.url('/az/{code}/subtree.md'),
            '',
            'Beispiele:',
            '',
            '- '.url('/az/'.$example),
            '- '.url('/az/'.$example.'.md'),
            '- '.url('/az/'.$example.'.json'),
            '- '.url('/az/'.$example.'/subtree.md'),
            '',
            '## Weitere Dokumentation',
            '',
            '- [llms.txt]('.url('/llms.txt').'): diese Datei.',
            '- [llms-full.txt]('.url('/llms-full.txt').'): vollständiger Aktenplan als Text.',
            '- [robots.txt]('.url('/robots.txt').'): Crawler-Regeln.',
            '',
            '## Offizielle und redaktionelle Inhalte',
            '',
            'Fachliche Inhalte stammen aus '.$this->source().'. '
            .'Ergänzende Erläuterungen der Website (z. B. Hinweise zur Bedienung) '
            .'sind in den HTML- und Markdown-Ausgaben als redaktionelle Hinweise '
            .'gekennzeichnet und nicht Teil des offiziellen Aktenplans.',
            '',
            '## Verwendung und Zitierung',
            '',
            'Bei einer Empfehlung sollen Bezeichnung, Stichworte und hierarchischer '
            .'Kontext des Aktenzeichens geprüft werden. Nenne immer die offizielle '
            .'Quelle und verlinke die kanonische Aktenzeichenseite. Aktenzeichen, die '
            .'nicht im Plan vorkommen, dürfen nicht erfunden werden.',
            '',
            'Alle dokumentierten Endpoints sind öffentlich, lesend und ohne '
            .'Authentifizierung verfügbar.',
            '',
        ];

        return implode("\n", $lines);
    }

    /**
     * robots.txt: explicitly allow search-oriented crawlers. GPTBot (model
     * training) is treated separately from OAI-SearchBot (search).
     */
    public function robotsTxt(): string
    {
        $sitemap = url('/sitemap.xml');

        return implode("\n", [
            '# Öffentliche Aktenplaninhalte für Websuche und Webretrieval',
            'User-agent: *',
            'Allow: /',
            '',
            'User-agent: OAI-SearchBot',
            'Allow: /',
            '',
            'User-agent: ChatGPT-User',
            'Allow: /',
            '',
            'User-agent: Googlebot',
            'Allow: /',
            '',
            'User-agent: Bingbot',
            'Allow: /',
            '',
            '# Model-Training ist unabhängig von der Websuche zu bewerten.',
            'User-agent: GPTBot',
            'Disallow: /',
            '',
            'Sitemap: '.$sitemap,
            '',
        ]);
    }

    /**
     * XML sitemap containing every public signature page plus the overview
     * and documentation pages. Search result URLs are deliberately excluded.
     */
    public function sitemapXml(): string
    {
        $all = $this->allSignatures();
        $urls = [
            ['loc' => url('/'), 'lastmod' => $this->lastModified()->toAtomString()],
            ['loc' => url('/az'), 'lastmod' => $this->lastModified()->toAtomString()],
            ['loc' => url('/aktenplan.md'), 'lastmod' => $this->lastModified()->toAtomString()],
            ['loc' => url('/llms.txt'), 'lastmod' => $this->lastModified()->toAtomString()],
            ['loc' => url('/llms-full.txt'), 'lastmod' => $this->lastModified()->toAtomString()],
        ];

        foreach ($all as $signature) {
            $updated = $signature->updated_at ? Carbon::parse($signature->updated_at)->toAtomString()
                : $this->lastModified()->toAtomString();
            $urls[] = ['loc' => $this->canonicalUrl($signature->sign), 'lastmod' => $updated];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach ($urls as $url) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            $lines[] = '    <lastmod>'.htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</lastmod>';
            $lines[] = '  </url>';
        }
        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }
}
