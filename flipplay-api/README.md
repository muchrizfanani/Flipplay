# FlipPlay REST API

FlipPlay is a Laravel 12 REST API for managing anime and manga media and user collections. It uses Eloquent models, migrations, Form Requests, API Resources, and a many-to-many `media_user` pivot table.

## Requirements

- PHP 8.2 or newer
- Composer
- SQLite (the default local database) or MySQL

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

For the default SQLite setup, set `DB_CONNECTION=sqlite` in `.env`. To use MySQL instead, set `DB_CONNECTION=mysql` and fill in `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.

Run migrations and insert demo data:

```bash
php artisan migrate --seed
```

The seeder creates a `Demo User` and three fictional sample media records. Start the API with:

```bash
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`. The ready-to-import Postman collection is `FlipPlay.postman_collection.json`.

## Endpoints

All request and response bodies use JSON.

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/media` | List media; optional `?search=title` filter |
| POST | `/media` | Create media |
| GET | `/media/{media}` | Show media and users who collected it |
| PUT/PATCH | `/media/{media}` | Update media |
| DELETE | `/media/{media}` | Delete media |
| GET | `/users` | List users and their collections |
| GET | `/users/{user}` | Show a user and their collection |
| GET | `/users/{user}/collection` | List a user's collection |
| POST | `/users/{user}/collection` | Add media to a user's collection |
| DELETE | `/users/{user}/collection/{media}` | Remove media from a user's collection |

### Create media

`title` and `type` are required. Titles must be unique; `type` must be `anime` or `manga`.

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

### Add media to a collection

```json
{
  "media_id": 1
}
```

Adding the same media twice to one user's collection returns `409 Conflict`. Unknown users and unknown media IDs in route parameters return `404 Not Found`; invalid input, including a nonexistent `media_id` in the collection request body, returns `422 Unprocessable Entity`.

## Testing

Run the feature tests:

```bash
php artisan test
```

The tests cover media CRUD, title validation and uniqueness, title search, loaded user relationships, collection add/list/remove, duplicate collection conflicts, and invalid media IDs.

To inspect registered endpoints:

```bash
php artisan route:list --path=api
```
