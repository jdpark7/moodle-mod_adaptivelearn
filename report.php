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
 * All attempts, for teachers.
 *
 * @package    mod_adaptivelearn
 */

require_once('../../config.php');

use mod_adaptivelearn\output\helper;

$id = required_param('id', PARAM_INT);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

[$course, $cm] = get_course_and_cm_from_cmid($id, 'adaptivelearn');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/adaptivelearn:viewreports', $context);
$instance = $DB->get_record('adaptivelearn', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/adaptivelearn/report.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title($course->shortname . ': ' . get_string('report', 'mod_adaptivelearn'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$group = groups_get_activity_group($cm, true);
$nogroups = groups_get_activity_groupmode($cm) == SEPARATEGROUPS && !$group
    && !has_capability('moodle/site:accessallgroups', $context);

$namefields = \core_user\fields::for_name()->get_sql('u', true);
$params = $namefields->params + ['instanceid' => $instance->id];
$groupsql = '';
if ($group) {
    $groupsql = 'AND EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.userid = u.id AND gm.groupid = :groupid)';
    $params['groupid'] = $group;
}
$from = "FROM {adaptivelearn_attempt} a
         JOIN {user} u ON u.id = a.userid AND u.deleted = 0
              {$namefields->joins}
        WHERE a.adaptivelearnid = :instanceid $groupsql";

$total = $nogroups ? 0 : $DB->count_records_sql("SELECT COUNT(1) $from", $params);
$attempts = $total ? $DB->get_records_sql(
    "SELECT a.* {$namefields->selects} $from ORDER BY u.lastname, u.firstname, u.id, a.attempt",
    $params, $page * $perpage, $perpage) : [];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'mod_adaptivelearn'), 2);
groups_print_activity_menu($cm, $url);
if ($attempts) {
    echo helper::attempts_table($attempts, $instance, true, true);
    echo $OUTPUT->paging_bar($total, $page, $perpage, $url);
} else {
    echo $OUTPUT->notification(get_string('noattempts', 'mod_adaptivelearn'), 'info', false);
}
echo $OUTPUT->footer();
