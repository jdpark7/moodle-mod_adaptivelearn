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

namespace mod_adaptivelearn;

use mod_adaptivelearn\local\level_rule;
use mod_adaptivelearn\local\question_pool;

/**
 * Tests for the adaptive rule.
 *
 * @package    mod_adaptivelearn
 */
#[\PHPUnit\Framework\Attributes\CoversClass(level_rule::class)]
final class level_rule_test extends \advanced_testcase {
    /**
     * Make answered items from [level, fraction] pairs.
     *
     * @param array $pairs
     * @return \stdClass[]
     */
    protected function items(array $pairs): array {
        return array_map(fn($p) => (object) ['level' => $p[0], 'fraction' => $p[1]], $pairs);
    }

    public function test_next_level(): void {
        $this->assertSame(4, level_rule::next_level(3, 1));
        $this->assertSame(2, level_rule::next_level(3, 0));
        $this->assertSame(3, level_rule::next_level(3, 0.5));
        $this->assertSame(5, level_rule::next_level(5, 1));
        $this->assertSame(1, level_rule::next_level(1, 0));
    }

    public function test_is_complete(): void {
        $top = $this->items([[4, 1], [5, 1], [5, 1]]);
        $this->assertTrue(level_rule::is_complete($top, 3, 0));
        $this->assertTrue(level_rule::is_complete($top, 10, 2));
        $this->assertFalse(level_rule::is_complete($top, 10, 3));
        $this->assertFalse(level_rule::is_complete($top, 10, 0));
    }

    public function test_ability(): void {
        $this->assertEquals(0, level_rule::ability([]));
        $this->assertEquals(5, level_rule::ability($this->items([[3, 1], [4, 1], [5, 1], [5, 1], [5, 1]])));
        $this->assertEquals(0, level_rule::ability($this->items([[3, 0], [2, 0], [1, 0], [1, 0], [1, 0]])));
        $this->assertEquals(2.5, level_rule::ability($this->items([[5, 1], [3, 0.5]])));
    }

    public function test_choose(): void {
        $pool = array_map(fn($level) => (object) ['level' => $level], [10 => 1, 20 => 3, 30 => 3, 40 => 5]);
        $this->assertSame(40, level_rule::choose($pool, 5, [], []));
        $this->assertSame(30, level_rule::choose($pool, 3, [20], []));
        $this->assertSame(30, level_rule::choose($pool, 3, [], [20 => 1]));
        $this->assertSame(10, level_rule::choose($pool, 3, [20, 30], []));
        $this->assertNull(level_rule::choose($pool, 3, [10, 20, 30, 40], []));
    }

    public function test_tag_to_level(): void {
        $this->assertSame(3, question_pool::tag_to_level('level_3'));
        $this->assertNull(question_pool::tag_to_level('level_6'));
        $this->assertNull(question_pool::tag_to_level('level_33'));
    }
}
