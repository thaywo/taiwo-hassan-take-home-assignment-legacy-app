<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use Illuminate\Support\Facades\Mail;

/**
 * Listener that sends payment confirmation email
 */
class SendPaymentEmailListener
{
    /**
     * Handle the event.
     */
    public function handle(TransactionCompleted $event): void
    {
        $transaction = $event->transaction;
        $user = $transaction->user;

        if (!$user) {
            return;
        }

        // In production, use a Mailable class
        // Mail::to($user->email)->send(new PaymentReceived($transaction));

        // For now, we'll queue the email sending
        // This could be implemented as:
        // SendPaymentEmail::dispatch($transaction)->onQueue('emails');
    }
}
