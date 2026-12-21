<?php

namespace Tests\Feature;

use App\Models\AiRecommendationLog;
use App\Models\User;
use App\Services\OmniAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OmniAiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.omni', [
            'key' => 'test-key',
            'model' => 'test-model',
            'endpoint' => 'https://example.test/chat',
        ]);
    }

    public function test_ai_output_only_keeps_valid_available_equipment(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'in_scope' => true,
                            'summary' => 'Paket untuk camping.',
                            'items' => [
                                ['equipment_id' => 1, 'quantity' => 2, 'reason' => 'Tenda untuk peserta.'],
                                ['equipment_id' => 999, 'quantity' => 1],
                                ['equipment_id' => 1, 'quantity' => 99],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $result = app(OmniAiService::class)->recommend(
            'Kebutuhan camping',
            [['id' => 1, 'name' => 'Tenda', 'category' => 'Tenda', 'capacity' => 4, 'available' => 2]],
            '2026-12-20',
            '2026-12-23'
        );

        $this->assertTrue($result['ai_available']);
        $this->assertSame([
            ['equipment_id' => 1, 'quantity' => 2, 'reason' => 'Tenda untuk peserta.'],
        ], $result['items']);
    }

    public function test_invalid_ai_json_returns_fallback_and_logs_error(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'bukan-json'],
                ]],
            ]),
        ]);

        $result = app(OmniAiService::class)->recommend(
            'Kebutuhan camping',
            [['id' => 1, 'name' => 'Tenda', 'category' => 'Tenda', 'capacity' => 4, 'available' => 2]],
            '2026-12-20',
            '2026-12-23'
        );

        $this->assertFalse($result['ai_available']);
        $this->assertDatabaseHas('ai_recommendation_logs', ['status' => 'error']);
        $this->assertTrue(AiRecommendationLog::query()->where('status', 'error')->exists());
    }

    public function test_out_of_scope_story_is_rejected_before_calling_ai(): void
    {
        Http::fake();

        $result = app(OmniAiService::class)->recommend(
            'Buatkan website dengan Laravel',
            [],
            '2026-12-20',
            '2026-12-23'
        );

        $this->assertFalse($result['in_scope']);
        $this->assertSame([], $result['items']);
        Http::assertNothingSent();
    }

    public function test_ai_quantity_is_clamped_and_safety_claim_is_removed(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'in_scope' => true,
                            'summary' => 'Paket untuk camping. Jalur ini aman untuk pendakian.',
                            'items' => [
                                [
                                    'equipment_id' => 1,
                                    'quantity' => 99,
                                    'reason' => 'Tenda untuk peserta. Jalur ini aman untuk pendakian.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $result = app(OmniAiService::class)->recommend(
            'Camping empat orang',
            [['id' => 1, 'name' => 'Tenda', 'category' => 'Tenda', 'capacity' => 4, 'available' => 2]],
            '2026-12-20',
            '2026-12-23'
        );

        $this->assertSame(2, $result['items'][0]['quantity']);
        $this->assertSame('Tenda untuk peserta.', $result['items'][0]['reason']);
        $this->assertSame('Paket untuk camping.', $result['summary']);
    }

    public function test_recommendation_endpoint_rejects_out_of_scope_story(): void
    {
        Http::fake();
        $user = User::create([
            'name' => 'Petugas',
            'username' => 'petugas-test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->postJson('/api/rentals/ai-recommendation', [
                'story' => 'Buatkan website Laravel',
                'pickup_date' => '2026-12-20',
                'return_date' => '2026-12-23',
            ])
            ->assertStatus(422)
            ->assertJson([
                'ai_available' => true,
                'in_scope' => false,
                'items' => [],
            ]);

        Http::assertNothingSent();
    }
}
