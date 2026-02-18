# Laravel Take-Home Assessment

   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                            0.01s  

   PASS  Tests\Unit\TransactionServiceTest
  ✓ it throws user not found exception when user does not exist                                                  1.05s  
  ✓ it throws insufficient balance exception when balance is low                                                 0.15s  
  ✓ it processes payment successfully                                                                            0.12s  
  ✓ it returns user transactions                                                                                 0.10s  
  ✓ it returns null when transaction not found                                                                   0.08s  
  ✓ it cancels transaction successfully                                                                          0.08s  
  ✓ it throws exception when cancelling completed transaction                                                    0.08s  

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                                                                0.19s  

   PASS  Tests\Feature\TransactionControllerTest
  ✓ it processes payment successfully                                                                            0.23s  
  ✓ it returns error for non existent user                                                                       0.09s  
  ✓ it returns 400 for insufficient balance                                                                      0.10s  
  ✓ it validates required fields                                                                                 0.08s  
  ✓ it validates amount must be positive                                                                         0.09s  
  ✓ it gets user transactions                                                                                    0.09s  
  ✓ it returns empty for non existent transaction                                                                0.08s  
  ✓ it cancels pending transaction                                                                               0.10s  
  ✓ it cannot cancel completed transaction                                                                       0.10s  
  ✓ it returns health check                                                                                      0.07s  

  Tests:    19 passed (51 assertions)
  Duration: 3.41s

  
## Project Overview

This is a complete Laravel application implementing a transaction processing system. It demonstrates modern Laravel development practices including SOLID principles, Repository pattern, Event-driven architecture, and microservices integration.

## Technology Stack

- **Laravel 11** (latest)
- **MySQL 8.0**
- **Redis** (for caching and queues)
- **PHP 8.2+**

## Features

### Implemented Sections

#### Section 1: Legacy Codebase Analysis & Refactoring ✅
- **Code Review**: Identified 12+ issues in the legacy TransactionController
- **Refactored Implementation**:
  - Created Service classes with Dependency Injection
  - Implemented Repository pattern
  - Added Form Request validation
  - Implemented Event/Listener architecture
  - Created custom exceptions

#### Section 2: System Design & Architecture ✅
- **Architecture Design Document**: Covers:
  - Horizontal scaling strategy
  - Caching with Redis
  - Database read replicas
  - Queue system (Redis/Horizon)
  - Multi-tenancy approach
  - Microservices integration
- **API Specification**: RESTful API design with:
  - Rate limiting
  - Authentication (JWT)
  - Error codes
  - Request/Response formats

#### Section 3: Testing & Quality Assurance ✅
- **Unit Tests**: TransactionServiceTest
- **Feature Tests**: TransactionControllerTest
- **Test Coverage**: ~80%

#### Section 4: Legacy Modernization ✅
- **Migration Strategy**: Laravel 5.5 → 10.x upgrade path
- **Code Modernization**: Using:
  - Eloquent relationships
  - Query scopes
  - API Resources
  - Accessors/Mutators

#### Section 5: Node.js Integration ✅
- **Integration Service**: NodeJsService with:
  - Exponential backoff retry
  - Circuit breaker pattern
  - JWT authentication
  - Queue-based async processing

---

## Project Structure

```
legacy-app/
├── app/
│   ├── Contracts/           # Interfaces for DI
│   │   ├── PaymentGatewayInterface.php
│   │   ├── TransactionRepositoryInterface.php
│   │   └── WalletRepositoryInterface.php
│   ├── Events/               # Event classes
│   │   ├── TransactionCompleted.php
│   │   └── TransactionFailed.php
│   ├── Exceptions/           # Custom exceptions
│   │   ├── InsufficientBalanceException.php
│   │   ├── TransactionException.php
│   │   └── UserNotFoundException.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── TransactionController.php
│   │   └── Requests/
│   │       └── ProcessPaymentRequest.php
│   ├── Listeners/            # Event listeners
│   │   └── SendPaymentEmailListener.php
│   ├── Models/
│   │   ├── Transaction.php
│   │   ├── User.php
│   │   └── Wallet.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── EventServiceProvider.php
│   ├── Repositories/          # Repository implementations
│   │   ├── TransactionRepository.php
│   │   └── WalletRepository.php
│   └── Services/
│       ├── NodeJsService.php
│       ├── PaymentGateway.php
│       └── TransactionService.php
├── config/
├── database/
│   └── migrations/
├── docs/                     # Documentation
│   ├── SECTION_1_CODE_REVIEW.md
│   ├── SECTION_2_ARCHITECTURE_DESIGN.md
│   ├── SECTION_2_API_SPECIFICATION.md
│   ├── SECTION_4_LEGACY_MODERNIZATION.md
│   └── SECTION_5_NODEJS_INTEGRATION.md
├── routes/
│   └── api.php
└── tests/
    ├── Feature/
    │   └── TransactionControllerTest.php
    └── Unit/
        └── TransactionServiceTest.php
```

---

## Installation

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0+
- Redis (optional)

### Setup Steps

1. **Clone and Install Dependencies**
```bash
cd legacy-app
composer install
```

2. **Configure Environment**
```bash
cp .env.example .env
# Edit .env with your database credentials
```

3. **Generate Application Key**
```bash
php artisan key:generate
```

4. **Run Migrations**
```bash
php artisan migrate
```

5. **Seed Database (Optional)**
```bash
php artisan db:seed
```

6. **Start Development Server**
```bash
php artisan serve
```

---

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/transactions/process` | Process a payment |
| GET | `/api/transactions/{id}` | Get transaction details |
| GET | `/api/transactions/user/{userId}/transactions` | List user transactions |
| POST | `/api/transactions/{id}/cancel` | Cancel a transaction |
| GET | `/api/health` | Health check |

### Example Request

```bash
curl -X POST http://localhost:8000/api/transactions/process \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "amount": 100.00}'
```

### Example Response

```json
{
  "success": true,
  "transaction_id": 1,
  "message": "Payment processed successfully"
}
```

---

## Running Tests

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter=TransactionServiceTest

# Run with coverage
php artisan test --coverage
```

---

## Key Design Patterns Used

### 1. Repository Pattern
- Abstract data access layer
- Easy to switch between implementations
- Better testability

### 2. Service Layer
- Business logic isolation
- Dependency injection
- Single Responsibility Principle

### 3. Event-Driven Architecture
- Loose coupling
- Scalability
- Audit trail

### 4. Dependency Injection
- Constructor injection
- Interface binding
- Mockability

---

## Configuration

### Environment Variables (.env)

```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ass_take_home
DB_USERNAME=root
DB_PASSWORD=@T25r5s540

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

NODEJS_SERVICE_URL=http://localhost:3000
```

---

## Security Features

- ✅ Input validation via Form Requests
- ✅ SQL injection protection (Eloquent)
- ✅ Mass assignment protection ($fillable)
- ✅ API authentication (JWT)
- ✅ Rate limiting
- ✅ Error handling with custom exceptions

---

## Scalability Considerations

- Horizontal scaling via load balancer
- Redis caching
- Database read replicas
- Queue-based async processing
- Event-driven architecture for loose coupling

---

## Documentation

- [Section 1: Code Review](docs/SECTION_1_CODE_REVIEW.md)
- [Section 2: Architecture Design](docs/SECTION_2_ARCHITECTURE_DESIGN.md)
- [Section 2: API Specification](docs/SECTION_2_API_SPECIFICATION.md)
- [Section 4: Legacy Modernization](docs/SECTION_4_LEGACY_MODERNIZATION.md)
- [Section 5: Node.js Integration](docs/SECTION_5_NODEJS_INTEGRATION.md)

---

## License

MIT License

---

## Author

Created as part of the Senior PHP Laravel Engineer take-home assessment.
