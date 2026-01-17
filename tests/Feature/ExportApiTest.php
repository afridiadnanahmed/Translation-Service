<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Locale $englishLocale;
    private Tag $webTag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->englishLocale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $this->webTag = Tag::create(['name' => 'web']);

        Cache::flush();
    }

    public function test_can_export_translations_by_locale(): void
    {
        Translation::create([
            'key' => 'hello',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Hello',
        ]);

        Translation::create([
            'key' => 'goodbye',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Goodbye',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'locale',
                'count',
                'data',
            ])
            ->assertJson([
                'locale' => 'en',
                'count' => 2,
                'data' => [
                    'hello' => 'Hello',
                    'goodbye' => 'Goodbye',
                ],
            ]);
    }

    public function test_can_export_translations_filtered_by_tag(): void
    {
        $webTranslation = Translation::create([
            'key' => 'web_button',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Web Button',
        ]);
        $webTranslation->tags()->attach($this->webTag);

        Translation::create([
            'key' => 'general_text',
            'locale_id' => $this->englishLocale->id,
            'value' => 'General Text',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en?tag=web');

        $response->assertStatus(200)
            ->assertJson([
                'locale' => 'en',
                'count' => 1,
                'data' => [
                    'web_button' => 'Web Button',
                ],
            ]);
    }

    public function test_export_returns_404_for_invalid_locale(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/invalid');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Locale not found']);
    }

    public function test_export_returns_empty_array_for_nonexistent_tag(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Test',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en?tag=nonexistent');

        $response->assertStatus(200)
            ->assertJson([
                'locale' => 'en',
                'count' => 0,
                'data' => [],
            ]);
    }

    public function test_export_includes_cdn_cache_headers(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Test',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en');

        $response->assertStatus(200)
            ->assertHeader('ETag');

        // Check that Cache-Control contains expected values (order may vary)
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=3600', $cacheControl);
        $this->assertStringContainsString('public', $cacheControl);
    }

    public function test_export_caches_results(): void
    {
        Translation::create([
            'key' => 'cached_key',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Cached Value',
        ]);

        // First request - should hit the database
        $response1 = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en');

        $response1->assertStatus(200)
            ->assertJson([
                'data' => ['cached_key' => 'Cached Value'],
            ]);

        // Second request - should use cache
        $response2 = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/en');

        $response2->assertStatus(200)
            ->assertJson([
                'data' => ['cached_key' => 'Cached Value'],
            ]);
    }

    public function test_export_with_empty_locale(): void
    {
        $emptyLocale = Locale::create([
            'code' => 'es',
            'name' => 'Spanish',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/export/es');

        $response->assertStatus(200)
            ->assertJson([
                'locale' => 'es',
                'count' => 0,
                'data' => [],
            ]);
    }
}
