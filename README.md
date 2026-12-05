# HarborSafe — Marine Simulator Portfolio Project

A portfolio starter aimed at the Virtual Marine software/game developer role. HarborSafe is a small-boat harbor approach training scenario with a Unity/C# simulation, a SQL Server session API, and a browser dashboard.

## What it demonstrates

- **Game/simulation:** Unity 2022.3 LTS or newer, 3D scene setup, Rigidbody-based vessel motion, rudder/throttle controls, wind/current disturbances, and an objective-driven training scenario.
- **Object-oriented C#:** small focused components, dependency injection at the API boundary, immutable request/response records, and a repository class that keeps SQL out of the endpoint handlers.
- **Physics and performance:** force-based movement applied in `FixedUpdate` with input smoothed in `Update`, configurable coefficients, and a development HUD for inspecting state.
- **Database:** SQL Server schema for training sessions, parameterized queries, health endpoint, and session persistence.
- **Web:** responsive HTML/CSS/JavaScript dashboard that calls the API and displays saved sessions.
- **Engineering practices:** setup notes, API contract, extension ideas, and a suggested GitHub demo checklist.

## How it works

```text
Unity game
  ├─ BoatController       throttle, rudder, wind, current and drag forces
  ├─ TrainingScenario     the rules: zone, speed limit, heading, score
  ├─ HarborSafeGameManager on-screen display, Enter to save
  └─ SessionClient        sends the finished run to the API
            │ HTTP POST (JSON)
            ▼
ASP.NET Core API ──── parameterized SQL ────► SQL Server (TrainingSessions table)
            ▲
            │ HTTP GET
Web dashboard (HTML/CSS/JS): summary cards and a table of recent runs
```

1. **Physics.** Every physics step, `BoatController` pushes the boat forward according to the throttle, resists sideways sliding, adds wind and drag, and turns the boat with the rudder in proportion to its forward speed.
2. **Rules.** Every frame, `TrainingScenario` checks three things: the boat is inside the 18 m target zone, slower than 2.5 knots, and pointing within 20° of the target heading. When all three are true, the run is complete and the time and score are recorded.
3. **Score.** It starts at 100. Up to 55 points come off for speed and up to 45 for heading error at the moment of completion.
4. **Saving.** Pressing Enter sends the result as JSON to `POST /api/sessions`. The API validates it and inserts a row. Each run is saved once; a failed save can be retried.
5. **Dashboard.** The page calls `GET /api/sessions?take=50` and shows the completion rate, the average score and a table of runs.

The water physics is deliberately simplified. It is a learning project, not a real training or navigation system.

## How I built it — step by step

These are the steps to set it up from scratch on a Mac (Apple Silicon). Windows users can install SQL Server Developer Edition or LocalDB instead of using Docker.

### 1. Tools
- **.NET 8 SDK** or newer, for the API
- **Docker Desktop**, for SQL Server. On Apple Silicon, turn on *Settings → General → Use Rosetta for x86_64/amd64 emulation*.
- **Unity Hub** with Unity editor **2022.3.62f1**
- About **20 GB of free disk space**: SQL Server and the Unity editor are both large

### 2. Database (SQL Server in Docker)
```bash
docker run -e 'ACCEPT_EULA=Y' -e 'MSSQL_SA_PASSWORD=<your-strong-password>' -p 1433:1433 \
  --name harborsafe-sql --platform linux/amd64 -d mcr.microsoft.com/mssql/server:2022-latest

# wait ~30 seconds for SQL Server to start, then create the database and table
docker cp Database/schema.sql harborsafe-sql:/tmp/schema.sql
docker exec harborsafe-sql /opt/mssql-tools18/bin/sqlcmd -S localhost -U sa -P '<your-strong-password>' -C -i /tmp/schema.sql
```
Use single quotes around the password in zsh. Later, start the container again with `docker start harborsafe-sql`.

### 3. API
```bash
cp Api/appsettings.Development.example.json Api/appsettings.Development.json
# edit Api/appsettings.Development.json and replace YOUR_SA_PASSWORD with your password
dotnet run --project Api
```
Check it in another terminal: `curl http://localhost:5080/health` should return `{"status":"ok","database":"connected"}`.

### 4. Dashboard
Open `Dashboard/index.html` in a browser (`open Dashboard/index.html` on a Mac). To use a different API address, add it to the URL: `index.html?api=http://localhost:5080`.

### 5. Unity scene
1. In Unity Hub: **Projects → Add → Add project from disk** and choose the `Unity/` folder.
2. **File → New Scene → Basic (Built-in)**, then save it as `Assets/Scenes/HarborApproach`.
3. **Water:** add a Plane with scale (30, 1, 30). Remove its Mesh Collider so the boat doesn't scrape against it.
4. **Boat:** add a Cube named `Boat` at position (0, 0.5, 0) with scale (2.5, 1, 6). Add a **Rigidbody** (Drag 0.15, Angular Drag 1.5), then add **BoatController** and **TrainingScenario**.
5. **Target zone:** add a Cylinder named `ApproachTarget` at (0, 0.05, 80) with scale (36, 0.05, 36), and remove its collider. Its Y rotation is the heading the boat must finish on.
6. **Camera:** set Main Camera to position (0, 90, 40) and rotation (90, 0, 0) for a top-down view.
7. On **TrainingScenario**, set **Vessel** to Boat, **Boat** to Boat and **Approach Target** to ApproachTarget.
8. Create an empty GameObject called `GameManager` and add **HarborSafeGameManager** and **SessionClient**. Drag in the Boat, the TrainingScenario (on Boat) and the SessionClient.
9. Press **Play**.

### 6. Play
| Key | Action |
|---|---|
| `W` / `S` | throttle forward / back (into reverse) |
| `A` / `D` | rudder left / right (only works while moving) |
| `Space` | throttle to neutral |
| `Enter` | save the run, after "EXERCISE COMPLETE" |

Drive into the disc, slow below 2.5 knots with the bow lined up, press Enter, then click **Refresh data** on the dashboard.

## API reference

| Method | Path | Result |
|---|---|---|
| GET | `/health` | API and database status (503 if the database is unreachable) |
| GET | `/api/sessions?take=20` | most recent runs (1–100) |
| GET | `/api/sessions/{id}` | one run, or 404 |
| POST | `/api/sessions` | save a run; returns 201 with its `sessionId` |

Example `POST` body:
```json
{
  "scenarioName": "Harbor Approach",
  "vesselName": "Training RIB",
  "durationSeconds": 184.2,
  "maxSpeedKnots": 7.4,
  "completed": true,
  "score": 92
}
```

## Suggested portfolio polish

- Replace the cube with a free/licensed low-poly RIB and build a simple harbor from modular assets.
- Add wake, buoy markers, sound cues, weather presets, and a replay/ghost track.
- Record instructor events and scenario outcomes, then add filters and trend charts to the dashboard.
- Profile on a target device, capture a short video, and document one measured optimization.
- Add automated tests for API validation and the pure math in the vessel model; add a Unity play-mode test for scenario completion.
- Keep the README honest: explain that the hydrodynamics are simplified and describe how you would validate them with a subject-matter expert.

## Project layout
- `Unity/` — Unity project and C# scripts (`Assets/Scripts/Core`, `Assets/Scripts/Simulation`)
- `Api/` — ASP.NET Core API (`Program.cs`)
- `Database/schema.sql` — SQL Server database, table and index
- `Dashboard/` — web dashboard (HTML, CSS, JavaScript)
