# Lap Times API

REST API in PHP and MySQL to record and compare lap times, with a small web frontend. Loaded with F1 2026 qualifying data.
*API REST in PHP e MySQL per registrare e confrontare i tempi sul giro, con una piccola interfaccia web. Include i dati delle qualifiche F1 2026.*

![Lap Times screenshot](docs/screenshot.png)

## Features

- Leaderboard per track, ordered by fastest lap
- Full CRUD for lap times, with filters, pagination, input validation and proper HTTP status codes
- Import script that loads drivers, teams, circuits and best qualifying laps from the Jolpica F1 API (idempotent upserts)
- Minimal frontend in plain HTML, CSS and JavaScript (no libraries)

## Requirements

- PHP 8.1+ with the cURL extension
- MySQL / MariaDB
- XAMPP (or any Apache + PHP + MySQL stack)

## Setup

1. Clone the repository into your web root (e.g. `C:\xampp\htdocs\lap-times-api`).
2. Create the database by running `database/schema.sql`, then `database/002_f1_import.sql`.
3. Copy `config.example.php` to `config.php` and set your database credentials.
4. Import the data: `php import_f1.php` (optional season argument, default 2026).
5. Open `http://localhost/lap-times-api/`.

## Endpoints

| Method | URL | Description |
| --- | --- | --- |
| GET | `/drivers.php` | List all drivers |
| GET | `/tracks.php` | List all tracks |
| GET | `/cars.php` | List all teams/cars |
| GET | `/leaderboard.php?track_id=1` | Lap times for a track, fastest first |
| GET | `/lap_times.php` | List lap times (filters: `driver_id`, `track_id`, `car_id`; `limit`, `offset`) |
| GET | `/lap_times.php?id=1` | Get one lap time |
| POST | `/lap_times.php` | Create a lap time |
| PUT | `/lap_times.php?id=1` | Replace a lap time |
| DELETE | `/lap_times.php?id=1` | Delete a lap time |

### Example: create a lap time

```
POST /lap_times.php
Content-Type: application/json

{"driver_id": 1, "track_id": 2, "car_id": 1, "time_ms": 139500, "set_on": "2026-12-09"}
```

Responses: `200` OK, `201` created (returns the new `id`), `204` deleted, `400` invalid JSON or id, `404` not found, `405` wrong method, `409` duplicate lap time, `422` invalid data or unknown driver/track/team.

## Notes

- Times are stored in milliseconds and formatted as `m:ss.mmm` in the output.
- Queries use PDO prepared statements.
- Imported times are each driver's best qualifying lap per Grand Prix.
- F1 data comes from the community-maintained [Jolpica F1 API](https://api.jolpi.ca). This project is not affiliated with Formula 1.