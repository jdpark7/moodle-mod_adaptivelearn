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

/**
 * One practice session. The question engine stores and grades the answers;
 * this class decides which question comes next.
 *
 * @package    mod_adaptivelearn
 */
class attempt {
    /** Attempt is open. */
    const IN_PROGRESS = 0;
    /** Attempt is finished. */
    const FINISHED = 1;

    /** @var \question_usage_by_activity|null */
    protected ?\question_usage_by_activity $quba = null;
    /** @var array slot => item record, in order */
    protected array $items;

    /**
     * Use {@see load()} or {@see start_or_resume()}.
     *
     * @param \stdClass $record adaptivelearn_attempt record
     * @param \stdClass $instance adaptivelearn record
     * @param \core\context\module $context
     */
    protected function __construct(
        /** @var \stdClass attempt record */
        public readonly \stdClass $record,
        /** @var \stdClass activity record */
        public readonly \stdClass $instance,
        /** @var \core\context\module activity context */
        public readonly \core\context\module $context,
    ) {
        $this->load_items();
    }

    /**
     * Load an attempt.
     *
     * @param \stdClass $record
     * @param \stdClass $instance
     * @param \core\context\module $context
     * @return self
     */
    public static function load(\stdClass $record, \stdClass $instance, \core\context\module $context): self {
        return new self($record, $instance, $context);
    }

    /**
     * Continue the user's open attempt, or start a new one.
     *
     * @param \stdClass $instance
     * @param \core\context\module $context
     * @param int $userid
     * @return self
     */
    public static function start_or_resume(\stdClass $instance, \core\context\module $context, int $userid): self {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');

        // Two clicks on the start button must not make two attempts.
        $lock = self::lock("start_{$instance->id}_{$userid}");
        try {
            $conditions = ['adaptivelearnid' => $instance->id, 'userid' => $userid];
            $open = $DB->get_records('adaptivelearn_attempt', $conditions + ['status' => self::IN_PROGRESS], 'attempt DESC', '*', 0, 1);
            if ($open) {
                return new self(reset($open), $instance, $context);
            }
            $pool = new question_pool($instance);
            if (!$pool->questions) {
                throw new \moodle_exception('noquestions', 'mod_adaptivelearn',
                    new \moodle_url('/mod/adaptivelearn/view.php', ['id' => $context->instanceid]));
            }

            $transaction = $DB->start_delegated_transaction();
            $quba = \question_engine::make_questions_usage_by_activity('mod_adaptivelearn', $context);
            $quba->set_preferred_behaviour('immediatefeedback');
            \question_engine::save_questions_usage_by_activity($quba);
            $last = (int) $DB->get_field('adaptivelearn_attempt', 'MAX(attempt)', $conditions);
            $record = (object) ($conditions + [
                'attempt' => $last + 1,
                'qubaid' => $quba->get_id(),
                'status' => self::IN_PROGRESS,
                'currentlevel' => $instance->startlevel,
                'ability' => null,
                'timestart' => time(),
                'timemodified' => time(),
                'timefinish' => 0,
            ]);
            $record->id = $DB->insert_record('adaptivelearn_attempt', $record);
            $attempt = new self($record, $instance, $context);
            $attempt->add_question($pool);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        \mod_adaptivelearn\event\attempt_started::create_from_attempt($attempt)->trigger();
        return $attempt;
    }

    /**
     * Grade the answer in the current request.
     *
     * @param bool $giveup the student does not know the answer: count it as wrong
     * @param array|null $postdata for tests only, instead of $_POST
     */
    public function process_answer(bool $giveup = false, ?array $postdata = null): void {
        global $DB;
        $lock = self::lock("attempt_{$this->record->id}");
        try {
            $this->reload();
            $item = $this->current_item();
            if ($this->is_finished() || !$item || $item->fraction !== null) {
                return;
            }
            $quba = $this->quba();
            if ($giveup) {
                $quba->finish_question($item->slot);
            } else {
                $quba->process_all_actions(null, $postdata);
            }

            $transaction = $DB->start_delegated_transaction();
            \question_engine::save_questions_usage_by_activity($quba);
            // An incomplete answer leaves the question open, and the student is told why.
            if ($quba->get_question_state($item->slot)->is_finished()) {
                $fraction = $giveup ? 0.0 : (float) $quba->get_question_fraction($item->slot);
                $item->fraction = max(0, min(1, $fraction));
                $item->timeanswered = time();
                $DB->update_record('adaptivelearn_item', $item);
                $this->record->currentlevel = level_rule::next_level((int) $item->level, $item->fraction);
            }
            $this->record->timemodified = time();
            $DB->update_record('adaptivelearn_attempt', $this->record);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
    }

    /**
     * Move on after an answered question: show another one, or finish.
     */
    public function advance(): void {
        $lock = self::lock("attempt_{$this->record->id}");
        $finished = false;
        try {
            $this->reload();
            $item = $this->current_item();
            if ($this->is_finished() || ($item && $item->fraction === null)) {
                return;
            }
            $complete = level_rule::is_complete($this->answered_items(),
                (int) $this->instance->maxquestions, (int) $this->instance->masterycount);
            if ($complete || !$this->add_question(new question_pool($this->instance))) {
                $this->close();
                $finished = true;
            }
        } finally {
            $lock->release();
        }
        if ($finished) {
            $this->after_finish();
        }
    }

    /**
     * End the attempt now at the student's request. An unanswered question is not counted.
     */
    public function finish(): void {
        $lock = self::lock("attempt_{$this->record->id}");
        try {
            $this->reload();
            if ($this->is_finished()) {
                return;
            }
            $this->close();
        } finally {
            $lock->release();
        }
        $this->after_finish();
    }

    /**
     * Will the attempt end after the question just answered?
     *
     * @return bool
     */
    public function is_last_question(): bool {
        return level_rule::is_complete($this->answered_items(),
            (int) $this->instance->maxquestions, (int) $this->instance->masterycount);
    }

    /**
     * Is the attempt finished?
     *
     * @return bool
     */
    public function is_finished(): bool {
        return (int) $this->record->status === self::FINISHED;
    }

    /**
     * The question being shown.
     *
     * @return \stdClass|null item record
     */
    public function current_item(): ?\stdClass {
        return $this->items ? end($this->items) : null;
    }

    /**
     * All questions shown so far.
     *
     * @return \stdClass[] slot => item record
     */
    public function items(): array {
        return $this->items;
    }

    /**
     * The questions answered so far, in order.
     *
     * @return \stdClass[]
     */
    public function answered_items(): array {
        return array_values(array_filter($this->items, fn($item) => $item->fraction !== null));
    }

    /**
     * The question usage.
     *
     * @return \question_usage_by_activity
     */
    public function quba(): \question_usage_by_activity {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $this->quba ??= \question_engine::load_questions_usage_by_activity($this->record->qubaid);
        return $this->quba;
    }

    /**
     * How to show questions. The behaviour hides feedback until a question is answered.
     *
     * @param bool $readonly
     * @return \question_display_options
     */
    public function display_options(bool $readonly = false): \question_display_options {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $options = new \question_display_options();
        $options->context = $this->context;
        $options->readonly = $readonly;
        $options->flags = \question_display_options::HIDDEN;
        $options->marks = \question_display_options::HIDDEN;
        $options->manualcomment = \question_display_options::HIDDEN;
        $options->history = \question_display_options::HIDDEN;
        return $options;
    }

    /**
     * Pick the next question and add it to the attempt.
     *
     * @param question_pool $pool
     * @return bool false if no question is left
     */
    protected function add_question(question_pool $pool): bool {
        global $DB;
        $seen = $DB->get_records_sql_menu(
            "SELECT i.questionbankentryid, COUNT(1)
               FROM {adaptivelearn_item} i
               JOIN {adaptivelearn_attempt} a ON a.id = i.attemptid
              WHERE a.adaptivelearnid = ? AND a.userid = ? AND a.id <> ?
           GROUP BY i.questionbankentryid",
            [$this->instance->id, $this->record->userid, $this->record->id]);
        $used = array_map(fn($item) => (int) $item->questionbankentryid, $this->items);
        $entryid = level_rule::choose($pool->questions, (int) $this->record->currentlevel, $used, $seen);
        if ($entryid === null) {
            return false;
        }

        $chosen = $pool->questions[$entryid];
        $quba = $this->quba();
        $slot = $quba->add_question(\question_bank::load_question($chosen->questionid), 1);
        $quba->start_question($slot);

        $transaction = $DB->start_delegated_transaction();
        \question_engine::save_questions_usage_by_activity($quba);
        $DB->insert_record('adaptivelearn_item', (object) [
            'attemptid' => $this->record->id,
            'slot' => $slot,
            'questionbankentryid' => $entryid,
            'level' => $chosen->level,
            'fraction' => null,
            'timecreated' => time(),
            'timeanswered' => 0,
        ]);
        $transaction->allow_commit();
        $this->load_items();
        return true;
    }

    /**
     * Store the result. Call with the attempt locked.
     */
    protected function close(): void {
        global $DB;
        $answered = $this->answered_items();
        $this->record->status = self::FINISHED;
        $this->record->ability = $answered ? level_rule::ability($answered) : null;
        $this->record->timefinish = $this->record->timemodified = time();
        $DB->update_record('adaptivelearn_attempt', $this->record);
    }

    /**
     * Update the gradebook and log the event.
     */
    protected function after_finish(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/adaptivelearn/lib.php');
        adaptivelearn_update_grades($this->instance, (int) $this->record->userid);
        \mod_adaptivelearn\event\attempt_finished::create_from_attempt($this)->trigger();
    }

    /**
     * Read the current state again, after getting the lock.
     */
    protected function reload(): void {
        global $DB;
        $fresh = $DB->get_record('adaptivelearn_attempt', ['id' => $this->record->id], '*', MUST_EXIST);
        foreach ($fresh as $field => $value) {
            $this->record->$field = $value;
        }
        $this->quba = null;
        $this->load_items();
    }

    /**
     * Load the items.
     */
    protected function load_items(): void {
        global $DB;
        $this->items = [];
        foreach ($DB->get_records('adaptivelearn_item', ['attemptid' => $this->record->id], 'slot') as $item) {
            $this->items[$item->slot] = $item;
        }
    }

    /**
     * Get a lock, or fail with a message.
     *
     * @param string $key
     * @return \core\lock\lock
     */
    protected static function lock(string $key): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('mod_adaptivelearn')->get_lock($key, 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        return $lock;
    }
}
