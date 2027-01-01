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
 * Restore structure.
 *
 * @package    mod_adaptivelearn
 */

/**
 * Restore structure step.
 */
class restore_adaptivelearn_activity_structure_step extends restore_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        return $this->prepare_activity_structure([
            new restore_path_element('adaptivelearn', '/activity/adaptivelearn'),
        ]);
    }

    /**
     * Restore the activity record.
     *
     * @param array $data
     */
    protected function process_adaptivelearn($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        if ($data->grade < 0) {
            $data->grade = -$this->get_mappingid('scale', abs($data->grade));
        }
        $this->apply_activity_instance($DB->insert_record('adaptivelearn', $data));
    }

    #[\Override]
    protected function after_execute() {
        $this->add_related_files('mod_adaptivelearn', 'intro', null);
    }
}
