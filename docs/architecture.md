# Architecture

How one request moves through the application, and which file owns each step.

## Layers

| Layer | Where | Owns |
| --- | --- | --- |
| Route | `routes/api.php` | The URL, the methods, the named throttle, the signed-in group |
| Middleware | `bootstrap/app.php`, `app/Http/Middleware` | Security headers, the token-version check |
| Authorization | `app/Policies`, `#[Authorize]` on the controller action | Who may do what, before the action runs |
| Form request | `app/Http/Requests` | Validation, and the typed parameters of a listing |
| Controller | `app/Http/Controllers/Api` | One service call, wrapped in `ApiResponse` |
| Service | `app/Services` | Queries, filters, files, transactions, cache, the failures no controller raises |
| Resource | `app/Http/Resources` | The shape of one record in the response |
| Cache | `app/Services/CatalogCache.php`, `app/Observers/CatalogCacheObserver.php` | Cached listings and shows, and their invalidation |
| Response | `app/Http/ApiResponse.php` | The envelope, and every exception mapped into it |

## The flow

1. **Route.** `routes/api.php` has two groups. The public group under `/auth` carries one named throttle per route (`auth-register`, `auth-login`, `auth-refresh`, `auth-forgot-password`, `auth-reset-password`). Everything else sits in `Route::middleware(['auth:api', 'token.valid', 'throttle:api'])`. The two resources are registered with `where(['category' => '[0-9]+'])` and `where(['product' => '[0-9]+'])`, so a non-numeric id is a 404 before any query runs, and the restore and force-delete routes use `withTrashed()` so a deleted record can still be found.

2. **Security headers.** `AddSecurityHeaders` is prepended to the `api` group in `bootstrap/app.php`, so it wraps every API response: `X-Content-Type-Options: nosniff` always, and `Strict-Transport-Security` when the request arrived over HTTPS. The same file registers the `token.valid` alias.

3. **Authentication.** `auth:api` is the `tymon/jwt-auth` guard. `EnsureTokenVersionIsValid` then reads the `ver` claim from the token payload and calls `assertTokenVersion()` on the user, so a token minted before a password change is refused even while its signature is still valid. A missing user, an unreadable payload or a stale version raises `AuthenticationException`, which the envelope renders as 401.

4. **Throttling.** `AppServiceProvider::configureRateLimiting()` registers the six named limiters; the numbers live in `config/catalog.php` under `rate_limits` and can be overridden from `.env`. `ThrottleRequests` answers 429 with `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining` and `X-RateLimit-Reset`. The login limiter caps the endpoint at 100 requests per account per hour and 30 per IP per minute, successful or not; the rest key by IP or, for the general API limit, by user id. Wrong passwords are counted separately, in `LoginRequest` (see the next step), so a successful login is never charged to that counter.

5. **Authorization.** Each controller action carries an `#[Authorize]` attribute naming a policy method and a model (`#[Authorize('create', Product::class)]`, `#[Authorize('update', 'product')]`). It runs before the action body, so a role that may not write gets 403 without the service being called. The policies are `CategoryPolicy` and `ProductPolicy`.

6. **Form request.** `app/Http/Requests` validates the body and, for listings, the query string. `LoginRequest` also counts failed logins: `ensureIsNotRateLimited()` runs before the credentials are checked, `recordFailure()` charges the counter on a 401, and `clearFailures()` empties it on a success. The counter is `RateLimiter` keyed by email and IP, five failures per minute, and it answers 429 with `Retry-After` through `ThrottleRequestsException`, which the envelope renders like any other 429, after writing a `Login throttled.` warning. `BaseListRequest` turns `search`, `sort_by`, `sort_dir`, `per_page` and `cursor` into `filters()`, `sortBy()`, `sortDirection()`, `perPage()` and `cursor()`; it also decodes the cursor and checks that its columns match the requested sort, answering 422 `The cursor does not match the requested sort.` when they do not. A validation failure is a `ValidationException`, rendered as 422 with `errors`.

7. **Controller.** Thin by design: no queries, no rules, no status-code decisions beyond the argument it passes to `ApiResponse`. It calls one service method and wraps the result. `ProductController` is the full example, `CategoryController` is its twin.

8. **Service.** `CategoryService`, `ProductService`, `AuthService` and `PasswordResetService` own the work: the query, the filters, the image file on disk, the transaction, the cache key, the log line. A service returns a plain array (a resource payload) or `null`, never a response. It raises the failures the controller does not: `abort_if($count > 0, 409, ...)` when a category still holds products, `abort_unless($model->trashed(), 422, ...)` when a restore or a force delete targets a record that is not deleted, and `ValidationException::withMessages()` for a name that is already taken.

9. **Resource.** `ProductResource`, `CategoryResource` and `UserResource` shape one record. Relations appear only when they were loaded (`whenLoaded('category')`), so a listing pays for its category join once, in the service, and not again per row.

10. **Cache.** `CatalogCache::remember()` wraps `Cache::flexible()` with a five minute fresh window and a fifteen minute stale window (both in `config/catalog.php`). The key is `catalog:v<version>:<entity>:<md5 of the parameters>`, so a listing, its filters, its sort and its cursor each get their own entry. `page()` builds the `data` plus `meta` shape from a cursor paginator and strips the host from the pagination URLs, which keeps a cached payload valid behind any host name. Values are passed through a JSON round trip before they are stored: `cache.serializable_classes` is false, so a cached object would come back as `__PHP_Incomplete_Class` and the cached response would stop matching a fresh one.

11. **Response.** `ApiResponse` writes the envelope: `success`, `message`, and `data`, `meta` or `errors` only when they carry something. Token responses add `Cache-Control: no-store, private` and `Pragma: no-cache`. `ApiResponse::fromException()` is registered once in `bootstrap/app.php` and is the only place an exception turns into a status code.

## The envelope

```json
{ "success": true, "message": "Products retrieved successfully.", "data": [], "meta": { "next_cursor": "..." } }
```

Failures keep `success: false` and add `errors` when validation failed.

| Raised by | Status | Message |
| --- | --- | --- |
| `ValidationException` | 422 | The validation summary, with `errors` per field |
| `AuthenticationException` | 401 | The exception message, or `Unauthenticated.`, with `WWW-Authenticate: Bearer` |
| `JWTException` | 401 | `Invalid or expired authentication token.`, with `WWW-Authenticate: Bearer error="invalid_token"` |
| `HttpException` 403 | 403 | `You are not authorized to perform this action.` |
| `HttpException` 404 | 404 | `Resource not found.` |
| `HttpException` 429 | 429 | `Too many requests. Please try again later.`, with `Retry-After` |
| any other `HttpException` | its own | Its own message (409 and 422 come from `abort_if` and `abort_unless` in the services) |
| anything else | 500 | `Server Error`, or the message, class, file, line and trace when `APP_DEBUG` is on |

Headers on the exception are copied onto the response, which is how `Retry-After` survives the 429.

## Tokens

- **Register** creates the user, fires `Registered` (the welcome mail is queued by `SendWelcomeEmail`) and returns a token.
- **Login** looks the email up once and makes exactly one bcrypt comparison: against the account's own hash when the address exists, and against a fixed cost-12 hash held in `AuthService` when it does not. Both paths therefore cost the same and answer the same 401. The fixed hash is generated for the cost in `BCRYPT_ROUNDS`, so it has to be regenerated if that value changes. No account lockout state is kept: five failures per email and IP in a minute answer 429, a success clears them, and the named limiter on the route is the abuse cap.
- **Refresh** reads the token in the `Authorization` header, which has to be under fourteen days old but not necessarily valid, issues a new one and stops the old one working.
- **Logout** revokes the current token. **Password change** rotates the password and with it the token version, so every other session is refused at the `token.valid` middleware.

## Cache invalidation

`CatalogCacheObserver` is attached to `Category` and `Product` and calls `invalidate()` on `saved`, `deleted`, `restored` and `forceDeleted`. Invalidation is one `Cache::increment('catalog:version')` deferred with `DB::afterCommit()`, so a write inside a transaction that rolls back does not throw the cache away, and a write does not have to find and delete individual entries. Old entries stay in Redis until their window ends and are never read again.

## Notes

- Every client gets the same 401. The framework would otherwise build a guest redirect to a route named `login` for a request that does not ask for JSON, and this API has no route by that name, so `bootstrap/app.php` calls `redirectGuestsTo(null)` and no redirect is built.
- A failed login writes `Failed login attempt.` with the email and IP, and a throttled one writes `Login throttled.` with the same two fields.
- The rate limiter and the cache both need Redis, which is why `Setup` in the README starts there.
