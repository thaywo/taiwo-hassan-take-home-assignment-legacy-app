<?php

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

interface TransactionRepositoryInterface
{
    /**
     * Create a new transaction
     *
     * @param array $data Transaction data
     * @return Transaction
     */
    public function create(array $data): Transaction;

    /**
     * Find a transaction by ID
     *
     * @param int $id
     * @return Transaction|null
     */
    public function findById(int $id): ?Transaction;

    /**
     * Get all transactions for a user
     *
     * @param int $userId
     * @return Collection
     */
    public function getByUserId(int $userId): Collection;

    /**
     * Get completed transactions for a user
     *
     * @param int $userId
     * @return Collection
     */
    public function getCompletedByUserId(int $userId): Collection;

    /**
     * Update transaction status
     *
     * @param int $id
     * @param string $status
     * @return Transaction|null
     */
    public function updateStatus(int $id, string $status): ?Transaction;
}
