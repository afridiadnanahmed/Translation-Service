<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);
    }

    public function test_can_list_translations(): void
    {
        Translation::create([
            'key' => 'welcome_message',
            'locale_id' => $this->locale->id,
            'value' => 'Welcome!',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'key', 'value', 'locale', 'tags', 'created_at', 'updated_at'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_can_create_translation(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/translations', [
                'key' => 'hello_world',
                'locale_id' => $this->locale->id,
                'value' => 'Hello, World!',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Translation created successfully',
                'data' => [
                    'key' => 'hello_world',
                    'value' => 'Hello, World!',
                ],
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'hello_world',
            'value' => 'Hello, World!',
        ]);
    }

    public function test_can_create_translation_with_tags(): void
    {
        $tag = Tag::create(['name' => 'web']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/translations', [
                'key' => 'button_submit',
                'locale_id' => $this->locale->id,
                'value' => 'Submit',
                'tags' => [$tag->id],
            ]);

        $response->assertStatus(201);

        $translation = Translation::where('key', 'button_submit')->first();
        $this->assertTrue($translation->tags->contains($tag));
    }

    public function test_can_show_translation(): void
    {
        $translation = Translation::create([
            'key' => 'test_key',
            'locale_id' => $this->locale->id,
            'value' => 'Test Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/translations/{$translation->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $translation->id,
                    'key' => 'test_key',
                    'value' => 'Test Value',
                ],
            ]);
    }

    public function test_returns_404_for_nonexistent_translation(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/translations/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Translation not found']);
    }

    public function test_can_update_translation(): void
    {
        $translation = Translation::create([
            'key' => 'old_key',
            'locale_id' => $this->locale->id,
            'value' => 'Old Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/translations/{$translation->id}", [
                'key' => 'new_key',
                'value' => 'New Value',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Translation updated successfully',
                'data' => [
                    'key' => 'new_key',
                    'value' => 'New Value',
                ],
            ]);

        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'key' => 'new_key',
            'value' => 'New Value',
        ]);
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::create([
            'key' => 'delete_me',
            'locale_id' => $this->locale->id,
            'value' => 'To be deleted',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/translations/{$translation->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Translation deleted successfully']);

        $this->assertDatabaseMissing('translations', [
            'id' => $translation->id,
        ]);
    }

    public function test_cannot_create_duplicate_translation_key_for_same_locale(): void
    {
        Translation::create([
            'key' => 'duplicate_key',
            'locale_id' => $this->locale->id,
            'value' => 'Original Value',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/translations', [
                'key' => 'duplicate_key',
                'locale_id' => $this->locale->id,
                'value' => 'Duplicate Value',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key']);
    }

    public function test_can_create_same_key_for_different_locale(): void
    {
        Translation::create([
            'key' => 'shared_key',
            'locale_id' => $this->locale->id,
            'value' => 'English Value',
        ]);

        $frenchLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/translations', [
                'key' => 'shared_key',
                'locale_id' => $frenchLocale->id,
                'value' => 'French Value',
            ]);

        $response->assertStatus(201);
    }

    public function test_validation_requires_key_locale_and_value(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/translations', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key', 'locale_id', 'value']);
    }
}
