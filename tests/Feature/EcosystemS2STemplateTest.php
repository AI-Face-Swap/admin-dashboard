<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyEcosystemS2S;
use App\Jobs\ProcessFaceSwap;
use App\Models\AIGeneration;
use App\Models\AIProvider;
use App\Models\Customer;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EcosystemS2STemplateTest extends TestCase
{
    use RefreshDatabase;

    private string $key = 's2s_test_key_2026';

    private string $secret = 's2s_test_secret_2026';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ecosystem_s2s.api_key', $this->key);
        config()->set('services.ecosystem_s2s.secret', $this->secret);
        config()->set('services.ecosystem_s2s.allowed_projects', ['ballonestar', 'nayla']);
        config()->set('services.ecosystem_s2s.allowed_ips', []);
        config()->set('services.ecosystem_s2s.timestamp_tolerance_seconds', 300);

        AIProvider::firstOrCreate(
            ['slug' => 'segmind'],
            ['name' => 'Segmind', 'is_active' => true, 'config' => ['base_url' => 'https://api.segmind.com/v2']]
        );
    }

    /**
     * @return array<string, string>
     */
    private function signedHeaders(
        string $method,
        string $path,
        string $project = 'ballonestar',
        string $uuid = '',
        ?int $timestamp = null,
    ): array {
        $ts = (string) ($timestamp ?? time());
        $canonical = VerifyEcosystemS2S::buildCanonicalString($ts, $method, $path, $project, $uuid);
        $sig = hash_hmac('sha256', $canonical, $this->secret);

        $headers = [
            'X-S2S-Key' => $this->key,
            'X-S2S-Project' => $project,
            'X-S2S-Timestamp' => $ts,
            'X-S2S-Signature' => $sig,
        ];

        if ($uuid !== '') {
            $headers['X-Central-Auth-Uuid'] = $uuid;
        }

        return $headers;
    }

    public function test_s2s_rejects_invalid_key_signature_timestamp_and_project(): void
    {
        $this->getJson('/api/v1/s2s/templates')->assertStatus(401);

        $badSig = $this->signedHeaders('GET', '/api/v1/s2s/templates');
        $badSig['X-S2S-Signature'] = 'tampered';
        $this->getJson('/api/v1/s2s/templates', $badSig)->assertStatus(401);

        $expired = $this->signedHeaders('GET', '/api/v1/s2s/templates', timestamp: time() - 600);
        $this->getJson('/api/v1/s2s/templates', $expired)->assertStatus(401);

        $badProject = $this->signedHeaders('GET', '/api/v1/s2s/templates', project: 'unknown');
        $this->getJson('/api/v1/s2s/templates', $badProject)->assertStatus(403);
    }

    public function test_s2s_lists_active_templates_with_valid_signature(): void
    {
        Template::create([
            'name' => 'BalloneStar Hero',
            'slug' => 'ballonestar-hero',
            'type' => Template::TYPE_IMAGE,
            'file_path' => 'templates/hero.jpg',
            'cost' => 5,
            'is_active' => true,
        ]);

        $headers = $this->signedHeaders('GET', '/api/v1/s2s/templates');
        $this->getJson('/api/v1/s2s/templates', $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.0.slug', 'ballonestar-hero');
    }

    public function test_s2s_generate_provisions_customer_deducts_points_and_enforces_ownership(): void
    {
        Queue::fake();

        Template::create([
            'name' => 'Jersey Swap',
            'slug' => 'jersey-swap',
            'type' => Template::TYPE_IMAGE,
            'file_path' => 'templates/jersey.jpg',
            'cost' => 5,
            'is_active' => true,
        ]);

        $uuid = 'sso-uuid-ballonestar-user-1';
        Cache::put("customer_points_{$uuid}", 50, 30);

        Http::fake([
            '*/api/v1/s2s/points/deduct' => Http::response(['success' => true, 'points' => 45], 200),
            '*/api/v1/s2s/points/*' => Http::response(['success' => true, 'points' => 50], 200),
        ]);

        $path = '/api/v1/s2s/templates/jersey-swap/generate';
        $headers = array_merge(
            $this->signedHeaders('POST', $path, 'ballonestar', $uuid),
            ['X-Customer-Name' => 'Ko Ko', 'X-Customer-Phone' => '09451963716']
        );

        $resp = $this->postJson($path, [
            'image_url' => 'https://example.com/user-face.jpg',
        ], $headers);

        $resp->assertStatus(202)
            ->assertJsonPath('status', 'queued');

        $genId = (int) $resp->json('generation.id');
        $generation = AIGeneration::findOrFail($genId);
        $this->assertSame('ballonestar', $generation->input_metadata['source_project'] ?? null);

        $customer = Customer::where('central_auth_uuid', $uuid)->firstOrFail();
        $this->assertSame('Ko Ko', $customer->name);
        $this->assertSame($customer->id, $generation->customer_id);
        Queue::assertPushed(ProcessFaceSwap::class);

        // Owner can poll generation status
        $showPath = "/api/v1/s2s/generations/{$genId}";
        $this->getJson($showPath, $this->signedHeaders('GET', $showPath, 'ballonestar', $uuid))
            ->assertStatus(200)
            ->assertJsonPath('id', $genId);

        // Another user CANNOT view or delete this generation
        $otherUuid = 'sso-uuid-other-user-2';
        $this->getJson($showPath, $this->signedHeaders('GET', $showPath, 'ballonestar', $otherUuid))
            ->assertStatus(403);
        $this->deleteJson($showPath, [], $this->signedHeaders('DELETE', $showPath, 'ballonestar', $otherUuid))
            ->assertStatus(403);
    }
}
