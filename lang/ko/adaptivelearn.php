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
 * Language strings (ko).
 *
 * @package    mod_adaptivelearn
 */

defined('MOODLE_INTERNAL') || die();

$string['adaptivelearn:addinstance'] = '새 적응형 학습 활동 추가';
$string['adaptivelearn:attempt'] = '적응형 학습 활동에서 문제 풀기';
$string['adaptivelearn:view'] = '적응형 학습 활동 보기';
$string['adaptivelearn:viewreports'] = '모든 학생의 결과 보기';
$string['adaptivesettings'] = '적응형 설정';
$string['alreadysubmitted'] = '이미 제출한 답입니다. 현재 진행 상태를 표시합니다.';
$string['ambiguousquestions'] = '난이도 태그가 두 개 이상인 문제: {$a}개. 가장 낮은 난이도를 사용합니다.';
$string['attempt'] = '회차';
$string['categories'] = '문제 카테고리';
$string['categories_help'] = '이 강좌의 문제은행에서 선택한 카테고리의 문제를 출제합니다.

각 문제에 level_1(가장 쉬움), level_2, level_3, level_4, level_5(가장 어려움) 태그 중 하나를 붙여 주세요. 난이도 태그가 없는 문제와 직접 채점해야 하는 문제는 출제되지 않습니다.';
$string['continueattempt'] = '이어서 풀기';
$string['correct'] = '정답 수';
$string['deleteallattempts'] = '적응형 학습의 모든 응시 기록 삭제';
$string['emptylevels'] = '난이도 {$a}에 문제가 없습니다. 학생에게는 가장 가까운 난이도의 문제가 대신 출제됩니다.';
$string['eventattemptfinished'] = '적응형 학습 완료';
$string['eventattemptstarted'] = '적응형 학습 시작';
$string['finishearly'] = '지금 끝내기';
$string['giveup'] = '모르겠어요';
$string['howitworks'] = '문제가 한 번에 하나씩, 최대 {$a}개 출제됩니다. 맞히면 더 어려운 문제가, 틀리면 더 쉬운 문제가 나옵니다. 여러 번 연습할 수 있으며 가장 좋은 결과가 반영됩니다.';
$string['includesubcats'] = '하위 카테고리 포함';
$string['inprogress'] = '진행 중';
$string['leveln'] = '난이도 {$a}';
$string['levelreached'] = '도달한 난이도';
$string['masterycount'] = '조기 종료 기준';
$string['masterycount_help'] = '학생이 난이도 5의 문제를 이 횟수만큼 연속으로 맞히면 최대 문제 수에 도달하지 않아도 연습이 끝납니다.';
$string['maxquestions'] = '최대 문제 수';
$string['maxquestions_help'] = '이 수만큼 문제를 풀거나 남은 문제가 없으면 연습이 끝납니다. 한 번의 연습에서 같은 문제는 다시 나오지 않습니다.

도달한 난이도는 후반부 절반의 답으로 계산하며, 성적은 그 난이도를 5로 나눈 비율입니다.';
$string['maxquestionsrange'] = '5에서 100 사이의 숫자를 입력하세요.';
$string['modulename'] = '적응형 학습';
$string['modulename_help'] = '학생이 문제은행의 문제로 연습합니다. 이전 문제를 맞혔는지 틀렸는지에 따라 다음 문제의 난이도가 달라집니다.';
$string['modulenameplural'] = '적응형 학습 활동';
$string['nextquestion'] = '다음 문제';
$string['noattempts'] = '아직 응시 기록이 없습니다.';
$string['nobanks'] = '이 강좌에 사용할 수 있는 문제은행 카테고리가 없습니다. 먼저 문제은행을 만들어 주세요.';
$string['noquestions'] = '아직 연습할 문제가 없습니다.';
$string['path'] = '난이도 경로';
$string['pluginadministration'] = '적응형 학습 관리';
$string['pluginname'] = '적응형 학습';
$string['practiseagain'] = '다시 연습하기';
$string['privacy:metadata:ability'] = '도달한 난이도.';
$string['privacy:metadata:adaptivelearn_attempt'] = '사용자별 연습 기록.';
$string['privacy:metadata:adaptivelearn_item'] = '각 연습에서 출제된 문제.';
$string['privacy:metadata:attempt'] = '회차 번호.';
$string['privacy:metadata:core_question'] = '답안은 문제 하위 시스템에 저장됩니다.';
$string['privacy:metadata:fraction'] = '문제의 점수.';
$string['privacy:metadata:level'] = '문제의 난이도.';
$string['privacy:metadata:timeanswered'] = '문제에 답한 시각.';
$string['privacy:metadata:timefinish'] = '연습을 마친 시각.';
$string['privacy:metadata:timestart'] = '연습을 시작한 시각.';
$string['privacy:metadata:userid'] = '연습한 사용자.';
$string['questions'] = '문제';
$string['questionsbylevel'] = '난이도별 출제 가능한 문제 수';
$string['questionxofy'] = '문제 {$a->x} / 최대 {$a->y}';
$string['report'] = '결과';
$string['review'] = '다시 보기';
$string['showresult'] = '결과 보기';
$string['startattempt'] = '연습 시작';
$string['started'] = '시작 시각';
$string['startlevel'] = '시작 난이도';
$string['untaggedquestions'] = '난이도 태그가 없어 출제되지 않는 문제: {$a}개. level_1~level_5 태그를 붙여 주세요.';
$string['yourattempts'] = '나의 연습 기록';
