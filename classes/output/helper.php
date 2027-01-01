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

namespace mod_adaptivelearn\output;

use core\output\html_writer;
use core_table\output\html_table;
use mod_adaptivelearn\local\attempt;
use mod_adaptivelearn\local\level_rule;
use mod_adaptivelearn\local\question_pool;

/**
 * Page parts used in more than one place.
 *
 * @package    mod_adaptivelearn
 */
class helper {
    /**
     * Number of questions at each level, with warnings, for teachers.
     *
     * @param question_pool $pool
     * @return string
     */
    public static function pool_summary(question_pool $pool): string {
        global $OUTPUT;
        $counts = $pool->count_by_level();
        $table = new html_table();
        $table->caption = get_string('questionsbylevel', 'mod_adaptivelearn');
        $table->attributes['class'] = 'table generaltable w-auto';
        $table->head = array_map(fn($level) => get_string('leveln', 'mod_adaptivelearn', $level), array_keys($counts));
        $table->data = [array_values($counts)];
        $output = html_writer::table($table);

        $empty = array_keys($counts, 0, true);
        if ($empty) {
            $output .= $OUTPUT->notification(
                get_string('emptylevels', 'mod_adaptivelearn', implode(', ', $empty)), 'warning', false);
        }
        if ($pool->untagged) {
            $output .= $OUTPUT->notification(
                get_string('untaggedquestions', 'mod_adaptivelearn', $pool->untagged), 'warning', false);
        }
        if ($pool->ambiguous) {
            $output .= $OUTPUT->notification(
                get_string('ambiguousquestions', 'mod_adaptivelearn', $pool->ambiguous), 'warning', false);
        }
        return $output;
    }

    /**
     * Table of attempts.
     *
     * @param \stdClass[] $attempts attempt records, with user name fields if $showuser
     * @param \stdClass $instance
     * @param bool $link link to the review page
     * @param bool $showuser
     * @return string
     */
    public static function attempts_table(array $attempts, \stdClass $instance, bool $link = true, bool $showuser = false): string {
        global $DB;
        $items = [];
        [$insql, $params] = $DB->get_in_or_equal(array_column($attempts, 'id'));
        $records = $DB->get_records_select('adaptivelearn_item', "attemptid $insql AND fraction IS NOT NULL",
            $params, 'attemptid, slot', 'id, attemptid, level, fraction');
        foreach ($records as $item) {
            $items[$item->attemptid][] = $item;
        }

        $strings = ['attempt', 'started', 'path', 'correct', 'levelreached'];
        $table = new html_table();
        $table->attributes['class'] = 'table generaltable';
        $table->head = array_map(fn($name) => get_string($name, 'mod_adaptivelearn'), $strings);
        if ($instance->grade > 0) {
            $table->head[] = get_string('gradenoun');
        }
        if ($showuser) {
            array_unshift($table->head, get_string('user'));
        }
        if ($link) {
            $table->head[] = '';
        }

        foreach ($attempts as $record) {
            $answered = $items[$record->id] ?? [];
            $finished = $record->status == attempt::FINISHED;
            $correct = count(array_filter($answered, fn($item) => level_rule::is_correct((float) $item->fraction)));
            $row = [
                $record->attempt,
                userdate($record->timestart, get_string('strftimedatetimeshort', 'langconfig')),
                self::path($answered),
                $correct . ' / ' . count($answered),
            ];
            if (!$finished) {
                $row[] = get_string('inprogress', 'mod_adaptivelearn');
            } else {
                $row[] = $record->ability === null ? '-' : format_float($record->ability, 1) . ' / ' . level_rule::MAX;
            }
            if ($instance->grade > 0) {
                $row[] = $record->ability === null ? '-'
                    : format_float($record->ability / level_rule::MAX * $instance->grade, 1) . ' / ' . (int) $instance->grade;
            }
            if ($showuser) {
                array_unshift($row, fullname($record));
            }
            if ($link) {
                $row[] = html_writer::link(new \core\url('/mod/adaptivelearn/review.php', ['attempt' => $record->id]),
                    get_string($finished || $showuser ? 'review' : 'continueattempt', 'mod_adaptivelearn'));
            }
            $table->data[] = $row;
        }
        return html_writer::table($table);
    }

    /**
     * The levels a student went through, e.g. 3 ✓ 4 ✗ 3 ✓.
     *
     * @param \stdClass[] $items answered items in order
     * @return string
     */
    protected static function path(array $items): string {
        $output = '';
        foreach ($items as $item) {
            if (level_rule::is_correct((float) $item->fraction)) {
                [$sign, $name, $class] = ['✓', 'correct', 'bg-success text-white'];
            } else if ($item->fraction <= level_rule::TOLERANCE) {
                [$sign, $name, $class] = ['✗', 'incorrect', 'bg-danger text-white'];
            } else {
                [$sign, $name, $class] = ['~', 'partiallycorrect', 'bg-warning text-dark'];
            }
            $label = get_string('leveln', 'mod_adaptivelearn', $item->level) . ': ' . get_string($name, 'question');
            $output .= html_writer::span(
                html_writer::span("$item->level $sign", '', ['aria-hidden' => 'true'])
                    . html_writer::span($label, 'visually-hidden'),
                "badge $class me-1", ['title' => $label]);
        }
        return $output ?: '-';
    }
}
