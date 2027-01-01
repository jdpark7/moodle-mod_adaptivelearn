# Adaptive learning (mod_adaptivelearn)

A Moodle activity that gives students questions from the question bank one at a time and adjusts the difficulty to their answers.

[한국어 설명](#한국어)

## Requirements

Moodle 5.2. This is a beta version.

## Installation

From the Moodle root folder:

```
git clone https://github.com/jdpark7/moodle-mod_adaptivelearn.git public/mod/adaptivelearn
php admin/cli/upgrade.php
```

## Usage

1. Tag each question in the question bank with one of `level_1` (easiest) to `level_5` (hardest).
2. Add an **Adaptive learning** activity to the course and select the question categories.

Questions without a level tag, and questions that need manual grading, are not used. To try the activity, import one of the files in `examples/` into a question bank as Moodle XML: 30 IoT questions, six per level, in English or Korean.

## How it works

- A correct answer raises the level by one, a wrong answer or "I don't know" lowers it by one, and a partially correct answer keeps it.
- Feedback is shown after each question, and no question is repeated within an attempt. If no question is left at the wanted level, the nearest level is used.
- An attempt ends after the maximum number of questions, when no questions are left, or after a set number of correct answers in a row at level 5.
- The level reached is the average of (question level − 1 + score) over the later half of the answers. The grade is that level divided by 5, and the best attempt counts.

The rule is in `classes/local/level_rule.php`, separate from the rest of the code.

## Limitations

- Course backups include the activity settings, but not student attempts.
- Duplicating the activity and restoring backups have not been tested yet.

## 한국어

문제은행의 문제를 한 번에 하나씩 내고, 학생의 답에 따라 다음 문제의 난이도를 조절하는 Moodle 활동입니다. Moodle 5.2가 필요하며, 현재 베타 버전입니다.

1. 문제은행의 문제에 `level_1`(가장 쉬움)~`level_5`(가장 어려움) 태그를 하나씩 붙입니다.
2. 강좌에 **적응형 학습** 활동을 추가하고 문제 카테고리를 선택합니다.

맞히면 난이도가 한 단계 올라가고, 틀리거나 "모르겠어요"를 누르면 한 단계 내려갑니다. 부분 정답이면 그대로 유지됩니다. `examples/` 폴더에 시험용 IoT 문제 30개(한국어, 영어)가 있습니다.

## License

[GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html)
