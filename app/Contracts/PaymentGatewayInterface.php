<?php

namespace App\Contracts;

/**
 * Payment Gateway Interface
 *
 * Defines the contract for payment processing operations.
 * This follows the Dependency Inversion Principle (DIP) from SOLID.
 */
interface PaymentGatewayInterface
{
    /**
     * Charge a payment method
     *
     * @param string $email Customer email
     * @param float $amount Amount to charge
     * @return array{
     *     status: string,
     *     transaction_id?: string,
     *     message?: string,
     *     amount?: float,
     *     timestamp?: int
     * }
     */
    public function charge(string $email, float $amount): array;

    /**
     * Refund a transaction
     *
     * @param string $transactionId Original transaction ID
     * @param float $amount Amount to refund
     * @return array{
     *     status: string,
     *     refund_id?: string,
     *     amount?: float
     * }
     */
    public function refund(string $transactionId, float $amount): array;
}
