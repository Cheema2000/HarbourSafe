# HarborSafe — Boat Handling Simulation

HarborSafe is a small learning project: a boat-handling exercise built in Unity where you steer a boat into a harbor and stop it in a target zone. Each finished run is saved through an ASP.NET Core API into SQL Server and shown on a web dashboard.

I built it to learn how a game, a backend API, a database and a web page fit together as one system, and to practice Unity physics in C#.

## What I learned

**Unity and game physics**
- Moving a boat with forces instead of setting its position: thrust, sideways water resistance, wind, current and drag that grows with speed squared, so the boat has a natural top speed.
- Why physics code goes in `FixedUpdate` (a fixed time step) while keyboard input goes in `Update` (every frame).
- Making the rudder realistic: it only works when water flows past it, so it does nothing when the boat is stopped and steers the opposite way in reverse.
- Splitting a game into small components: the boat (`BoatController`), the rules (`TrainingScenario`), the on-screen display (`HarborSafeGameManager`) and the network code (`SessionClient`).
- Recording a result at the exact moment it happens. My first version kept the timer running and re-scored the run when I pressed Enter, so driving around afterwards changed the saved result.
- Unity's package manifest: features like `UnityWebRequest` and `JsonUtility` live in modules that have to be listed in `Packages/manifest.json`.

**Backend API (C# / ASP.NET Core)**
- Building a small API with minimal endpoints, validating input before it reaches the database, and returning proper status codes (201 Created, 404, 503).
- Writing SQL with parameters instead of joining strings, which prevents SQL injection.
- Dates from SQL Server have no time zone attached. I had to mark them as UTC, otherwise the browser showed the wrong time.
- How `launchSettings.json` sets the environment (Development) and port when you run `dotnet run`, and why the API couldn't find its connection string without it.
- CORS: why a page opened from disk sends the origin `null`, and why allowing that should be limited to development.

**Database**
- Designing a table with constraints (score 0–100, no negative times) and an index for the "most recent sessions" query.
- Running SQL Server on a Mac inside Docker, and creating the database with `sqlcmd` inside the container.

**Web dashboard**
- Calling an API with `fetch`, handling errors, and escaping text before putting it into HTML.
- Labelling numbers honestly: the summary cards only cover the latest 50 sessions, so they say so.

**Tools and troubleshooting**
- Using git and the GitHub CLI to create the repository and push it.
- Keeping secrets out of git: the real settings file with the database password is in `.gitignore`; only an example file with a placeholder is committed.
- Problems I hit and fixed along the way:
  - `gh auth login` failed with "permission denied" because my `~/.config` folder was owned by `root`. Fixed with `sudo chown`.
  - Docker failed with an "input/output error" while downloading SQL Server because my disk was full.
  - The API reported "Database connection failed" because I had edited the example settings file instead of the real one.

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

## What I want to add next
- A boat model and harbor scenery instead of a cube and a plane, plus buoys, wake and sound
- Weather presets and a replay of each run
- Automated tests for the API validation and the boat physics, and a Unity play-mode test for completing the exercise
- Charts and filters on the dashboard

## Project layout
- `Unity/` — Unity project and C# scripts (`Assets/Scripts/Core`, `Assets/Scripts/Simulation`)
- `Api/` — ASP.NET Core API (`Program.cs`)
- `Database/schema.sql` — SQL Server database, table and index
- `Dashboard/` — web dashboard (HTML, CSS, JavaScript)
