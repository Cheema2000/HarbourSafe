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

/**
 * English strings for local_harborsafe.
 *
 * @package    local_harborsafe
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'HarborSafe';
$string['reportname'] = 'HarborSafe sessions';
$string['harborsafe:viewreport'] = 'View the HarborSafe sessions report';
$string['privacy:metadata'] = 'The HarborSafe plugin only reads training runs from the HarborSafe API. It does not store or send any personal data.';

$string['apiurl'] = 'API address';
$string['apiurl_desc'] = 'Base address of the HarborSafe API, without a trailing path. When Moodle runs in Docker and the API runs on the same Mac, use http://host.docker.internal:5080.';
$string['take'] = 'Sessions to show';
$string['take_desc'] = 'How many of the most recent sessions to fetch (1–100).';

$string['summary_sessions'] = 'Recent sessions';
$string['summary_completion'] = 'Completion rate';
$string['summary_score'] = 'Average score';
$string['showingcount'] = 'Showing the {$a->count} most recent sessions from {$a->url}.';
$string['nosessions'] = 'No sessions have been saved yet. Complete an exercise in the game and press Enter to save it.';

$string['col_scenario'] = 'Scenario';
$string['col_vessel'] = 'Vessel';
$string['col_duration'] = 'Duration';
$string['col_maxspeed'] = 'Max speed';
$string['col_result'] = 'Result';
$string['col_score'] = 'Score';
$string['col_time'] = 'Time';
$string['completed'] = 'Completed';
$string['incomplete'] = 'Incomplete';
$string['knots'] = '{$a} kn';

$string['error_notconfigured'] = 'The HarborSafe API address is not set. Set it in Site administration > Plugins > Local plugins > HarborSafe.';
$string['error_blocked'] = 'Moodle blocked the request to {$a}. By default, Moodle\'s HTTP security settings block local addresses and allow only ports 80 and 443. To allow the HarborSafe API, go to Site administration > General > Security > HTTP security, remove the entry that matches the API\'s address from "cURL blocked hosts list", and add the API\'s port to "cURL allowed ports list".';
$string['error_connect'] = 'Could not reach the HarborSafe API at {$a}. Check that the API is running and that the address in the plugin settings is correct.';
$string['error_http'] = 'The HarborSafe API returned HTTP status {$a}.';
$string['error_badresponse'] = 'The HarborSafe API returned data in an unexpected format.';
