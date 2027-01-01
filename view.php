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
 * Activity front page.
 *
 * @package    mod_adaptivelearn
 */

require_once('../../config.php');
require_once($CFG->libdir . '/completionlib.php');

use mod_adaptivelearn\local\attempt;
use mod_adaptivelearn\local\question_pool;
use mod_adaptivelearn\output\helper;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'adaptivelearn');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/adaptivelearn:view', $context);
$instance = $DB->get_record('adaptivelearn', ['id' => $cm->instance], '*', MUST_EXIST);

$event = \mod_adaptivelearn\event\course_module_viewed::create(['objectid' => $instance->id, 'context' => $context]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('adaptivelearn', $instance);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);

$PAGE->set_url('/mod/adaptivelearn/view.php', ['id' => $cm->id]);
$PAGE->set_title($course->shortname . ': ' . format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));

$pool = new question_pool($instance);
$canattempt = isloggedin() && !isguestuser() && has_capability('mod/adaptivelearn:attempt', $context);

echo $OUTPUT->header();

if (has_capability('mod/adaptivelearn:viewreports', $context)) {
    echo helper::pool_summary($pool);
}

if ($canattempt) {
    $attempts = $DB->get_records('adaptivelearn_attempt',
        ['adaptivelearnid' => $instance->id, 'userid' => $USER->id], 'attempt');
    $open = array_filter($attempts, fn($a) => $a->status == attempt::IN_PROGRESS);

    echo html_writer::tag('p', get_string('howitworks', 'mod_adaptivelearn', $instance->maxquestions));
    if ($open || $pool->questions) {
        if ($open) {
            $label = 'continueattempt';
        } else {
            $label = $attempts ? 'practiseagain' : 'startattempt';
        }
        echo $OUTPUT->single_button(new moodle_url('/mod/adaptivelearn/attempt.php', ['cmid' => $cm->id]),
            get_string($label, 'mod_adaptivelearn'), 'post', ['type' => single_button::BUTTON_PRIMARY]);
    } else {
        echo $OUTPUT->notification(get_string('noquestions', 'mod_adaptivelearn'), 'info', false);
    }
    if ($attempts) {
        echo $OUTPUT->heading(get_string('yourattempts', 'mod_adaptivelearn'), 3, 'mt-4');
        echo helper::attempts_table($attempts, $instance);
    }
}

echo $OUTPUT->footer();
