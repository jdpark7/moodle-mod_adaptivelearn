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
 * Result of one attempt.
 *
 * @package    mod_adaptivelearn
 */

require_once('../../config.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/mod/adaptivelearn/lib.php');

use mod_adaptivelearn\local\attempt;
use mod_adaptivelearn\output\helper;

$attemptid = required_param('attempt', PARAM_INT);
$record = $DB->get_record('adaptivelearn_attempt', ['id' => $attemptid], '*', MUST_EXIST);
$instance = $DB->get_record('adaptivelearn', ['id' => $record->adaptivelearnid], '*', MUST_EXIST);
[$course, $cm] = get_course_and_cm_from_instance($instance, 'adaptivelearn');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
if (!adaptivelearn_can_review($record, $course, $cm, $context)) {
    throw new required_capability_exception($context, 'mod/adaptivelearn:viewreports', 'nopermissions', '');
}

$attempt = attempt::load($record, $instance, $context);
$own = $record->userid == $USER->id;
if ($own && !$attempt->is_finished()) {
    redirect(new moodle_url('/mod/adaptivelearn/attempt.php', ['cmid' => $cm->id]));
}

$PAGE->set_url('/mod/adaptivelearn/review.php', ['attempt' => $attemptid]);
$PAGE->set_title($course->shortname . ': ' . format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$answered = $attempt->answered_items();
$quba = $attempt->quba();
foreach ($answered as $item) {
    $quba->render_question_head_html($item->slot);
}
question_engine::initialise_js();

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($instance->name), 2);
if (!$own) {
    echo html_writer::tag('p', fullname(core_user::get_user($record->userid, '*', MUST_EXIST)), ['class' => 'lead']);
}
echo helper::attempts_table([$record], $instance, false);
foreach ($answered as $index => $item) {
    echo html_writer::div(get_string('leveln', 'mod_adaptivelearn', $item->level), 'badge bg-secondary text-dark mb-1');
    echo $quba->render_question($item->slot, $attempt->display_options(true), $index + 1);
}
$back = $own ? 'view.php' : 'report.php';
echo $OUTPUT->single_button(new moodle_url("/mod/adaptivelearn/$back", ['id' => $cm->id]), get_string('back'), 'get');
echo $OUTPUT->footer();
