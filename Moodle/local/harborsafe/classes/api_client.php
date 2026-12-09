<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_harborsafe;

/**
 * Reads training sessions from the HarborSafe API (GET /api/sessions).
 *
 * Requests go through Moodle's curl class, so the site's HTTP security settings
 * (blocked hosts and allowed ports) apply to them.
 *
 * @package    local_harborsafe
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client {
    /** The API returns at most this many sessions per request. */
    const MAX_TAKE = 100;

    /** @var string Base address, e.g. http://host.docker.internal:5080. */
    private $baseurl;

    /** @var \curl|null Injected client, for tests. */
    private $curl;

    /**
     * Constructor.
     *
     * @param string $baseurl Base address of the API.
     * @param \curl|null $curl Client to use; a new one is created per request when null.
     */
    public function __construct(string $baseurl, ?\curl $curl = null) {
        $this->baseurl = rtrim(trim($baseurl), '/');
        $this->curl = $curl;
    }

    /**
     * Create a client from the plugin settings.
     *
     * @return self
     * @throws api_exception When no API address is configured.
     */
    public static function from_config(): self {
        $url = (string) get_config('local_harborsafe', 'apiurl');
        if (trim($url) === '') {
            throw new api_exception('error_notconfigured');
        }
        return new self($url);
    }

    /**
     * The base address requests go to.
     *
     * @return string
     */
    public function get_baseurl(): string {
        return $this->baseurl;
    }

    /**
     * Fetch the most recent sessions, newest first.
     *
     * @param int $take How many sessions to fetch; clamped to 1..MAX_TAKE.
     * @return \stdClass[] Sessions as returned by parse_sessions().
     * @throws api_exception When the API cannot be reached or returns something unexpected.
     */
    public function get_sessions(int $take): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $take = max(1, min(self::MAX_TAKE, $take));
        $url = $this->baseurl . '/api/sessions?take=' . $take;

        $curl = $this->curl ?? new \curl();
        $body = $curl->get($url, [], [
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_TIMEOUT' => 10,
        ]);

        // Moodle's curl sets ->error without a curl errno when its HTTP security settings block the URL.
        if (!$curl->get_errno() && !empty($curl->error)) {
            throw new api_exception('error_blocked', $this->baseurl, $curl->error);
        }
        if ($curl->get_errno()) {
            throw new api_exception('error_connect', $this->baseurl, $curl->error);
        }
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        if ($status !== 200) {
            throw new api_exception('error_http', $status, $url);
        }
        return self::parse_sessions((string) $body);
    }

    /**
     * Turn the API's JSON into session records, checking each field's type.
     *
     * Each record has: sessionid (int), scenarioname, vesselname (string), durationseconds,
     * maxspeedknots (float), completed (bool), score (int), createdutc (Unix timestamp, int).
     *
     * @param string $json Response body from GET /api/sessions.
     * @return \stdClass[]
     * @throws api_exception When the body is not a list of sessions.
     */
    public static function parse_sessions(string $json): array {
        $data = json_decode($json, true);
        if (!is_array($data) || ($data !== [] && array_keys($data) !== range(0, count($data) - 1))) {
            throw new api_exception('error_badresponse', null, 'Expected a JSON array.');
        }

        $sessions = [];
        foreach ($data as $index => $item) {
            if (!is_array($item)
                    || !is_int($item['sessionId'] ?? null)
                    || !is_string($item['scenarioName'] ?? null)
                    || !is_string($item['vesselName'] ?? null)
                    || !is_numeric($item['durationSeconds'] ?? null)
                    || !is_numeric($item['maxSpeedKnots'] ?? null)
                    || !is_bool($item['completed'] ?? null)
                    || !is_int($item['score'] ?? null)
                    || !is_string($item['createdUtc'] ?? null)) {
                throw new api_exception('error_badresponse', null, "Session at index {$index} is missing a field or has the wrong type.");
            }
            $created = strtotime($item['createdUtc']);
            if ($created === false) {
                throw new api_exception('error_badresponse', null, "Session at index {$index} has an unreadable createdUtc.");
            }
            $sessions[] = (object) [
                'sessionid' => $item['sessionId'],
                'scenarioname' => $item['scenarioName'],
                'vesselname' => $item['vesselName'],
                'durationseconds' => (float) $item['durationSeconds'],
                'maxspeedknots' => (float) $item['maxSpeedKnots'],
                'completed' => $item['completed'],
                'score' => $item['score'],
                'createdutc' => $created,
            ];
        }
        return $sessions;
    }

    /**
     * Summary figures for a list of sessions, as shown at the top of the report.
     *
     * @param \stdClass[] $sessions
     * @return \stdClass With count (int), completionrate (int percent or null) and averagescore (int or null).
     */
    public static function summarise(array $sessions): \stdClass {
        $count = count($sessions);
        if ($count === 0) {
            return (object) ['count' => 0, 'completionrate' => null, 'averagescore' => null];
        }
        $completed = count(array_filter($sessions, function($s) {
            return $s->completed;
        }));
        $scores = array_sum(array_map(function($s) {
            return $s->score;
        }, $sessions));
        return (object) [
            'count' => $count,
            'completionrate' => (int) round(100 * $completed / $count),
            'averagescore' => (int) round($scores / $count),
        ];
    }
}
