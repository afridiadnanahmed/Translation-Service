<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Translation;
use App\Repositories\TranslationRepository;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    private TranslationService $service;
    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = new TranslationRepository();
        $this->service = new TranslationService($repository);

        $this->locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);
    }

    public function test_can_get_all_translations_paginated(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            Translation::create([
                'key' => "key_{$i}",
                'locale_id' => $this->locale->id,
                'value' => "Value {$i}",
            ]);
        }

        $result = $this->service->getAllPaginated(10);

        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(20, $result->total());
    }

    public function test_can_find_translation_by_id(): void
    {
        $translation = Translation::create([
            'key' => 'test_key',
            'locale_id' => $this->locale->id,
            'value' => 'Test Value',
        ]);

        $found = $this->service->find($translation->id);

        $this->assertNotNull($found);
        $this->assertEquals('test_key', $found->key);
        $this->assertEquals('Test Value', $found->value);
    }

    public function test_find_returns_null_for_nonexistent_translation(): void
    {
        $found = $this->service->find(99999);

        $this->assertNull($found);
    }

    public function test_can_create_translation(): void
    {
        $data = [
            'key' => 'new_key',
            'locale_id' => $this->locale->id,
            'value' => 'New Value',
        ];

        $translation = $this->service->create($data);

        $this->assertInstanceOf(Translation::class, $translation);
        $this->assertEquals('new_key', $translation->key);
        $this->assertEquals('New Value', $translation->value);
        $this->assertDatabaseHas('translations', $data);
    }

    public function test_can_update_translation(): void
    {
        $translation = Translation::create([
            'key' => 'old_key',
            'locale_id' => $this->locale->id,
            'value' => 'Old Value',
        ]);

        $updated = $this->service->update($translation->id, [
            'key' => 'updated_key',
            'value' => 'Updated Value',
        ]);

        $this->assertEquals('updated_key', $updated->key);
        $this->assertEquals('Updated Value', $updated->value);
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::create([
            'key' => 'delete_me',
            'locale_id' => $this->locale->id,
            'value' => 'To Delete',
        ]);

        $result = $this->service->delete($translation->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_search_translations(): void
    {
        Translation::create([
            'key' => 'welcome_message',
            'locale_id' => $this->locale->id,
            'value' => 'Welcome!',
        ]);

        Translation::create([
            'key' => 'goodbye_message',
            'locale_id' => $this->locale->id,
            'value' => 'Goodbye!',
        ]);

        $result = $this->service->search(['key' => 'welcome']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('welcome_message', $result->first()->key);
    }

    public function test_can_get_translations_by_locale(): void
    {
        $frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'english_key',
            'locale_id' => $this->locale->id,
            'value' => 'English Value',
        ]);

        Translation::create([
            'key' => 'french_key',
            'locale_id' => $frenchLocale->id,
            'value' => 'French Value',
        ]);

        $result = $this->service->getByLocale($this->locale->id);

        $this->assertCount(1, $result);
        $this->assertEquals('english_key', $result->first()->key);
    }
}
