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
 * Answer questions, one at a time.
 *
 * @package    mod_adaptivelearn
 */

require_once('../../config.php');
require_once($CFG->libdir . '/questionlib.php');

use mod_adaptivelearn\local\attempt;

$cmid = required_param('cmid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'adaptivelearn');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/adaptivelearn:attempt', $context);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}
$instance = $DB->get_record('adaptivelearn', ['id' => $cm->instance], '*', MUST_EXIST);
$viewurl = new moodle_url('/mod/adaptivelearn/view.php', ['id' => $cm->id]);
$url = new moodle_url('/mod/adaptivelearn/attempt.php', ['cmid' => $cm->id]);
$PAGE->set_url($url);

$posted = data_submitted() && confirm_sesskey();
$attemptid = optional_param('attemptid', 0, PARAM_INT);
if ($posted && !$attemptid) {
    attempt::start_or_resume($instance, $context, $USER->id);
    redirect($url);
}

// A posted attempt may have been finished in another tab, so find it by id, but only among the user's own.
$conditions = ['adaptivelearnid' => $instance->id, 'userid' => $USER->id];
if ($posted) {
    $record = $DB->get_record('adaptivelearn_attempt', $conditions + ['id' => $attemptid], '*', MUST_EXIST);
} else {
    $records = $DB->get_records('adaptivelearn_attempt',
        $conditions + ['status' => attempt::IN_PROGRESS], 'attempt DESC', '*', 0, 1);
    if (!$records) {
        redirect($viewurl);
    }
    $record = reset($records);
}
$attempt = attempt::load($record, $instance, $context);

if ($posted) {
    if (optional_param('finishattempt', false, PARAM_BOOL)) {
        $attempt->finish();
    } else if (optional_param('next', false, PARAM_BOOL)) {
        $attempt->advance();
    } else {
        try {
            $attempt->process_answer(optional_param('giveup', false, PARAM_BOOL));
        } catch (question_out_of_sequence_exception $e) {
            // The same page was submitted twice. Show the current state.
            redirect($url, get_string('alreadysubmitted', 'mod_adaptivelearn'), null, \core\output\notification::NOTIFY_INFO);
        }
    }
    if ($attempt->is_finished()) {
        redirect(new moodle_url('/mod/adaptivelearn/review.php', ['attempt' => $record->id]));
    }
    redirect($url);
}

$item = $attempt->current_item();
$answered = $item->fraction !== null;
$number = count($attempt->items());
$quba = $attempt->quba();

$headtags = $quba->render_question_head_html($item->slot) . question_engine::initialise_js();
$PAGE->set_title($course->shortname . ': ' . format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($instance->name), 2);
echo html_writer::start_div('d-flex justify-content-between mb-2');
echo html_writer::span(get_string('questionxofy', 'mod_adaptivelearn', ['x' => $number, 'y' => $instance->maxquestions]));
echo html_writer::span(get_string('leveln', 'mod_adaptivelearn', $item->level), 'badge bg-secondary text-dark');
echo html_writer::end_div();

echo html_writer::start_tag('form', [
    'action' => $url, 'method' => 'post', 'enctype' => 'multipart/form-data',
    'accept-charset' => 'utf-8', 'id' => 'responseform',
]);
foreach (['sesskey' => sesskey(), 'attemptid' => $record->id, 'slots' => $item->slot] as $name => $value) {
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
}
echo $quba->render_question($item->slot, $attempt->display_options($answered), $number);

$button = fn(string $name, string $label, string $class) => html_writer::tag('button', $label,
    ['type' => 'submit', 'name' => $name, 'value' => 1, 'class' => "btn $class me-2"]);
if (!$answered) {
    echo $button('giveup', get_string('giveup', 'mod_adaptivelearn'), 'btn-secondary');
    echo $button('finishattempt', get_string('finishearly', 'mod_adaptivelearn'), 'btn-link');
} else if ($attempt->is_last_question()) {
    echo $button('next', get_string('showresult', 'mod_adaptivelearn'), 'btn-primary');
} else {
    echo $button('next', get_string('nextquestion', 'mod_adaptivelearn'), 'btn-primary');
    echo $button('finishattempt', get_string('finishearly', 'mod_adaptivelearn'), 'btn-link');
}
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
