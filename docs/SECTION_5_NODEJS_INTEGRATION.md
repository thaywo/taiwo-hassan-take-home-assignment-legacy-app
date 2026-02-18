# Section 5: Node.js Integration & Microservices

## Task 5.1: Integration Design

### Overview

This document outlines the integration between the Laravel application and Node.js microservice for real-time notifications and analytics.

---

### Communication Pattern

**Decision: Hybrid Approach (REST + Message Queue)**

| Use Case | Pattern | Reason |
|----------|---------|--------|
| Real-time notifications | WebSockets | Immediate user feedback |
| Event publishing | Message Queue | Async, reliable |
| Status queries | REST API | Synchronous when needed |
| Analytics | Message Queue | Batch processing |

---

### Authentication Strategy

**JWT-based Service-to-Service Authentication:**

```javascript
// Node.js service - generating token
const jwt = require('jsonwebtoken');

function generateServiceToken() {
    const payload = {
        service: 'notification-service',
        issued_at: Date.now(),
        expires_at: Date.now() + 3600000 // 1 hour
    };
    
    return jwt.sign(payload, process.env.JWT_SECRET, {
        algorithm: 'HS256'
    });
}
```

**Laravel middleware verification:**

```php
// app/Http/Middleware/VerifyServiceToken.php
public function handle($request, Closure $next)
{
    $token = $request->bearerToken();
    
    try {
        $decoded = JWT::decode($token, config('services.jwt.secret'), ['HS256']);
        
        if (!in_array($decoded->service, config('services.allowed_services'))) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        return $next($request);
        
    } catch (\Exception $e) {
        return response()->json(['error' => 'Invalid token'], 401);
    }
}
```

---

### Error Handling & Retry Strategy

**Circuit Breaker Pattern:**

```php
class NodeJsService
{
    private CircuitBreaker $breaker;
    
    public function __construct()
    {
        $this->breaker = new CircuitBreaker(5, 60); // 5 failures, 60s timeout
    }
    
    public function sendTransactionEvent(array $data): bool
    {
        return $this->breaker->call(function () use ($data) {
            return $this->post('/webhooks/transaction', $data);
        });
    }
}
```

**Exponential Backoff:**

```php
// config/services.php
return [
    'nodejs' => [
        'base_url' => env('NODEJS_SERVICE_URL', 'http://localhost:3000'),
        'timeout' => 30,
        'retry' => [
            'max_attempts' => 3,
            'backoff_factor' => 2, // 1s, 2s, 4s
        ],
    ],
];
```

---

### Data Consistency

**Event Sourcing Approach:**

1. Laravel publishes event to queue
2. Node.js service consumes event
3. Both systems maintain event log
4. Reconciliation job runs periodically

```php
// Laravel - publishing event
event(new TransactionCompleted($transaction));

// Listener - sending to Node.js
SendToNodeJsListener::handle($event)
```

---

## Task 5.2: Implementation Example

### Laravel Service for Node.js Integration

```php
<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Node.js Integration Service
 * 
 * Handles communication with Node.js microservice for:
 * - Real-time notifications
 * - Analytics events
 * - WebSocket updates
 */
class NodeJsService
{
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;

    public function __construct()
    {
        $this->baseUrl = config('services.nodejs.base_url');
        $this->timeout = config('services.nodejs.timeout', 30);
        $this->maxRetries = config('services.nodejs.retry.max_attempts', 3);
    }

    /**
     * Send transaction event to Node.js service
     *
     * @param Transaction $transaction
     * @return bool
     */
    public function sendTransactionEvent(Transaction $transaction): bool
    {
        $payload = [
            'event_type' => 'transaction.completed',
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'amount' => (float) $transaction->amount,
            'status' => $transaction->status,
            'timestamp' => $transaction->created_at->toIso8601String(),
        ];

        return $this->sendWithRetry('/api/webhooks/transaction', $payload);
    }

    /**
     * Send event with exponential backoff retry
     *
     * @param string $endpoint
     * @param array $data
     * @return bool
     */
    private function sendWithRetry(string $endpoint, array $data): bool
    {
        $attempt = 0;
        $backoff = 1; // Start with 1 second

        while ($attempt < $this->maxRetries) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $this->generateToken(),
                        'X-Event-Type' => $data['event_type'],
                    ])
                    ->post($this->baseUrl . $endpoint, $data);

                if ($response->successful()) {
                    Log::info('Node.js event sent successfully', [
                        'endpoint' => $endpoint,
                        'attempt' => $attempt + 1,
                    ]);
                    return true;
                }

                Log::warning('Node.js service returned error', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'attempt' => $attempt + 1,
                ]);

            } catch (\Exception $e) {
                Log::error('Node.js service connection failed', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage(),
                    'attempt' => $attempt + 1,
                ]);
            }

            $attempt++;
            sleep($backoff);
            $backoff *= 2; // Exponential backoff
        }

        Log::error('Node.js event failed after max retries', [
            'endpoint' => $endpoint,
            'max_retries' => $this->maxRetries,
        ]);

        // Queue for later retry
        $this->queueForLaterRetry($endpoint, $data);

        return false;
    }

    /**
     * Generate JWT token for service authentication
     *
     * @return string
     */
    private function generateToken(): string
    {
        $payload = [
            'service' => 'laravel-app',
            'issued_at' => time(),
            'expires_at' => time() + 3600,
        ];

        return \JWT::encode($payload, config('services.jwt.secret'), 'HS256');
    }

    /**
     * Queue failed events for later processing
     *
     * @param string $endpoint
     * @param array $data
     */
    private function queueForLaterRetry(string $endpoint, array $data): void
    {
        \App\Jobs\RetryNodeJsEvent::dispatch($endpoint, $data)
            ->delay(now()->addMinutes(5));
    }

    /**
     * Check Node.js service health
     *
     * @return bool
     */
    public function checkHealth(): bool
    {
        try {
            $response = Http::timeout(5)
                ->get($this->baseUrl . '/health');

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
```

### Queue Job for Async Processing

```php
<?php

namespace App\Jobs;

use App\Services\NodeJsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queue job for retrying Node.js events
 */
class RetryNodeJsEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public string $endpoint,
        public array $data
    ) {}

    public function handle(NodeJsService $nodeJsService): void
    {
        $nodeJsService->sendWithRetry($this->endpoint, $this->data);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Node.js event job failed permanently', [
            'endpoint' => $this->endpoint,
            'data' => $this->data,
            'error' => $exception->getMessage(),
        ]);
        
        // Store in database for manual review
        // Notify administrators
    }
}
```

### Event Listener

```php
<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Jobs\SendTransactionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Listener that dispatches notification job to queue
 */
class SendTransactionNotificationListener implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(TransactionCompleted $event): void
    {
        // Dispatch to queue for async processing
        SendTransactionNotification::dispatch($event->transaction)
            ->onQueue($this->queue);
    }
}
```

### Queue Job for Notifications

```php
<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\NodeJsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Job for sending transaction notifications to Node.js service
 */
class SendTransactionNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Transaction $transaction
    ) {}

    public function handle(NodeJsService $nodeJsService): void
    {
        $nodeJsService->sendTransactionEvent($this->transaction);
    }
}
```

---

### Summary

This implementation provides:
- ✅ Async processing via Laravel queues
- ✅ Retry logic with exponential backoff
- ✅ Circuit breaker pattern
- ✅ Logging for failures
- ✅ Health check endpoint
- ✅ JWT authentication between services
- ✅ Event-driven architecture
