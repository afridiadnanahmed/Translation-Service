<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_has_translations_relationship(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'test',
            'locale_id' => $locale->id,
            'value' => 'Test',
        ]);

        $this->assertCount(1, $locale->translations);
    }

    public function test_locale_active_scope(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Locale::create(['code' => 'fr', 'name' => 'French', 'is_active' => false]);

        $active = Locale::active()->get();

        $this->assertCount(1, $active);
        $this->assertEquals('en', $active->first()->code);
    }

    public function test_tag_has_translations_relationship(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $tag = Tag::create(['name' => 'web']);

        $translation = Translation::create([
            'key' => 'test',
            'locale_id' => $locale->id,
            'value' => 'Test',
        ]);

        $translation->tags()->attach($tag);

        $this->assertCount(1, $tag->translations);
    }

    public function test_translation_belongs_to_locale(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $translation = Translation::create([
            'key' => 'test',
            'locale_id' => $locale->id,
            'value' => 'Test',
        ]);

        $this->assertInstanceOf(Locale::class, $translation->locale);
        $this->assertEquals('en', $translation->locale->code);
    }

    public function test_translation_has_tags_relationship(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $tag1 = Tag::create(['name' => 'web']);
        $tag2 = Tag::create(['name' => 'mobile']);

        $translation = Translation::create([
            'key' => 'test',
            'locale_id' => $locale->id,
            'value' => 'Test',
        ]);

        $translation->tags()->attach([$tag1->id, $tag2->id]);

        $this->assertCount(2, $translation->tags);
    }

    public function test_translation_by_locale_scope(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'english',
            'locale_id' => $locale->id,
            'value' => 'English',
        ]);

        Translation::create([
            'key' => 'french',
            'locale_id' => $frenchLocale->id,
            'value' => 'French',
        ]);

        $results = Translation::byLocale($locale->id)->get();

        $this->assertCount(1, $results);
        $this->assertEquals('english', $results->first()->key);
    }

    public function test_translation_by_key_scope(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'welcome_message',
            'locale_id' => $locale->id,
            'value' => 'Welcome!',
        ]);

        Translation::create([
            'key' => 'goodbye_message',
            'locale_id' => $locale->id,
            'value' => 'Goodbye!',
        ]);

        $results = Translation::byKey('welcome')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('welcome_message', $results->first()->key);
    }

    public function test_translation_by_tag_scope(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $webTag = Tag::create(['name' => 'web']);

        $webTranslation = Translation::create([
            'key' => 'web_only',
            'locale_id' => $locale->id,
            'value' => 'Web Only',
        ]);
        $webTranslation->tags()->attach($webTag);

        Translation::create([
            'key' => 'no_tag',
            'locale_id' => $locale->id,
            'value' => 'No Tag',
        ]);

        $results = Translation::byTag($webTag->id)->get();

        $this->assertCount(1, $results);
        $this->assertEquals('web_only', $results->first()->key);
    }

    public function test_locale_casts_is_active_to_boolean(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => 1,
        ]);

        $this->assertIsBool($locale->is_active);
        $this->assertTrue($locale->is_active);
    }

    public function test_locale_fillable_attributes(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $this->assertEquals('en', $locale->code);
        $this->assertEquals('English', $locale->name);
        $this->assertTrue($locale->is_active);
    }

    public function test_tag_fillable_attributes(): void
    {
        $tag = Tag::create(['name' => 'test_tag']);

        $this->assertEquals('test_tag', $tag->name);
    }

    public function test_translation_fillable_attributes(): void
    {
        $locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $translation = Translation::create([
            'key' => 'test_key',
            'locale_id' => $locale->id,
            'value' => 'test_value',
        ]);

        $this->assertEquals('test_key', $translation->key);
        $this->assertEquals($locale->id, $translation->locale_id);
        $this->assertEquals('test_value', $translation->value);
    }
}
