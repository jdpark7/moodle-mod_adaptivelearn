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

namespace mod_adaptivelearn\event;

use mod_adaptivelearn\local\attempt;

/**
 * Attempt finished.
 *
 * @package    mod_adaptivelearn
 */
class attempt_finished extends \core\event\base {
    /**
     * Create the event.
     *
     * @param attempt $attempt
     * @return self
     */
    public static function create_from_attempt(attempt $attempt): self {
        return self::create([
            'objectid' => $attempt->record->id,
            'context' => $attempt->context,
            'relateduserid' => $attempt->record->userid,
        ]);
    }

    #[\Override]
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'adaptivelearn_attempt';
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventattemptfinished', 'mod_adaptivelearn');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->relateduserid' finished the attempt with id '$this->objectid' in the " .
            "adaptive learning activity with course module id '$this->contextinstanceid'.";
    }

    #[\Override]
    public function get_url() {
        return new \core\url('/mod/adaptivelearn/review.php', ['attempt' => $this->objectid]);
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'adaptivelearn_attempt', 'restore' => self::NOT_MAPPED];
    }
}
