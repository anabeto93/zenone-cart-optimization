# ZenOne - Shopping Cart Optimization

A Laravel-based shopping cart optimization feature for B2B dental e-commerce. This system analyzes cart items and recommends alternatives based on price, delivery speed, stock availability, and product match quality.

## Overview

ZenOne replaces the traditional "Save With Us" price-only comparison with a smarter "Optimize" capability that considers multiple factors to provide meaningful recommendations to dental practices.

### Key Features

- **Multi-factor Optimization** - Weighs price, delivery time, stock status, and product match
- **Three Optimization Modes** - Best Value, Fastest Delivery, or Balanced
- **Smart Alternatives** - Finds same product from different distributors, same-brand alternatives, and similar items
- **Human-readable Explanations** - Clear reasons for each recommendation
- **RESTful API** - JSON API for integration with any frontend
- **Demo UI** - Visual interface to showcase the feature

## Requirements

- PHP 8.4+
- Laravel 12.x
- SQLite (default) or MySQL/PostgreSQL
- Node.js 18+ (for frontend assets)

## Installation

```bash
# Clone the repository
git clone <repository-url>
cd zenone

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations and seed sample data
php artisan migrate:fresh --seed

# Build frontend assets
npm run build

# Start the development server
php artisan serve
```

## Usage

### Demo UI

Visit `http://localhost:8000/demo` to interact with the optimization feature visually.

### API Endpoint

```
POST /api/v1/carts/{cart}/optimize
```

**Request Body:**
```json
{
    "mode": "balanced",
    "include_similar": true
}
```

**Modes:**
- `best_value` - Prioritizes cost savings (60% price weight)
- `fastest` - Prioritizes delivery speed (60% delivery weight)
- `balanced` - Equal consideration of all factors

**Response:**
```json
{
    "success": true,
    "message": "Found optimizations with potential savings of $26.50",
    "statusCode": 200,
    "data": {
        "summary": {
            "cart_id": 1,
            "mode": "balanced",
            "original_total": 187.50,
            "optimized_total": 161.00,
            "total_savings": 26.50,
            "savings_percentage": 14.13,
            "has_optimizations": true
        },
        "item_optimizations": [...]
    }
}
```

### CLI Command

```bash
# Optimize the first active cart
php artisan cart:optimize

# Specify a cart and mode
php artisan cart:optimize 1 --mode=best_value

# Exclude similar products
php artisan cart:optimize --no-similar

# Verbose output with all alternatives
php artisan cart:optimize -v
```

## Architecture

```
app/
├── Http/
│   ├── Controllers/Api/V1/
│   │   └── OptimizeCartController.php
│   └── Requests/
│       └── OptimizeCartRequest.php
├── Models/
│   ├── Product.php
│   ├── Distributor.php
│   ├── DistributorProduct.php
│   ├── ProductAlternative.php
│   ├── Customer.php
│   ├── Cart.php
│   └── CartItem.php
└── Services/CartOptimization/
    ├── CartOptimizationService.php
    ├── AlternativeResolver.php
    ├── ExplanationGenerator.php
    ├── DTOs/
    │   ├── OptimizationRequest.php
    │   ├── OptimizationResultData.php
    │   ├── ItemOptimization.php
    │   └── ScoredAlternative.php
    └── Scoring/
        ├── OptimizationMode.php
        ├── ScoringEngineInterface.php
        ├── WeightedScoringEngine.php
        └── Calculators/
            ├── PriceScoreCalculator.php
            ├── DeliveryScoreCalculator.php
            ├── StockScoreCalculator.php
            └── MatchScoreCalculator.php
```

## Scoring Algorithm

Each alternative is scored from 0-1 on four dimensions:

| Factor | Best Value | Fastest | Balanced |
|--------|-----------|---------|----------|
| Price | 60% | 15% | 35% |
| Delivery | 15% | 60% | 30% |
| Stock | 15% | 15% | 20% |
| Match | 10% | 10% | 15% |

**Score Calculations:**

- **Price**: Based on percentage difference from original (30%+ cheaper = 1.0)
- **Delivery**: Absolute scale (1-2 days = 1.0, 14+ days = 0.1)
- **Stock**: in_stock = 1.0, low_stock = 0.6, backordered = 0.2
- **Match**: exact = 1.0, same_product = 0.95, uses similarity_score for alternatives

## Testing

```bash
# Run all tests
php artisan test

# Run unit tests only
php artisan test tests/Unit

# Run feature tests only
php artisan test tests/Feature

# Run with coverage
php artisan test --coverage
```

**Test Coverage:**
- 90 unit tests for scoring calculators, engine, and DTOs
- 17 feature tests for API endpoints
- 107 total tests

## Sample Data

The seeder creates:
- 5 distributors (Brident Supply, DC Dental, DDS Dental Supplies, Dental City, Frontier Dental)
- 51 dental products across categories (composites, instruments, PPE, etc.)
- 148 distributor-product relationships with varied pricing
- 181 product alternatives (same-brand and similar items)
- 1 demo cart with 6 items

## API Response Format

All API responses follow this structure:

```json
{
    "success": true|false,
    "message": "Human-readable message",
    "statusCode": 200,
    "data": { ... }
}
```

Error responses include validation details:

```json
{
    "success": false,
    "message": "The given data was invalid.",
    "statusCode": 422,
    "data": {
        "mode": ["The mode must be one of: best_value, fastest, balanced."]
    }
}
```

## Development

```bash
# Run code formatter
vendor/bin/pint

# Watch frontend assets
npm run dev

# Clear caches
php artisan optimize:clear
```

## License

This project is licensed under the MIT License.

For more information, visit https://github.com/anabeto93/zenone.
