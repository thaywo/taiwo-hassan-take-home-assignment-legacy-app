<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;

/**
 * Payment Gateway Service
 *
 * Mock implementation of payment gateway for processing transactions.
 * In production, this would integrate with Stripe, PayPal, etc.
 */
class PaymentGateway implements PaymentGatewayInterface
{
    /**
     * Charge a customer's payment method
     *
     * @param string $email Customer email
     * @param float $amount Amount to charge
     * @return array
     */
    public function charge(string $email, float $amount): array
    {
        // Validate amount
        if ($amount <= 0) {
            return [
                'status' => 'failed',
                'message' => 'Invalid amount'
            ];
        }

        // Check amount limit
        if ($amount > 10000) {
            return [
                'status' => 'failed',
                'message' => 'Amount exceeds limit'
            ];
        }

        // Simulate API call delay
        usleep(100000); // 100ms

        return [
            'status' => 'success',
            'transaction_id' => 'txn_' . uniqid(),
            'amount' => $amount,
            'timestamp' => time()
        ];
    }

    /**
     * Refund a transaction
     *
     * @param string $transactionId Original transaction ID
     * @param float $amount Amount to refund
     * @return array
     */
    public function refund(string $transactionId, float $amount): array
    {
        // Simulated refund
        return [
            'status' => 'success',
            'refund_id' => 'ref_' . uniqid(),
            'amount' => $amount
        ];
    }
}
