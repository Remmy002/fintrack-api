<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user, array $abilities = ['*']): array
    {
        $token = $user->createToken('test_token', $abilities)->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_user_can_create_category(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/categories', [
                'name' => 'Sueldo',
                'type' => 'ingreso',
                'color' => '#00FF00',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('categories', ['name' => 'Sueldo', 'user_id' => $user->id]);
    }

    public function test_user_can_list_only_their_own_categories(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Category::factory()->count(2)->create(['user_id' => $userA->id]);
        Category::factory()->count(3)->create(['user_id' => $userB->id]);

        $response = $this->withHeaders($this->authHeaders($userA))
            ->getJson('/api/categories');

        $response->assertStatus(200)->assertJsonCount(2, 'data');
    }

    public function test_user_cannot_view_another_users_category(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $category = Category::factory()->create(['user_id' => $userA->id]);

        $response = $this->withHeaders($this->authHeaders($userB))
            ->getJson("/api/categories/{$category->id}");

        $response->assertStatus(403);
    }

    public function test_user_cannot_update_another_users_category(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $category = Category::factory()->create(['user_id' => $userA->id]);

        $response = $this->withHeaders($this->authHeaders($userB))
            ->putJson("/api/categories/{$category->id}", ['name' => 'Hackeado']);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('categories', ['name' => 'Hackeado']);
    }

    public function test_user_cannot_delete_another_users_category(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $category = Category::factory()->create(['user_id' => $userA->id]);

        $response = $this->withHeaders($this->authHeaders($userB))
            ->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_read_only_token_cannot_create_category(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->authHeaders($user, ['categories:read']))
            ->postJson('/api/categories', [
                'name' => 'Sueldo',
                'type' => 'ingreso',
            ]);

        $response->assertStatus(403);
    }

    public function test_category_creation_requires_valid_type(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/categories', [
                'name' => 'Test',
                'type' => 'invalido',
            ]);

        $response->assertStatus(422);
    }
}