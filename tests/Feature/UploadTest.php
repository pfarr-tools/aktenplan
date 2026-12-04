<?php

namespace Tests\Feature;

use App\Services\UploadProgressStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_page_requires_a_signed_url(): void
    {
        $this->get('/upload')->assertForbidden();
    }

    public function test_signed_upload_page_provides_signed_upload_and_status_urls(): void
    {
        $url = URL::temporarySignedRoute('upload.show', now()->addMinutes(10));

        $response = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => md5_file(public_path('build/manifest.json')),
        ])->get($url);

        $response->assertOk()
            ->assertJsonPath('component', 'Upload');

        $this->assertTrue(Str::isUuid($response->json('props.uploadId')));
        $this->assertStringContainsString('signature=', $response->json('props.uploadUrl'));
        $this->assertStringContainsString('signature=', $response->json('props.statusUrl'));
        $this->assertStringContainsString($response->json('props.uploadId'), $response->json('props.statusUrl'));
    }

    public function test_rejected_upload_shows_a_readable_error(): void
    {
        $url = URL::temporarySignedRoute('upload.store', now()->addMinutes(10));

        // Simulate a file PHP rejected (e.g. over upload_max_filesize).
        $file = new UploadedFile(
            storage_path('app/ap.txt'), 'aktenplan.xlsm', null, UPLOAD_ERR_INI_SIZE, true
        );

        $this->postJson($url, ['upload_id' => (string) Str::uuid(), 'file' => $file])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.file.0',
                'Die Datei konnte nicht hochgeladen werden. Bitte prüfe die Dateigröße (maximal 32 MB) und versuche es erneut.'
            );
    }

    public function test_status_requires_a_valid_signature(): void
    {
        $uploadId = (string) Str::uuid();

        $this->getJson('/api/upload/'.$uploadId.'/status')->assertForbidden();
    }

    public function test_status_polling_is_not_blocked_by_the_session_lock(): void
    {
        $middleware = Route::getRoutes()->getByName('upload.status')->gatherMiddleware();

        $this->assertNotContains(StartSession::class, $middleware);
    }

    public function test_status_reports_progress_without_a_session(): void
    {
        $uploadId = (string) Str::uuid();
        UploadProgressStore::start($uploadId);
        UploadProgressStore::append($uploadId, 'Importiere Signaturen... [1/2] 50%');
        UploadProgressStore::append($uploadId, "2 Signaturen importiert.\n");

        $url = URL::temporarySignedRoute('upload.status', now()->addMinutes(10), ['uploadId' => $uploadId]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('done', false)
            ->assertJsonPath('error', null)
            ->assertJsonPath('status', 'Importiere Signaturen... [1/2] 50%')
            ->assertJsonCount(1, 'lines')
            ->assertJsonPath('lines.0', '2 Signaturen importiert.');

        UploadProgressStore::finish($uploadId);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('done', true)
            ->assertJsonPath('status', null);
    }

    public function test_status_reports_failures(): void
    {
        $uploadId = (string) Str::uuid();
        UploadProgressStore::start($uploadId);
        UploadProgressStore::fail($uploadId, 'Die Verarbeitung ist fehlgeschlagen.');

        $url = URL::temporarySignedRoute('upload.status', now()->addMinutes(10), ['uploadId' => $uploadId]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('done', false)
            ->assertJsonPath('error', 'Die Verarbeitung ist fehlgeschlagen.');
    }
}
