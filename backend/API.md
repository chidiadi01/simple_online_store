# Online Store API Reference

> **Base URL:** `http://localhost:8000/api`  
> **Content-Type:** `application/json` for all request bodies and responses  
> **Response envelope:** Responses are plain JSON objects — no outer `data` wrapper. Each endpoint documents its own top-level keys.

---

## Table of Contents

1. [Authentication Mechanism](#1-authentication-mechanism)
2. [Error Format](#2-error-format)
3. [Auth Module](#3-auth-module)
4. [Account Module](#4-account-module)
5. [Products Module](#5-products-module)
6. [Categories Module](#6-categories-module)
7. [Cart Module](#7-cart-module)
8. [Orders Module](#8-orders-module)
9. [Payments Module](#9-payments-module)
10. [Admin Module](#10-admin-module)
11. [Payment Flow Walkthrough](#11-payment-flow-walkthrough)
12. [Known Issues](#12-known-issues)

---

## 1. Authentication Mechanism

The API uses **server-side sessions with an HTTP-only cookie**.

### How it works

1. On a successful `POST /auth/login`, `POST /auth/register`, or Google OAuth callback, the server creates a session row in the `sessions` table and sets an HTTP-only cookie named `store_sid` containing a 32-byte random token.
2. The raw token is never stored server-side — only its SHA-256 hash is kept in the database.
3. On every subsequent request, the server reads the cookie, hashes its value with SHA-256, and queries `sessions JOIN users` to look up the user. Sessions expire after 30 days (configurable).
4. All frontend AJAX calls must include `credentials: 'include'` (fetch) or `xhrFields: { withCredentials: true }` (jQuery) to send the cookie cross-origin.

### Cookie properties

| Property | Value |
|---|---|
| Name | `store_sid` |
| HttpOnly | Yes |
| Secure | Only in production (`APP_ENV=production`) |
| SameSite | `Lax` |
| Lifetime | 30 days (configurable via `SESSION_LIFETIME_DAYS`) |

### Account lockout

After **5 consecutive failed login attempts** the account is locked for **15 minutes**. Both values are configurable via `.env`.

### Roles and permissions

| Role | Capabilities |
|---|---|
| `user` | Default role. Can shop, manage own cart/orders/wishlist/addresses/profile. |
| `admin` | All user capabilities plus: manage products, categories, view all orders, update order statuses, view stats. |

---

## 2. Error Format

All errors return a JSON object with a single `error` key:

```json
{ "error": "Human-readable error message" }
```

| HTTP Status | Meaning |
|---|---|
| 400 | Validation error or bad request |
| 401 | Not authenticated (no valid session) |
| 403 | Authenticated but not authorised for this action |
| 404 | Resource not found |
| 405 | HTTP method not allowed for this path |
| 409 | Conflict (e.g. deleting a category that still has products) |
| 500 | Internal server error (message hidden in production) |

In non-production environments a `debug` key may be present alongside `error` with the exception message.

---

## 3. Auth Module

Base path: `/auth`

### Endpoint Summary

| Method | Path | Auth | Description |
|---|---|---|---|
| POST | `/auth/register` | None | Create a new user account |
| POST | `/auth/login` | None | Log in with email and password |
| POST | `/auth/logout` | Optional | Revoke the current session |
| GET | `/auth/me` | Required | Get the currently authenticated user |
| GET | `/auth/google` | None | Start Google OAuth flow |
| GET | `/auth/google/callback` | None | OAuth callback (handled by backend) |
| GET | `/auth/users` | Admin | List all users |
| GET | `/auth/users/{id}` | Admin or self | Get a specific user |
| PATCH | `/auth/users/{id}` | Admin | Update a user's role or status |

---

### POST /auth/register

Creates a new user account and immediately logs them in (sets session cookie).

**Request body:**

| Field | Type | Required | Notes |
|---|---|---|---|
| `email` | string | Yes | Must be a valid email, ≤255 chars, unique (case-insensitive) |
| `password` | string | Yes | 8–72 characters |
| `firstName` | string | Yes | ≤100 characters |
| `lastName` | string | Yes | ≤100 characters |
| `gender` | string | No | `"male"`, `"female"`, or `"other"` |

**Response 201:**

```json
{
  "user": {
    "id": "uuid",
    "email": "user@example.com",
    "emailVerified": false,
    "firstName": "Jane",
    "lastName": "Doe",
    "displayName": "Jane Doe",
    "avatarUrl": null,
    "gender": "female",
    "role": "user",
    "status": "active",
    "createdAt": "2026-11-29 10:00:00",
    "lastLoginAt": null
  }
}
```

---

### POST /auth/login

Authenticates a user with email and password.

**Request body:**

| Field | Type | Required |
|---|---|---|
| `email` | string | Yes |
| `password` | string | Yes |

**Response 200:** Same shape as register (user object).

**Error cases:**
- 401 — Invalid credentials
- 423 — Account locked (too many failed attempts); includes `locked_until` hint

---

### POST /auth/logout

Revokes the current session and clears the cookie.

**Response 200:**
```json
{ "ok": true }
```

---

### GET /auth/me

Returns the full profile of the currently authenticated user, including linked OAuth providers.

**Auth:** Required

**Response 200:**

```json
{
  "user": {
    "id": "uuid",
    "email": "user@example.com",
    "emailVerified": false,
    "firstName": "Jane",
    "lastName": "Doe",
    "displayName": "Jane Doe",
    "avatarUrl": null,
    "gender": "female",
    "role": "user",
    "status": "active",
    "createdAt": "2026-11-29 10:00:00",
    "lastLoginAt": "2026-11-29 11:00:00",
    "hasPassword": true,
    "providers": [
      { "provider": "google", "provider_email": "jane@gmail.com", "created_at": "2026-11-01 09:00:00" }
    ]
  }
}
```

---

### GET /auth/google

Redirects the browser to Google's OAuth consent page. Not an API endpoint — link to it directly.

**Side effects:** Sets a one-time `google_oauth_state` cookie for CSRF protection.

---

### GET /auth/google/callback

Handles the OAuth redirect from Google. Not called by the frontend directly.

**Behaviour:** Exchanges the Google authorisation code for an ID token, finds or creates the user, links the Google identity, creates a session, then **HTTP-redirects the browser** to `FRONTEND_URL/`.

**Error redirects:**
- `FRONTEND_URL/login?error=google_cancelled`
- `FRONTEND_URL/login?error=google_failed`
- `FRONTEND_URL/login?error=account_inactive`

---

### GET /auth/users

Lists all users. Requires `users.list` permission (admin role).

**Query parameters:**

| Param | Type | Default | Notes |
|---|---|---|---|
| `limit` | integer | 25 | 1–100 |
| `offset` | integer | 0 | |
| `role` | string | — | Filter by `user` or `admin` |
| `status` | string | — | Filter by `active`, `suspended`, or `deleted` |
| `q` | string | — | Search email and display_name |

**Response 200:**
```json
{ "users": [...], "total": 42, "limit": 25, "offset": 0 }
```

---

### GET /auth/users/{id}

**Auth:** Any authenticated user may fetch their own record. Fetching other users requires the `users.view` permission.

**Response 200:** `{ "user": { ...UserPublic fields... } }`

---

### PATCH /auth/users/{id}

Update a user's role or status. Requires `users.update` permission. An admin cannot change their own role or status.

**Request body:**

| Field | Type | Notes |
|---|---|---|
| `role` | string | `"user"` or `"admin"` |
| `status` | string | `"active"` or `"suspended"` |

Suspending a user immediately revokes all their active sessions.

**Response 200:** `{ "user": { ...updated UserPublic... } }`

---

## 4. Account Module

Base paths: `/account`, `/addresses`, `/wishlist`

All endpoints require authentication.

### PATCH /account/profile

Update the current user's profile fields.

**Request body (all fields optional):**

| Field | Type |
|---|---|
| `firstName` | string (≤100) |
| `lastName` | string (≤100) |
| `displayName` | string (≤200) |
| `avatarUrl` | string (URL) |
| `gender` | `"male"` \| `"female"` \| `"other"` |

**Response 200:** `{ "user": { ...UserPublic... } }`

---

### GET /addresses

**Response 200:**
```json
{
  "addresses": [
    {
      "id": "uuid",
      "user_id": "uuid",
      "label": "Home",
      "name": "Jane Doe",
      "line1": "123 Main St",
      "line2": "Apt 4",
      "city": "Lagos",
      "state": "Lagos State",
      "postal_code": "100001",
      "country": "Nigeria",
      "is_default": 1,
      "created_at": "2026-11-01 09:00:00",
      "updated_at": "2026-11-01 09:00:00"
    }
  ]
}
```

Sorted: default address first, then by `created_at DESC`.

---

### POST /addresses

**Request body:**

| Field | Type | Required |
|---|---|---|
| `line1` | string | Yes |
| `city` | string | Yes |
| `country` | string | Yes |
| `label` | string | No |
| `name` | string | No |
| `line2` | string | No |
| `state` | string | No |
| `postalCode` | string | No |
| `isDefault` | boolean | No |

**Response 201:** `{ "address": { ...all address fields... } }`

If `isDefault: true`, all other addresses for this user have `is_default` cleared.

---

### PATCH /addresses/{id}

Same optional fields as POST. **Response 200:** `{ "address": { ...updated fields... } }`

---

### DELETE /addresses/{id}

**Response 200:** `{ "ok": true }`

---

### GET /wishlist

**Response 200:**
```json
{
  "wishlist": [
    {
      "id": "uuid",
      "created_at": "2026-11-01 09:00:00",
      "product_id": "uuid",
      "name": "Product Name",
      "slug": "product-name",
      "description": "...",
      "price": 150000,
      "stock": 10,
      "active": 1
    }
  ]
}
```

---

### POST /wishlist

**Request body:** `{ "productId": "uuid" }`

**Response 201:** `{ "ok": true }`  
**Response 200 (already in wishlist):** `{ "ok": true, "already": true }`

---

### DELETE /wishlist/{productId}

**Response 200:** `{ "ok": true }`

---

## 5. Products Module

Base path: `/products`

### GET /products (public)

**Query parameters:**

| Param | Type | Default | Notes |
|---|---|---|---|
| `q` | string | — | Search product name and description |
| `category` | UUID | — | Filter by category ID |
| `min_price` | integer | — | Minimum price in kobo/cents |
| `max_price` | integer | — | Maximum price in kobo/cents |
| `sort` | string | `created_at` | `name`, `price`, or `created_at` |
| `dir` | string | `DESC` | `ASC` or `DESC` |
| `page` | integer | 1 | |
| `limit` | integer | 25 | 1–100 |

Only returns products where `active = 1`.

**Response 200:**
```json
{
  "products": [
    {
      "id": "uuid",
      "category_id": "uuid",
      "name": "Product Name",
      "slug": "product-name",
      "description": "Description text",
      "price": 150000,
      "stock": 50,
      "active": 1,
      "created_at": "2026-11-01 09:00:00",
      "updated_at": "2026-11-01 09:00:00"
    }
  ],
  "total": 120,
  "page": 1,
  "limit": 25,
  "pages": 5
}
```

> **Note:** `price` is stored as an integer in the smallest currency unit (kobo for NGN, cents for USD). Divide by 100 to get the decimal amount.

---

### GET /products/{id} (public)

**Response 200:**
```json
{
  "product": { ...product fields... },
  "images": [
    {
      "id": "uuid",
      "product_id": "uuid",
      "url": "https://example.com/image.jpg",
      "alt_text": "Product front view",
      "sort_order": 0,
      "created_at": "2026-11-01 09:00:00"
    }
  ]
}
```

---

### POST /products (admin: products.create)

**Request body:**

| Field | Type | Required |
|---|---|---|
| `name` | string | Yes |
| `slug` | string | Yes | Must be unique |
| `categoryId` | UUID | No |
| `description` | string | No |
| `price` | integer | Yes | In kobo/cents |
| `stock` | integer | No | Default 0 |

**Response 201:** `{ "product": { ...all fields... } }`

---

### PATCH /products/{id} (admin: products.update)

All fields optional. Note: use `category_id` (not `categoryId`) in the request body for PATCH.

**Response 200:** `{ "product": { ...updated fields... } }`

---

### DELETE /products/{id} (admin: products.delete)

**Response 200:** `{ "ok": true }`

---

### POST /products/{id}/images (admin: products.update)

Add an image to a product.

**Request body:**

| Field | Type | Required |
|---|---|---|
| `url` | string | Yes |
| `altText` | string | No |
| `sortOrder` | integer | No |

**Response 201:** `{ "ok": true }`

---

### GET /products/{id}/reviews (public)

**Query parameters:** `limit` (default 25, max 100), `offset`

**Response 200:**
```json
{
  "product_id": "uuid",
  "reviews": [
    {
      "id": "uuid",
      "product_id": "uuid",
      "user_id": "uuid",
      "rating": 5,
      "title": "Great product!",
      "body": "Really happy with this purchase.",
      "created_at": "2026-11-01 09:00:00",
      "updated_at": "2026-11-01 09:00:00",
      "user_name": null,
      "user_email": "jane@example.com"
    }
  ],
  "total": 10,
  "limit": 25,
  "offset": 0
}
```

> **Known bug:** `user_name` is always `null` due to a column name mismatch in the query (see §12).

---

### POST /products/{id}/reviews (auth required)

One review per user per product (enforced by unique index).

**Request body:**

| Field | Type | Required | Notes |
|---|---|---|---|
| `rating` | integer | Yes | 1–5 |
| `title` | string | No | ≤200 characters |
| `body` | string | No | ≤2000 characters |

**Response 201:** `{ "ok": true }`

---

## 6. Categories Module

Base path: `/categories`

### GET /categories (public)

Returns all categories as a nested tree.

**Query parameters:**

| Param | Notes |
|---|---|
| `personalized=1` | Reorder for the logged-in user based on gender match and view history |
| `view=1` | Record all categories as viewed for the logged-in user |

**Response 200:**
```json
{
  "categories": [
    {
      "id": "uuid",
      "name": "Electronics",
      "slug": "electronics",
      "description": null,
      "parent_id": null,
      "gender": "unisex",
      "sort_order": 0,
      "created_at": "2026-11-01 09:00:00",
      "updated_at": "2026-11-01 09:00:00",
      "children": [
        { "id": "uuid", "name": "Phones", "children": [] }
      ]
    }
  ]
}
```

---

### GET /categories/{id}/products (public)

**Query parameters:** `limit` (default 25, max 100), `offset`

**Response 200:**
```json
{ "category_id": "uuid", "products": [...], "total": 50, "limit": 25, "offset": 0 }
```

Only returns active products.

---

### POST /categories/{id}/view (auth required)

Records that the current user viewed this category (used for personalisation scoring).

**Response 200:** `{ "ok": true }`

---

### POST /categories (admin: categories.manage)

**Request body:**

| Field | Type | Required |
|---|---|---|
| `name` | string | Yes |
| `slug` | string | Yes | Must be unique |
| `parentId` | UUID | No |
| `sortOrder` | integer | No |

**Response 201:** `{ "category": { ...all fields... } }`

---

### PATCH /categories/{id} (admin: categories.manage)

All fields optional. **Response 200:** `{ "category": { ...fields... } }`

---

### DELETE /categories/{id} (admin: categories.manage)

**Response 200:** `{ "ok": true }`  
**Response 409:** `{ "error": "Category has products" }` — delete or reassign all products first.

---

## 7. Cart Module

Base path: `/cart`

All endpoints require authentication. Guest carts are not supported.

### GET /cart

**Response 200:**
```json
{
  "items": [
    {
      "id": "uuid",
      "quantity": 2,
      "created_at": "...",
      "updated_at": "...",
      "product_id": "uuid",
      "name": "Product Name",
      "slug": "product-name",
      "description": "...",
      "price": 150000,
      "stock": 50,
      "active": 1,
      "line_total": 300000
    }
  ],
  "total": 300000,
  "count": 2
}
```

---

### POST /cart/items

Add a product to the cart. If already in cart, increments quantity.

**Request body:**

| Field | Type | Required | Notes |
|---|---|---|---|
| `productId` | UUID | Yes | |
| `quantity` | integer | No | Default 1 |

**Response 201:** `{ "ok": true, "created": true }`  
**Response 200 (updated existing):** `{ "ok": true, "updated": true }`

Errors: 404 if product not found/inactive, 400 if insufficient stock.

---

### PATCH /cart/items/{id}

Update quantity of a specific cart item.

**Request body:** `{ "quantity": 3 }` (integer ≥ 1)

**Response 200:** `{ "ok": true }`

---

### DELETE /cart/items/{id}

Remove a specific item. **Response 200:** `{ "ok": true }`

---

### DELETE /cart

Clear all items in the cart. **Response 200:** `{ "ok": true }`

---

## 8. Orders Module

Base paths: `/checkout`, `/orders`

All endpoints require authentication.

### POST /checkout

Creates an order from the current cart contents.

**Request body:** None. Uses the current user's cart.

**Behaviour (runs in a transaction):**
1. Validates cart is not empty and all items have sufficient stock
2. Creates an `orders` row (status: `pending`)
3. Creates `order_items` rows (snapshots product name and price at time of purchase)
4. Decrements product stock for each item
5. Clears the cart

**Response 201:**
```json
{ "orderId": "uuid", "total": 450000 }
```

Errors: 400 if cart is empty or stock is insufficient.

---

### GET /orders

**Query parameters:** `limit` (default 25, max 100), `offset`

**Response 200:**
```json
{ "orders": [...], "total": 5, "limit": 25, "offset": 0 }
```

Returns only the current user's orders.

---

### GET /orders/{id}

**Auth:** Users can view their own orders only. Admins can view any order.

**Response 200:**
```json
{
  "order": {
    "id": "uuid",
    "user_id": "uuid",
    "status": "pending",
    "total": 450000,
    "currency": "USD",
    "address_id": null,
    "created_at": "2026-11-29 10:00:00",
    "updated_at": "2026-11-29 10:00:00"
  },
  "items": [
    {
      "id": "uuid",
      "order_id": "uuid",
      "product_id": "uuid",
      "name": "Product Name (snapshot)",
      "price": 150000,
      "quantity": 3,
      "created_at": "2026-11-29 10:00:00"
    }
  ]
}
```

---

### POST /orders/{id}/cancel

Cancel a pending order and restore product stock.

**Constraints:** Order must have status `pending`. Must be the order owner (or admin).

**Response 200:** `{ "ok": true }`

---

## 9. Payments Module

Base path: `/payments`

### POST /payments/initiate (auth required)

Initialise a Paystack transaction for a pending order.

**Request body:**

| Field | Type | Required | Notes |
|---|---|---|---|
| `orderId` | UUID | Yes | Must be a pending order owned by the current user |
| `returnUrl` | string | No | URL Paystack redirects to after payment; falls back to `HTTP_REFERER` |

Idempotent: if a pending payment already exists for this order it is returned without creating a new Paystack transaction.

**Response 201:**
```json
{
  "payment": {
    "id": "uuid",
    "order_id": "uuid",
    "user_id": "uuid",
    "provider": "paystack",
    "provider_ref": "pay_ref_xxx",
    "access_code": "acc_xxx",
    "amount": 450000,
    "currency": "NGN",
    "return_url": "http://localhost:5173/payment-return.html",
    "status": "pending",
    "created_at": "..."
  },
  "authorizationUrl": "https://checkout.paystack.com/...",
  "accessCode": "acc_xxx"
}
```

Redirect the browser to `authorizationUrl` to send the user to Paystack's hosted checkout.

---

### GET /payments/verify/{paymentId}

Verify a payment's status by checking against Paystack.

**Auth:** Required. The payment must belong to the current user.

`paymentId` is the **internal payment `id`** (UUID), not the Paystack reference.

**Response 200:**
```json
{
  "payment": { ...all payment fields... },
  "gatewayResponse": { ...raw Paystack transaction data... }
}
```

---

### GET /payments/callback (public — Paystack browser redirect)

This endpoint is called by Paystack after a payment attempt. **Do not call it directly.**

**Query parameters:** `?reference=...` or `?trxref=...` (provided by Paystack)

**Behaviour:** Verifies the transaction with Paystack server-side, updates the payment and order status in the database, then HTTP-redirects the browser to:
- `{returnUrl}?payment=succeeded&ref={paymentId}` on success
- `{returnUrl}?payment=failed&ref={paymentId}` on failure
- `{FRONTEND_URL}/payment-return.html?payment=failed` if the payment record cannot be found

---

### POST /payments/{orderId}/share-link (auth required)

Generate a shareable payment link for a pending order. Anyone with the link can pay without logging in.

`{orderId}` is the order UUID.

**Request body:**

| Field | Type | Required |
|---|---|---|
| `returnUrl` | string | No |

Idempotent: reuses an existing pending payment and regenerates the share token if called again.

**Response 201/200:**
```json
{
  "paymentId": "uuid",
  "shareToken": "token_string",
  "shareUrl": "http://localhost:5173/pay.html?token=token_string",
  "amount": 450000,
  "currency": "NGN",
  "created": true
}
```

---

### GET /payments/shared/{token} (public — no auth required)

Retrieve payment details for a shared payment link.

**Response 200:**
```json
{
  "paymentId": "uuid",
  "orderId": "uuid",
  "amount": 450000,
  "currency": "NGN",
  "authorizationUrl": "https://checkout.paystack.com/...",
  "accessCode": "acc_xxx",
  "returnUrl": "http://localhost:5173/payment-return.html"
}
```

---

### POST /payments/webhook (public — Paystack server-to-server)

Paystack calls this endpoint asynchronously to report payment events. **Do not call it from the frontend.**

**Security:** Requires the `x-paystack-signature` header (HMAC-SHA512 of the raw body keyed by `PAYSTACK_SECRET_KEY`).

**Supported events:** `charge.success`, `charge.failed`

**Response 200:** `{ "ok": true }` or `{ "ok": true, "already": true }` if already processed.

---

## 10. Admin Module

Base path: `/admin`

All endpoints require the `admin` role. Specific permissions are noted per endpoint.

### GET /admin/stats (admin.stats)

**Response 200:**
```json
{
  "orders": [
    { "status": "pending", "cnt": 12, "total": 5400000 },
    { "status": "paid",    "cnt": 8,  "total": 3200000 }
  ],
  "low_stock": 3,
  "total_products": 45
}
```

`low_stock` is the count of active products with `stock ≤ 5`. `total` in the orders array is the sum of `orders.total` for that status (in kobo).

---

### GET /admin/orders (admin.orders)

**Query parameters:**

| Param | Notes |
|---|---|
| `status` | Filter: `pending`, `paid`, `shipped`, `delivered`, `cancelled`, `refunded` |
| `limit` | 1–100, default 25 |
| `offset` | |

**Response 200:** `{ "orders": [...], "total", "limit", "offset" }`

---

### PATCH /admin/orders/{id} (admin.orders)

**Request body:** `{ "status": "shipped" }`

Valid statuses: `pending`, `paid`, `shipped`, `delivered`, `cancelled`, `refunded`

Setting status to `cancelled` or `refunded` **restores product stock** for all order items.

**Response 200:** `{ "order": { ...all order fields... } }`

---

### POST /admin/orders/{id}/refund (payments.refund)

Mark a `paid` order as refunded.

**Constraints:** Order must have status `paid`.

**Response 200:** `{ "ok": true }`

**Important:** This creates a local accounting record only. No actual refund is initiated via Paystack's API. Initiate the Paystack refund manually via the Paystack Dashboard.

---

### PATCH /admin/products/{id}/stock (admin.stock)

Quick stock update without changing other product fields.

**Request body:** `{ "stock": 100 }` (integer ≥ 0)

**Response 200:** `{ "product": { "id": "uuid", "name": "...", "stock": 100 } }`

---

## 11. Payment Flow Walkthrough

### Standard payment flow

```
User (Browser)          Frontend JS           Backend API           Paystack
      |                      |                     |                    |
      |-- clicks "Checkout"->|                     |                    |
      |                      |-- POST /checkout -->|                    |
      |                      |<-- { orderId } -----|                    |
      |                      |                     |                    |
      |                      |-- POST /payments/initiate { orderId } -->|
      |                      |   (backend calls Paystack internally)    |
      |                      |<-- { authorizationUrl } ----------------|
      |                      |                     |                    |
      |<-- redirect to authorizationUrl (browser leaves your site) ---->|
      |                      |                     |                    |
      |-- (pays on Paystack) --------------------------------------------->|
      |                      |                     |<-- redirect to /api/payments/callback?reference=...
      |                      |                     |- verify with Paystack
      |                      |                     |- update payment/order status
      |                      |                     |-- redirect browser to returnUrl?payment=succeeded&ref=paymentId
      |<-- lands on payment-return.html?payment=succeeded&ref=paymentId |
      |                      |-- GET /payments/verify/{paymentId} ----->|
      |                      |<-- { payment, gatewayResponse } ---------|
      |<-- success screen ----|                     |                    |
```

### Steps in code

1. `POST /checkout` → `{ orderId, total }` — creates the order, clears the cart
2. `POST /payments/initiate { orderId, returnUrl: "http://localhost:5173/payment-return.html" }` → `{ authorizationUrl }`
3. `window.location.href = authorizationUrl` — browser goes to Paystack
4. Paystack redirects to `GET /api/payments/callback?reference=...`
5. Backend redirects browser to `payment-return.html?payment=succeeded&ref=PAYMENT_UUID`
6. Frontend reads URL params, calls `GET /payments/verify/PAYMENT_UUID` to confirm, displays result

---

### Shared payment link flow

1. Authenticated user: `POST /payments/{orderId}/share-link { returnUrl }` → `{ shareUrl, amount, currency }`
2. User copies `shareUrl` and sends it to someone else
3. That person opens `pay.html?token=...`
4. Frontend: `GET /payments/shared/{token}` → `{ authorizationUrl, amount, currency }`
5. Person clicks "Pay Now" → `window.location.href = authorizationUrl`
6. Same Paystack + callback flow as standard payment

---

## 12. Known Issues

### 1. ReviewList `user_name` is always null

**Endpoint:** `GET /products/{id}/reviews`

**Cause:** The SQL query does `SELECT u.name AS user_name` but the `users` table column is `display_name`, not `name`. The JOIN succeeds but `user_name` is always `NULL`.

**Workaround:** Display `user_email` as the reviewer identity instead, or fall back to `'Anonymous'` when both are null.

---

### 2. Currency mismatch between Checkout and Payments

**Endpoint:** `POST /checkout` creates orders with `currency = 'USD'` (hardcoded).

**But:** `POST /payments/initiate` sends `currency = PAYSTACK_CURRENCY` (default `'NGN'`) to Paystack.

**Impact:** The `currency` field on the order row is misleading. Actual payment processing is in NGN (or whatever `PAYSTACK_CURRENCY` is set to). The `total` amount on orders is in the same integer-cents/kobo scale regardless.

---

### 3. Refund endpoint is a local accounting placeholder

**Endpoint:** `POST /admin/orders/{id}/refund`

**Behaviour:** Sets order status to `refunded`, restores stock, and inserts a payment row with `provider='stripe'` and negative amount. It does **not** make any API call to Paystack or Stripe to actually issue a refund.

**Action required:** After calling this endpoint, manually initiate the refund via the Paystack Dashboard using the transaction reference stored in the `payments` table.

---

### 4. No email verification flow

The `users` table has an `email_verified` column but there is no endpoint to send a verification email or confirm a token. All users are created with `email_verified = 0`.

---

### 5. No password reset flow

There is no "forgot password" or "reset password" endpoint. Users who forget their password can only log in via Google OAuth if they have linked a Google account.
