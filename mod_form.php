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
 * Activity settings form.
 *
 * @package    mod_adaptivelearn
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

use mod_adaptivelearn\local\level_rule;
use mod_adaptivelearn\local\question_pool;

/**
 * Activity settings form.
 */
class mod_adaptivelearn_mod_form extends moodleform_mod {
    #[\Override]
    public function definition() {
        global $CFG;
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', empty($CFG->formatstringstriptags) ? PARAM_CLEANHTML : PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement('header', 'questionshdr', get_string('questions', 'mod_adaptivelearn'));
        $mform->setExpanded('questionshdr');
        $current = array_filter(explode(',', (string) ($this->current->categories ?? '')));
        $options = question_pool::category_options($this->get_course()->id, $current);
        $mform->addElement('autocomplete', 'categories', get_string('categories', 'mod_adaptivelearn'), $options,
            ['multiple' => true, 'noselectionstring' => get_string('choosedots')]);
        $mform->addRule('categories', null, 'required', null, 'client');
        $mform->addHelpButton('categories', 'categories', 'mod_adaptivelearn');
        if (!$options) {
            $mform->addElement('static', 'nobanks', '', get_string('nobanks', 'mod_adaptivelearn'));
        }
        $mform->addElement('selectyesno', 'includesubcats', get_string('includesubcats', 'mod_adaptivelearn'));
        $mform->setDefault('includesubcats', 1);

        $mform->addElement('header', 'adaptivehdr', get_string('adaptivesettings', 'mod_adaptivelearn'));
        $mform->setExpanded('adaptivehdr');
        $levels = [];
        foreach (range(level_rule::MIN, level_rule::MAX) as $level) {
            $levels[$level] = get_string('leveln', 'mod_adaptivelearn', $level);
        }
        $mform->addElement('select', 'startlevel', get_string('startlevel', 'mod_adaptivelearn'), $levels);
        $mform->setDefault('startlevel', 3);

        $mform->addElement('text', 'maxquestions', get_string('maxquestions', 'mod_adaptivelearn'), ['size' => 4]);
        $mform->setType('maxquestions', PARAM_INT);
        $mform->setDefault('maxquestions', 10);
        $mform->addHelpButton('maxquestions', 'maxquestions', 'mod_adaptivelearn');

        $mform->addElement('select', 'masterycount', get_string('masterycount', 'mod_adaptivelearn'),
            [0 => get_string('never')] + array_combine(range(2, 10), range(2, 10)));
        $mform->setDefault('masterycount', 3);
        $mform->addHelpButton('masterycount', 'masterycount', 'mod_adaptivelearn');

        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    #[\Override]
    public function data_preprocessing(&$defaultvalues) {
        parent::data_preprocessing($defaultvalues);
        if (isset($defaultvalues['categories']) && !is_array($defaultvalues['categories'])) {
            $defaultvalues['categories'] = array_filter(explode(',', $defaultvalues['categories']));
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['categories'])) {
            $errors['categories'] = get_string('required');
        }
        if ($data['maxquestions'] < 5 || $data['maxquestions'] > 100) {
            $errors['maxquestions'] = get_string('maxquestionsrange', 'mod_adaptivelearn');
        }
        return $errors;
    }
}
