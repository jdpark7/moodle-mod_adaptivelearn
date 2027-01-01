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
 * The adaptive algorithm. Pure functions with no database access, so that the
 * rule can be tested alone, or later replaced (for example by an IRT model).
 *
 * @package    mod_adaptivelearn
 */
class level_rule {
    /** Easiest level. */
    const MIN = 1;
    /** Hardest level. */
    const MAX = 5;
    /** Fractions this close to 0 or 1 count as wrong or right. */
    const TOLERANCE = 0.00001;

    /**
     * Was the answer fully correct?
     *
     * @param float $fraction
     * @return bool
     */
    public static function is_correct(float $fraction): bool {
        return $fraction >= 1 - self::TOLERANCE;
    }

    /**
     * Right answer: one level up. Wrong: one level down. Partially right: stay.
     *
     * @param int $level level of the question just answered
     * @param float $fraction score for it, 0 to 1
     * @return int level wanted for the next question
     */
    public static function next_level(int $level, float $fraction): int {
        if (self::is_correct($fraction)) {
            $level++;
        } else if ($fraction <= self::TOLERANCE) {
            $level--;
        }
        return max(self::MIN, min(self::MAX, $level));
    }

    /**
     * Should the attempt end now?
     *
     * @param array $items answered items in order, each with ->level and ->fraction
     * @param int $maxquestions
     * @param int $masterycount correct answers in a row at the top level that end the attempt, 0 = off
     * @return bool
     */
    public static function is_complete(array $items, int $maxquestions, int $masterycount): bool {
        if (count($items) >= $maxquestions) {
            return true;
        }
        if ($masterycount <= 0 || count($items) < $masterycount) {
            return false;
        }
        foreach (array_slice($items, -$masterycount) as $item) {
            if ($item->level < self::MAX || !self::is_correct((float) $item->fraction)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Estimate the level reached, from 0 to 5.
     *
     * Each answer is worth (level - 1 + fraction). The later half of the answers is
     * averaged, because the earlier ones are spent finding the right level.
     *
     * @param array $items answered items in order, each with ->level and ->fraction
     * @return float
     */
    public static function ability(array $items): float {
        if (!$items) {
            return 0.0;
        }
        $recent = array_slice(array_values($items), -(int) ceil(count($items) / 2));
        $sum = 0;
        foreach ($recent as $item) {
            $sum += $item->level - 1 + max(0, min(1, (float) $item->fraction));
        }
        return $sum / count($recent);
    }

    /**
     * Choose a question: nearest level first (the easier one on a tie), then
     * least often seen by this student, then at random.
     *
     * @param array $pool question bank entry id => object with ->level
     * @param int $target level wanted
     * @param int[] $exclude entry ids already used in this attempt
     * @param int[] $seen entry id => times seen in earlier attempts
     * @return int|null entry id, or null if nothing is left
     */
    public static function choose(array $pool, int $target, array $exclude, array $seen): ?int {
        $best = null;
        $candidates = [];
        foreach (array_diff_key($pool, array_flip($exclude)) as $id => $question) {
            $rank = [abs($question->level - $target), $question->level, $seen[$id] ?? 0];
            $order = $best === null ? -1 : $rank <=> $best;
            if ($order < 0) {
                $best = $rank;
                $candidates = [$id];
            } else if ($order === 0) {
                $candidates[] = $id;
            }
        }
        return $candidates ? $candidates[random_int(0, count($candidates) - 1)] : null;
    }
}
