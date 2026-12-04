using System;

namespace HarborSafe.Simulation
{
    [Serializable]
    public struct BoatTelemetry
    {
        public float speedKnots;
        public float headingDegrees;
        public float throttle;
        public float rudder;
        public float distanceToTargetMeters;
        public bool inApproachZone;
    }
}
