<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Repositories\TranslationRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TranslationRepository $repository;
    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new TranslationRepository();

        $this->locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);
    }

    public function test_can_get_all_translations(): void
    {
        Translation::create([
            'key' => 'key1',
            'locale_id' => $this->locale->id,
            'value' => 'Value 1',
        ]);

        Translation::create([
            'key' => 'key2',
            'locale_id' => $this->locale->id,
            'value' => 'Value 2',
        ]);

        $result = $this->repository->all();

        $this->assertCount(2, $result);
    }

    public function test_can_paginate_translations(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Translation::create([
                'key' => "key_{$i}",
                'locale_id' => $this->locale->id,
                'value' => "Value {$i}",
            ]);
        }

        $result = $this->repository->paginate(10);

        $this->assertEquals(10, $result->count());
        $this->assertEquals(25, $result->total());
    }

    public function test_can_find_translation(): void
    {
        $translation = Translation::create([
            'key' => 'find_me',
            'locale_id' => $this->locale->id,
            'value' => 'Found!',
        ]);

        $found = $this->repository->find($translation->id);

        $this->assertNotNull($found);
        $this->assertEquals('find_me', $found->key);
    }

    public function test_find_returns_null_for_nonexistent(): void
    {
        $found = $this->repository->find(99999);

        $this->assertNull($found);
    }

    public function test_can_create_translation(): void
    {
        $translation = $this->repository->create([
            'key' => 'new_key',
            'locale_id' => $this->locale->id,
            'value' => 'New Value',
        ]);

        $this->assertInstanceOf(Translation::class, $translation);
        $this->assertEquals('new_key', $translation->key);
        $this->assertDatabaseHas('translations', ['key' => 'new_key']);
    }

    public function test_can_create_translation_with_tags(): void
    {
        $tag1 = Tag::create(['name' => 'web']);
        $tag2 = Tag::create(['name' => 'mobile']);

        $translation = $this->repository->create([
            'key' => 'tagged_key',
            'locale_id' => $this->locale->id,
            'value' => 'Tagged Value',
            'tags' => [$tag1->id, $tag2->id],
        ]);

        $this->assertCount(2, $translation->tags);
    }

    public function test_can_update_translation(): void
    {
        $translation = Translation::create([
            'key' => 'old_key',
            'locale_id' => $this->locale->id,
            'value' => 'Old Value',
        ]);

        $updated = $this->repository->update($translation->id, [
            'key' => 'new_key',
            'value' => 'New Value',
        ]);

        $this->assertEquals('new_key', $updated->key);
        $this->assertEquals('New Value', $updated->value);
    }

    public function test_can_update_translation_tags(): void
    {
        $tag1 = Tag::create(['name' => 'web']);
        $tag2 = Tag::create(['name' => 'mobile']);

        $translation = Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Test',
        ]);
        $translation->tags()->attach($tag1);

        $updated = $this->repository->update($translation->id, [
            'tags' => [$tag2->id],
        ]);

        $this->assertCount(1, $updated->tags);
        $this->assertEquals('mobile', $updated->tags->first()->name);
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::create([
            'key' => 'delete_me',
            'locale_id' => $this->locale->id,
            'value' => 'To Delete',
        ]);

        $result = $this->repository->delete($translation->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_search_by_key(): void
    {
        Translation::create([
            'key' => 'search_target',
            'locale_id' => $this->locale->id,
            'value' => 'Target',
        ]);

        Translation::create([
            'key' => 'other_key',
            'locale_id' => $this->locale->id,
            'value' => 'Other',
        ]);

        $result = $this->repository->search(['key' => 'search']);

        $this->assertEquals(1, $result->total());
    }

    public function test_can_search_by_value(): void
    {
        Translation::create([
            'key' => 'key1',
            'locale_id' => $this->locale->id,
            'value' => 'Hello World',
        ]);

        Translation::create([
            'key' => 'key2',
            'locale_id' => $this->locale->id,
            'value' => 'Goodbye',
        ]);

        $result = $this->repository->search(['value' => 'World']);

        $this->assertEquals(1, $result->total());
    }

    public function test_can_get_by_locale(): void
    {
        $frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'english',
            'locale_id' => $this->locale->id,
            'value' => 'English',
        ]);

        Translation::create([
            'key' => 'french',
            'locale_id' => $frenchLocale->id,
            'value' => 'French',
        ]);

        $result = $this->repository->getByLocale($this->locale->id);

        $this->assertCount(1, $result);
        $this->assertEquals('english', $result->first()->key);
    }

    public function test_can_get_by_locale_code(): void
    {
        Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Test',
        ]);

        $result = $this->repository->getByLocaleCode('en');

        $this->assertCount(1, $result);
        $this->assertEquals('Test', $result->first()->value);
    }

    public function test_get_by_locale_code_returns_empty_for_invalid(): void
    {
        $result = $this->repository->getByLocaleCode('invalid');

        $this->assertTrue($result->isEmpty());
    }

    public function test_can_sync_tags(): void
    {
        $tag1 = Tag::create(['name' => 'tag1']);
        $tag2 = Tag::create(['name' => 'tag2']);

        $translation = Translation::create([
            'key' => 'test',
            'locale_id' => $this->locale->id,
            'value' => 'Test',
        ]);

        $this->repository->syncTags($translation, [$tag1->id, $tag2->id]);

        $translation->refresh();
        $this->assertCount(2, $translation->tags);
    }
}
