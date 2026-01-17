# Translation Management Service - Implementation Plan

## Overview
Build an API-driven Translation Management Service for DigitalTolk assessment with focus on **performance**, **scalability**, and **clean code**.

**Database:** MySQL 8.0
**Features:** All plus points included (Docker, CDN, Swagger, >95% test coverage)

---

## Current Status
- [x] Laravel project created (composer dependencies need to be installed)
- [ ] Docker environment setup
- [ ] Database migrations and models
- [ ] Sanctum authentication
- [ ] Repositories and services
- [ ] Translation CRUD endpoints
- [ ] Search functionality
- [ ] Export endpoint with caching
- [ ] Seeder command for 100k records
- [ ] Rate limiting and CDN headers
- [ ] OpenAPI/Swagger documentation
- [ ] Unit and feature tests (>95% coverage)
- [ ] README with setup instructions

---

## Phase 1: Foundation

### 1.1 Complete Composer Install
```bash
composer install
```

### 1.2 Docker Setup
Create these files:
- `docker-compose.yml` - PHP 8.2+, MySQL 8.0, Redis, Nginx
- `Dockerfile`
- `docker/nginx/default.conf`
- `docker/php/php.ini`

### 1.3 Install Sanctum
```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

---

## Phase 2: Database Schema

### 2.1 Migrations to Create

**Table: `locales`**
```
- id (primary key)
- code (varchar, unique, indexed) - e.g., 'en', 'fr', 'es'
- name (varchar) - e.g., 'English', 'French'
- is_active (boolean, default true)
- timestamps
```

**Table: `tags`**
```
- id (primary key)
- name (varchar, unique, indexed) - e.g., 'mobile', 'desktop', 'web'
- timestamps
```

**Table: `translations`**
```
- id (primary key)
- key (varchar, indexed) - e.g., 'welcome_message'
- locale_id (foreign key, indexed)
- value (text) - the translated content
- timestamps

- Composite unique index: (key, locale_id)
- Index on: key, locale_id, updated_at
```

**Table: `translation_tag` (pivot)**
```
- translation_id (foreign key, indexed)
- tag_id (foreign key, indexed)
- Primary key: (translation_id, tag_id)
```

### 2.2 Models to Create
- `App\Models\Locale`
- `App\Models\Tag`
- `App\Models\Translation`

---

## Phase 3: Core API Architecture

### 3.1 Directory Structure
```
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── TranslationController.php
│   │   ├── LocaleController.php
│   │   ├── TagController.php
│   │   └── ExportController.php
│   ├── Requests/
│   │   ├── StoreTranslationRequest.php
│   │   ├── UpdateTranslationRequest.php
│   │   └── SearchTranslationRequest.php
│   └── Resources/
│       ├── TranslationResource.php
│       ├── TranslationCollection.php
│       └── LocaleResource.php
├── Services/
│   ├── TranslationService.php
│   └── ExportService.php
├── Repositories/
│   ├── Contracts/
│   │   └── TranslationRepositoryInterface.php
│   └── TranslationRepository.php
└── Console/Commands/
    └── SeedTranslationsCommand.php
```

### 3.2 API Endpoints

**Authentication**
```
POST   /api/auth/login          - Get token
POST   /api/auth/logout         - Revoke token
```

**Translations (Protected)**
```
GET    /api/translations              - List all (paginated)
POST   /api/translations              - Create translation
GET    /api/translations/{id}         - View single
PUT    /api/translations/{id}         - Update translation
DELETE /api/translations/{id}         - Delete translation
GET    /api/translations/search       - Search by tags/keys/content
```

**Export (Protected)**
```
GET    /api/export/{locale}           - Export all translations for locale
GET    /api/export/{locale}?tag=web   - Export filtered by tag
```

**Supporting Endpoints**
```
GET    /api/locales                   - List locales
POST   /api/locales                   - Create locale
GET    /api/tags                      - List tags
POST   /api/tags                      - Create tag
```

---

## Phase 4: Performance Optimization

### 4.1 Database Level
- Proper indexing (composite, full-text)
- Eager loading to prevent N+1 queries
- Query optimization with `select()` to fetch only needed columns
- Use `chunk()` for large dataset operations

### 4.2 Caching Strategy (Redis)
- Cache export results per locale
- Invalidate cache on translation update
- Use cache tags for granular invalidation

### 4.3 Export Endpoint (<500ms for 100k records)
```php
// Strategy: Chunked JSON streaming + caching
- Cache full export per locale
- Invalidate cache on any translation change for that locale
- Use cursor-based iteration for memory efficiency
- Stream JSON response for large datasets
```

---

## Phase 5: Seeder Command

### 5.1 Artisan Command
```bash
php artisan translations:seed --count=100000
```

### 5.2 Implementation
- Use `DB::table()->insert()` for bulk inserts
- Insert in batches of 1000 records
- Use `LazyCollection` for memory efficiency
- Disable model events during seeding

---

## Phase 6: Testing (>95% Coverage)

### 6.1 Unit Tests
- `TranslationServiceTest`
- `ExportServiceTest`
- `TranslationRepositoryTest`
- Model relationship tests

### 6.2 Feature Tests
- `TranslationApiTest` - CRUD operations
- `SearchApiTest` - Search functionality
- `ExportApiTest` - Export endpoint
- `AuthenticationTest` - Token auth

### 6.3 Performance Tests
- Test export endpoint < 500ms with 100k records
- Test CRUD operations < 200ms

---

## Phase 7: Documentation

### 7.1 OpenAPI/Swagger
- Use PHP annotations with `@OA\` tags
- Generate `openapi.json` specification
- Serve Swagger UI at `/api/documentation`

### 7.2 CDN Support Headers
- `Cache-Control` headers for export responses
- `ETag` for conditional requests
- `Last-Modified` header based on latest translation update

---

## Key Files to Create

```
translation-service/
├── docker-compose.yml
├── Dockerfile
├── docker/
│   ├── nginx/default.conf
│   └── php/php.ini
├── app/
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── TranslationController.php
│   │   ├── LocaleController.php
│   │   ├── TagController.php
│   │   └── ExportController.php
│   ├── Http/Requests/
│   │   ├── StoreTranslationRequest.php
│   │   ├── UpdateTranslationRequest.php
│   │   └── SearchTranslationRequest.php
│   ├── Http/Resources/
│   │   ├── TranslationResource.php
│   │   └── LocaleResource.php
│   ├── Models/
│   │   ├── Locale.php
│   │   ├── Tag.php
│   │   └── Translation.php
│   ├── Services/
│   │   ├── TranslationService.php
│   │   └── ExportService.php
│   ├── Repositories/
│   │   ├── Contracts/TranslationRepositoryInterface.php
│   │   └── TranslationRepository.php
│   └── Console/Commands/
│       └── SeedTranslationsCommand.php
├── database/
│   ├── migrations/
│   │   ├── create_locales_table.php
│   │   ├── create_tags_table.php
│   │   ├── create_translations_table.php
│   │   └── create_translation_tag_table.php
│   └── factories/
│       └── TranslationFactory.php
├── routes/
│   └── api.php
├── tests/
│   ├── Unit/
│   │   ├── TranslationServiceTest.php
│   │   └── ExportServiceTest.php
│   └── Feature/
│       ├── TranslationApiTest.php
│       ├── SearchApiTest.php
│       ├── ExportApiTest.php
│       └── AuthenticationTest.php
└── README.md
```

---

## Quick Start Commands

```bash
# 1. Install dependencies
composer install

# 2. Copy environment file
cp .env.example .env

# 3. Generate app key
php artisan key:generate

# 4. Start Docker (if using)
docker-compose up -d

# 5. Run migrations
php artisan migrate

# 6. Seed 100k translations
php artisan translations:seed --count=100000

# 7. Run tests
php artisan test --coverage
```

---

## Design Choices Summary

1. **Repository Pattern**: Separates data access from business logic
2. **Service Layer**: Encapsulates business logic, keeps controllers thin
3. **Redis Caching**: Essential for meeting <500ms export requirement
4. **Chunked Inserts**: Memory-efficient seeding of 100k+ records
5. **Composite Indexes**: Optimized for common query patterns
6. **Sanctum Auth**: Simple token-based auth without external dependencies
7. **Form Requests**: Validation separated from controllers (SRP)
8. **API Resources**: Consistent response formatting
