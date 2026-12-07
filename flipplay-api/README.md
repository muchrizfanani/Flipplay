# FlipPlay REST API

FlipPlay is a Laravel 12 REST API for managing anime and manga media and user collections. It uses Eloquent models, migrations, Form Requests, API Resources, and a many-to-many `media_user` pivot table.

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Create a MySQL database named `flipplay` before running migrations. For example, run this statement in MySQL or a database manager:

```sql
CREATE DATABASE flipplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

The `.env.example` file is preconfigured for local MySQL. Confirm that `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` match your MySQL installation. Keep your local `.env` credentials private; do not commit them.

Run migrations, insert demo data, and expose public uploads:

```bash
php artisan migrate --seed
php artisan storage:link
```

The seeder creates a `Demo User` and three fictional sample media records. Start the API with:

```bash
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`. The optional Postman collection is `FlipPlay.postman_collection.json`.
Set `APP_URL=http://127.0.0.1:8000` so poster URLs use the address served by Laravel. Set `CORS_ALLOWED_ORIGINS` to a comma-separated list of trusted frontend origins when the client uses another origin; the example allows common local development origins.

### Creator account

Public registration always creates a `user`; clients cannot grant themselves the `creator` role. For the manual Postman flow, create a creator candidate using the active Environment's `creator_email` and `password` values. Grant that account the creator role from the backend:

```bash
php artisan tinker
```

```php
App\Models\User::where('email', 'creator.manual@example.test')->firstOrFail()->update(['role' => 'creator']);
```

Log in again after changing the role, then use the returned Bearer token for Creator Studio requests. Do not assign the creator role from public request data.

## Endpoints

JSON is used except for poster upload, which uses `multipart/form-data`.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/register` | Create a user account and issue a JWT |
| POST | `/login` | Authenticate and issue a JWT |
| POST | `/logout` | Invalidate the current JWT (Bearer token required) |
| GET | `/me` | Get the authenticated user's profile (Bearer token required) |
| GET | `/media` | List media; optional `?search=title` filter |
| GET | `/media/{media}` | Show public media details and poster URL |
| GET/POST/PUT/PATCH/DELETE | `/creator/studio/media[/{media}]` | Creator-only media CRUD |
| POST | `/creator/studio/media/{media}/poster` | Creator-only poster upload |
| GET | `/users` | List users (creator role required) |
| GET | `/users/{user}` | Show the authenticated user's own profile |
| GET | `/users/{user}/collection` | List the authenticated user's own collection |
| POST | `/users/{user}/collection` | Add media to the authenticated user's collection |
| DELETE | `/users/{user}/collection/{media}` | Remove media from the authenticated user's collection |

All collection routes require a Bearer token and reject access to another user's profile or collection. The legacy write routes `/media` (POST/PUT/PATCH/DELETE) remain available to creators and use the same role restrictions.

### Create media in Creator Studio

`title` and `type` are required. Titles must be unique; `type` must be `anime` or `manga`.

Send `Authorization: Bearer <token>` with requests to protected endpoints.

```json
{
  "title": "Skybound Chronicles",
  "type": "anime",
  "genre": "Adventure",
  "rating": 8.7,
  "release_year": 2024,
  "total_episodes": 12,
  "studio": "Northstar Studio"
}
```

Manga records can also use `total_chapters` and `author`. `rating` must be between 0 and 10. Update requests accept only the fields being changed.

### Upload poster

Send a multipart field named `poster` to `POST /api/creator/studio/media/{media}/poster`. Accepted image formats are JPG/JPEG, PNG, and WebP; maximum size is 5 MB. The response includes `poster_url`. The file is stored on Laravel's public disk and can be retrieved through `public/storage`.

### Add media to a collection

```json
{
  "media_id": 1
}
```

Adding the same media twice to one user's collection returns `409 Conflict`. Unknown IDs in route parameters return `404 Not Found`; invalid input, including a nonexistent `media_id` in the collection request body, returns `422 Unprocessable Entity`. Missing/invalid JWTs return `401`; an authenticated user without the required role or attempting to access another user's collection receives `403`.

### Postman flow

Untuk pengujian rubrik dengan request yang dibuat dan dikirim satu per satu, ikuti [LANGKAH_TESTING_POSTMAN_MODUL_5.md](LANGKAH_TESTING_POSTMAN_MODUL_5.md). Panduan tersebut tidak memakai script atau import collection; token dan ID dimasukkan manual ke Authorization atau Postman Environment. `FlipPlay.postman_collection.json` tetap tersedia sebagai pilihan terpisah. Untuk pemetaan bobot, expected response, bukti presentasi, dan troubleshooting, lihat [PANDUAN_TESTING_DEMO_MODUL_5.md](PANDUAN_TESTING_DEMO_MODUL_5.md).

## Testing

Run the feature tests:

```bash
php artisan test
```

The tests cover JWT registration/login/logout/me, public and protected routes, role restrictions, Creator Studio CRUD, poster validation and storage, user collection ownership, title validation/search, duplicate collection conflicts, and invalid media IDs.

To inspect registered endpoints:

```bash
php artisan route:list --path=api
```
