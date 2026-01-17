<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_list_tags(): void
    {
        Tag::create(['name' => 'web']);
        Tag::create(['name' => 'mobile']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tags');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_tag(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/tags', [
                'name' => 'desktop',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Tag created successfully',
                'data' => [
                    'name' => 'desktop',
                ],
            ]);

        $this->assertDatabaseHas('tags', ['name' => 'desktop']);
    }

    public function test_can_show_tag(): void
    {
        $tag = Tag::create(['name' => 'api']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/tags/{$tag->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name' => 'api',
                ],
            ]);
    }

    public function test_show_returns_404_for_nonexistent_tag(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/tags/99999');

        $response->assertStatus(404);
    }

    public function test_can_update_tag(): void
    {
        $tag = Tag::create(['name' => 'old_name']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/tags/{$tag->id}", [
                'name' => 'new_name',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Tag updated successfully',
                'data' => [
                    'name' => 'new_name',
                ],
            ]);
    }

    public function test_can_delete_tag(): void
    {
        $tag = Tag::create(['name' => 'delete_me']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/tags/{$tag->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Tag deleted successfully']);

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_cannot_create_duplicate_tag_name(): void
    {
        Tag::create(['name' => 'unique']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/tags', [
                'name' => 'unique',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_tag_requires_name(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/tags', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }
}
