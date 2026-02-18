<?php

namespace App\Repositories;

use App\Contracts\TransactionRepositoryInterface;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

/**
 * Transaction Repository
 *
 * Handles all database operations for transactions.
 * Implements the Repository Pattern for data access abstraction.
 */
class TransactionRepository implements TransactionRepositoryInterface
{
    /**
     * Create a new transaction
     *
     * @param array $data Transaction data
     * @return Transaction
     */
    public function create(array $data): Transaction
    {
        return Transaction::create($data);
    }

    /**
     * Find a transaction by ID
     *
     * @param int $id
     * @return Transaction|null
     */
    public function findById(int $id): ?Transaction
    {
        return Transaction::find($id);
    }

    /**
     * Get all transactions for a user
     *
     * @param int $userId
     * @return Collection
     */
    public function getByUserId(int $userId): Collection
    {
        return Transaction::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get completed transactions for a user
     *
     * @param int $userId
     * @return Collection
     */
    public function getCompletedByUserId(int $userId): Collection
    {
        return Transaction::where('user_id', $userId)
            ->where('status', Transaction::STATUS_COMPLETED)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Update transaction status
     *
     * @param int $id
     * @param string $status
     * @return Transaction|null
     */
    public function updateStatus(int $id, string $status): ?Transaction
    {
        $transaction = Transaction::find($id);

        if (!$transaction) {
            return null;
        }

        $transaction->status = $status;
        $transaction->save();

        return $transaction;
    }
}
