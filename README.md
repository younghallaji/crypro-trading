# PGold - Cryptocurrency Trading REST API

A REST API for a cryptocurrency trading platform where users can buy and sell BTC, ETH, and USDT using Nigerian Naira (NGN).

## Tech Stack

- **Framework:** Laravel 11.x
- **PHP:** 8.2+
- **Database:** MySQL (SQLite for testing)
- **Authentication:** Laravel Sanctum (token-based)
- **API Documentation:** Scramble (auto-generated OpenAPI/Swagger)

## Setup Instructions

### Prerequisites

- PHP 8.2+ with extensions: `bcmath`, `pdo_mysql`, `sqlite3`
- Composer 2.x
- MySQL 8.0+

### Installation

```bash
# Clone the repository
git clone <repository-url>
cd pgold

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=pgold
# DB_USERNAME=root
# DB_PASSWORD=

# Run migrations
php artisan migrate

# Seed demo data (optional)
php artisan db:seed

# Start the development server
php artisan serve
```

### Demo Credentials (after seeding)

- **Email:** demo@pgold.com
- **Password:** password
- **Naira Balance:** NGN 1,000,000

## API Documentation

### Auto-Generated Swagger Docs

Visit `/docs/api` after starting the server to view interactive API documentation powered by Scramble.

### API Endpoints

All endpoints are prefixed with `/api/v1`.

#### Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/register` | No | Register a new user |
| POST | `/auth/login` | No | Login and receive token |
| POST | `/auth/logout` | Yes | Revoke current token |
| GET | `/auth/user` | Yes | Get authenticated user profile |

#### Wallet

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/wallet` | Yes | Get Naira wallet balance |
| POST | `/wallet/deposit` | Yes | Deposit Naira (simulated) |
| POST | `/wallet/withdraw` | Yes | Withdraw Naira (simulated) |

#### Crypto Wallets

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/crypto-wallets` | Yes | List all crypto wallet balances |
| GET | `/crypto-wallets/{currency}` | Yes | Get specific crypto wallet (BTC, ETH, USDT) |

#### Exchange Rates

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/rates` | No | Get all crypto rates with buy/sell effective rates |
| GET | `/rates/{currency}` | No | Get rate for specific cryptocurrency |

#### Trading

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/trades/buy` | Yes | Buy cryptocurrency with Naira |
| POST | `/trades/sell` | Yes | Sell cryptocurrency for Naira |
| GET | `/trades` | Yes | List trade history (paginated, filterable) |
| GET | `/trades/{reference}` | Yes | Get specific trade by reference |

#### Transaction History

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/transactions` | Yes | Naira transaction history (paginated, filterable) |
| GET | `/crypto-transactions` | Yes | Crypto transaction history (paginated, filterable) |

### Request/Response Examples

#### Register
```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John","email":"john@test.com","password":"SecureP@ss1","password_confirmation":"SecureP@ss1"}'
```
```json
{
  "data": {
    "user": {"id": 1, "name": "John", "email": "john@test.com", "phone": null, "created_at": "..."},
    "token": "1|abc123..."
  }
}
```

#### Deposit Naira
```bash
curl -X POST http://localhost:8000/api/v1/wallet/deposit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"amount": 500000}'
```

#### Buy Crypto
```bash
curl -X POST http://localhost:8000/api/v1/trades/buy \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"crypto_currency": "BTC", "amount": 0.001}'
```
```json
{
  "data": {
    "id": 1,
    "reference": "TRD-uuid...",
    "type": "buy",
    "crypto_currency": "BTC",
    "crypto_amount": "0.00100000",
    "rate": "97500000.0000",
    "naira_amount": "97500.0000",
    "fee_percentage": "1.50",
    "fee_amount": "1462.5000",
    "net_amount": "98962.5000",
    "status": "completed",
    "created_at": "..."
  }
}
```

#### Sell Crypto
```bash
curl -X POST http://localhost:8000/api/v1/trades/sell \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"crypto_currency": "BTC", "amount": 0.0005}'
```

#### List Trades (with filters)
```bash
curl "http://localhost:8000/api/v1/trades?type=buy&crypto_currency=BTC&per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Get Rates
```bash
curl http://localhost:8000/api/v1/rates
```
```json
{
  "data": [
    {
      "crypto": "BTC",
      "usd_price": "65000",
      "ngn_price": "97500000",
      "usd_ngn_rate": "1500.0000",
      "buy_rate": "98962500.0000",
      "sell_rate": "96037500.0000",
      "buy_fee_percentage": "1.5",
      "sell_fee_percentage": "1.5",
      "source": "coingecko",
      "fetched_at": "2026-02-19T10:00:00+00:00"
    }
  ]
}
```

## Design Decisions & Architecture

### Architecture Pattern

**Controller (thin) -> FormRequest (validation) -> Service (business logic) -> Model**

Controllers are thin and delegate to service classes. Form Requests handle validation. API Resources format responses. This separation makes the code testable and maintainable.

### Database Schema

8 tables with full audit trails:

- **wallets** - One Naira wallet per user
- **crypto_wallets** - One per crypto per user (BTC, ETH, USDT)
- **transactions** - Complete Naira ledger with balance snapshots
- **crypto_transactions** - Complete crypto ledger with balance snapshots
- **trades** - Buy/sell records with rate snapshots
- **platform_ledger_entries** - Fee revenue tracking
- **exchange_rates** - Cached rates for audit and fallback

### Concurrency Safety

All wallet balance mutations use `DB::transaction()` combined with `lockForUpdate()` (pessimistic locking) on the wallet row. This prevents race conditions where concurrent trades could read stale balances.

### Decimal Precision

- **Naira amounts:** `decimal(20,4)` - 4 decimal places
- **Crypto amounts:** `decimal(20,8)` - 8 decimal places (Bitcoin satoshi precision)
- All monetary arithmetic uses PHP's `bcmath` functions to avoid floating-point errors

### Enums

PHP 8.2 backed enums for type safety: `CryptoCurrency`, `TradeType`, `TransactionType`, `TradeStatus`, `CryptoTransactionType`, `LedgerEntryType`.

## Fee Structure

### Approach

- **Buy fee:** 1.5% on the Naira value of the trade
- **Sell fee:** 1.5% on the Naira value of the trade
- Fees are configurable via `config/trading.php` and environment variables (`TRADING_FEE_BUY`, `TRADING_FEE_SELL`)

### Calculation

**Buy:** User pays `(crypto_amount * ngn_rate) + fee`
- Example: Buy 0.001 BTC at NGN 97,500,000/BTC
- Gross: NGN 97,500
- Fee (1.5%): NGN 1,462.50
- Total debited: NGN 98,962.50

**Sell:** User receives `(crypto_amount * ngn_rate) - fee`
- Example: Sell 0.001 BTC at NGN 97,500,000/BTC
- Gross: NGN 97,500
- Fee (1.5%): NGN 1,462.50
- Net credited: NGN 96,037.50

### Minimum Amounts

- NGN 1,000 per trade
- BTC: 0.00001
- ETH: 0.001
- USDT: 1.0

### Revenue Tracking

Every fee is recorded in the `platform_ledger_entries` table with the associated trade reference, providing a complete audit trail of platform revenue.

## CoinGecko API Integration

### Endpoint Used

```
GET /api/v3/simple/price?ids=bitcoin,ethereum,tether&vs_currencies=usd,ngn
```

### 3-Layer Fallback Strategy

1. **Laravel Cache (60s TTL)** - First check. Limits API calls to at most 1 per minute.
2. **CoinGecko API** - If cache miss, fetch live rates. Uses HTTP retry (3 attempts, 500ms delay, 10s timeout).
3. **Database Fallback** - If API fails, use most recent `exchange_rates` record (max 10 minutes old). Rejects stale rates beyond threshold.

### Error Handling

- Rate-limited or failed CoinGecko requests fall back gracefully to cached/DB rates
- If all layers fail, returns HTTP 503 with `RATES_UNAVAILABLE` error code
- Exchange rates are persisted to the database on every successful API fetch for audit purposes

## Trade-offs Due to Time Constraints

1. **Simulated deposits/withdrawals** - No real payment gateway integration. Deposits and withdrawals are instant.
2. **No email verification** - Registration does not require email verification.
3. **No admin endpoints** - No admin dashboard for viewing platform revenue or managing users.
4. **Single rate source** - Only CoinGecko. In production, multiple rate sources would provide redundancy.
5. **No WebSocket/real-time rates** - Rates are fetched on demand with caching.
6. **No rate locking** - Rate can change between when user views it and when they submit a trade. In production, rates would be locked for a short window.
7. **No rate limiting on trade endpoints** - In production, rate limiting would prevent abuse.

## Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suites
php artisan test --filter=AuthTest
php artisan test --filter=WalletTest
php artisan test --filter=TradeTest
php artisan test --filter=RateTest
php artisan test --filter=FullFlowTest

# Run with verbose output
php artisan test --verbose
```

Tests use SQLite in-memory database (configured in `phpunit.xml`) and mock CoinGecko API responses using Laravel's `Http::fake()`.

### Test Coverage Summary

| Suite | Tests | Focus |
|-------|-------|-------|
| AuthTest | 10 | Registration, login, logout, profile, validation |
| WalletTest | 8 | Deposit, withdraw, balance tracking, validation |
| CryptoWalletTest | 3 | Listing, viewing crypto wallets |
| TransactionTest | 5 | History, pagination, filtering, isolation |
| RateTest | 5 | Rate fetching, effective rates, validation |
| FeeServiceTest | 6 | Fee calculations, percentages |
| ExchangeRateServiceTest | 5 | Cache, API, DB fallback, stale rejection |
| TradeTest | 15 | Buy/sell flows, fees, balances, validation, history |
| FullFlowTest | 1 | End-to-end: register -> deposit -> buy -> sell -> history |
| **Total** | **58+** | |

## Approximate Time Spent

~7 hours total across planning, implementation, testing, and documentation.
