using UnityEngine;

namespace HarborSafe.Simulation
{
    [RequireComponent(typeof(Rigidbody))]
    public sealed class BoatController : MonoBehaviour
    {
        [Header("Vessel")]
        [SerializeField, Min(500f)] private float displacementMassKg = 8000f;
        [SerializeField, Min(0f)] private float maxThrustNewtons = 18000f;
        [SerializeField, Min(0f)] private float rudderYawTorque = 12500f;
        [SerializeField, Range(0f, 1f)] private float throttleResponse = 0.35f;
        [SerializeField, Range(0f, 1f)] private float rudderResponse = 0.55f;
        [Header("Environment")]
        [SerializeField] private Vector3 currentVelocity = new Vector3(0f, 0f, 0.18f);
        [SerializeField] private Vector3 windForce = new Vector3(90f, 0f, 0f);
        [SerializeField] private float lateralWaterResistance = 9000f;

        private Rigidbody body;
        private float throttle;
        private float rudder;
        public float Throttle => throttle;
        public float Rudder => rudder;
        public float SpeedKnots => body == null ? 0f : body.velocity.magnitude * 1.94384f;
        public float HeadingDegrees => transform.eulerAngles.y;
        public Rigidbody Body => body;

        private void Awake()
        {
            body = GetComponent<Rigidbody>();
            body.mass = displacementMassKg;
            body.useGravity = false;
            body.interpolation = RigidbodyInterpolation.Interpolate;
            body.constraints = RigidbodyConstraints.FreezePositionY | RigidbodyConstraints.FreezeRotationX | RigidbodyConstraints.FreezeRotationZ;
        }

        private void Update()
        {
            float targetThrottle = (Input.GetKey(KeyCode.W) ? 1f : 0f) - (Input.GetKey(KeyCode.S) ? 1f : 0f);
            float targetRudder = (Input.GetKey(KeyCode.D) ? 1f : 0f) - (Input.GetKey(KeyCode.A) ? 1f : 0f);
            if (Input.GetKey(KeyCode.Space)) targetThrottle = 0f;
            throttle = Mathf.MoveTowards(throttle, targetThrottle, throttleResponse * Time.deltaTime);
            rudder = Mathf.MoveTowards(rudder, targetRudder, rudderResponse * Time.deltaTime);
        }

        private void FixedUpdate()
        {
            Vector3 forward = transform.forward;
            Vector3 relativeVelocity = body.velocity - currentVelocity;
            float forwardSpeed = Vector3.Dot(relativeVelocity, forward);
            float lateralSpeed = Vector3.Dot(relativeVelocity, transform.right);
            // Signed: rudder authority scales with flow over the rudder and reverses when going astern.
            float speedFactor = Mathf.Clamp(forwardSpeed / 1.5f, -1f, 1f);

            body.AddForce(forward * (throttle * maxThrustNewtons), ForceMode.Force);
            body.AddForce(-transform.right * lateralSpeed * lateralWaterResistance, ForceMode.Force);
            body.AddForce(windForce, ForceMode.Force);
            body.AddTorque(Vector3.up * rudder * rudderYawTorque * speedFactor, ForceMode.Force);

            // Mild quadratic drag caps terminal speed without a hard-coded velocity clamp.
            body.AddForce(-relativeVelocity * relativeVelocity.magnitude * 160f, ForceMode.Force);
        }
    }
}
