# Products & Category Management API

RESTful API built with Laravel 13 for products and categories, with two roles, signed tokens, full create, read, update and delete, product images and emails.

## Requirements

| Requirement | How it is met |
| --- | --- |
| Registration | `POST /api/auth/register`, hashed password, welcome email |
| Login and logout | `POST /api/auth/login`, `POST /api/auth/logout` revokes the token |
| Password reset | Emailed link, `POST /api/auth/reset-password`, older tokens die |
| Roles | Admin writes, user reads, checked by policies |
| Categories | Create, list, show, update (PUT or PATCH), delete, unique names |
| Products | Create, list, show, update (PUT or PATCH), delete, image, price, stock, category |
| Welcome email | Laravel Mail, queued after registration |
| Submission | Source code, `database/migrations`, Postman collection |

## API

Base URL `http://localhost:8000/api`. Every response uses one envelope:

```json
{ "success": true, "message": "Categories retrieved successfully.", "data": [], "meta": {} }
```

Failures keep `success: false` and add `errors` when validation failed. Status codes: 200, 201 on create, 401 when the token is missing or revoked, 403 for a role that may not write, 404, 409 when a category still holds products, 422 on validation, 429 when rate limited.

| Method | Endpoint | Who | What |
| --- | --- | --- | --- |
| POST | `/auth/register` | anyone | Create an account, welcome email, token |
| POST | `/auth/login` | anyone | Access token and expiry |
| POST | `/auth/refresh` | anyone holding a token in the header (valid or expired, up to 14 days old) | New access token from the current one in the `Authorization` header |
| POST | `/auth/forgot-password` | anyone | Reset link by email |
| POST | `/auth/reset-password` | anyone | New password from the emailed token |
| POST | `/auth/logout` | signed in | Revoke the current token |
| PATCH | `/user/password` | signed in | Change the password, other sessions end |
| GET | `/categories`, `/products` | signed in | List, filtered and sorted |
| GET | `/categories/{id}`, `/products/{id}` | signed in | One record |
| POST | `/categories`, `/products` | admin | Create |
| PUT, PATCH | `/categories/{id}`, `/products/{id}` | admin | Update, partial body allowed |
| DELETE | `/categories/{id}`, `/products/{id}` | admin | Soft delete |
| GET | `/categories/trashed`, `/products/trashed` | admin | Deleted records |
| POST | `/categories/{id}/restore`, `/products/{id}/restore` | admin | Restore a deleted record |
| DELETE | `/categories/{id}/force`, `/products/{id}/force` | admin | Permanent delete, 422 unless the record is deleted first |

Refresh reads the current access token from the `Authorization` header and answers with a new one. That token does not have to be valid, only less than fourteen days old. There is no separate refresh token, and the token that was used to refresh stops working as soon as the new one is issued.

| Endpoint | Limit |
| --- | --- |
| `POST` `/auth/login` | 5 failed attempts per email and IP per minute, then a 429 with `Retry-After`. A successful login clears the failure counter. Separately, the endpoint caps at 100 requests per account per hour and 30 per IP per minute, successful or not. |
| `POST` `/auth/forgot-password` | 1 request per email and IP every 60 seconds, 5 per email per hour, 20 per IP per hour. |
| `POST` `/auth/reset-password` | 10 requests per IP per hour. A wrong or expired token answers 422 and leaves the link as it is. No account gets locked. |
| `POST` `/auth/register` | 5 per IP per minute. |
| `POST` `/auth/refresh` | 15 per IP per minute. |
| the rest of the API | 60 per minute per user, or per IP when not signed in. |

Every limit is a named limiter defined once in `AppServiceProvider` and referenced by name from the routes. The numbers live in `config/catalog.php` and can be overridden from `.env`.

Listing parameters: `per_page` (1 to 100, default 15), `cursor` (the opaque `meta.next_cursor` of the previous page), `sort_by`, `sort_dir` (`asc` or `desc`). Categories accept `search`. Products accept `search`, `category_id`, `min_price`, `max_price` and `in_stock`. Trashed listings take `per_page`, `cursor` and the same sort parameters, and default to the most recently deleted first.

`GET /categories/{id}?include=products` adds up to 50 of the category's products.

## Beyond the requirements

- Soft deletes, trash view, restore and permanent delete.
- Image upload, replace and disk cleanup.
- Search, filters, sorting, pagination from the last record.
- Product count per category, category with its products.
- Refresh up to fourteen days, password change ends other sessions.
- Cached listings, cleared by any write.
- Seeded admin, user, categories and products.

## Security

- Bcrypt passwords, never returned.
- Login answers the same, in the same time, for an unknown email and a wrong password.
- Signed tokens, rejected on expiry, logout or password change.
- Role checks in policies, before the controller.
- Form request validation, rate limits per user, email and IP.
- Reset answers the same for unknown addresses, security headers on every response.

## Performance

- Cached listings: five minutes fresh, fifteen stale, cleared by any write.
- Related records loaded in the same query.
- Indexes match the filters and sort orders.
- Pagination cost stays flat, email is queued.

## Database design

- ERD: [PNG](docs/database/ERD/ProductsCategories-ERD.png), [draw.io](docs/database/ERD/ProductsCategories-ERD.drawio)
- Mapping in third normal form: [PNG](docs/database/Mapping/ProductsCategories-Relational-Mapping.png), [draw.io](docs/database/Mapping/ProductsCategories-Relational-Mapping.drawio)

## Setup

Redis must be running, and the phpredis extension (`ext-redis`) must be enabled: the listing cache and the rate limiter use it.

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan jwt:secret
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

Mail goes out over SMTP with a Gmail app password (placeholders in `.env.example`). It is queued on Redis and sent by a worker, so a registration or a password reset returns without waiting for SMTP. Listings are cached in Redis.

- Admin: `admin@example.com` / `Admin@1234`
- User: `user@example.com` / `User@1234`

## Postman

Endpoints are in `postman/products-categories-api.postman_collection.json`.
