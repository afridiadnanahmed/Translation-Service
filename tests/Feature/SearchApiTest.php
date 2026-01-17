<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Locale $englishLocale;
    private Locale $frenchLocale;
    private Tag $webTag;
    private Tag $mobileTag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->englishLocale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);

        $this->frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        $this->webTag = Tag::create(['name' => 'web']);
        $this->mobileTag = Tag::create(['name' => 'mobile']);
    }

    public function test_can_search_by_key(): void
    {
        Translation::create([
            'key' => 'welcome_message',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Welcome!',
        ]);

        Translation::create([
            'key' => 'goodbye_message',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Goodbye!',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?key=welcome');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('welcome_message', $data[0]['key']);
    }

    public function test_can_search_by_value(): void
    {
        Translation::create([
            'key' => 'greeting',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Hello World',
        ]);

        Translation::create([
            'key' => 'farewell',
            'locale_id' => $this->englishLocale->id,
            'value' => 'See you later',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?value=World');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('greeting', $data[0]['key']);
    }

    public function test_can_search_by_locale_id(): void
    {
        Translation::create([
            'key' => 'test_en',
            'locale_id' => $this->englishLocale->id,
            'value' => 'English Value',
        ]);

        Translation::create([
            'key' => 'test_fr',
            'locale_id' => $this->frenchLocale->id,
            'value' => 'French Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/translations/search?locale_id={$this->englishLocale->id}");

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('test_en', $data[0]['key']);
    }

    public function test_can_search_by_locale_code(): void
    {
        Translation::create([
            'key' => 'test_en',
            'locale_id' => $this->englishLocale->id,
            'value' => 'English Value',
        ]);

        Translation::create([
            'key' => 'test_fr',
            'locale_id' => $this->frenchLocale->id,
            'value' => 'French Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?locale_code=fr');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('test_fr', $data[0]['key']);
    }

    public function test_can_search_by_tag_id(): void
    {
        $webTranslation = Translation::create([
            'key' => 'web_text',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Web Text',
        ]);
        $webTranslation->tags()->attach($this->webTag);

        $mobileTranslation = Translation::create([
            'key' => 'mobile_text',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Mobile Text',
        ]);
        $mobileTranslation->tags()->attach($this->mobileTag);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/translations/search?tag_id={$this->webTag->id}");

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('web_text', $data[0]['key']);
    }

    public function test_can_search_by_tag_name(): void
    {
        $webTranslation = Translation::create([
            'key' => 'web_text',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Web Text',
        ]);
        $webTranslation->tags()->attach($this->webTag);

        Translation::create([
            'key' => 'no_tag_text',
            'locale_id' => $this->englishLocale->id,
            'value' => 'No Tag Text',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?tag=web');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('web_text', $data[0]['key']);
    }

    public function test_can_combine_search_filters(): void
    {
        $translation1 = Translation::create([
            'key' => 'button_submit',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Submit',
        ]);
        $translation1->tags()->attach($this->webTag);

        $translation2 = Translation::create([
            'key' => 'button_cancel',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Cancel',
        ]);
        $translation2->tags()->attach($this->webTag);

        $translation3 = Translation::create([
            'key' => 'button_submit',
            'locale_id' => $this->frenchLocale->id,
            'value' => 'Soumettre',
        ]);
        $translation3->tags()->attach($this->webTag);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/translations/search?key=submit&locale_id={$this->englishLocale->id}&tag_id={$this->webTag->id}");

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('button_submit', $data[0]['key']);
        $this->assertEquals('Submit', $data[0]['value']);
    }

    public function test_search_returns_paginated_results(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            Translation::create([
                'key' => "test_key_{$i}",
                'locale_id' => $this->englishLocale->id,
                'value' => "Test Value {$i}",
            ]);
        }

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?per_page=5');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $meta = $response->json('meta');
        $this->assertEquals(5, (int) $meta['per_page']);
        $this->assertEquals(20, (int) $meta['total']);
        $this->assertEquals(4, (int) $meta['last_page']);
    }

    public function test_search_with_no_results(): void
    {
        Translation::create([
            'key' => 'existing_key',
            'locale_id' => $this->englishLocale->id,
            'value' => 'Existing Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/search?key=nonexistent');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(0, $data);
    }
}
