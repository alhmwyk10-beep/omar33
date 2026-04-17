# Backend (Laravel)

This repository is organized as a monorepo:

- `backend/`: Laravel API + admin (Inertia) backend
- `frontend/`: standalone Vue app (optional / future)
- `mobile/`: Flutter tracker app

## Run

From the repo root (current project):

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

## API

### POST `/api/location`

Saves a GPS point to `vehicle_tracking`.

Body (JSON):

- `vehicle_id` (int)
- `driver_id` (int)
- `latitude` (number)
- `longitude` (number)
- `recorded_at` (string datetime, optional)

### GET `/api/location/latest?vehicle_id=...`

Returns the latest location ordered by `recorded_at DESC`.

## Local network (phone/emulator)

Use your local IP instead of `localhost`, e.g.:

`http://192.168.1.5:8000`

