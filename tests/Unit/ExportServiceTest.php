<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Repositories\TranslationRepository;
use App\Services\ExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExportService $service;
    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = new TranslationRepository();
        $this->service = new ExportService($repository);

        $this->locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        Cache::flush();
    }

    public function test_can_export_translations_by_locale(): void
    {
        Translation::create([
            'key' => 'hello',
            'locale_id' => $this->locale->id,
            'value' => 'Hello',
        ]);

        Translation::create([
            'key' => 'world',
            'locale_id' => $this->locale->id,
            'value' => 'World',
        ]);

        $result = $this->service->exportByLocale('en');

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals('Hello', $result['hello']);
        $this->assertEquals('World', $result['world']);
    }

    public function test_can_export_translations_filtered_by_tag(): void
    {
        $webTag = Tag::create(['name' => 'web']);

        $webTranslation = Translation::create([
            'key' => 'web_only',
            'locale_id' => $this->locale->id,
            'value' => 'Web Only',
        ]);
        $webTranslation->tags()->attach($webTag);

        Translation::create([
            'key' => 'no_tag',
            'locale_id' => $this->locale->id,
            'value' => 'No Tag',
        ]);

        $result = $this->service->exportByLocale('en', 'web');

        $this->assertCount(1, $result);
        $this->assertEquals('Web Only', $result['web_only']);
    }

    public function test_export_returns_empty_array_for_invalid_locale(): void
    {
        $result = $this->service->exportByLocale('invalid');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_export_returns_empty_array_for_invalid_tag(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Test',
        ]);

        $result = $this->service->exportByLocale('en', 'nonexistent');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_can_get_last_modified_date(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Test',
        ]);

        $result = $this->service->getLastModified('en');

        $this->assertNotNull($result);
        $this->assertIsString($result);
    }

    public function test_get_last_modified_returns_null_for_invalid_locale(): void
    {
        $result = $this->service->getLastModified('invalid');

        $this->assertNull($result);
    }

    public function test_can_invalidate_cache(): void
    {
        Translation::create([
            'key' => 'cached',
            'locale_id' => $this->locale->id,
            'value' => 'Cached Value',
        ]);

        // First call to cache the result
        $result1 = $this->service->exportByLocale('en');
        $this->assertEquals('Cached Value', $result1['cached']);

        // Invalidate cache
        $this->service->invalidateCache('en');

        // Modify the translation
        Translation::where('key', 'cached')->update(['value' => 'New Value']);

        // After invalidation, should get fresh data
        $result2 = $this->service->exportByLocale('en');
        $this->assertEquals('New Value', $result2['cached']);
    }

    public function test_can_invalidate_all_cache(): void
    {
        $frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'en_key',
            'locale_id' => $this->locale->id,
            'value' => 'English',
        ]);

        Translation::create([
            'key' => 'fr_key',
            'locale_id' => $frenchLocale->id,
            'value' => 'French',
        ]);

        // Cache both locales
        $this->service->exportByLocale('en');
        $this->service->exportByLocale('fr');

        // Invalidate all
        $this->service->invalidateAllCache();

        // This should not throw any errors
        $this->assertTrue(true);
    }

    public function test_export_caches_results(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Original',
        ]);

        // First call
        $result1 = $this->service->exportByLocale('en');
        $this->assertEquals('Original', $result1['test']);

        // Update directly in DB (bypassing cache invalidation)
        Translation::where('key', 'test')->update(['value' => 'Modified']);

        // Second call should return cached result
        $result2 = $this->service->exportByLocale('en');
        $this->assertEquals('Original', $result2['test']);
    }
}
