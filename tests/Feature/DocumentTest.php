<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Passage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use RuntimeException;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Embeddings::fake();
    }

    public function test_an_uploaded_pdf_becomes_ready_for_questions(): void
    {
        $response = $this->postJson('/api/documents', ['file' => $this->handbook()])
            ->assertCreated()
            ->assertJsonPath('data.name', 'handbook.pdf')
            ->assertJsonPath('data.isSample', false);

        // The queue runs at once in tests.
        $this->getJson("/api/documents/{$response->json('data.id')}")
            ->assertOk()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.pageCount', 13);

        $passage = Passage::where('text', 'like', '%27 days of paid leave%')->sole();
        $this->assertSame(5, $passage->page_number);
        $this->assertSame('Employee Handbook › 4. Leave › Annual leave', $passage->heading);
    }

    public function test_the_sample_is_added_once_per_visitor(): void
    {
        $this->fakePdfText();
        $firstId = $this->postJson('/api/sample-document')->assertCreated()->json('data.id');
        $this->postJson('/api/sample-document')->assertOk()->assertJsonPath('data.id', $firstId);

        $this->getJson('/api/documents')->assertJsonCount(1, 'data')->assertJsonPath('data.0.isSample', true);
    }

    public function test_a_file_that_is_not_a_pdf_is_refused(): void
    {
        $this->postJson('/api/documents', ['file' => new UploadedFile(base_path('composer.json'), 'list.pdf', test: true)])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The file is not a PDF.');

        $this->postJson('/api/documents', ['file' => UploadedFile::fake()->create('big.pdf', 11_000, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The file is larger than 10 MB.');

        $this->postJson('/api/documents')->assertUnprocessable()->assertJsonPath('message', 'Choose a file first.');
        $this->assertSame(0, Document::count());
    }

    public function test_a_scan_without_text_says_so(): void
    {
        $this->postJson('/api/documents', ['file' => UploadedFile::fake()->createWithContent('scan.pdf', $this->pdfWithoutText())])->assertCreated();

        $this->getJson('/api/documents')
            ->assertJsonPath('data.0.status', 'failed')
            ->assertJsonPath('data.0.failureReason', 'The PDF contains no text. A scan has to be made searchable first.');
    }

    public function test_a_document_fails_when_the_ai_service_stays_away(): void
    {
        $this->fakePdfText();
        Embeddings::fake(fn () => throw new RuntimeException('Service down.'));

        try {
            $this->withoutExceptionHandling()->postJson('/api/sample-document');
        } catch (RuntimeException) {
            // The queue would try again later; in a test the job fails at once.
        }

        $this->assertSame(DocumentStatus::Failed, Document::sole()->status);
        $this->assertSame(0, Passage::count());
    }

    public function test_the_file_can_be_opened_by_its_owner(): void
    {
        $this->fakePdfText();
        $id = $this->postJson('/api/sample-document')->json('data.id');

        $response = $this->get("/api/documents/{$id}/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
    }

    public function test_deleting_removes_the_file_and_everything_made_from_it(): void
    {
        $this->fakePdfText();
        $id = $this->postJson('/api/sample-document')->json('data.id');
        Storage::disk('local')->assertExists("documents/{$id}.pdf");

        $this->deleteJson("/api/documents/{$id}")->assertNoContent();

        Storage::disk('local')->assertMissing("documents/{$id}.pdf");
        $this->assertSame(0, Document::count());
        $this->assertSame(0, Passage::count());
    }

    public function test_another_visitor_cannot_reach_a_document(): void
    {
        $this->fakePdfText();
        $id = $this->postJson('/api/sample-document')->json('data.id');
        $this->flushSession();

        $this->getJson('/api/documents')->assertJsonCount(0, 'data');
        $this->getJson("/api/documents/{$id}")->assertNotFound();
        $this->getJson("/api/documents/{$id}/file")->assertNotFound();
        $this->getJson("/api/documents/{$id}/questions")->assertNotFound();
        $this->postJson("/api/documents/{$id}/questions", ['question' => 'What is in here?'])->assertNotFound();
        $this->deleteJson("/api/documents/{$id}")->assertNotFound();
        $this->assertSame(1, Document::count());
    }

    public function test_the_number_of_uploads_is_limited(): void
    {
        $this->fakePdfText();
        config(['assistant.limits.uploads_per_hour' => 2]);

        $this->postJson('/api/sample-document')->assertCreated();
        $this->postJson('/api/sample-document')->assertOk();
        $this->postJson('/api/sample-document')->assertTooManyRequests()
            ->assertJsonPath('message', 'You have added many documents in a short time. Try again in an hour.');
    }

    /** Reading a PDF takes a second; most tests are about something else. */
    private function fakePdfText(): void
    {
        Process::fake(['*' => Process::result(json_encode([
            'pageCount' => 1,
            'pages' => [['number' => 1, 'lines' => [['text' => 'Everyone has 27 days of leave.', 'size' => 10, 'box' => [0.1, 0.1, 0.5, 0.02]]]]],
        ], JSON_THROW_ON_ERROR))]);
    }

    private function handbook(): UploadedFile
    {
        return new UploadedFile(resource_path('samples/employee-handbook.pdf'), 'handbook.pdf', 'application/pdf', test: true);
    }

    private function pdfWithoutText(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
    }
}
