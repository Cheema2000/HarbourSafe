using UnityEngine;
using HarborSafe.Simulation;

namespace HarborSafe.Core
{
    public sealed class TrainingScenario : MonoBehaviour
    {
        [SerializeField] private string scenarioName = "Harbor Approach";
        [SerializeField] private Transform vessel;
        [SerializeField] private BoatController boat;
        [SerializeField] private Transform approachTarget;
        [SerializeField, Min(1f)] private float zoneRadiusMeters = 18f;
        [SerializeField, Range(0f, 30f)] private float maxEntrySpeedKnots = 2.5f;
        [SerializeField, Range(0f, 90f)] private float headingToleranceDegrees = 20f;

        private float startedAt;
        private float maxSpeed;
        private bool completed;
        private float completedDuration;
        private int finalScore;
        public float DurationSeconds => completed ? completedDuration : Time.time - startedAt;
        public string ScenarioName => scenarioName;
        public bool Completed => completed;
        public float MaxSpeedKnots => maxSpeed;
        public float DistanceToTarget => vessel != null && approachTarget != null
            ? Vector3.Distance(vessel.position, approachTarget.position) : float.PositiveInfinity;
        public bool InApproachZone => DistanceToTarget <= zoneRadiusMeters;

        private void Start() => startedAt = Time.time;

        private void Update()
        {
            if (completed || boat == null || vessel == null || approachTarget == null) return;
            maxSpeed = Mathf.Max(maxSpeed, boat.SpeedKnots);
            float targetHeading = approachTarget.eulerAngles.y;
            float headingError = Mathf.Abs(Mathf.DeltaAngle(vessel.eulerAngles.y, targetHeading));
            if (InApproachZone && boat.SpeedKnots <= maxEntrySpeedKnots && headingError <= headingToleranceDegrees)
            {
                // Freeze the result at the moment of completion so later movement cannot change it.
                completedDuration = Time.time - startedAt;
                finalScore = ScoreCurrentState();
                completed = true;
            }
        }

        public int CalculateScore() => completed ? finalScore : ScoreCurrentState();

        private int ScoreCurrentState()
        {
            float speedPenalty = Mathf.Clamp01(boat.SpeedKnots / maxEntrySpeedKnots);
            float headingError = Mathf.Abs(Mathf.DeltaAngle(vessel.eulerAngles.y, approachTarget.eulerAngles.y));
            float headingPenalty = Mathf.Clamp01(headingError / headingToleranceDegrees);
            return Mathf.RoundToInt(100f * (1f - 0.55f * speedPenalty - 0.45f * headingPenalty));
        }

        public BoatTelemetry CaptureTelemetry() => new BoatTelemetry
        {
            speedKnots = boat != null ? boat.SpeedKnots : 0f,
            headingDegrees = boat != null ? boat.HeadingDegrees : 0f,
            throttle = boat != null ? boat.Throttle : 0f,
            rudder = boat != null ? boat.Rudder : 0f,
            distanceToTargetMeters = DistanceToTarget,
            inApproachZone = InApproachZone
        };

        public void Configure(Transform vesselTransform, BoatController controller, Transform target)
        {
            vessel = vesselTransform;
            boat = controller;
            approachTarget = target;
        }
    }
}
