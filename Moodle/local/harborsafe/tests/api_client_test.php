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
 * Tests for the HarborSafe API client's parsing and summary.
 *
 * @package    local_harborsafe
 * @covers     \local_harborsafe\api_client
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class api_client_test extends \basic_testcase {
    /** A response as the API sends it. */
    private const SAMPLE = '[
        {"sessionId":2,"scenarioName":"Harbor Approach","vesselName":"Training RIB","durationSeconds":95.5,
         "maxSpeedKnots":6.2,"completed":false,"score":0,"createdUtc":"2026-12-06T10:00:00Z"},
        {"sessionId":1,"scenarioName":"Harbor Approach","vesselName":"Training RIB","durationSeconds":176.52,
         "maxSpeedKnots":12.79,"completed":true,"score":17,"createdUtc":"2026-12-05T23:56:12Z"}
    ]';

    public function test_parse_sessions_reads_every_field(): void {
        $sessions = api_client::parse_sessions(self::SAMPLE);

        $this->assertCount(2, $sessions);
        $this->assertSame(1, $sessions[1]->sessionid);
        $this->assertSame('Training RIB', $sessions[1]->vesselname);
        $this->assertSame(176.52, $sessions[1]->durationseconds);
        $this->assertTrue($sessions[1]->completed);
        $this->assertSame(17, $sessions[1]->score);
        $this->assertSame(gmmktime(23, 56, 12, 12, 5, 2026), $sessions[1]->createdutc);
    }

    public function test_parse_sessions_accepts_empty_list(): void {
        $this->assertSame([], api_client::parse_sessions('[]'));
    }

    /**
     * Responses that are not a list of sessions.
     *
     * @return array
     */
    public static function bad_response_provider(): array {
        return [
            'not json' => ['<html>Bad gateway</html>'],
            'object instead of list' => ['{"sessionId":1}'],
            'missing field' => ['[{"sessionId":1,"scenarioName":"A","vesselName":"B","durationSeconds":1,'
                . '"maxSpeedKnots":1,"completed":true,"createdUtc":"2026-12-05T00:00:00Z"}]'],
            'wrong type' => ['[{"sessionId":"1","scenarioName":"A","vesselName":"B","durationSeconds":1,'
                . '"maxSpeedKnots":1,"completed":true,"score":5,"createdUtc":"2026-12-05T00:00:00Z"}]'],
            'bad date' => ['[{"sessionId":1,"scenarioName":"A","vesselName":"B","durationSeconds":1,'
                . '"maxSpeedKnots":1,"completed":true,"score":5,"createdUtc":"yesterday-ish"}]'],
        ];
    }

    /**
     * @dataProvider bad_response_provider
     * @param string $json
     */
    public function test_parse_sessions_rejects_bad_responses(string $json): void {
        $this->expectException(api_exception::class);
        api_client::parse_sessions($json);
    }

    public function test_summarise(): void {
        $summary = api_client::summarise(api_client::parse_sessions(self::SAMPLE));

        $this->assertSame(2, $summary->count);
        $this->assertSame(50, $summary->completionrate);
        $this->assertSame(9, $summary->averagescore); // (0 + 17) / 2 = 8.5, rounded.
    }

    public function test_summarise_empty(): void {
        $summary = api_client::summarise([]);

        $this->assertSame(0, $summary->count);
        $this->assertNull($summary->completionrate);
        $this->assertNull($summary->averagescore);
    }
}
