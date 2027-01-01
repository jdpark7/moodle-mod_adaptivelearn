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
 * Backup structure.
 *
 * @package    mod_adaptivelearn
 */

/**
 * Backup structure step.
 */
class backup_adaptivelearn_activity_structure_step extends backup_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $root = new backup_nested_element('adaptivelearn', ['id'], [
            'name', 'intro', 'introformat', 'categories', 'includesubcats', 'startlevel',
            'maxquestions', 'masterycount', 'grade', 'timecreated', 'timemodified',
        ]);
        $root->set_source_table('adaptivelearn', ['id' => backup::VAR_ACTIVITYID]);
        $root->annotate_files('mod_adaptivelearn', 'intro', null);
        return $this->prepare_activity_structure($root);
    }
}
