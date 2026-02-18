# Section 2.2: API Design Specification

## Transaction Processing API

### Base URL
```
https://api.example.com/v1
```

---

## 1. Transaction Endpoints

### 1.1 Create Transaction

**Endpoint:** `POST /transactions/process`

**Description:** Process a new payment transaction

**Request:**
```json
{
  "user_id": 123,
  "amount": 100.00
}
```

**Response (Success - 201):**
```json
{
  "success": true,
  "transaction_id": 456,
  "message": "Payment processed successfully",
  "data": {
    "id": 456,
    "user_id": 123,
    "amount": "100.00",
    "type": "payment",
    "status": "completed",
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

**Response (Error - 400):**
```json
{
  "error": "Insufficient balance",
  "code": "INSUFFICIENT_BALANCE"
}
```

**Response (Error - 404):**
```json
{
  "error": "User not found",
  "code": "USER_NOT_FOUND"
}
```

### 1.2 Get Transaction Status

**Endpoint:** `GET /transactions/{transactionId}`

**Description:** Get the status of a specific transaction

**Response (Success - 200):**
```json
{
  "data": {
    "id": 456,
    "user_id": 123,
    "amount": "100.00",
    "type": "payment",
    "status": "completed",
    "gateway_response": {
      "transaction_id": "txn_abc123",
      "timestamp": 1705315800
    },
    "created_at": "2024-01-15T10:30:00Z",
    "updated_at": "2024-01-15T10:30:05Z"
  }
}
```

### 1.3 List User Transactions

**Endpoint:** `GET /transactions/user/{userId}/transactions`

**Description:** Get all transactions for a user with pagination

**Query Parameters:**
| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| page | int | 1 | Page number |
| per_page | int | 15 | Items per page (max: 100) |
| status | string | all | Filter by status (pending, completed, failed, cancelled) |
| type | string | all | Filter by type (payment, refund) |
| sort_by | string | created_at | Sort field |
| sort_order | string | desc | Sort order (asc, desc) |

**Response (Success - 200):**
```json
{
  "data": [
    {
      "id": 456,
      "user_id": 123,
      "amount": "100.00",
      "type": "payment",
      "status": "completed",
      "created_at": "2024-01-15T10:30:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 150,
    "last_page": 10,
    "from": 1,
    "to": 15
  }
}
```

### 1.4 Cancel Transaction

**Endpoint:** `POST /transactions/{transactionId}/cancel`

**Description:** Cancel a pending transaction

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Transaction cancelled successfully"
}
```

**Response (Error - 400):**
```json
{
  "error": "Cannot cancel completed transaction",
  "code": "INVALID_OPERATION"
}
```

---

## 2. Integration API (Node.js Service)

### 2.1 Webhook Endpoint

**Endpoint:** `POST /webhooks/transaction`

**Description:** Receive transaction events from other services

**Headers:**
```
Content-Type: application/json
X-Service-Token: <service_token>
X-Event-Type: transaction.completed
X-Timestamp: 1705315800
X-Signature: sha256=<signature>
```

**Request:**
```json
{
  "event_type": "transaction.completed",
  "transaction_id": 456,
  "user_id": 123,
  "amount": "100.00",
  "status": "completed",
  "timestamp": "2024-01-15T10:30:00Z"
}
```

**Response (Success - 200):**
```json
{
  "received": true,
  "event_id": "evt_abc123"
}
```

### 2.2 Health Check Endpoint

**Endpoint:** `GET /health`

**Description:** Check API health status

**Response (Success - 200):**
```json
{
  "status": "healthy",
  "version": "1.0.0",
  "timestamp": "2024-01-15T10:30:00Z",
  "dependencies": {
    "database": "connected",
    "redis": "connected",
    "queue": "running"
  }
}
```

**Response (Degraded - 200):**
```json
{
  "status": "degraded",
  "version": "1.0.0",
  "timestamp": "2024-01-15T10:30:00Z",
  "dependencies": {
    "database": "connected",
    "redis": "disconnected",
    "queue": "running"
  }
}
```

---

## 3. Error Codes

| Code | HTTP Status | Description |
|------|-------------|-------------|
| VALIDATION_ERROR | 422 | Invalid request parameters |
| USER_NOT_FOUND | 404 | User does not exist |
| INSUFFICIENT_BALANCE | 400 | User has insufficient funds |
| TRANSACTION_NOT_FOUND | 404 | Transaction does not exist |
| INVALID_OPERATION | 400 | Operation not allowed (e.g., cancel completed) |
| PAYMENT_FAILED | 400 | Payment gateway rejected |
| RATE_LIMIT_EXCEEDED | 429 | Too many requests |
| SERVICE_UNAVAILABLE | 503 | Service temporarily unavailable |
| UNAUTHORIZED | 401 | Invalid or missing authentication |
| FORBIDDEN | 403 | Insufficient permissions |

---

## 4. Rate Limiting Strategy

**Default Limits:**
- Authenticated users: 100 requests/minute
- API keys: 1000 requests/minute
- Webhooks: 500 requests/minute

**Rate Limit Headers:**
```
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1705315860
```

**Response when exceeded (429):**
```json
{
  "error": "Rate limit exceeded",
  "retry_after": 60
}
```

---

## 5. API Versioning

- Version is included in the URL: `/v1/`
- Deprecated versions will be supported for 12 months
- Deprecation notices sent 3 months in advance

---

## 6. Authentication

### API Key Authentication
```
Authorization: Bearer <api_key>
```

### JWT Token (for service-to-service)
```
Authorization: Bearer <jwt_token>
```

---

## 7. Request/Response Format

All requests and responses use JSON format.

**Content-Type:** `application/json`

**Character Encoding:** UTF-8

**Date Format:** ISO 8601 (e.g., `2024-01-15T10:30:00Z`)

**Decimal Format:** String representation to preserve precision (e.g., `"100.00"`)
