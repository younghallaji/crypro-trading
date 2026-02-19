# PGold - Cryptocurrency Trading REST API

A REST API for a cryptocurrency trading platform where users can buy and sell BTC, ETH, and USDT using Nigerian Naira (NGN).

## Tech Stack

- **Framework:** Laravel 11.x
- **PHP:** 8.2+
- **Database:** MySQL (SQLite for testing)
- **Authentication:** Laravel Sanctum (token-based)
- **Email Verification:** OTP-based (6-digit code via email)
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

# Configure mail in .env (use 'log' for development, 'smtp' for production)
# MAIL_MAILER=log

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
- **Email Verified:** Yes

## API Documentation

### Auto-Generated Swagger Docs

Visit `/docs/api` after starting the server to view interactive API documentation powered by Scramble. Bearer token authentication is configured in the OpenAPI spec.

### API Info Endpoints

| URL | Description |
|-----|-------------|
| `GET /` | Project info with documentation link |
| `GET /api` | API info with all available endpoint groups |
| `GET /api/v1` | Same as above |

### API Endpoints

All endpoints are prefixed with `/api/v1`.

#### Authentication & Verification

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| POST | `/auth/register` | No | - | Register a new user (sends OTP email) |
| POST | `/auth/login` | No | - | Login and receive token |
| POST | `/auth/logout` | Yes | No | Revoke current token |
| GET | `/auth/user` | Yes | No | Get authenticated user profile |
| POST | `/auth/email/verify` | Yes | No | Verify email with 6-digit OTP code |
| POST | `/auth/email/resend` | Yes | No | Resend verification OTP (60s cooldown) |

#### Wallet

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| GET | `/wallet` | Yes | No | Get Naira wallet balance |
| POST | `/wallet/deposit` | Yes | **Yes** | Deposit Naira (simulated) |
| POST | `/wallet/withdraw` | Yes | **Yes** | Withdraw Naira (simulated) |

#### Crypto Wallets

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| GET | `/crypto-wallets` | Yes | No | List all crypto wallet balances |
| GET | `/crypto-wallets/{currency}` | Yes | No | Get specific crypto wallet (BTC, ETH, USDT) |

#### Exchange Rates

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| GET | `/rates` | No | - | Get all crypto rates with buy/sell effective rates |
| GET | `/rates/{currency}` | No | - | Get rate for specific cryptocurrency |

#### Trading

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| POST | `/trades/buy` | Yes | **Yes** | Buy crypto by specifying Naira amount to spend |
| POST | `/trades/sell` | Yes | **Yes** | Sell crypto by specifying Naira amount to receive |
| GET | `/trades` | Yes | No | List trade history (paginated, filterable) |
| GET | `/trades/{reference}` | Yes | No | Get specific trade by reference |

#### Transaction History

| Method | Endpoint | Auth | Verified | Description |
|--------|----------|------|----------|-------------|
| GET | `/transactions` | Yes | No | Naira transaction history (paginated, filterable) |
| GET | `/crypto-transactions` | Yes | No | Crypto transaction history (paginated, filterable) |

> **Verified column:** "Yes" means the endpoint requires a verified email. "No" means any authenticated user can access it. Unverified users get a `403` with `EMAIL_NOT_VERIFIED` error code when attempting transactional endpoints.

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
    "user": {
      "id": 1,
      "name": "John",
      "email": "john@test.com",
      "phone": null,
      "email_verified_at": null,
      "created_at": "..."
    },
    "token": "1|abc123..."
  }
}
```
A 6-digit OTP verification code is sent to the user's email upon registration.

#### Verify Email
```bash
curl -X POST http://localhost:8000/api/v1/auth/email/verify \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"code": "123456"}'
```
```json
{
  "message": "Email verified successfully.",
  "data": {
    "id": 1,
    "name": "John",
    "email": "john@test.com",
    "phone": null,
    "email_verified_at": "2026-02-19T12:00:00.000000Z",
    "created_at": "..."
  }
}
```

#### Resend Verification OTP
```bash
curl -X POST http://localhost:8000/api/v1/auth/email/resend \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Deposit Naira
```bash
curl -X POST http://localhost:8000/api/v1/wallet/deposit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"amount": 500000}'
```

#### Buy Crypto (Naira-based input)

Users specify the **Naira amount** they want to spend. The system calculates the crypto amount they receive after fees.

```bash
curl -X POST http://localhost:8000/api/v1/trades/buy \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"crypto_currency": "BTC", "amount": 100000}'
```
```json
{
  "data": {
    "id": 1,
    "reference": "TRD-uuid...",
    "type": "buy",
    "crypto_currency": "BTC",
    "crypto_amount": "0.00101010",
    "rate": "97500000.0000",
    "naira_amount": "98522.1674",
    "fee_percentage": "1.50",
    "fee_amount": "1477.8326",
    "net_amount": "100000.0000",
    "status": "completed",
    "created_at": "..."
  }
}
```
In this example: the user spends NGN 100,000 total (`net_amount`). After the 1.5% fee, NGN 98,522.17 (`naira_amount`) goes toward buying BTC, resulting in ~0.00101 BTC at the current rate.

#### Sell Crypto (Naira-based input)

Users specify the **Naira amount** they want to receive. The system calculates the crypto amount to deduct (including fee).

```bash
curl -X POST http://localhost:8000/api/v1/trades/sell \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"crypto_currency": "BTC", "amount": 100000}'
```
```json
{
  "data": {
    "id": 2,
    "reference": "TRD-uuid...",
    "type": "sell",
    "crypto_currency": "BTC",
    "crypto_amount": "0.00104058",
    "rate": "97500000.0000",
    "naira_amount": "101522.8426",
    "fee_percentage": "1.50",
    "fee_amount": "1522.8426",
    "net_amount": "100000.0000",
    "status": "completed",
    "created_at": "..."
  }
}
```
In this example: the user receives NGN 100,000 (`net_amount`). The gross value is NGN 101,522.84 (`naira_amount`), with NGN 1,522.84 taken as fee. ~0.00104 BTC is deducted from the user's crypto wallet.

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

### Email Verification

- OTP-based: 6-digit code sent via email on registration
- OTP codes are hashed and stored in cache with 15-minute TTL
- 60-second cooldown between resend requests
- Mail delivery failures are handled gracefully (logged, don't block registration)
- Unverified users can log in and view data (profile, balances, rates, history)
- Transactional endpoints (deposit, withdraw, buy, sell) require a verified email (returns 403 `EMAIL_NOT_VERIFIED`)

### Naira-Based Trading

Users input **Naira amounts** when trading, not crypto amounts. This provides a better user experience since users think in their local currency.

- **Buy:** "I want to spend NGN X on BTC" → system calculates crypto received after fee
- **Sell:** "I want to receive NGN X from selling BTC" → system calculates crypto to deduct including fee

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

- **Buy fee:** 1.5% included in the Naira amount the user spends
- **Sell fee:** 1.5% deducted from the gross Naira value before crediting the user
- Fees are configurable via `config/trading.php` and environment variables (`TRADING_FEE_BUY`, `TRADING_FEE_SELL`)

### Calculation

**Buy:** User specifies total Naira to spend (fee-inclusive)
- Example: Spend NGN 100,000 on BTC at NGN 97,500,000/BTC
- Gross (before fee): NGN 100,000 / 1.015 = NGN 98,522.17
- Fee (1.5%): NGN 1,477.83
- BTC received: 98,522.17 / 97,500,000 = 0.00101048 BTC

**Sell:** User specifies Naira to receive (fee deducted from gross)
- Example: Receive NGN 100,000 from selling BTC at NGN 97,500,000/BTC
- Gross (before fee): NGN 100,000 / 0.985 = NGN 101,522.84
- Fee (1.5%): NGN 1,522.84
- BTC deducted: 101,522.84 / 97,500,000 = 0.00104126 BTC

### Minimum Amounts

- NGN 1,000 per trade (validated at request level)
- Resulting crypto amount must meet minimums: BTC 0.00001, ETH 0.001, USDT 1.0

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

## Rate Limiting

- Trade endpoints (`POST /trades/buy`, `POST /trades/sell`) are rate-limited to 10 requests per minute per user via the `throttle:trades` middleware.

## Reasonable Assumptions

1. **Naira-based trade input** - Users specify how much Naira they want to spend (buy) or receive (sell), rather than specifying a crypto amount. This is more intuitive for end users who think in their local currency. The system calculates the corresponding crypto amount after applying fees.
2. **Simulated deposits/withdrawals** - No real payment gateway integration. Deposits and withdrawals are instant, simulating a funded account for demonstration purposes.
3. **OTP via application mail** - Verification OTPs are sent using the configured Laravel mail driver (`log` in development). In production, this would be configured with an SMTP provider or transactional email service.

## Trade-offs Due to Time Constraints

1. **No admin endpoints** - No admin dashboard for viewing platform revenue or managing users.
2. **Single rate source** - Only CoinGecko. In production, multiple rate sources would provide redundancy.
3. **No WebSocket/real-time rates** - Rates are fetched on demand with caching.
4. **No rate locking** - Rate can change between when user views it and when they submit a trade. In production, rates would be locked for a short window.

## Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suites
php artisan test --filter=AuthTest
php artisan test --filter=WalletTest
php artisan test --filter=TradeTest
php artisan test --filter=RateTest
php artisan test --filter=EmailVerificationTest
php artisan test --filter=FullFlowTest

# Run with verbose output
php artisan test --verbose
```

Tests use SQLite in-memory database (configured in `phpunit.xml`) and mock CoinGecko API responses using Laravel's `Http::fake()`.

### Test Coverage Summary

| Suite | Tests | Focus |
|-------|-------|-------|
| AuthTest | 11 | Registration, login, logout, profile, OTP sent on register |
| EmailVerificationTest | 16 | OTP verify/resend, cooldown, access control for verified/unverified users |
| WalletTest | 8 | Deposit, withdraw, balance tracking, validation |
| CryptoWalletTest | 3 | Listing, viewing crypto wallets |
| TransactionTest | 5 | History, pagination, filtering, isolation |
| RateTest | 5 | Rate fetching, effective rates, validation |
| FeeServiceTest | 6 | Fee calculations, percentages |
| ExchangeRateServiceTest | 5 | Cache, API, DB fallback, stale rejection |
| TradeTest | 16 | Naira-based buy/sell, fees, balances, validation, history |
| FullFlowTest | 1 | End-to-end: register -> verify -> deposit -> buy -> sell -> history -> withdraw -> logout |
| **Total** | **78** | **312 assertions** |

## Approximate Time Spent

~6-7 hours total across planning, implementation, testing, and documentation.
