<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_list_locales(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Locale::create(['code' => 'fr', 'name' => 'French', 'is_active' => true]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/locales');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_locale(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/locales', [
                'code' => 'de',
                'name' => 'German',
                'is_active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Locale created successfully',
                'data' => [
                    'code' => 'de',
                    'name' => 'German',
                ],
            ]);

        $this->assertDatabaseHas('locales', ['code' => 'de']);
    }

    public function test_can_show_locale(): void
    {
        $locale = Locale::create(['code' => 'es', 'name' => 'Spanish', 'is_active' => true]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/locales/{$locale->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'code' => 'es',
                    'name' => 'Spanish',
                ],
            ]);
    }

    public function test_show_returns_404_for_nonexistent_locale(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/locales/99999');

        $response->assertStatus(404);
    }

    public function test_can_update_locale(): void
    {
        $locale = Locale::create(['code' => 'it', 'name' => 'Italian', 'is_active' => true]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/locales/{$locale->id}", [
                'name' => 'Italiano',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Locale updated successfully',
                'data' => [
                    'name' => 'Italiano',
                ],
            ]);
    }

    public function test_can_delete_locale(): void
    {
        $locale = Locale::create(['code' => 'pt', 'name' => 'Portuguese', 'is_active' => true]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/locales/{$locale->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Locale deleted successfully']);

        $this->assertDatabaseMissing('locales', ['id' => $locale->id]);
    }

    public function test_cannot_create_duplicate_locale_code(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English', 'is_active' => true]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/locales', [
                'code' => 'en',
                'name' => 'Another English',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_locale_requires_code_and_name(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/locales', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'name']);
    }
}
