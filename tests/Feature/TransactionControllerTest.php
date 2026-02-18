<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_processes_payment_successfully()
    {
        // Create a user with wallet
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 1000.00
        ]);

        $response = $this->postJson('/api/transactions/process', [
            'user_id' => $user->id,
            'amount' => 100.00
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'transaction_id',
                'message'
            ]);
    }

    /** @test */
    public function it_returns_error_for_non_existent_user()
    {
        $response = $this->postJson('/api/transactions/process', [
            'user_id' => 9999,
            'amount' => 100.00
        ]);

        // Validation runs first - user_id must exist
        $response->assertStatus(422);
    }

    /** @test */
    public function it_returns_400_for_insufficient_balance()
    {
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 50.00
        ]);

        $response = $this->postJson('/api/transactions/process', [
            'user_id' => $user->id,
            'amount' => 100.00
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'error' => 'Insufficient balance'
            ]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->postJson('/api/transactions/process', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'amount']);
    }

    /** @test */
    public function it_validates_amount_must_be_positive()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/transactions/process', [
            'user_id' => $user->id,
            'amount' => -100.00
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    /** @test */
    public function it_gets_user_transactions()
    {
        $user = User::factory()->create();

        // Create some transactions
        Transaction::factory()->count(3)->create([
            'user_id' => $user->id
        ]);

        $response = $this->getJson("/api/transactions/user/{$user->id}/transactions");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'amount',
                        'type',
                        'status'
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_returns_empty_for_non_existent_transaction()
    {
        // Test with route validation - transaction_id is required
        $response = $this->getJson('/api/transactions/9999');

        // This should fail validation first
        $response->assertStatus(422);
    }

    /** @test */
    public function it_cancels_pending_transaction()
    {
        $user = User::factory()->create();

        $transaction = Transaction::factory()->pending()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->postJson("/api/transactions/{$transaction->id}/cancel");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true
            ]);
    }

    /** @test */
    public function it_cannot_cancel_completed_transaction()
    {
        $user = User::factory()->create();

        $transaction = Transaction::factory()->completed()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->postJson("/api/transactions/{$transaction->id}/cancel");

        $response->assertStatus(400)
            ->assertJson([
                'error' => 'Cannot cancel a completed transaction'
            ]);
    }

    /** @test */
    public function it_returns_health_check()
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'timestamp'
            ]);
    }
}
