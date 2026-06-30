<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $token = $user->createToken('test_token')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_user_can_create_transaction_for_own_category(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);

        $response = $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/transactions', [
                'category_id' => $category->id,
                'amount' => 150.75,
                'description' => 'Compra',
                'transaction_date' => '2026-06-15',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'amount' => 150.75]);
    }

    public function test_user_cannot_create_transaction_with_another_users_category(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $categoryOfB = Category::factory()->create(['user_id' => $userB->id]);

        $response = $this->withHeaders($this->authHeaders($userA))
            ->postJson('/api/transactions', [
                'category_id' => $categoryOfB->id,
                'amount' => 100,
                'transaction_date' => '2026-06-15',
            ]);

        $response->assertStatus(422);
    }

    public function test_user_cannot_view_another_users_transaction(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $categoryOfA = Category::factory()->create(['user_id' => $userA->id]);
        $transaction = Transaction::factory()->create([
            'user_id' => $userA->id,
            'category_id' => $categoryOfA->id,
        ]);

        $response = $this->withHeaders($this->authHeaders($userB))
            ->getJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(403);
    }

    public function test_transactions_can_be_filtered_by_type(): void
    {
        $user = User::factory()->create();
        $income = Category::factory()->create(['user_id' => $user->id, 'type' => 'ingreso']);
        $expense = Category::factory()->create(['user_id' => $user->id, 'type' => 'egreso']);

        Transaction::factory()->create(['user_id' => $user->id, 'category_id' => $income->id]);
        Transaction::factory()->create(['user_id' => $user->id, 'category_id' => $expense->id]);

        $response = $this->withHeaders($this->authHeaders($user))
            ->getJson('/api/transactions?type=ingreso');

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_transactions_can_be_filtered_by_date_range(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'transaction_date' => '2026-05-01',
        ]);
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'transaction_date' => '2026-06-15',
        ]);

        $response = $this->withHeaders($this->authHeaders($user))
            ->getJson('/api/transactions?from=2026-06-01&to=2026-06-30');

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_amount_must_be_greater_than_zero(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $user->id]);

        $response = $this->withHeaders($this->authHeaders($user))
            ->postJson('/api/transactions', [
                'category_id' => $category->id,
                'amount' => -50,
                'transaction_date' => '2026-06-15',
            ]);

        $response->assertStatus(422);
    }
}