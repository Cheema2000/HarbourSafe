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
 * Admin settings and report link for local_harborsafe.
 *
 * @package    local_harborsafe
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_harborsafe', get_string('pluginname', 'local_harborsafe'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext(
            'local_harborsafe/apiurl',
            get_string('apiurl', 'local_harborsafe'),
            get_string('apiurl_desc', 'local_harborsafe'),
            'http://host.docker.internal:5080',
            PARAM_URL
        ));
        $settings->add(new admin_setting_configtext(
            'local_harborsafe/take',
            get_string('take', 'local_harborsafe'),
            get_string('take_desc', 'local_harborsafe'),
            50,
            PARAM_INT
        ));
    }
}

// The report itself, under Site administration > Reports. Shown to anyone with the capability,
// not only to site administrators.
$ADMIN->add('reports', new admin_externalpage(
    'local_harborsafe_report',
    get_string('reportname', 'local_harborsafe'),
    new moodle_url('/local/harborsafe/index.php'),
    'local/harborsafe:viewreport'
));
