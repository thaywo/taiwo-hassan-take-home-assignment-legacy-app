<?php

use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

// Transaction API Routes
// Note: More specific routes must come before parameterized routes
Route::prefix('transactions')->group(function () {
    // Process a payment (must be before /{id} routes)
    Route::post('/process', [TransactionController::class, 'processPayment']);

    // Get all transactions for a user (specific route)
    Route::get('/user/{userId}/transactions', [TransactionController::class, 'getTransactions']);

    // Get completed transactions (specific route)
    Route::get('/user/{userId}/completed', [TransactionController::class, 'getUserTransactions']);

    // Cancel a transaction (must come before /{id} route)
    Route::post('/{transactionId}/cancel', [TransactionController::class, 'cancelTransaction']);

    // Get a specific transaction (generic route, must be last)
    Route::get('/{transactionId}', [TransactionController::class, 'getTransaction']);
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
    ]);
});
