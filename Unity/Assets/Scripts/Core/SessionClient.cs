using System.Collections;
using UnityEngine;
using UnityEngine.Networking;
using HarborSafe.Simulation;

namespace HarborSafe.Core
{
    public sealed class SessionClient : MonoBehaviour
    {
        [SerializeField] private string apiBaseUrl = "http://localhost:5080";
        [SerializeField] private string vesselName = "Training RIB";
        private bool isSaving;
        private bool hasSaved;

        public void SaveCompletedSession(TrainingScenario scenario, BoatController boat)
        {
            // Save each session once; a failed save can be retried.
            if (isSaving || hasSaved) return;
            StartCoroutine(PostSession(scenario, boat));
        }

        private IEnumerator PostSession(TrainingScenario scenario, BoatController boat)
        {
            isSaving = true;
            var payload = new SessionPayload
            {
                scenarioName = scenario.ScenarioName,
                vesselName = vesselName,
                durationSeconds = scenario.DurationSeconds,
                maxSpeedKnots = scenario.MaxSpeedKnots,
                completed = scenario.Completed,
                score = scenario.CalculateScore()
            };
            byte[] body = System.Text.Encoding.UTF8.GetBytes(JsonUtility.ToJson(payload));
            using (var request = new UnityWebRequest(apiBaseUrl + "/api/sessions", "POST"))
            {
                request.uploadHandler = new UploadHandlerRaw(body);
                request.downloadHandler = new DownloadHandlerBuffer();
                request.SetRequestHeader("Content-Type", "application/json");
                request.timeout = 8;
                yield return request.SendWebRequest();
                hasSaved = request.result == UnityWebRequest.Result.Success;
                Debug.Log(hasSaved
                    ? "Training session saved."
                    : "Could not save session: " + request.error);
            }
            isSaving = false;
        }

        [System.Serializable]
        private sealed class SessionPayload
        {
            public string scenarioName;
            public string vesselName;
            public float durationSeconds;
            public float maxSpeedKnots;
            public bool completed;
            public int score;
        }
    }
}
