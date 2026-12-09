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
 * HarborSafe sessions report: recent training runs fetched from the HarborSafe API.
 *
 * @package    local_harborsafe
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_harborsafe\api_client;
use local_harborsafe\api_exception;

// Checks login and the local/harborsafe:viewreport capability, and sets up the page.
admin_externalpage_setup('local_harborsafe_report');

$take = (int) get_config('local_harborsafe', 'take');
if ($take < 1) {
    $take = 50;
}

$sessions = null;
$error = null;
try {
    $client = api_client::from_config();
    $sessions = $client->get_sessions($take);
} catch (api_exception $e) {
    $error = $e->getMessage();
    if (debugging() && !empty($e->debuginfo)) {
        $error .= ' (' . $e->debuginfo . ')';
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reportname', 'local_harborsafe'));

if ($error !== null) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
    echo $OUTPUT->footer();
    exit;
}

// Summary cards.
$summary = api_client::summarise($sessions);
$cards = [
    get_string('summary_sessions', 'local_harborsafe') => (string) $summary->count,
    get_string('summary_completion', 'local_harborsafe') =>
        $summary->completionrate === null ? '—' : $summary->completionrate . '%',
    get_string('summary_score', 'local_harborsafe') =>
        $summary->averagescore === null ? '—' : $summary->averagescore . ' / 100',
];
echo html_writer::start_div('row mb-3');
foreach ($cards as $label => $value) {
    $body = html_writer::div(s($label), 'text-muted small') . html_writer::div(s($value), 'h3 mb-0 mt-1');
    $card = html_writer::div(html_writer::div($body, 'card-body'), 'card');
    echo html_writer::div($card, 'col-md-4 mb-2');
}
echo html_writer::end_div();

echo html_writer::tag('p', get_string('showingcount', 'local_harborsafe', (object) [
    'count' => $summary->count,
    'url' => s($client->get_baseurl()),
]), ['class' => 'text-muted']);

if (!$sessions) {
    echo $OUTPUT->notification(get_string('nosessions', 'local_harborsafe'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

// Sessions table. Every value from the API is escaped with s() before output.
$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->head = [
    get_string('col_scenario', 'local_harborsafe'),
    get_string('col_vessel', 'local_harborsafe'),
    get_string('col_duration', 'local_harborsafe'),
    get_string('col_maxspeed', 'local_harborsafe'),
    get_string('col_result', 'local_harborsafe'),
    get_string('col_score', 'local_harborsafe'),
    get_string('col_time', 'local_harborsafe'),
];
foreach ($sessions as $session) {
    $result = $session->completed
        ? html_writer::span(get_string('completed', 'local_harborsafe'), 'badge badge-success bg-success')
        : html_writer::span(get_string('incomplete', 'local_harborsafe'), 'badge badge-warning bg-warning text-dark');
    $table->data[] = [
        s($session->scenarioname),
        s($session->vesselname),
        format_time((int) round($session->durationseconds)),
        get_string('knots', 'local_harborsafe', format_float($session->maxspeedknots, 1)),
        $result,
        (string) $session->score,
        userdate($session->createdutc, get_string('strftimedatetimeshort', 'core_langconfig')),
    ];
}
echo html_writer::table($table);

echo $OUTPUT->footer();
