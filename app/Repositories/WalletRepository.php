<?php

namespace App\Repositories;

use App\Contracts\WalletRepositoryInterface;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * Wallet Repository
 *
 * Handles all database operations for wallets.
 * Implements the Repository Pattern for data access abstraction.
 */
class WalletRepository implements WalletRepositoryInterface
{
    /**
     * Find wallet by user ID
     *
     * @param int $userId
     * @return Wallet|null
     */
    public function findByUserId(int $userId): ?Wallet
    {
        return Wallet::where('user_id', $userId)->first();
    }

    /**
     * Create a new wallet
     *
     * @param int $userId
     * @param float $initialBalance
     * @return Wallet
     */
    public function create(int $userId, float $initialBalance = 0): Wallet
    {
        return Wallet::create([
            'user_id' => $userId,
            'balance' => $initialBalance,
        ]);
    }

    /**
     * Update wallet balance (atomic operation)
     *
     * @param int $userId
     * @param float $amount Amount to add (positive) or subtract (negative)
     * @return Wallet|null
     */
    public function updateBalance(int $userId, float $amount): ?Wallet
    {
        $wallet = $this->findByUserId($userId);

        if (!$wallet) {
            return null;
        }

        // Use atomic update for thread safety
        DB::table('wallets')
            ->where('user_id', $userId)
            ->update(['balance' => DB::raw("balance + {$amount}")]);

        return $wallet->fresh();
    }

    /**
     * Check if user has sufficient balance
     *
     * @param int $userId
     * @param float $amount
     * @return bool
     */
    public function hasSufficientBalance(int $userId, float $amount): bool
    {
        $wallet = $this->findByUserId($userId);

        if (!$wallet) {
            return false;
        }

        return $wallet->balance >= $amount;
    }
}
