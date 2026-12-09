# Harboursafe Simulator Game

HarborSafe is a small boat-handling game built in Unity. You steer a boat across the harbor and bring it to a gentle stop inside a target zone, lined up with the right heading. Each finished run is saved through an ASP.NET Core API into SQL Server and shown on a web dashboard.

I built it as a learning project to understand how a game, a backend API, a database and a web page fit together as one system, and to practice Unity physics in C#.

<p align="center">
  <img src="docs/images/gameplay.png" width="440" alt="Top-down view of the boat near the grey target zone, with the on-screen panel showing speed, heading, throttle, rudder, distance to target and EXERCISE COMPLETE with a score of 17">
</p>

## How to play

### The goal
Drive the boat (the small white rectangle) into the **target zone** (the round disc) and stop there. The exercise is complete when all three of these are true at the same moment:

1. The boat is **inside the zone** (within 18 m of its centre).
2. It is moving **slower than 2.5 knots**.
3. The bow points within **20°** of the target heading. In the default scene that's straight up the screen, a heading of about **000°**.

### Controls
| Key | Action |
|---|---|
| `W` | push the throttle forward (it builds up over about 3 seconds) |
| `S` | pull the throttle back, and then into reverse to slow down |
| `A` / `D` | turn the rudder left / right |
| `Space` | bring the throttle back to neutral |
| `Enter` | save your run, once "EXERCISE COMPLETE" is showing |

Click inside the **Game** view before pressing keys, so Unity receives them.

### A run, step by step
1. Press **▶ Play** in Unity. The boat starts at the bottom of the screen, pointing up toward the zone.
2. Hold **W** to build speed. The boat feels heavy: it takes a moment to speed up and a long time to slow down.
3. Steer with **A** / **D**. Like a real boat, the rudder only works while water flows past it: it does nothing when you're stopped, and steering reverses when you go backwards.
4. Watch for drift. A light wind pushes the boat sideways and a slow current carries it along, so you'll need small corrections.
5. As you get close, start slowing early: use **S** to pull the throttle into reverse, then **Space** for neutral once you're nearly stopped.
6. When all three conditions are met, the panel shows **EXERCISE COMPLETE** and your score. Press **Enter** to save the run. The Unity Console shows *Training session saved.*
7. Press **▶** again to stop. Press it once more to start a new run.

### The on-screen panel
| Line | Meaning |
|---|---|
| **Speed** | how fast you're moving, in knots (1 knot ≈ 1.85 km/h) |
| **Heading** | the direction the bow points: 000° is up the screen, 090° is right |
| **Throttle** | from −1.00 (full reverse) to +1.00 (full ahead) |
| **Rudder** | from −1.00 (full left) to +1.00 (full right) |
| **Target** | distance to the centre of the zone in metres; shows **IN ZONE** when you're inside it |

### Scoring
Your score is taken at the exact moment you complete the exercise. It starts at **100**:
- up to **−55** for speed: the closer to the 2.5 kn limit, the bigger the penalty;
- up to **−45** for heading: the closer to the 20° limit, the bigger the penalty.

My first run in the screenshot scored **17** because I finished just under both limits. To score 90 or more, come into the zone almost stopped, with the bow pointing straight up.

### See your results
Click **Refresh data** on the web dashboard to see every saved run, the completion rate and the average score:

![Web dashboard showing summary cards (1 recent session, 100% completion rate, average score 17/100) and a table with one completed Harbor Approach run](docs/images/dashboard.png)

The same runs also appear inside Moodle, through the [HarborSafe Moodle plugin](Moodle/local/harborsafe/README.md), under *Site administration → Reports → HarborSafe sessions*:

![Moodle 4.5 page titled HarborSafe sessions, with summary cards (1 recent session, 100% completion rate, average score 17/100) and a table with one completed Harbor Approach run](docs/images/moodle-report.png)

## How it works

```text
Unity game
  ├─ BoatController        throttle, rudder, wind, current and drag forces
  ├─ TrainingScenario      the rules: zone, speed limit, heading, score
  ├─ HarborSafeGameManager on-screen panel, Enter to save
  └─ SessionClient         sends the finished run to the API
            │ HTTP POST (JSON)
            ▼
ASP.NET Core API ──── parameterized SQL ────► SQL Server (TrainingSessions table)
            ▲
            │ HTTP GET
            ├── Web dashboard (HTML/CSS/JS): summary cards and a table of recent runs
            └── Moodle plugin (PHP): the same report inside Moodle
```

1. **Physics.** Every physics step, `BoatController` pushes the boat forward according to the throttle, resists sideways sliding, adds wind and drag, and turns the boat with the rudder in proportion to its forward speed.
2. **Rules.** Every frame, `TrainingScenario` checks the three goal conditions. When all are true, it records the time and score.
3. **Saving.** Pressing Enter sends the result as JSON to `POST /api/sessions`. The API validates it and inserts a row. Each run is saved once; a failed save can be retried.
4. **Dashboard.** The page calls `GET /api/sessions?take=50` and shows the completion rate, the average score and a table of runs.
5. **Moodle report.** A Moodle local plugin (`local_harborsafe`) calls the same endpoint from the Moodle server and shows the runs under *Site administration → Reports → HarborSafe sessions*. Setup is in [Moodle/local/harborsafe/README.md](Moodle/local/harborsafe/README.md).

The water physics is deliberately simplified. It is a learning project, not a real training or navigation system.

## Setup — step by step

These are the steps I used on a Mac (Apple Silicon). On Windows, install SQL Server Developer Edition or LocalDB instead of using Docker.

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

### 5. Unity
In Unity Hub, choose **Projects → Add → Add project from disk**, select the `Unity/` folder, then open `Assets/Scenes/HarborApproach` and press **Play**.

The scene is already included. This is how I built it, if you want to recreate it:
1. **Water:** a Plane with scale (30, 1, 30), with its Mesh Collider removed so the boat doesn't scrape against it.
2. **Boat:** a Cube named `Boat` at position (0, 0.5, 0) with scale (2.5, 1, 6), plus a **Rigidbody** (Drag 0.15, Angular Drag 1.5), **BoatController** and **TrainingScenario**.
3. **Target zone:** a Cylinder named `ApproachTarget` at (0, 0.05, 80) with scale (36, 0.05, 36), with its collider removed. Its Y rotation is the heading the boat must finish on.
4. **Camera:** Main Camera at position (0, 90, 40) with rotation (90, 0, 0), for a top-down view.
5. **Wiring:** on TrainingScenario, set **Vessel** and **Boat** to Boat and **Approach Target** to ApproachTarget. An empty `GameManager` object holds **HarborSafeGameManager** and **SessionClient**, with Boat, the TrainingScenario and the SessionClient dragged into its slots.

## What I learned

**Unity and game physics**
- Moving a boat with forces instead of setting its position: thrust, sideways water resistance, wind, current and drag that grows with speed squared, so the boat has a natural top speed.
- Why physics code goes in `FixedUpdate` (a fixed time step) while keyboard input goes in `Update` (every frame).
- Making the rudder realistic: it only works when water flows past it, so it does nothing when the boat is stopped and steers the opposite way in reverse.
- Splitting a game into small components: the boat (`BoatController`), the rules (`TrainingScenario`), the on-screen panel (`HarborSafeGameManager`) and the network code (`SessionClient`).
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
- Using git and the GitHub CLI to create the repository and push it, and resolving a merge after editing the README both on GitHub and locally.
- Keeping secrets out of git: the real settings file with the database password is in `.gitignore`; only an example file with a placeholder is committed.
- Problems I hit and fixed along the way:
  - `gh auth login` failed with "permission denied" because my `~/.config` folder was owned by `root`. Fixed with `sudo chown`.
  - Docker failed with an "input/output error" while downloading SQL Server because my disk was full.
  - The API reported "Database connection failed" because I had edited the example settings file instead of the real one.
  - macOS blocked the Unity installer because that version isn't notarized by Apple. I allowed it under *System Settings → Privacy & Security → Open Anyway*.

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
- A camera that follows the boat, and harder approaches (for example finishing side-on, like docking)
- Weather presets and a replay of each run
- Automated tests for the API validation and the boat physics, and a Unity play-mode test for completing the exercise
- Charts and filters on the dashboard

## Project layout
- `Unity/` — Unity project, the `HarborApproach` scene and C# scripts (`Assets/Scripts/Core`, `Assets/Scripts/Simulation`)
- `Api/` — ASP.NET Core API (`Program.cs`)
- `Database/schema.sql` — SQL Server database, table and index
- `Dashboard/` — web dashboard (HTML, CSS, JavaScript)
- `Moodle/local/harborsafe/` — Moodle plugin that shows the runs as a Moodle report (PHP)
- `docs/images/` — screenshots used in this README
