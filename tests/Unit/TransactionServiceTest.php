<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\TransactionException;
use App\Exceptions\UserNotFoundException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TransactionService;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Contracts\WalletRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_throws_user_not_found_exception_when_user_does_not_exist()
    {
        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = Mockery::mock(TransactionRepositoryInterface::class);
        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        // Use a non-existent user ID that doesn't exist in the database
        // The service throws UserNotFoundException when user is not found
        $this->expectException(UserNotFoundException::class);

        // This should throw UserNotFoundException because user doesn't exist
        $service->processPayment(9999, 100.00);
    }

    /** @test */
    public function it_throws_insufficient_balance_exception_when_balance_is_low()
    {
        // Create a user with wallet but insufficient balance
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 50.00
        ]);

        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = Mockery::mock(TransactionRepositoryInterface::class);
        $walletRepository = new \App\Repositories\WalletRepository();

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $this->expectException(InsufficientBalanceException::class);

        $service->processPayment($user->id, 100.00);
    }

    /** @test */
    public function it_processes_payment_successfully()
    {
        // Create a user with sufficient balance
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 1000.00
        ]);

        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $paymentGateway->shouldReceive('charge')
            ->once()
            ->andReturn([
                'status' => 'success',
                'transaction_id' => 'txn_123',
                'amount' => 100.00,
                'timestamp' => time()
            ]);

        $transactionRepository = new \App\Repositories\TransactionRepository();
        $walletRepository = new \App\Repositories\WalletRepository();

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $result = $service->processPayment($user->id, 100.00);

        $this->assertInstanceOf(Transaction::class, $result);
        $this->assertEquals(100.00, $result->amount);
    }

    /** @test */
    public function it_returns_user_transactions()
    {
        $user = User::factory()->create();

        // Create some transactions
        Transaction::factory()->count(3)->create(['user_id' => $user->id]);

        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = new \App\Repositories\TransactionRepository();
        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $result = $service->getUserTransactions($user->id);

        $this->assertCount(3, $result);
    }

    /** @test */
    public function it_returns_null_when_transaction_not_found()
    {
        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = new \App\Repositories\TransactionRepository();
        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $result = $service->getTransaction(9999);

        $this->assertNull($result);
    }

    /** @test */
    public function it_cancels_transaction_successfully()
    {
        $user = User::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending'
        ]);

        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = new \App\Repositories\TransactionRepository();
        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $result = $service->cancelTransaction($transaction->id);

        $this->assertInstanceOf(Transaction::class, $result);
        $this->assertEquals('cancelled', $result->status);
    }

    /** @test */
    public function it_throws_exception_when_cancelling_completed_transaction()
    {
        $user = User::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed'
        ]);

        $paymentGateway = Mockery::mock(PaymentGatewayInterface::class);
        $transactionRepository = new \App\Repositories\TransactionRepository();
        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $service = new TransactionService($paymentGateway, $transactionRepository, $walletRepository);

        $this->expectException(TransactionException::class);

        $service->cancelTransaction($transaction->id);
    }
}
