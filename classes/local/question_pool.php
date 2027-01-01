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

namespace mod_adaptivelearn\local;

use core_question\local\bank\question_bank_helper;
use core_question\local\bank\question_version_status;

/**
 * Finds the usable questions of an activity and their difficulty levels.
 *
 * @package    mod_adaptivelearn
 */
class question_pool {
    /** Difficulty tags are this prefix and a number, e.g. level_3. */
    const TAG_PREFIX = 'level_';

    /** @var array question bank entry id => (object) [questionid, level] */
    public array $questions = [];
    /** @var int automatically graded questions that have no difficulty tag */
    public int $untagged = 0;
    /** @var int questions with more than one difficulty tag; the lowest is used */
    public int $ambiguous = 0;

    /**
     * Load the pool: the latest ready version of each question.
     *
     * @param \stdClass $instance adaptivelearn record
     */
    public function __construct(\stdClass $instance) {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');

        $categoryids = self::category_ids($instance);
        if (!$categoryids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED, 'cat');
        $sql = "SELECT q.id, q.qtype, qv.questionbankentryid
                  FROM {question} q
                  JOIN {question_versions} qv ON qv.questionid = q.id
                  JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                 WHERE qbe.questioncategoryid $insql
                       AND q.parent = 0
                       AND qv.version = (SELECT MAX(v.version)
                                           FROM {question_versions} v
                                          WHERE v.questionbankentryid = qbe.id
                                                AND v.status = :ready)";
        $params['ready'] = question_version_status::QUESTION_STATUS_READY;
        $records = array_filter($DB->get_records_sql($sql, $params), fn($q) => self::is_usable_type($q->qtype));
        if (!$records) {
            return;
        }

        $levels = [];
        foreach (array_chunk(array_keys($records), 1000) as $ids) {
            foreach (\core_tag_tag::get_items_tags('core_question', 'question', $ids) as $questionid => $tags) {
                foreach ($tags as $tag) {
                    $level = self::tag_to_level($tag->name);
                    if ($level !== null) {
                        $levels[$questionid][$level] = $level;
                    }
                }
            }
        }
        foreach ($records as $q) {
            if (empty($levels[$q->id])) {
                $this->untagged++;
                continue;
            }
            if (count($levels[$q->id]) > 1) {
                $this->ambiguous++;
            }
            $this->questions[$q->questionbankentryid] = (object) [
                'questionid' => (int) $q->id,
                'level' => min($levels[$q->id]),
            ];
        }
    }

    /**
     * Number of questions at each level.
     *
     * @return int[] level => count
     */
    public function count_by_level(): array {
        $counts = array_fill_keys(range(level_rule::MIN, level_rule::MAX), 0);
        foreach ($this->questions as $question) {
            $counts[$question->level]++;
        }
        return $counts;
    }

    /**
     * Convert a tag name to a level.
     *
     * @param string $name
     * @return int|null null if this is not a difficulty tag
     */
    public static function tag_to_level(string $name): ?int {
        $pattern = '/^' . self::TAG_PREFIX . '([' . level_rule::MIN . '-' . level_rule::MAX . '])$/i';
        return preg_match($pattern, trim($name), $matches) ? (int) $matches[1] : null;
    }

    /**
     * Only types that are graded automatically can drive the difficulty.
     *
     * @param string $qtype
     * @return bool
     */
    protected static function is_usable_type(string $qtype): bool {
        if (!\question_bank::is_qtype_installed($qtype)) {
            return false;
        }
        $type = \question_bank::get_qtype($qtype);
        return $type->is_real_question_type() && $type->is_usable_by_random() && !$type->is_manual_graded();
    }

    /**
     * The selected categories, with their subcategories if wanted.
     *
     * @param \stdClass $instance
     * @return int[]
     */
    protected static function category_ids(\stdClass $instance): array {
        global $DB;
        $ids = array_filter(array_map('intval', explode(',', (string) $instance->categories)));
        if (!$ids) {
            return [];
        }
        // Ignore categories deleted since the activity was set up.
        $ids = array_keys($DB->get_records_list('question_categories', 'id', $ids, '', 'id'));
        if ($instance->includesubcats) {
            $all = [];
            foreach ($ids as $id) {
                $all += question_categorylist($id);
            }
            $ids = array_values($all);
        }
        return $ids;
    }

    /**
     * Categories a teacher may choose: those of every question bank in the course.
     *
     * @param int $courseid
     * @param int[] $current category ids already selected, always offered
     * @return string[] category id => label
     */
    public static function category_options(int $courseid, array $current = []): array {
        global $DB;
        $options = [];
        $banks = question_bank_helper::get_banks_for_course(
            \core\context\course::instance($courseid),
            includeprivate: true,
        );
        foreach ($banks as $bank) {
            $context = $bank->cminfo->context;
            $categories = $DB->get_records_select('question_categories', 'contextid = ? AND parent <> 0',
                [$context->id], 'sortorder, name', 'id, name');
            foreach ($categories as $category) {
                $options[$category->id] = $bank->cminfo->get_formatted_name() . ': '
                    . format_string($category->name, true, ['context' => $context]);
            }
        }
        $missing = array_diff($current, array_keys($options));
        if ($missing) {
            foreach ($DB->get_records_list('question_categories', 'id', $missing, '', 'id, name, contextid') as $category) {
                $options[$category->id] = format_string($category->name, true, ['context' => $category->contextid]);
            }
        }
        return $options;
    }
}
