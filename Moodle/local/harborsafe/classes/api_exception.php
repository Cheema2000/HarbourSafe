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
 * A problem talking to the HarborSafe API, with a message that tells the reader what to do.
 *
 * @package    local_harborsafe
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $errorcode A string identifier in local_harborsafe, e.g. 'error_connect'.
     * @param mixed $a Value for the string's placeholder.
     * @param string|null $debuginfo Technical detail, shown only with debugging on.
     */
    public function __construct(string $errorcode, $a = null, ?string $debuginfo = null) {
        parent::__construct($errorcode, 'local_harborsafe', '', $a, $debuginfo);
    }
}
