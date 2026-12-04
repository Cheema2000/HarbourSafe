# HarborSafe — Marine Simulator Portfolio Project

A portfolio starter aimed at the Virtual Marine software/game developer role. HarborSafe is a small-boat harbor approach training scenario with a Unity/C# simulation, a SQL Server session API, and a browser dashboard.

## What it demonstrates

- **Game/simulation:** Unity 2022.3 LTS or newer, 3D scene setup, Rigidbody-based vessel motion, rudder/throttle controls, wind/current disturbances, and an objective-driven training scenario.
- **Object-oriented C#:** small focused components, dependency injection at the API boundary, immutable request/response records, and a repository class that keeps SQL out of the endpoint handlers.
- **Physics and performance:** force-based movement applied in `FixedUpdate` with input smoothed in `Update`, configurable coefficients, and a development HUD for inspecting state.
- **Database:** SQL Server schema for training sessions, parameterized queries, health endpoint, and session persistence.
- **Web:** responsive HTML/CSS/JavaScript dashboard that calls the API and displays saved sessions.
- **Engineering practices:** setup notes, API contract, extension ideas, and a suggested GitHub demo checklist.

## Architecture

```text
Unity Harbor Approach scene
  ├─ BoatController: throttle, rudder, wind/current forces
  ├─ TrainingScenario: objectives and session lifecycle
  └─ SessionClient: sends completed session to API
                 │ HTTP/JSON
                 ▼
ASP.NET Core API ── parameterized SQL ── SQL Server
                 ▲
                 └──────── browser dashboard (HTML/CSS/JS)
```

## Start here

1. Install Unity Hub and a Unity 2022.3 LTS (or newer LTS) editor with the 3D Core template.
2. Open `Unity/` as a Unity project. Create a scene called `HarborApproach` in `Assets/Scenes`.
3. Add a Plane for water, a Cube for the boat, a Rigidbody to the boat (mass about 8,000 kg, drag 0.15, angular drag 1.5), and attach `BoatController` and `TrainingScenario`.
4. Add an empty GameObject called `ApproachTarget` where the boat should stop, rotated so its Y rotation is the required heading. On `TrainingScenario`, assign the boat's Transform, its `BoatController`, and `ApproachTarget`.
5. Add a `HarborSafeGameManager` object and attach `SessionClient` to it. Assign the boat's `BoatController`, its `TrainingScenario`, and the `SessionClient` in the Inspector. The HUD is drawn with `OnGUI`, so no Canvas is needed.
6. Install .NET 8 SDK (or newer) and SQL Server (LocalDB, Developer Edition, or a container). Run `Database/schema.sql`; it creates the `HarborSafe` database if it does not exist.
7. Copy `Api/appsettings.Development.example.json` to `Api/appsettings.Development.json`, set `ConnectionStrings:HarborSafe`, then run `dotnet run --project Api`. The API listens on `http://localhost:5080`.
8. Open `Dashboard/index.html` in a browser. To use a different API address, add it to the page URL, for example `index.html?api=http://localhost:5080`.

Unity and .NET are separate projects. The API builds with `dotnet build`; the Unity scripts have not yet been compiled in the editor.

## Controls and scenario

- `W` / `S`: increase / reduce throttle
- `A` / `D`: port / starboard rudder (steering reverses when going astern, and the rudder has little effect at very low speed)
- `Space`: neutral throttle
- Reach the marked approach zone at under 2.5 knots and keep the bow within 20° of the target heading to complete the exercise. Duration and score are fixed at that moment.
- `Enter` (after completion): save the session to the API. Each session is saved once; a failed save can be retried.

The prototype uses simplified horizontal-plane forces for learning and portfolio demonstration. It is not a certified training or navigation system.

## API

- `GET /health` — service and database connectivity status
- `GET /api/sessions?take=20` — most recent saved sessions (1–100)
- `GET /api/sessions/{id}` — one saved session, or 404
- `POST /api/sessions` — persist a completed training session; returns 201 with its `sessionId`

`dotnet run` uses `Api/Properties/launchSettings.json`, which sets the Development environment and port 5080. Use `--urls` to pick another port. In Development only, the API also accepts requests from pages opened straight from disk (browser origin `null`), so the dashboard works without a local web server.

Example payload:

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

## Repository layout

- `Unity/` — Unity C# gameplay and simulation scripts
- `Api/` — ASP.NET Core API source
- `Database/schema.sql` — SQL Server schema and indexes
- `Dashboard/` — static browser dashboard
