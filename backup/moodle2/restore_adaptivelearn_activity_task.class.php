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
 * Restore task.
 *
 * @package    mod_adaptivelearn
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/adaptivelearn/backup/moodle2/restore_adaptivelearn_stepslib.php');

/**
 * Restore task.
 */
class restore_adaptivelearn_activity_task extends restore_activity_task {
    #[\Override]
    protected function define_my_settings() {
    }

    #[\Override]
    protected function define_my_steps() {
        $this->add_step(new restore_adaptivelearn_activity_structure_step('adaptivelearn_structure', 'adaptivelearn.xml'));
    }

    #[\Override]
    public static function define_decode_contents() {
        return [new restore_decode_content('adaptivelearn', ['intro'], 'adaptivelearn')];
    }

    #[\Override]
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('ADAPTIVELEARNVIEWBYID', '/mod/adaptivelearn/view.php?id=$1', 'course_module'),
            new restore_decode_rule('ADAPTIVELEARNINDEX', '/mod/adaptivelearn/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Point the activity at the restored question categories.
     */
    public function after_restore() {
        global $DB;
        $id = $this->get_activityid();
        $old = array_filter(explode(',', (string) $DB->get_field('adaptivelearn', 'categories', ['id' => $id])));
        $new = [];
        foreach ($old as $categoryid) {
            $mapping = restore_dbops::get_backup_ids_record($this->get_restoreid(), 'question_category', $categoryid);
            if ($mapping && $mapping->newitemid) {
                $new[] = $mapping->newitemid;
            } else if ($this->is_samesite()) {
                // The question bank was not in the backup, as when duplicating the activity.
                $new[] = $categoryid;
            }
        }
        $DB->set_field('adaptivelearn', 'categories', implode(',', $new), ['id' => $id]);
    }
}
