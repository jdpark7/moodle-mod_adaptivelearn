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
 * Moodle callbacks.
 *
 * @package    mod_adaptivelearn
 */

defined('MOODLE_INTERNAL') || die();

use mod_adaptivelearn\local\attempt;
use mod_adaptivelearn\local\level_rule;

/**
 * Features this activity supports.
 *
 * @param string $feature
 * @return mixed
 */
function adaptivelearn_supports($feature) {
    return match ($feature) {
        FEATURE_GROUPS => true,
        FEATURE_GROUPINGS => true,
        FEATURE_MOD_INTRO => true,
        FEATURE_COMPLETION_TRACKS_VIEWS => true,
        FEATURE_GRADE_HAS_GRADE => true,
        FEATURE_GRADE_OUTCOMES => false,
        FEATURE_BACKUP_MOODLE2 => true,
        FEATURE_SHOW_DESCRIPTION => true,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT,
        default => null,
    };
}

/**
 * Create an instance.
 *
 * @param stdClass $data form data
 * @param mod_adaptivelearn_mod_form|null $mform
 * @return int
 */
function adaptivelearn_add_instance($data, $mform = null) {
    global $DB;
    $data->categories = adaptivelearn_clean_categories($data->categories ?? '');
    $data->timecreated = $data->timemodified = time();
    $data->id = $DB->insert_record('adaptivelearn', $data);
    adaptivelearn_grade_item_update($data);
    return $data->id;
}

/**
 * Update an instance.
 *
 * @param stdClass $data form data
 * @param mod_adaptivelearn_mod_form|null $mform
 * @return bool
 */
function adaptivelearn_update_instance($data, $mform = null) {
    global $DB;
    $data->id = $data->instance;
    $data->categories = adaptivelearn_clean_categories($data->categories ?? '');
    $data->timemodified = time();
    $DB->update_record('adaptivelearn', $data);
    $instance = $DB->get_record('adaptivelearn', ['id' => $data->id], '*', MUST_EXIST);
    $instance->cmidnumber = $data->cmidnumber ?? null;
    adaptivelearn_grade_item_update($instance);
    // The maximum grade may have changed.
    adaptivelearn_update_grades($instance);
    return true;
}

/**
 * Turn the selected categories into the stored form.
 *
 * @param array|string $categories
 * @return string comma separated ids
 */
function adaptivelearn_clean_categories($categories): string {
    $categories = is_array($categories) ? $categories : explode(',', (string) $categories);
    return implode(',', array_unique(array_filter(array_map('intval', $categories))));
}

/**
 * Delete an instance and everything belonging to it.
 *
 * @param int $id
 * @return bool
 */
function adaptivelearn_delete_instance($id) {
    global $DB;
    $instance = $DB->get_record('adaptivelearn', ['id' => $id]);
    if (!$instance) {
        return false;
    }
    adaptivelearn_delete_attempts('a.adaptivelearnid = :instanceid', ['instanceid' => $id]);
    adaptivelearn_grade_item_delete($instance);
    $DB->delete_records('adaptivelearn', ['id' => $id]);
    return true;
}

/**
 * Delete attempts with their answers.
 *
 * @param string $where condition on {adaptivelearn_attempt} a, with named parameters
 * @param array $params
 */
function adaptivelearn_delete_attempts(string $where, array $params): void {
    global $CFG, $DB;
    require_once($CFG->libdir . '/questionlib.php');

    $ids = $DB->get_fieldset_sql("SELECT a.id FROM {adaptivelearn_attempt} a WHERE $where", $params);
    foreach (array_chunk($ids, 1000) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
        $transaction = $DB->start_delegated_transaction();
        question_engine::delete_questions_usage_by_activities(
            new qubaid_join('{adaptivelearn_attempt} a', 'a.qubaid', "a.id $insql", $inparams));
        $DB->delete_records_select('adaptivelearn_item', "attemptid $insql", $inparams);
        $DB->delete_records_select('adaptivelearn_attempt', "id $insql", $inparams);
        $transaction->allow_commit();
    }
}

/**
 * Create or update the grade item.
 *
 * @param stdClass $instance
 * @param mixed $grades grades to store, 'reset' to remove them all
 * @return int
 */
function adaptivelearn_grade_item_update($instance, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $item = ['itemname' => $instance->name];
    if (isset($instance->cmidnumber)) {
        $item['idnumber'] = $instance->cmidnumber;
    }
    if ($instance->grade > 0) {
        $item += ['gradetype' => GRADE_TYPE_VALUE, 'grademax' => $instance->grade, 'grademin' => 0];
    } else if ($instance->grade < 0) {
        $item += ['gradetype' => GRADE_TYPE_SCALE, 'scaleid' => -$instance->grade];
    } else {
        $item += ['gradetype' => GRADE_TYPE_NONE];
    }
    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/adaptivelearn', $instance->course, 'mod', 'adaptivelearn', $instance->id, 0, $grades, $item);
}

/**
 * Delete the grade item.
 *
 * @param stdClass $instance
 * @return int
 */
function adaptivelearn_grade_item_delete($instance) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/adaptivelearn', $instance->course, 'mod', 'adaptivelearn', $instance->id, 0, null, ['deleted' => 1]);
}

/**
 * Grades from the attempts: each user's best result counts.
 *
 * @param stdClass $instance
 * @param int $userid 0 for everyone
 * @return array userid => grade object
 */
function adaptivelearn_get_user_grades($instance, $userid = 0) {
    global $DB;
    if (!$instance->grade) {
        return [];
    }
    $params = ['instanceid' => $instance->id, 'status' => attempt::FINISHED];
    $where = '';
    if ($userid) {
        $where = 'AND userid = :userid';
        $params['userid'] = $userid;
    }
    $grades = $DB->get_records_sql(
        "SELECT userid, MAX(ability) AS rawgrade, MAX(timefinish) AS dategraded
           FROM {adaptivelearn_attempt}
          WHERE adaptivelearnid = :instanceid AND status = :status AND ability IS NOT NULL $where
       GROUP BY userid", $params);

    $scalesize = 0;
    if ($instance->grade < 0) {
        $scale = $DB->get_field('scale', 'scale', ['id' => -$instance->grade], MUST_EXIST);
        $scalesize = count(explode(',', $scale));
    }
    foreach ($grades as $grade) {
        $share = $grade->rawgrade / level_rule::MAX;
        $grade->rawgrade = $scalesize ? max(1, (int) ceil($share * $scalesize)) : $share * $instance->grade;
    }
    return $grades;
}

/**
 * Send grades to the gradebook.
 *
 * @param stdClass $instance
 * @param int $userid 0 for everyone
 * @param bool $nullifnone
 */
function adaptivelearn_update_grades($instance, $userid = 0, $nullifnone = true) {
    $grades = adaptivelearn_get_user_grades($instance, $userid);
    if (!$grades && $userid && $nullifnone) {
        $grades = [$userid => (object) ['userid' => $userid, 'rawgrade' => null]];
    }
    adaptivelearn_grade_item_update($instance, $grades ?: null);
}

/**
 * Is a scale used by any instance?
 *
 * @param int $scaleid
 * @return bool
 */
function adaptivelearn_scale_used_anywhere($scaleid) {
    global $DB;
    return $scaleid && $DB->record_exists('adaptivelearn', ['grade' => -$scaleid]);
}

/**
 * Serve intro files. Question files go through {@see adaptivelearn_question_pluginfile()}.
 */
function adaptivelearn_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    return false;
}

/**
 * Serve a file belonging to a question in an attempt.
 *
 * @param stdClass $course
 * @param context $context context of the question
 * @param string $component
 * @param string $filearea
 * @param int $qubaid
 * @param int $slot
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 */
function adaptivelearn_question_pluginfile($course, $context, $component, $filearea, $qubaid, $slot,
        $args, $forcedownload, array $options = []) {
    global $DB, $USER;

    $record = $DB->get_record('adaptivelearn_attempt', ['qubaid' => $qubaid], '*', MUST_EXIST);
    $instance = $DB->get_record('adaptivelearn', ['id' => $record->adaptivelearnid], '*', MUST_EXIST);
    [$course, $cm] = get_course_and_cm_from_instance($instance, 'adaptivelearn');
    require_login($course, false, $cm);
    $modcontext = context_module::instance($cm->id);
    if (!adaptivelearn_can_review($record, $course, $cm, $modcontext)) {
        send_file_not_found();
    }

    $attempt = attempt::load($record, $instance, $modcontext);
    $readonly = $attempt->is_finished() || $record->userid != $USER->id;
    if (!$attempt->quba()->check_file_access($slot, $attempt->display_options($readonly),
            $component, $filearea, $args, $forcedownload)) {
        send_file_not_found();
    }

    $file = get_file_storage()->get_file_by_hash(
        sha1("/$context->id/$component/$filearea/" . implode('/', $args)));
    if (!$file || $file->is_directory()) {
        send_file_not_found();
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * May the current user see this attempt?
 *
 * @param stdClass $record attempt record
 * @param stdClass $course
 * @param cm_info|stdClass $cm
 * @param context_module $context
 * @return bool
 */
function adaptivelearn_can_review($record, $course, $cm, $context): bool {
    global $USER;
    if ($record->userid == $USER->id) {
        return has_capability('mod/adaptivelearn:view', $context);
    }
    return has_capability('mod/adaptivelearn:viewreports', $context)
        && groups_user_groups_visible($course, $record->userid, $cm);
}

/**
 * Add the report to the activity navigation.
 *
 * @param settings_navigation $settings
 * @param navigation_node $node
 */
function adaptivelearn_extend_settings_navigation(settings_navigation $settings, navigation_node $node) {
    $cm = $settings->get_page()->cm;
    if ($cm && has_capability('mod/adaptivelearn:viewreports', $cm->context)) {
        $node->add(get_string('report', 'mod_adaptivelearn'),
            new moodle_url('/mod/adaptivelearn/report.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING, null, 'mod_adaptivelearn_report');
    }
}

/**
 * Course reset form.
 *
 * @param MoodleQuickForm $mform
 */
function adaptivelearn_reset_course_form_definition($mform) {
    $mform->addElement('header', 'adaptivelearnheader', get_string('modulenameplural', 'mod_adaptivelearn'));
    $mform->addElement('static', 'adaptivelearndelete', get_string('delete'));
    $mform->addElement('advcheckbox', 'reset_adaptivelearn_attempts', get_string('deleteallattempts', 'mod_adaptivelearn'));
}

/**
 * Course reset form defaults.
 *
 * @param stdClass $course
 * @return array
 */
function adaptivelearn_reset_course_form_defaults($course) {
    return ['reset_adaptivelearn_attempts' => 1];
}

/**
 * Remove all grades of a course.
 *
 * @param int $courseid
 * @param string $type
 */
function adaptivelearn_reset_gradebook($courseid, $type = '') {
    global $DB;
    foreach ($DB->get_records('adaptivelearn', ['course' => $courseid]) as $instance) {
        adaptivelearn_grade_item_update($instance, 'reset');
    }
}

/**
 * Course reset.
 *
 * @param stdClass $data
 * @return array status
 */
function adaptivelearn_reset_userdata($data) {
    if (empty($data->reset_adaptivelearn_attempts)) {
        return [];
    }
    adaptivelearn_delete_attempts(
        'a.adaptivelearnid IN (SELECT id FROM {adaptivelearn} WHERE course = :courseid)',
        ['courseid' => $data->courseid]);
    if (empty($data->reset_gradebook_grades)) {
        adaptivelearn_reset_gradebook($data->courseid);
    }
    return [[
        'component' => get_string('modulenameplural', 'mod_adaptivelearn'),
        'item' => get_string('deleteallattempts', 'mod_adaptivelearn'),
        'error' => false,
    ]];
}
