<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function leaf()
    {
        return UploadedFile::fake()->createWithContent('leaf.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    }

    private function prediction(array $overrides = []): array
    {
        $match = ['label' => 'Tomato___Early_blight', 'display_label' => 'Tomato - Early blight', 'crop' => 'Tomato', 'disease' => 'Early blight', 'confidence' => .85];

        return [...$match, 'uncertain' => false, 'selected_crop' => 'tomato', 'top_predictions' => [$match, [...$match, 'confidence' => .10], [...$match, 'confidence' => .05]], ...$overrides];
    }

    public function test_tomato_portal_has_camera_and_no_crop_selector(): void
    {
        $this->get('/portal')->assertOk()->assertSee('Take photo')->assertSee('Upload photo')->assertSee('capture="environment"', false)->assertDontSee('<select', false);
        $this->assertSame(['tomato'], array_keys(config('crops')));
        $this->assertCount(10, config('crops.tomato.classes'));
    }

    public function test_photo_only_ajax_request_returns_real_response_contract_and_rendered_matches(): void
    {
        Http::fake(['*/predict' => Http::response($this->prediction())]);
        $this->withHeader('Accept', 'application/json')->post('/detect', ['image' => $this->leaf()])->assertOk()->assertJsonPath('prediction.label', 'Tomato___Early_blight')->assertJsonPath('prediction.confidence', .85)->assertJsonFragment(['selected_crop' => 'tomato']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/predict') && $request->hasFile('file') && collect($request->data())->contains(fn ($part) => $part['name'] === 'crop' && $part['contents'] === 'tomato'));
    }

    public function test_standard_post_displays_result(): void
    {
        Http::fake(['*/predict' => Http::response($this->prediction())]);
        $this->from('/portal')->post('/detect', ['image' => $this->leaf()])->assertRedirect('/portal')->assertSessionHas('prediction');
        $this->get('/portal')->assertSee('Possible Early blight')->assertSee('85.0');
    }

    public function test_other_crops_never_reach_ai(): void
    {
        Http::fake();
        foreach (['maize', 'potato', 'pepper', 'cassava', 'rice', ['tomato']] as $crop) {
            $this->post('/detect', ['crop' => $crop, 'image' => $this->leaf()])->assertSessionHasErrors('crop');
        }
        Http::assertNothingSent();
    }

    public function test_quality_retake_message_reaches_camera_client(): void
    {
        Http::fake(['*/predict' => Http::response(['detail' => 'This photo is too dark. Retake it in natural light.'], 422)]);
        $this->withHeader('Accept', 'application/json')->post('/detect', ['image' => $this->leaf()])->assertUnprocessable()->assertJsonPath('errors.image.0', 'This photo is too dark. Retake it in natural light.');
    }

    public function test_unavailable_service_produces_friendly_json(): void
    {
        Http::fake(['*/predict' => Http::response(['detail' => 'Private internal issue'], 503)]);
        $this->withHeader('Accept', 'application/json')->post('/detect', ['image' => $this->leaf()])->assertUnprocessable()->assertJsonValidationErrors('image')->assertDontSee('Private internal issue');
    }

    public function test_bad_upload_and_malformed_result_are_rejected(): void
    {
        Http::fake(['*/predict' => Http::response(['label' => 'invalid'])]);
        $this->post('/detect', ['image' => UploadedFile::fake()->create('document.txt')])->assertSessionHasErrors('image');
        Http::assertNothingSent();
        $this->post('/detect', ['image' => $this->leaf()])->assertSessionHasErrors('image');
    }

    public function test_non_tomato_result_is_rejected(): void
    {
        Http::fake(['*/predict' => Http::response($this->prediction(['label' => 'Potato___Early_blight']))]);
        $this->post('/detect', ['image' => $this->leaf()])->assertSessionHasErrors('image')->assertSessionMissing('prediction');
    }

    public function test_uncertain_matches_are_not_presented_as_diagnosis(): void
    {
        Http::fake(['*/predict' => Http::response($this->prediction(['uncertain' => true, 'uncertainty_reason' => 'crop_conflict']))]);
        $this->post('/detect', ['image' => $this->leaf()])->assertRedirect('/portal');
        $this->get('/portal')->assertSee('Unable to identify confidently')->assertSee('outside its tomato classes')->assertDontSee('Possible Early blight');
    }

    public function test_health_status_remains_available_to_signed_in_users(): void
    {
        Http::fake(['*/health' => Http::response(['status' => 'loading'])]);
        $this->getJson('/detect/health')->assertOk()->assertJsonPath('status', 'loading');
    }
}
