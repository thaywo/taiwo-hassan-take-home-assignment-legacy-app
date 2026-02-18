# Section 2: System Design & Architecture

## Task 2.1: Architecture Design Document

### Overview

This document outlines the modern architecture design for scaling the Laravel application to handle 10,000+ concurrent users, integrating with Node.js microservices, supporting multi-tenancy, and processing 1M+ transactions per day.

---

## 1. Scaling Strategy

### 1.1 Horizontal Scaling

```
                                    [Load Balancer]
                                           |
        +----------------+------------------+-------------------+
        |                |                  |                   |
   [App Server 1] [App Server 2]    [App Server 3]    [App Server N]
        |                |                  |                   |
        +----------------+------------------+-------------------+
                                           |
                                    [Session Store (Redis)]
```

**Implementation:**
- Deploy Laravel application across multiple application servers
- Use a load balancer (Nginx, HAProxy, or cloud-based like AWS ALB)
- Stateless application design using Redis for session storage
- Shared file storage (NFS, S3) for uploaded files

### 1.2 Caching Strategy

**Redis Cache Implementation:**

```php
// Cache configuration in config/cache.php
'redis' => [
    'client' => 'phpredis',
    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD'),
        'port' => env('REDIS_PORT', '6379'),
        'database' => 0,
    ],
    'cache' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD'),
        'port' => env('REDIS_PORT', '6379'),
        'database' => 1,
    ],
],
```

**Cache Strategy:**
- **Query Caching**: Cache frequently accessed data (user profiles, settings)
- **API Response Caching**: Cache paginated API responses
- **View Caching**: Compile and cache Blade templates
- **Queue Jobs**: Use Redis for job queue management

### 1.3 Database Scaling

```
+------------------+     +-------------------+
|  Primary DB     |<--->|  Read Replica 1   |
|  (Write Master) |     |  (Reads)           |
+------------------+     +-------------------+
        |
        | (Async Replication)
        v
+------------------+     +-------------------+
|  Read Replica 2  |     |  Read Replica N   |
|  (Reads)        |     |  (Reads)          |
+------------------+     +-------------------+
```

**Implementation:**
- Use MySQL with read replicas for read-heavy workloads
- Implement database connection pooling (ProxySQL)
- Use separate connections for read vs write operations
- Consider sharding for very large datasets (1M+ transactions/day)

### 1.4 Queue System

**Technology Choice: Redis Queue (Laravel Horizon)**

**Why Redis Queue:**
- High performance
- Native support in Laravel
- Built-in monitoring via Horizon
- Supports delayed jobs and priorities
- Horizontal scaling capability

```php
// config/queue.php
'connections' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => 'default',
        'retry_after' => 90,
        'block_for' => null,
    ],
    
    'high-priority' => [
        'driver' => 'redis',
        'connection' => 'default',
        'queue' => 'high',
        'retry_after' => 60,
    ],
],
```

---

## 2. Microservices Integration

### 2.1 Architecture Overview

```
+-------------------+         +---------------------+
|   Laravel App    |         |  Node.js Service   |
|   (Transaction   |-------->|  (Notifications &  |
|    Processing)   |   API   |   Analytics)       |
+-------------------+         +---------------------+
        |                              ^
        | Event/Queue                  |
        v                              |
+-------------------+                  |
|   Message Queue   |------------------+
|   (Redis/RabbitMQ)|
+-------------------+
```

### 2.2 Communication Patterns

**REST API for Synchronous Operations:**
- Health checks
- Transaction status queries
- User authentication

**Message Queue for Async Operations:**
- Transaction completed events
- Analytics aggregation
- Email notifications
- WebSocket updates

### 2.3 Service-to-Service Authentication

**JWT Token Implementation:**

```php
// Generating JWT token in Laravel
public function generateServiceToken(): string
{
    $payload = [
        'service' => 'notification-service',
        'issued_at' => time(),
        'expires_at' => time() + 3600,
    ];
    
    return JWT::encode($payload, config('services.jwt.secret'), 'HS256');
}

// Middleware for API authentication
public function handle($request, Closure $next)
{
    $token = $request->bearerToken();
    
    try {
        $decoded = JWT::decode($token, config('services.jwt.secret'), ['HS256']);
        
        // Verify service name
        if (!in_array($decoded->service, config('services.allowed_services'))) {
            return response()->json(['error' => 'Unauthorized service'], 401);
        }
        
        $request->attributes->set('service', $decoded);
        return $next($request);
        
    } catch (\Exception $e) {
        return response()->json(['error' => 'Invalid token'], 401);
    }
}
```

### 2.4 Error Handling & Retries

**Circuit Breaker Pattern:**

```php
class CircuitBreaker
{
    private int $failureThreshold = 5;
    private int $timeout = 60;
    
    public function call(callable $callback)
    {
        if ($this->isOpen()) {
            throw new CircuitOpenException('Circuit is open');
        }
        
        try {
            $result = $callback();
            $this->recordSuccess();
            return $result;
        } catch (\Exception $e) {
            $this->recordFailure();
            throw $e;
        }
    }
}
```

---

## 3. Multi-Tenancy Architecture

### 3.1 Database-per-Tenant Approach

```
+-------------+  +-------------+  +-------------+
| Tenant DB 1 |  | Tenant DB 2 |  | Tenant DB N |
| (company_a) |  | (company_b) |  | (company_n) |
+-------------+  +-------------+  +-------------+
       |               |               |
       +-------+-------+-------+-------+
               |
        [ Tenant Router]
        [Middleware]
```

**Implementation:**

```php
// Tenant Middleware
class TenantMiddleware
{
    public function handle($request, Closure $next)
    {
        $host = $request->getHost();
        $tenantId = $this->resolveTenantId($host);
        
        config(['app.tenant_id' => $tenantId]);
        TenantScope::setTenantId($tenantId);
        
        return $next($request);
    }
}

// Tenant Scope for Eloquent
class TenantScope extends Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('tenant_id', config('app.tenant_id'));
    }
}
```

### 3.2 Tenant Isolation

- Separate database schemas
- Row-level security
- API keys for each tenant
- Rate limiting per tenant

---

## 4. Tradeoffs Analysis

### 4.1 Monolith vs Microservices

| Factor | Monolith | Microservices |
|--------|----------|---------------|
| **Development Speed** | Faster initial development | Slower initial setup |
| **Deployment** | Simple, single deployment | Complex, multiple deployments |
| **Scaling** | Vertical or horizontal (whole app) | Independent scaling per service |
| **Technology** | Single stack | Polyglot (best tool per service) |
| **Debugging** | Easier (single codebase) | Complex (distributed tracing) |
| **Team Size** | Small teams | Large, independent teams |

**Recommendation for this use case:**
- Start with a **modular monolith** (separate namespaces, clear boundaries)
- Extract Node.js service for notifications first
- Gradually migrate to microservices as needed

### 4.2 Synchronous vs Asynchronous Processing

| Factor | Synchronous | Asynchronous |
|--------|-------------|--------------|
| **User Experience** | Immediate feedback | Delayed (eventual) |
| **Reliability** | If failed, user knows immediately | Requires retry logic |
| **Scalability** | Blocks resources | Frees up resources |
| **Complexity** | Simpler | Requires queue infrastructure |

**Recommendation:**
- Use **synchronous** for: User-facing confirmations, critical operations
- Use **asynchronous** for: Email sending, analytics, notifications, WebSocket updates

### 4.3 Eventual vs Strong Consistency

| Factor | Eventual Consistency | Strong Consistency |
|--------|--------------------|--------------------|
| **Performance** | Higher throughput | Lower throughput |
| **Availability** | More available | Less available during failures |
| **Complexity** | Requires conflict resolution | Simpler to reason about |
| **Use Case** | Analytics, caching | Financial transactions |

**Recommendation:**
- Use **strong consistency** for: Wallet balances, transaction status
- Use **eventual consistency** for: Analytics, notifications, history views

---

## 5. Implementation Roadmap

### Phase 1: Foundation (Week 1-2)
- [ ] Set up load balancer
- [ ] Configure Redis for caching and sessions
- [ ] Implement read replicas for database

### Phase 2: Reliability (Week 3-4)
- [ ] Set up queue system (Redis)
- [ ] Configure health checks
- [ ] Implement circuit breaker

### Phase 3: Scalability (Week 5-6)
- [ ] Deploy multiple app servers
- [ ] Configure auto-scaling
- [ ] Implement rate limiting

### Phase 4: Multi-tenancy (Week 7-8)
- [ ] Implement tenant middleware
- [ ] Create tenant isolation
- [ ] Add tenant-specific configurations

### Phase 5: Node.js Integration (Week 9-10)
- [ ] Create notification service
- [ ] Implement WebSocket connections
- [ ] Set up event publishing

---

## 6. Technology Stack

| Component | Technology | Reason |
|-----------|------------|--------|
| **Load Balancer** | Nginx | Industry standard, high performance |
| **Application** | Laravel 11 | Latest version, long-term support |
| **Cache** | Redis | In-memory, pub/sub support |
| **Queue** | Redis (Horizon) | Laravel native, monitoring |
| **Database** | MySQL 8.0 | ACID compliance, performance |
| **Search** | Elasticsearch | Full-text search, analytics |
| **Notifications** | Node.js + Socket.io | Real-time, WebSocket |
| **Monitoring** | Prometheus + Grafana | Metrics, alerting |
| **Logging** | ELK Stack | Centralized logging |

---

*This architecture is designed to scale from 10,000 to 100,000+ concurrent users with proper horizontal scaling.*
