<?php

namespace App\Contracts;

use App\Models\Wallet;

interface WalletRepositoryInterface
{
    /**
     * Find wallet by user ID
     *
     * @param int $userId
     * @return Wallet|null
     */
    public function findByUserId(int $userId): ?Wallet;

    /**
     * Create a new wallet
     *
     * @param int $userId
     * @param float $initialBalance
     * @return Wallet
     */
    public function create(int $userId, float $initialBalance = 0): Wallet;

    /**
     * Update wallet balance
     *
     * @param int $userId
     * @param float $amount
     * @return Wallet|null
     */
    public function updateBalance(int $userId, float $amount): ?Wallet;

    /**
     * Check if user has sufficient balance
     *
     * @param int $userId
     * @param float $amount
     * @return bool
     */
    public function hasSufficientBalance(int $userId, float $amount): bool;
}
