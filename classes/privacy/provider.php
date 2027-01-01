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

namespace mod_adaptivelearn\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_adaptivelearn\local\attempt;

/**
 * Privacy provider.
 *
 * @package    mod_adaptivelearn
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('adaptivelearn_attempt', [
            'userid' => 'privacy:metadata:userid',
            'attempt' => 'privacy:metadata:attempt',
            'ability' => 'privacy:metadata:ability',
            'timestart' => 'privacy:metadata:timestart',
            'timefinish' => 'privacy:metadata:timefinish',
        ], 'privacy:metadata:adaptivelearn_attempt');
        $collection->add_database_table('adaptivelearn_item', [
            'level' => 'privacy:metadata:level',
            'fraction' => 'privacy:metadata:fraction',
            'timeanswered' => 'privacy:metadata:timeanswered',
        ], 'privacy:metadata:adaptivelearn_item');
        $collection->add_subsystem_link('core_question', [], 'privacy:metadata:core_question');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT c.id
               FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :level
               JOIN {modules} m ON m.id = cm.module AND m.name = 'adaptivelearn'
               JOIN {adaptivelearn_attempt} a ON a.adaptivelearnid = cm.instance
              WHERE a.userid = :userid",
            ['level' => CONTEXT_MODULE, 'userid' => $userid]);
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $instanceid = self::instance_id($userlist->get_context());
        if ($instanceid) {
            $userlist->add_from_sql('userid',
                'SELECT userid FROM {adaptivelearn_attempt} WHERE adaptivelearnid = :id', ['id' => $instanceid]);
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $instanceid = self::instance_id($context);
            if (!$instanceid) {
                continue;
            }
            $instance = $DB->get_record('adaptivelearn', ['id' => $instanceid], '*', MUST_EXIST);
            $records = $DB->get_records('adaptivelearn_attempt',
                ['adaptivelearnid' => $instanceid, 'userid' => $userid], 'attempt');
            foreach ($records as $record) {
                $attempt = attempt::load($record, $instance, $context);
                $path = [get_string('attempt', 'mod_adaptivelearn') . ' ' . $record->attempt];
                writer::with_context($context)->export_data($path, (object) [
                    'ability' => $record->ability,
                    'timestart' => transform::datetime($record->timestart),
                    'timefinish' => $record->timefinish ? transform::datetime($record->timefinish) : null,
                    'questions' => array_map(fn($item) => [
                        'level' => $item->level,
                        'fraction' => $item->fraction,
                        'timeanswered' => transform::datetime($item->timeanswered),
                    ], $attempt->answered_items()),
                ]);
                \core_question\privacy\provider::export_question_usage(
                    $userid, $context, $path, (int) $record->qubaid, $attempt->display_options(true), true);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        self::delete($context);
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            self::delete($context, [$contextlist->get_user()->id]);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Delete attempts in a context.
     *
     * @param \context $context
     * @param int[]|null $userids null for everyone
     */
    protected static function delete(\context $context, ?array $userids = null): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/adaptivelearn/lib.php');
        $instanceid = self::instance_id($context);
        if (!$instanceid || $userids === []) {
            return;
        }
        $where = 'a.adaptivelearnid = :instanceid';
        $params = ['instanceid' => $instanceid];
        if ($userids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'user');
            $where .= " AND a.userid $insql";
            $params += $inparams;
        }
        adaptivelearn_delete_attempts($where, $params);
    }

    /**
     * Activity id for a context.
     *
     * @param \context $context
     * @return int|null null if the context is not one of our activities
     */
    protected static function instance_id(\context $context): ?int {
        if (!$context instanceof \core\context\module) {
            return null;
        }
        $cm = get_coursemodule_from_id('adaptivelearn', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }
}
