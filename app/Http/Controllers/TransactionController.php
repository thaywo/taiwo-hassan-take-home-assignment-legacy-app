<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\TransactionException;
use App\Exceptions\UserNotFoundException;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Transaction Controller (Refactored)
 *
 * Now follows SOLID principles:
 * - Single Responsibility: Only handles HTTP concerns
 * - Dependency Inversion: Uses TransactionService interface
 * - Open/Closed: Extensible without modifying existing code
 */
class TransactionController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected TransactionService $transactionService
    ) {}

    /**
     * Process a payment transaction
     *
     * @param ProcessPaymentRequest $request
     * @return JsonResponse
     */
    public function processPayment(ProcessPaymentRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->processPayment(
                $request->user_id,
                $request->amount
            );

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->id,
                'message' => 'Payment processed successfully',
            ], 201);
        } catch (UserNotFoundException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
        } catch (InsufficientBalanceException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        } catch (TransactionException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get all transactions for a user
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function getTransactions(int $userId): JsonResponse
    {
        $transactions = $this->transactionService->getUserTransactions($userId);

        return response()->json([
            'data' => $transactions,
        ]);
    }

    /**
     * Get a specific transaction
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTransaction(Request $request): JsonResponse
    {
        $request->validate([
            'transaction_id' => ['required', 'integer'],
        ]);

        $transaction = $this->transactionService->getTransaction(
            $request->transaction_id
        );

        if (!$transaction) {
            return response()->json([
                'error' => 'Transaction not found',
            ], 404);
        }

        return response()->json([
            'data' => $transaction,
        ]);
    }

    /**
     * Cancel a transaction
     *
     * @param int $transactionId
     * @return JsonResponse
     */
    public function cancelTransaction(int $transactionId): JsonResponse
    {
        try {
            $transaction = $this->transactionService->cancelTransaction(
                $transactionId
            );

            if (!$transaction) {
                return response()->json([
                    'error' => 'Transaction not found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaction cancelled successfully',
            ]);
        } catch (TransactionException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get completed transactions for a user (Modernized version from Section 4.2)
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function getUserTransactions(int $userId): JsonResponse
    {
        $transactions = $this->transactionService->getCompletedTransactions($userId);

        return response()->json([
            'data' => $transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'amount' => number_format($transaction->amount, 2),
                    'type' => $transaction->type,
                    'status' => $transaction->status,
                    'created_at' => $transaction->created_at->toIso8601String(),
                ];
            }),
        ]);
    }
}
