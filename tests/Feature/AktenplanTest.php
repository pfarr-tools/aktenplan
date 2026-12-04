<?php

namespace Tests\Feature;

use App\Models\Keyword;
use App\Models\OldSignature;
use App\Models\Signature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AktenplanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Signature::create(['sign' => '1', 'title' => 'Kirche', 'folder_path' => '1 Kirche']);
        Signature::create(['sign' => '1.2', 'title' => 'Kirchenbezirk', 'folder_path' => '1 Kirche\\1.2 Bezirk']);
        Signature::create([
            'sign' => '1.2.3',
            'title' => 'Haushaltsplan',
            'folder_path' => '1 Kirche\\1.2 Bezirk\\1.2.3 Haushaltsplan',
            'prescribed_records' => "Aktenführung\nZweite Vorgabe",
            'formation_keywords' => 'Haushaltsplan (Kirchenbezirk)',
            'structure_proposal' => 'Vorschlag: nach Jahr gliedern',
            'filing_help' => 'Bitte mit Belegkartensatz ablegen',
            'cross_references' => 'Besetzung von Pfarrstellen s. 1.2',
        ]);
        Signature::create(['sign' => '2', 'title' => 'Finanzen', 'folder_path' => '2 Finanzen']);
        Signature::create([
            'sign' => '2.1',
            'title' => 'Microsoft 365 Lizenzen beantragen',
            'folder_path' => '2 Finanzen\\2.1 Lizenzen',
        ]);

        Keyword::create(['reference' => '1.2.3', 'title' => 'Softwarelizenzen']);
        Keyword::create(['reference' => '2.1', 'title' => 'Microsoft 365 Lizenzen']);
        OldSignature::create([
            'sign' => '1.2.03',
            'title' => 'Haushaltsplan (alt)',
            'new_sign' => '1.2.3',
            'folder_path' => 'Aktenplan\\1.2.03',
        ]);
    }

    public function test_signature_page_delivers_complete_semantic_html_without_javascript(): void
    {
        $response = $this->get('/az/1.2.3');

        $response->assertOk();
        $this->assertStringContainsString('text/html', $response->headers->get('Content-Type'));
        $response->assertSee('<main', false);
        $response->assertSee('<article', false);
        $response->assertSee('<section', false);
        $response->assertSee('<nav', false);
        $response->assertSee('<h1', false);
        $response->assertSeeText('1.2.3 Haushaltsplan');
        $response->assertSee('Offizielle Angaben zum Aktenzeichen', false);
        $response->assertSee('Stichworte', false);
        $response->assertSee('Softwarelizenzen', false);
        $response->assertSee('Frühere Aktenzeichen und Querverweise', false);
        $response->assertSee('Haushaltsplan (alt)', false);
        $response->assertSee('Übergeordnetes Aktenzeichen', false);
        $response->assertSee('Quelle und Versionsstand', false);
        $response->assertSee('Redaktioneller Hinweis', false);
        $response->assertSee('Vorgegebene Akten', false);
        $response->assertSee('Aktenführung', false);
        $response->assertSee('Stichworte zur Aktenbildung', false);
        $response->assertSee('Haushaltsplan (Kirchenbezirk)', false);
        $response->assertSee('Strukturvorschlag', false);
        $response->assertSee('Hilfestellung bei der Anlage', false);
        $response->assertSee('Querverweise', false);
        $response->assertSee('Besetzung von Pfarrstellen s. 1.2', false);
        $response->assertSee('/az/1.2', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('BreadcrumbList', false);
        $response->assertSee('data-page', false);
    }

    public function test_inertia_ui_is_preserved_for_the_signature_page(): void
    {
        $headers = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => md5_file(public_path('build/manifest.json')),
        ];

        $response = $this->withHeaders($headers)->get('/az/1.2.3');

        $response->assertOk();
        $response->assertHeader('X-Inertia', 'true');
        $response->assertJsonPath('component', 'Signature/Show');
        $response->assertJsonPath('props.signature.sign', '1.2.3');
        $response->assertJsonPath('props.signature.keywords.0.title', 'Softwarelizenzen');
        $response->assertDontSee('<main', false);

        $parent = $this->withHeaders($headers)->get('/az/1.2');
        $parent->assertJsonPath('props.signature.children.0.sign', '1.2.3');
    }

    public function test_unknown_signature_returns_not_found(): void
    {
        $this->get('/az/9.99')->assertNotFound();
        $this->get('/az/9.99.md')->assertNotFound();
        $this->get('/az/9.99.json')->assertNotFound();
        $this->get('/az/9.99/subtree.md')->assertNotFound();
    }

    public function test_hierarchical_index_is_crawlable_and_links_every_signature(): void
    {
        $response = $this->get('/az');

        $response->assertOk();
        $response->assertSee('<main', false);
        $response->assertSeeText('hierarchische Übersicht');
        $response->assertSee('href="'.url('/az/1').'"', false);
        $response->assertSee('href="'.url('/az/1.2.3').'"', false);
        $response->assertSee('href="'.url('/az/2').'"', false);
    }

    public function test_sitemap_contains_all_public_signature_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
            $this->assertNotEmpty((string) $url->lastmod);
        }

        $this->assertContains(url('/az/1.2.3'), $locs);
        $this->assertContains(url('/az/2'), $locs);
        $this->assertContains(url('/az'), $locs);
        $this->assertNotContains(url('/search?q=foo'), $locs);
    }

    public function test_robots_allows_search_crawlers_and_references_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSeeText('User-agent: OAI-SearchBot');
        $response->assertSeeText('User-agent: ChatGPT-User');
        $response->assertSeeText('User-agent: Googlebot');
        $response->assertSeeText('User-agent: Bingbot');
        $response->assertSeeText('Allow: /');
        $response->assertSeeText('Sitemap: '.url('/sitemap.xml'));
    }

    public function test_html_search_is_directly_callable_and_links_to_canonical_pages(): void
    {
        $response = $this->get('/search?q=Softwarelizenzen');

        $response->assertOk();
        $response->assertSee('noindex', false);
        $response->assertHeader('X-Robots-Tag', 'noindex, follow');
        $response->assertSeeText('1 Treffer');
        $response->assertSee('href="'.url('/az/1.2.3').'"', false);
        $response->assertSeeText('Haushaltsplan');

        $this->get('/search')->assertOk()->assertSeeText('Bitte gib einen Suchbegriff ein');
        $this->get('/search?q=doesnotexist')->assertOk()->assertSeeText('keine Aktenzeichen gefunden');
    }

    public function test_json_search_uses_the_same_logic_and_is_limited(): void
    {
        $response = $this->get('/search.json?q=Softwarelizenzen');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json; charset=utf-8');
        $response->assertJsonPath('query', 'Softwarelizenzen');
        $response->assertJsonPath('total', 1);
        $response->assertJsonPath('results.0.sign', '1.2.3');
        $response->assertJsonPath('results.0.url', url('/az/1.2.3'));
        $response->assertJsonPath('results.0.keywords.0', 'Softwarelizenzen');
        $response->assertJsonStructure([
            'query', 'total', 'count', 'limit',
            'results' => [['sign', 'title', 'url', 'path', 'parent', 'keywords', 'excerpt', 'score']],
        ]);

        $this->get('/search.json?q=1.2.3')->assertJsonPath('results.0.sign', '1.2.3');
        $this->get('/search.json?q=haushaltsplan')->assertJsonPath('total', 1);
        $this->get('/search.json?q=doesnotexist')->assertJsonPath('total', 0);
        $this->get('/search.json?q=Softwarelizenzen&limit=1000')->assertJsonPath('limit', 100);
        $this->get('/search.json?q=Softwarelizenzen&limit=0')->assertJsonPath('limit', 1);
    }

    public function test_search_supports_german_word_forms_and_synonyms(): void
    {
        $this->get('/search.json?q=Lizenz')->assertJsonPath('results.0.sign', '2.1');
        $this->get('/search.json?q=Haushaltspläne')->assertJsonPath('results.0.sign', '1.2.3');
        $this->get('/search.json?q=Microsoft-365-Lizenzen')->assertJsonPath('results.0.sign', '2.1');

        // The existing live endpoint uses the same search implementation.
        $this->get('/api/query/Lizenz')->assertJsonPath('0.sign', '2.1');
    }

    public function test_existing_live_search_endpoint_keeps_its_resource_shape(): void
    {
        $response = $this->get('/api/query/Softwarelizenzen');

        $response->assertOk();
        $response->assertJsonPath('0.sign', '1.2.3');
        $response->assertJsonPath('0.title', 'Haushaltsplan');
        $response->assertJsonPath('0.keywords.0.title', 'Softwarelizenzen');

        // The dropdown asks for a small, bounded result set.
        $this->get('/api/query/1?limit=2')->assertJsonCount(2);
    }

    public function test_single_signature_markdown_contains_all_fachliche_informationen(): void
    {
        $response = $this->get('/az/1.2.3.md');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
        $markdown = $response->getContent();
        $this->assertStringContainsString('# 1.2.3 Haushaltsplan', $markdown);
        $this->assertStringContainsString('Softwarelizenzen', $markdown);
        $this->assertStringContainsString('Haushaltsplan (alt)', $markdown);
        $this->assertStringContainsString('## Vorgegebene Akten', $markdown);
        $this->assertStringContainsString('- Zweite Vorgabe', $markdown);
        $this->assertStringContainsString('## Stichworte zur Aktenbildung', $markdown);
        $this->assertStringContainsString('## Strukturvorschlag', $markdown);
        $this->assertStringContainsString('## Hilfestellung bei der Anlage', $markdown);
        $this->assertStringContainsString('## Querverweise', $markdown);
        $this->assertStringContainsString('1.2.3 Haushaltsplan', $markdown);
        $this->assertStringContainsString(url('/az/1.2'), $markdown);
        $this->assertStringContainsString(url('/az/1.2.3'), $markdown);
        $this->assertStringContainsString('Quelle und Versionsstand', $markdown);
        $this->assertStringNotContainsString('Etikett erstellen', $markdown);
    }

    public function test_single_signature_json_contains_structured_data(): void
    {
        $response = $this->get('/az/1.2.3.json');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json; charset=utf-8');
        $response->assertJsonPath('sign', '1.2.3');
        $response->assertJsonPath('parent.sign', '1.2');
        $response->assertJsonPath('ancestors.0.sign', '1');
        $response->assertJsonPath('keywords.0', 'Softwarelizenzen');
        $response->assertJsonPath('old_signatures.0.sign', '1.2.03');
        $response->assertJsonPath('prescribed_records', "Aktenführung\nZweite Vorgabe");
        $response->assertJsonPath('formation_keywords', 'Haushaltsplan (Kirchenbezirk)');
        $response->assertJsonPath('structure_proposal', 'Vorschlag: nach Jahr gliedern');
        $response->assertJsonPath('filing_help', 'Bitte mit Belegkartensatz ablegen');
        $response->assertJsonPath('cross_references', 'Besetzung von Pfarrstellen s. 1.2');
        $response->assertJsonPath('official_sections.0.label', 'Vorgegebene Akten');
        $response->assertJsonPath('official_sections.0.lines.1', 'Zweite Vorgabe');
        $response->assertJsonPath('url', url('/az/1.2.3'));
        $response->assertJsonPath('source', config('aktenplan.source'));
        $response->assertJsonPath('version', config('aktenplan.version'));
        $response->assertJsonPath('children', []);
    }

    public function test_subtree_and_full_markdown_reflect_the_hierarchy(): void
    {
        $subtree = $this->get('/az/1.2/subtree.md');

        $subtree->assertOk();
        $subtree->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
        $this->assertStringContainsString('1.2 Kirchenbezirk', $subtree->getContent());
        $this->assertStringContainsString('1.2.3 Haushaltsplan', $subtree->getContent());
        $this->assertStringContainsString('Softwarelizenzen', $subtree->getContent());

        $full = $this->get('/aktenplan.md');
        $full->assertOk();
        $full->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
        $this->assertStringContainsString('1.2.3 Haushaltsplan', $full->getContent());
        $this->assertStringContainsString('Finanzen', $full->getContent());

        $llmsFull = $this->get('/llms-full.txt');
        $llmsFull->assertOk();
        $llmsFull->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->assertStringContainsString('1.2.3 Haushaltsplan', $llmsFull->getContent());
    }

    public function test_public_read_endpoints_do_not_start_a_session(): void
    {
        $uris = [
            '/az/1.2.3', '/az', '/search?q=Haushaltsplan', '/search.json?q=Haushaltsplan',
            '/az/1.2.3.md', '/az/1.2.3.json', '/az/1.2.3/subtree.md', '/aktenplan.md',
            '/sitemap.xml', '/robots.txt', '/llms.txt', '/llms-full.txt',
        ];

        foreach ($uris as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $this->assertFalse($response->headers->has('Set-Cookie'), $uri.' set a cookie');
        }
    }

    public function test_llms_documentation_lists_all_endpoints(): void
    {
        $response = $this->get('/llms.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        foreach (['/az', '/search?q=', '/search.json?q=', '/aktenplan.md', '/az/{code}.md',
            '/az/{code}.json', '/az/{code}/subtree.md', '/llms-full.txt'] as $endpoint) {
            $response->assertSeeText($endpoint);
        }
        $response->assertSeeText('Aktenzeichen');
        $response->assertSeeText('Quelle');
    }

    public function test_search_is_rate_limited_with_a_generous_limit(): void
    {
        $limit = (int) config('aktenplan.rate_limits.public_per_minute');

        for ($i = 0; $i < $limit; $i++) {
            $this->getJson('/search.json?q=Haushaltsplan')->assertOk();
        }

        $response = $this->getJson('/search.json?q=Haushaltsplan');
        $response->assertStatus(429);
        $response->assertHeader('X-RateLimit-Limit', (string) $limit);
    }

    public function test_public_responses_support_conditional_requests(): void
    {
        $response = $this->get('/az/1.2.3');

        $response->assertOk();
        $etag = $response->headers->get('ETag');
        $this->assertNotNull($etag);
        $this->assertNotNull($response->headers->get('Last-Modified'));
        $this->assertStringContainsString('must-revalidate', $response->headers->get('Cache-Control'));

        $this->withHeader('If-None-Match', $etag)->get('/az/1.2.3')->assertStatus(304);
        $this->withHeader('If-None-Match', $etag)->get('/az/1.2.3.json')->assertOk();
    }

    public function test_homepage_has_crawlable_links_without_javascript(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<main', false);
        $response->assertSee('<form method="GET" action="'.url('/search').'"', false);
        $response->assertSee('name="q"', false);
        $response->assertSee('href="'.url('/az').'"', false);
        $response->assertSee('href="'.url('/aktenplan.md').'"', false);
        $response->assertSee('href="'.url('/llms.txt').'"', false);
        $response->assertSee('href="'.url('/llms-full.txt').'"', false);
        $response->assertSee('visually-hidden-focusable crawler-links', false);
        $response->assertSee('data-page', false);
    }

    public function test_homepage_links_to_index_and_llms_txt(): void
    {
        $source = file_get_contents(resource_path('js/Pages/Welcome.vue'));

        $this->assertStringContainsString('href="/az"', $source);
        $this->assertStringContainsString('href="/llms.txt"', $source);
        $this->assertStringContainsString('href="/search"', $source);
        $this->assertStringContainsString('visually-hidden-focusable crawler-links', $source);
    }
}
