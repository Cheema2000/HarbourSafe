using UnityEngine;
using HarborSafe.Simulation;

namespace HarborSafe.Core
{
    public sealed class HarborSafeGameManager : MonoBehaviour
    {
        [SerializeField] private BoatController boat;
        [SerializeField] private TrainingScenario scenario;
        [SerializeField] private SessionClient sessionClient;

        private void Update()
        {
            if (boat == null || scenario == null) return;
            if (scenario.Completed && Input.GetKeyDown(KeyCode.Return) && sessionClient != null)
                sessionClient.SaveCompletedSession(scenario, boat);
        }

        private void OnGUI()
        {
            if (boat == null || scenario == null) return;
            BoatTelemetry t = scenario.CaptureTelemetry();
            // Wide enough that the longest line ("EXERCISE COMPLETE | Score .. | Enter to save") fits on one line.
            GUI.Box(new Rect(16, 16, 400, 152), $"HARBORSAFE  |  {scenario.ScenarioName.ToUpperInvariant()}");
            GUI.Label(new Rect(30, 48, 380, 24), $"Speed  {t.speedKnots:0.0} kn     Heading  {t.headingDegrees:000}°");
            GUI.Label(new Rect(30, 72, 380, 24), $"Throttle  {t.throttle:+0.00;-0.00}     Rudder  {t.rudder:+0.00;-0.00}");
            GUI.Label(new Rect(30, 96, 380, 24), $"Target  {t.distanceToTargetMeters:0} m" + (t.inApproachZone ? "     IN ZONE" : ""));
            GUI.Label(new Rect(30, 120, 380, 32), scenario.Completed
                ? $"EXERCISE COMPLETE  |  Score {scenario.CalculateScore()}  |  Enter to save"
                : "W/S throttle   A/D rudder   Space neutral");
        }
    }
}
