<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_calculates_income_expenses_and_balance(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $income = Category::factory()->create(['user_id' => $user->id, 'type' => 'ingreso']);
        $expense = Category::factory()->create(['user_id' => $user->id, 'type' => 'egreso']);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $income->id,
            'amount' => 1000,
            'transaction_date' => '2026-06-10',
        ]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expense->id,
            'amount' => 300,
            'transaction_date' => '2026-06-12',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/summary');

        $response->assertStatus(200)
            ->assertJson([
                'income' => 1000,
                'expenses' => 300,
                'balance' => 700,
            ]);
    }

    public function test_summary_only_includes_authenticated_users_transactions(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $categoryB = Category::factory()->create(['user_id' => $userB->id, 'type' => 'ingreso']);
        Transaction::factory()->create([
            'user_id' => $userB->id,
            'category_id' => $categoryB->id,
            'amount' => 5000,
        ]);

        $token = $userA->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/summary');

        $response->assertStatus(200)
            ->assertJson(['income' => 0, 'expenses' => 0, 'balance' => 0]);
    }
}