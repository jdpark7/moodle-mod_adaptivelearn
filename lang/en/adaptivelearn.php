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
 * Language strings (en).
 *
 * @package    mod_adaptivelearn
 */

defined('MOODLE_INTERNAL') || die();

$string['adaptivelearn:addinstance'] = 'Add a new adaptive learning activity';
$string['adaptivelearn:attempt'] = 'Practise in an adaptive learning activity';
$string['adaptivelearn:view'] = 'View an adaptive learning activity';
$string['adaptivelearn:viewreports'] = 'View the results of all students';
$string['adaptivesettings'] = 'Adaptive settings';
$string['alreadysubmitted'] = 'That answer was already submitted. This is the current state of your practice.';
$string['ambiguousquestions'] = 'Questions with more than one level tag: {$a}. The lowest level is used.';
$string['attempt'] = 'Attempt';
$string['categories'] = 'Question categories';
$string['categories_help'] = 'Questions are taken from these categories of the question banks in this course.

Give each question one of the tags level_1 (easiest), level_2, level_3, level_4 or level_5 (hardest). Questions without such a tag, and questions that need manual grading, are not used.';
$string['continueattempt'] = 'Continue practice';
$string['correct'] = 'Correct';
$string['deleteallattempts'] = 'Delete all adaptive learning attempts';
$string['emptylevels'] = 'There are no questions at level {$a}. Students will get questions from the nearest level instead.';
$string['eventattemptfinished'] = 'Adaptive practice finished';
$string['eventattemptstarted'] = 'Adaptive practice started';
$string['finishearly'] = 'Finish now';
$string['giveup'] = 'I don\'t know';
$string['howitworks'] = 'You will get up to {$a} questions, one at a time. After a correct answer the next question is harder; after a wrong one it is easier. You can practise as often as you like, and your best result counts.';
$string['includesubcats'] = 'Include subcategories';
$string['inprogress'] = 'In progress';
$string['leveln'] = 'Level {$a}';
$string['levelreached'] = 'Level reached';
$string['masterycount'] = 'Finish early after';
$string['masterycount_help'] = 'The practice ends before the maximum number of questions if the student answers this many questions in a row correctly at level 5.';
$string['maxquestions'] = 'Maximum number of questions';
$string['maxquestions_help'] = 'The practice ends after this many questions, or sooner if no questions are left. A question is never repeated within one practice.

The level reached is estimated from the later half of the answers, and the grade is that level as a share of 5.';
$string['maxquestionsrange'] = 'Enter a number from 5 to 100.';
$string['modulename'] = 'Adaptive learning';
$string['modulename_help'] = 'Students practise with questions from the question bank. The difficulty of each question depends on whether the previous answer was right or wrong.';
$string['modulenameplural'] = 'Adaptive learning activities';
$string['nextquestion'] = 'Next question';
$string['noattempts'] = 'There are no attempts yet.';
$string['nobanks'] = 'This course has no question bank with categories you can use. Create one first.';
$string['noquestions'] = 'There are no questions to practise yet.';
$string['path'] = 'Levels';
$string['pluginadministration'] = 'Adaptive learning administration';
$string['pluginname'] = 'Adaptive learning';
$string['practiseagain'] = 'Practise again';
$string['privacy:metadata:ability'] = 'The level reached.';
$string['privacy:metadata:adaptivelearn_attempt'] = 'Practice sessions of each user.';
$string['privacy:metadata:adaptivelearn_item'] = 'Questions shown in each practice session.';
$string['privacy:metadata:attempt'] = 'The number of the attempt.';
$string['privacy:metadata:core_question'] = 'Answers are stored by the question subsystem.';
$string['privacy:metadata:fraction'] = 'The score for the question.';
$string['privacy:metadata:level'] = 'The level of the question.';
$string['privacy:metadata:timeanswered'] = 'When the question was answered.';
$string['privacy:metadata:timefinish'] = 'When the attempt was finished.';
$string['privacy:metadata:timestart'] = 'When the attempt was started.';
$string['privacy:metadata:userid'] = 'The user who practised.';
$string['questions'] = 'Questions';
$string['questionsbylevel'] = 'Questions available at each level';
$string['questionxofy'] = 'Question {$a->x} of up to {$a->y}';
$string['report'] = 'Results';
$string['review'] = 'Review';
$string['showresult'] = 'Show result';
$string['startattempt'] = 'Start practice';
$string['started'] = 'Started';
$string['startlevel'] = 'Starting level';
$string['untaggedquestions'] = 'Questions without a level tag, which are not used: {$a}. Add a tag from level_1 to level_5.';
$string['yourattempts'] = 'Your practice so far';
