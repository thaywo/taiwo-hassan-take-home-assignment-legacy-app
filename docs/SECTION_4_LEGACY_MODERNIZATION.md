# Section 4: Legacy Modernization & Migration

## Task 4.1: Laravel Migration Strategy (5.5 to 10.x)

### Overview

This document outlines the migration strategy from Laravel 5.5 to Laravel 10.x while maintaining zero downtime.

---

### Version Upgrade Path

```
Laravel 5.5 → 5.6 → 5.7 → 5.8 → 6.x → 7.x → 8.x → 9.x → 10.x
```

**Recommended Approach:** Incremental upgrades through each version with testing at each step.

---

### Breaking Changes at Each Version

#### Laravel 5.5 → 5.6
- Changed `str_slug()` to `Str::slug()`
- Removed `assertDatabaseHas` in favor of `assertDatabaseMissing`
- Middleware options array changed

#### Laravel 5.6 → 5.7
- Changed `bootstrap/app.php` structure
- Renamed `verify` middleware to `verified`

#### Laravel 5.7 → 5.8
- Changed `npm` to `yarn` in Laravel Mix
- Changed `phpunit.xml` location

#### Laravel 5.8 → 6.x
- **LTS Release**
- Changed `app()` helper behavior
- Eloquent Builder changes
- Queue changes

#### Laravel 6.x → 7.x
- Removed `Str::random()` in favor of `Str::random()`
- Sanctum changes

#### Laravel 7.x → 8.x
- Major routing changes (namespace moved to routes)
- Factory classes moved to `database/factories`
- Jetstream introduction

#### Laravel 8.x → 9.x
- Symfony 6.x requirements
- Controller route changes
- Migration command changes

#### Laravel 9.x → 10.x
- PHPUnit 9 support
- Controller validation changes
- Deprecation of some facades

---

### Code Modernization Checklist

#### 1. Facades → Dependency Injection

**Before (Laravel 5.5):**
```php
$users = DB::table('users')->where('active', 1)->get();
```

**After (Laravel 10.x):**
```php
use Illuminate\Support\Facades\DB;

$users = DB::table('users')->where('active', 1)->get();
```

Or better, use Eloquent:
```php
$users = User::where('active', 1)->get();
```

#### 2. String Helpers

**Before:**
```php
$slug = str_slug('Hello World');
$limit = str_limit($text, 100);
```

**After:**
```php
use Illuminate\Support\Str;

$slug = Str::slug('Hello World');
$limit = Str::limit($text, 100);
```

#### 3. Array Helpers

**Before:**
```php
$first = array_first($array);
$plucked = array_pluck($array, 'name');
```

**After:**
```php
use Illuminate\Support\Arr;

$first = Arr::first($array);
$plucked = Arr::pluck($array, 'name');
```

#### 4. Route Model Binding

**Before:**
```php
Route::get('users/{user}', function (User $user) {
    return $user->name;
});
```

**After (explicit binding):**
```php
Route::get('users/{user}', function (User $user) {
    return $user->name;
})->bindingField('slug');
```

#### 5. Middleware

**Before:**
```php
Route::get('admin', ['middleware' => 'auth', function() {}]);
```

**After:**
```php
Route::middleware(['auth'])->group(function () {
    Route::get('admin', function() {});
});
```

---

### Database Migrations

#### Handling Column Type Changes

```php
// Safe migration for decimal precision
Schema::table('transactions', function (Blueprint $table) {
    $table->decimal('amount', 10, 2)->change();
});
```

#### Zero-Downtime Migration Strategy

1. **Add new columns first** (nullable)
2. **Update application code** to write to both old and new
3. **Migrate existing data** (background job)
4. **Switch application** to use new columns
5. **Remove old columns**

---

### Deployment Strategy

#### Blue-Green Deployment

```
[Load Balancer]
      |
  +----+----+
  |         |
[Green]   [Blue]
(Active)  (Standby)
```

1. Deploy new version to idle server
2. Run smoke tests
3. Switch traffic to new server
4. Keep old server as rollback
5. Decommission after verification

#### Feature Flags

```php
// config/features.php
return [
    'new_payment_flow' => env('FEATURE_NEW_PAYMENT_FLOW', false),
];

// Usage
if (feature('new_payment_flow')) {
    // New implementation
} else {
    // Legacy implementation
}
```

---

## Task 4.2: Code Modernization Example

### Original Legacy Code

```php
public function getUserTransactions($userId)
{
    $user = \App\User::find($userId);
    $transactions = \DB::table('transactions')
        ->where('user_id', $userId)
        ->where('status', 'completed')
        ->orderBy('created_at', 'desc')
        ->get();
    
    foreach ($transactions as $transaction) {
        $transaction->formatted_amount = number_format($transaction->amount, 2);
        $transaction->user_email = $user->email;
    }
    
    return $transactions;
}
```

### Modernized Implementation

#### Step 1: Create an API Resource

```php
// app/Http/Resources/TransactionResource.php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'formatted_amount' => number_format($this->amount, 2),
            'type' => $this->type,
            'status' => $this->status,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
```

#### Step 2: Use Query Scopes in Model

```php
// app/Models/Transaction.php
class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'type',
        'status',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
    ];

    /**
     * Scope for completed transactions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for user transactions
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
```

#### Step 3: Create Accessor

```php
// In Transaction Model
protected function formattedAmount(): Attribute
{
    return Attribute::make(
        get: fn ($value) => number_format($this->amount, 2)
    );
}
```

#### Step 4: Update Controller

```php
// app/Http/Controllers/TransactionController.php
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;

public function getUserTransactions(int $userId): JsonResponse
{
    $transactions = Transaction::forUser($userId)
        ->completed()
        ->latest()
        ->get();

    return response()->json([
        'data' => TransactionResource::collection($transactions),
    ]);
}
```

### Modernized Benefits

| Aspect | Before | After |
|--------|--------|-------|
| **Testability** | Hard to test | Easy to mock |
| **Type Safety** | No type hints | Full type hints |
| **Reusability** | Single method | Query scopes, Resources |
| **Performance** | Raw queries | Eloquent optimization |
| **Maintainability** | Scattered logic | Organized patterns |

---

## Migration Timeline

| Phase | Duration | Tasks |
|-------|----------|-------|
| Phase 1 | 1 week | Code audit, dependency updates |
| Phase 2 | 2 weeks | Upgrade to 6.x (LTS) |
| Phase 3 | 1 week | Test and fix issues |
| Phase 4 | 2 weeks | Upgrade to 8.x |
| Phase 5 | 1 week | Test and fix issues |
| Phase 6 | 1 week | Upgrade to 10.x |
| Phase 7 | 1 week | Final testing and deployment |

**Total: ~9 weeks**
