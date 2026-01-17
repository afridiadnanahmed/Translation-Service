# Translation Management Service

A high-performance API-driven Translation Management Service built with Laravel 12. This service allows managing translations across multiple locales with tagging support, optimized for handling 100k+ records with <500ms response times.

## Features

- **CRUD Operations**: Full translation management (Create, Read, Update, Delete)
- **Multi-locale Support**: Manage translations in multiple languages
- **Tag-based Organization**: Categorize translations with tags (web, mobile, desktop, etc.)
- **Powerful Search**: Search by key, value, locale, or tag
- **Export Endpoint**: Export all translations for a locale with <500ms response time for 100k records
- **Redis Caching**: Automatic cache invalidation for optimal performance
- **Token Authentication**: Sanctum-based API authentication
- **Rate Limiting**: 60 requests per minute per user
- **CDN-ready Headers**: Cache-Control, ETag, Last-Modified headers
- **OpenAPI/Swagger Documentation**: Full API documentation
- **95%+ Test Coverage**: Comprehensive unit and feature tests
- **Docker Support**: Full containerization with PHP 8.2, MySQL 8.0, Redis, Nginx

## Requirements

- PHP 8.2+
- MySQL 8.0+
- Redis (optional, for caching)
- Composer

## Installation

### Option 1: Local Development

```bash
# Clone the repository
git clone https://github.com/afridiadnanahmed/translation-service
cd translation-service

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=your_db_username
DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Seed test user (optional)
php artisan db:seed

# Start the development server
php artisan serve
```

### Option 2: Docker

```bash
# Clone the repository
git clone https://github.com/afridiadnanahmed/translation-service
cd translation-service

# Start containers
docker compose up -d

# Install dependencies
docker compose exec app composer install

# Generate key and run migrations
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate

# Access the application at http://localhost:8080
```

## API Documentation

Interactive API documentation is available at:
- **Modern UI**: `/docs` (Recommended - dark theme, modern interface)
- **Swagger UI**: `/api/documentation` (Classic Swagger interface)

### Auto-Authentication (Modern UI)

The Modern UI (`/docs`) includes automatic token management:

1. **Login once** via `/auth/login` endpoint
2. **Token is automatically captured** and stored in browser
3. **All subsequent requests** automatically include the Bearer token
4. **Token persists** across page refreshes

No need to manually copy/paste tokens - just login and start testing!

## API Endpoints

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/login` | Login and get access token |
| POST | `/api/auth/logout` | Logout (revoke token) |
| GET | `/api/auth/user` | Get current authenticated user |

### Translations
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/translations` | List all translations (paginated) |
| POST | `/api/translations` | Create translation |
| GET | `/api/translations/{id}` | Get single translation |
| PUT | `/api/translations/{id}` | Update translation |
| DELETE | `/api/translations/{id}` | Delete translation |
| GET | `/api/translations/search` | Search translations |

### Locales
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/locales` | List all locales |
| POST | `/api/locales` | Create locale |
| GET | `/api/locales/{id}` | Get single locale |
| PUT | `/api/locales/{id}` | Update locale |
| DELETE | `/api/locales/{id}` | Delete locale |

### Tags
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/tags` | List all tags |
| POST | `/api/tags` | Create tag |
| GET | `/api/tags/{id}` | Get single tag |
| PUT | `/api/tags/{id}` | Update tag |
| DELETE | `/api/tags/{id}` | Delete tag |

### Export
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/export/{locale}` | Export translations for locale |
| GET | `/api/export/{locale}?tag=web` | Export filtered by tag |

## Test User Credentials

After running `php artisan db:seed`, a test user is created:

| Field | Value |
|-------|-------|
| Email | `test@example.com` |
| Password | `password` |

## Usage Examples

### Authentication

```bash
# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "test@example.com", "password": "password"}'

# Use the returned token in subsequent requests
export TOKEN="your-token-here"
```

### Create a Translation

```bash
curl -X POST http://localhost:8000/api/translations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "key": "welcome_message",
    "locale_id": 1,
    "value": "Welcome to our application!",
    "tags": [1, 2]
  }'
```

### Search Translations

```bash
curl -X GET "http://localhost:8000/api/translations/search?key=welcome&locale_code=en" \
  -H "Authorization: Bearer $TOKEN"
```

### Export Translations

```bash
curl -X GET http://localhost:8000/api/export/en \
  -H "Authorization: Bearer $TOKEN"

# With tag filter
curl -X GET "http://localhost:8000/api/export/en?tag=web" \
  -H "Authorization: Bearer $TOKEN"
```

## Seeding 100,000 Translations

For performance testing, you can seed the database with 100,000 translations:

```bash
php artisan translations:seed --count=100000
```

This will create:
- 10 locales (en, es, fr, de, it, pt, nl, pl, ru, zh)
- 8 tags (web, mobile, desktop, api, admin, frontend, backend, common)
- 100,000 translations with random tag assignments

## Running Tests

```bash
# Run all tests
php artisan test

# Run with coverage report
php artisan test --coverage

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

## Architecture

### Directory Structure

```
app/
├── Console/Commands/
│   └── SeedTranslationsCommand.php
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── ExportController.php
│   │   ├── LocaleController.php
│   │   ├── TagController.php
│   │   └── TranslationController.php
│   ├── Requests/
│   │   ├── SearchTranslationRequest.php
│   │   ├── StoreTranslationRequest.php
│   │   └── UpdateTranslationRequest.php
│   └── Resources/
│       ├── LocaleResource.php
│       ├── TranslationCollection.php
│       └── TranslationResource.php
├── Models/
│   ├── Locale.php
│   ├── Tag.php
│   └── Translation.php
├── Repositories/
│   ├── Contracts/
│   │   └── TranslationRepositoryInterface.php
│   └── TranslationRepository.php
└── Services/
    ├── ExportService.php
    └── TranslationService.php
```

### Design Patterns

- **Repository Pattern**: Separates data access from business logic
- **Service Layer**: Encapsulates business logic, keeps controllers thin
- **Form Requests**: Validation separated from controllers (SRP)
- **API Resources**: Consistent response formatting

### Performance Optimizations

- **Redis Caching**: Export results cached per locale
- **Eager Loading**: Prevents N+1 queries
- **Composite Indexes**: Optimized for common query patterns
- **Chunked Inserts**: Memory-efficient seeding
- **Query Optimization**: Only fetches needed columns

## Database Schema

### Locales
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| code | varchar(10) | Locale code (e.g., 'en', 'fr') |
| name | varchar(100) | Display name |
| is_active | boolean | Whether locale is active |

### Tags
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | varchar(100) | Tag name |

### Translations
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| key | varchar(255) | Translation key |
| locale_id | bigint | Foreign key to locales |
| value | text | Translation value |

### Translation_Tag (Pivot)
| Column | Type | Description |
|--------|------|-------------|
| translation_id | bigint | Foreign key to translations |
| tag_id | bigint | Foreign key to tags |

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| DB_CONNECTION | Database driver | mysql |
| DB_HOST | Database host | 127.0.0.1 |
| DB_PORT | Database port | 3306 |
| DB_DATABASE | Database name | translation |
| DB_USERNAME | Database user | root |
| DB_PASSWORD | Database password | - |
| CACHE_STORE | Cache driver | database |
| REDIS_HOST | Redis host | 127.0.0.1 |
| REDIS_PORT | Redis port | 6379 |

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
