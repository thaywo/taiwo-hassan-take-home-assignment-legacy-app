<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Contracts\WalletRepositoryInterface;
use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\TransactionException;
use App\Exceptions\UserNotFoundException;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Transaction Service
 *
 * Handles all business logic for transaction processing.
 * Implements Single Responsibility Principle (SRP).
 */
class TransactionService
{
    /**
     * @param PaymentGatewayInterface $paymentGateway
     * @param TransactionRepositoryInterface $transactionRepository
     * @param WalletRepositoryInterface $walletRepository
     */
    public function __construct(
        protected PaymentGatewayInterface $paymentGateway,
        protected TransactionRepositoryInterface $transactionRepository,
        protected WalletRepositoryInterface $walletRepository
    ) {}

    /**
     * Process a payment transaction
     *
     * @param int $userId
     * @param float $amount
     * @return Transaction
     * @throws UserNotFoundException
     * @throws InsufficientBalanceException
     * @throws TransactionException
     */
    public function processPayment(int $userId, float $amount): Transaction
    {
        // Validate user exists
        $user = User::find($userId);

        if (!$user) {
            Log::warning("User not found", ['user_id' => $userId]);
            throw new UserNotFoundException("User not found");
        }

        // Check wallet balance
        if (!$this->walletRepository->hasSufficientBalance($userId, $amount)) {
            Log::warning("Insufficient balance", [
                'user_id' => $userId,
                'requested_amount' => $amount
            ]);
            throw new InsufficientBalanceException("Insufficient balance");
        }

        // Process payment via gateway
        $gatewayResult = $this->paymentGateway->charge($user->email, $amount);

        if ($gatewayResult['status'] !== 'success') {
            Log::error("Payment gateway failed", [
                'user_id' => $userId,
                'gateway_message' => $gatewayResult['message'] ?? 'Unknown error'
            ]);
            throw new TransactionException($gatewayResult['message'] ?? 'Payment failed');
        }

        // Use database transaction for atomicity
        return DB::transaction(function () use ($userId, $amount, $gatewayResult) {
            // Deduct from wallet
            $this->walletRepository->updateBalance($userId, -$amount);

            // Create transaction record
            $transaction = $this->transactionRepository->create([
                'user_id' => $userId,
                'amount' => $amount,
                'type' => Transaction::TYPE_PAYMENT,
                'status' => Transaction::STATUS_COMPLETED,
                'gateway_response' => $gatewayResult,
            ]);

            Log::info("Transaction completed", [
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'amount' => $amount
            ]);

            // Dispatch event for side effects (email, notifications, etc.)
            event(new TransactionCompleted($transaction));

            return $transaction;
        });
    }

    /**
     * Get all transactions for a user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserTransactions(int $userId)
    {
        return $this->transactionRepository->getByUserId($userId);
    }

    /**
     * Get a transaction by ID
     *
     * @param int $transactionId
     * @return Transaction|null
     */
    public function getTransaction(int $transactionId): ?Transaction
    {
        return $this->transactionRepository->findById($transactionId);
    }

    /**
     * Cancel a transaction
     *
     * @param int $transactionId
     * @return Transaction|null
     * @throws TransactionException
     */
    public function cancelTransaction(int $transactionId): ?Transaction
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            return null;
        }

        if ($transaction->status === Transaction::STATUS_COMPLETED) {
            throw new TransactionException("Cannot cancel a completed transaction");
        }

        return $this->transactionRepository->updateStatus(
            $transactionId,
            Transaction::STATUS_CANCELLED
        );
    }

    /**
     * Get completed transactions for a user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCompletedTransactions(int $userId)
    {
        return $this->transactionRepository->getCompletedByUserId($userId);
    }
}
