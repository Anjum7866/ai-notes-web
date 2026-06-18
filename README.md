# AI Notes Management System

Simple Laravel app for managing notes with CRUD APIs, AI-powered semantic search, AI-generated summaries, and a lightweight frontend.

## Features

- Notes CRUD API with validation and JSON responses
- Pagination on note listing
- AI summary endpoint at `POST /api/notes/{id}/summary`
- Semantic search endpoint at `GET /api/notes/search?query=...`
- Browser frontend for creating, listing, searching, deleting, and summarizing notes

## Setup

1. Copy `.env.example` to `.env` and set your MySQL credentials.
2. Run `composer install` and `npm install`.
3. Generate an app key with `php artisan key:generate`.
4. Run the migrations with `php artisan migrate`.
5. Start the app with `php artisan serve` and `npm run dev`.

## Environment Variables

```env
OPENAI_API_KEY=
OPENAI_BASE_URL=https://api.openai.com/v1
OPENAI_CHAT_MODEL=gpt-4o-mini
OPENAI_EMBEDDING_MODEL=text-embedding-3-small
OPENAI_TEMPERATURE=0.2
```

## API Documentation

Base path: `/api`

Swagger UI: `/api/documentation`

Regenerate docs after controller changes:

```bash
php artisan l5-swagger:generate
```

### Notes CRUD

- `GET /api/notes?page=1&limit=10`
- `POST /api/notes`
- `GET /api/notes/{id}`
- `PUT /api/notes/{id}`
- `DELETE /api/notes/{id}`

Example body:

```json
{
  "title": "Project plan",
  "content": "Build an AI-powered notes app."
}
```

### Semantic Search

- `GET /api/notes/search?query=meeting&page=1&limit=10`

### Summary

- `POST /api/notes/{id}/summary`

## Database Schema

`notes`

- `id`
- `title`
- `content`
- `summary`
- `embedding`
- `created_at`
- `updated_at`

## AI Tools Used

- Copilot for scaffolding the backend, UI, and documentation.

## AI Usage Explanation

AI was used to generate the initial UI layout, API structure, semantic search behavior, and summary flow. The code was validated by running Laravel feature tests and checking route, request, and controller behavior against the expected API contract.

## Prompts Used

- “Build a simple AI-powered Notes Management System with PHP APIs, AI-generated UI frontend, AI-powered semantic search, and AI-generated note summaries.”
- “Guide me for migration db setup route controllers model & frontend.”

## Architecture

- `NoteController` handles CRUD.
- `SearchController` ranks notes using vector similarity plus keyword boosting.
- `SummaryController` generates and stores summaries.
- `NoteAiService` isolates AI and fallback logic.
- `StoreNoteRequest` and `UpdateNoteRequest` handle validation.

## Security Notes

- Validation is enforced through form requests and request validation.
- APIs use route throttling.
- Eloquent prevents SQL injection through parameter binding.
- AI API calls are isolated in a service and fall back safely when no key is configured.
