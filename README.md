# Library Management API

A Laravel REST API for managing library categories and books. Authentication is handled with Laravel Sanctum bearer tokens. There is no frontend; all features are available through JSON API endpoints.

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database, then set its name and credentials in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=library_management_api
DB_USERNAME=root
DB_PASSWORD=
```

Run the migrations and seed the library data:

```bash
php artisan migrate --seed
php artisan serve
```

With XAMPP, the API base URL used by the supplied Postman environment is:

```text
http://localhost/library-management-api/public/api
```

If you use `php artisan serve`, change the Postman `base_url` variable to:

```text
http://127.0.0.1:8000/api
```

## Postman testing files

Import both files from the `postman` folder into Postman:

- `postman/Library-Management-API.postman_collection.json`
- `postman/Library-Management-API.postman_environment.json`

Select the **Library Management API - Local** environment, then run the requests in order:

1. Register or Login. The returned token is saved automatically to the `token` environment variable.
2. Get Profile.
3. Categories CRUD.
4. Books CRUD.
5. Search, category filter and pagination.
6. Logout.

Creating a category or book also saves its ID to `category_id` or `book_id`, so the following show, update and delete requests can use it directly.

## Authentication endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/api/register` | Register and receive a bearer token |
| POST | `/api/login` | Log in and receive a bearer token |
| GET | `/api/profile` | Get the authenticated user profile |
| POST | `/api/logout` | Revoke the current bearer token |

Register example:

```json
{
  "name": "Library User",
  "email": "library.user@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Send the returned token with protected requests:

```http
Authorization: Bearer YOUR_TOKEN
Accept: application/json
```

## Categories endpoints

All category endpoints require authentication.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/categories` | List categories with pagination |
| POST | `/api/categories` | Create a category |
| GET | `/api/categories/{id}` | Get a category and its books |
| PUT/PATCH | `/api/categories/{id}` | Update a category |
| DELETE | `/api/categories/{id}` | Delete an empty category |

Category fields:

```json
{
  "name": "Programming",
  "description": "Software development books."
}
```

A category that still contains books cannot be deleted and returns `422`.

## Books endpoints

All book endpoints require authentication.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/books` | List books with pagination |
| POST | `/api/books` | Create a book |
| GET | `/api/books/{id}` | Get one book |
| PUT/PATCH | `/api/books/{id}` | Update a book |
| DELETE | `/api/books/{id}` | Delete a book |

Book fields:

```json
{
  "title": "Clean Code",
  "author": "Robert C. Martin",
  "price": 450,
  "category_id": 1
}
```

### Search, filter and pagination

```http
GET /api/books?search=Clean
GET /api/books?category_id=1
GET /api/books?per_page=5&page=1
GET /api/books?search=Clean&category_id=1&per_page=5&page=1
```

`per_page` defaults to `10` and accepts values from `1` to `100`.

## Response format

Successful responses use a consistent structure:

```json
{
  "success": true,
  "message": "Books retrieved successfully.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 0
  },
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": null
  }
}
```

Validation errors return `422`, unauthenticated requests return `401`, and missing resources return `404`.

## Tests

```bash
php artisan test
```
