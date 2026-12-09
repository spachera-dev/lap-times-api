# Lap Times API

REST API in PHP and MySQL to record and compare sim racing lap times.
*API REST in PHP e MySQL per registrare e confrontare i tempi sul giro nel sim racing.*

## Features

- List drivers
- Leaderboard per track, ordered by fastest lap
- Full CRUD for lap times, with filters, pagination, input validation and proper HTTP status codes

## Requirements

- PHP 8.1+
- MySQL / MariaDB
- XAMPP (or any Apache + PHP + MySQL stack)

## Setup

1. Clone the repository into your web root (e.g. `C:\xampp\htdocs\lap-times-api`).
2. Create the database and tables by running `database/schema.sql`.
3. Copy `config.example.php` to `config.php` and set your database credentials.
4. Open `http://localhost/lap-times-api/drivers.php`.

## Endpoints

| Method | URL | Description |
| --- | --- | --- |
| GET | `/drivers.php` | List all drivers |
| GET | `/leaderboard.php?track_id=1` | Lap times for a track, fastest first |
| GET | `/lap_times.php` | List lap times (filters: `driver_id`, `track_id`, `car_id`; `limit`, `offset`) |
| GET | `/lap_times.php?id=1` | Get one lap time |
| POST | `/lap_times.php` | Create a lap time |
| PUT | `/lap_times.php?id=1` | Replace a lap time |
| DELETE | `/lap_times.php?id=1` | Delete a lap time |

Responses: `200` OK, `201` created (returns the new `id`), `204` deleted, `400` invalid JSON or id, `404` not found, `405` wrong method, `422` invalid data or unknown driver/track/car.

### Example: create a lap time

```
POST /lap_times.php
Content-Type: application/json

{"driver_id": 1, "track_id": 2, "car_id": 1, "time_ms": 139500, "set_on": "2026-12-09"}
```

Responses: `201` created (returns the new `id`), `400` invalid JSON, `405` wrong method, `422` invalid data or unknown driver/track/car.

## Notes

Times are stored in milliseconds and formatted as `m:ss.mmm` in the leaderboard output. Queries use prepared statements (PDO).