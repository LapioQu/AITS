# Assessment System Research Spec

## 1. Purpose

Assessment system у production-версії повинен бути окремим ядром LMS, а не “блоком тесту”. Він має підтримувати реальні викладацькі сценарії:

- створення question bank;
- побудову контрольних і practice tests;
- призначення тестів групам і студентам;
- збереження спроб;
- оцінювання;
- gradebook;
- зв'язок результатів із student model і adaptive logic.

## 2. Research Basis

| Source | What we take |
| --- | --- |
| Moodle Quiz activity | attempt lifecycle, quiz configuration, formative and summative usage |
| Moodle Question bank | reusable question repository |
| Canvas role/gradebook model | teacher-facing grading and student/course management |
| Open edX components | content and problem objects as first-class course items |

## 3. Findings From Sources

### 3.1 Moodle Quiz

- Quiz activity використовується і для formative, і для summative assessment.
- Questions зберігаються окремо в question bank і можуть повторно використовуватись у різних tests.
- Quiz flow включає navigation, saved state, multiple attempts, reports і grading.

### 3.2 Moodle Question Bank

- Питання не повинні жити тільки всередині конкретного test entity.
- Course-level reuse питання є нормою production LMS.

### 3.3 Canvas

- Teacher operations навколо grading, people і course objects пов'язані з реальним workflow, а не з isolated widget.
- Grade-related actions мають бути видимі й відтворювані.

### 3.4 Open edX

- Problems є first-class course components, а не випадковими картками.
- Assessment content має бути частиною загальної course hierarchy.

## 4. Production Decisions

### 4.1 Assessment hierarchy

`Question Bank -> Test Template -> Assignment -> Test Attempt -> Gradebook`

### 4.2 Core entities

| Entity | Purpose |
| --- | --- |
| `QuestionCategory` | категоризація банку питань |
| `Question` | незалежне питання з версійністю |
| `AnswerOption` | варіанти для closed-response items |
| `Rubric` | критерії для manual grading |
| `Test` | шаблон тесту |
| `TestSection` | логічний блок тесту |
| `Assignment` | призначений тест для course/group/student |
| `TestAttempt` | окрема спроба студента |
| `AttemptItem` | стан питання всередині спроби |
| `StudentAnswer` | відповідь студента |
| `Grade` | підсумковий результат |
| `GradeAdjustment` | teacher override / moderation trail |

### 4.3 Question types

#### Milestone 1

- `single_choice`
- `multiple_choice`
- `short_answer`

#### Milestone 2

- `matching`
- `ordering`
- `file_submission`
- `practical_task`

## 5. Attempt Lifecycle

| State | Meaning |
| --- | --- |
| `not_started` | assignment visible but attempt absent |
| `in_progress` | attempt created, answers may be autosaved |
| `submitted` | student completed and locked attempt |
| `under_review` | waiting for manual grading |
| `graded` | final score available |
| `returned` | teacher released reviewed result/comments |

## 6. Mandatory Behaviors

### 6.1 Student side

1. Student opens assigned test.
2. System shows instructions, deadline, allowed attempts, timer, grading basis.
3. On start, system creates `TestAttempt`.
4. Each answer save updates `AttemptItem` and generates an event.
5. Final submission locks the attempt.
6. Closed items can be autograded immediately.
7. Open items transition attempt to `under_review`.
8. Student later sees grade, feedback and next required actions.

### 6.2 Teacher side

1. Teacher creates questions in reusable bank.
2. Teacher assembles test from bank items.
3. Teacher assigns test to course/group/student.
4. Teacher monitors progress and overdue attempts.
5. Teacher reviews open responses and applies overrides if needed.
6. Gradebook updates feed analytics and adaptive engine.

## 7. Grading Rules

| Rule | Requirement |
| --- | --- |
| Autograde | closed items only |
| Manual grade | short answer and practical tasks when needed |
| Partial credit | supported for multiple choice and later complex types |
| Attempt history | all attempts retained |
| Override | teacher can adjust final score with reason |
| Audit | grading and overrides must be logged |

## 8. Academic and Operational Rules

| Area | Requirement |
| --- | --- |
| Reusability | question bank decoupled from individual tests |
| Versioning | question and test revisions tracked |
| Assignment scope | assign to course, group, or student |
| Timing | deadline, open/close time, time limit |
| Retry policy | configurable attempts and late policy |
| Result release | score/feedback visibility controlled by teacher settings |

## 9. Integration With Other Components

| Component | Dependency |
| --- | --- |
| Auth/RBAC | only enrolled student can attempt; only scoped teacher can grade |
| Event store | every attempt action becomes event data |
| Student model | mastery and risk updated from graded outcomes |
| Adaptive policy | next action depends on attempt result and error profile |
| Teacher control center | gradebook and pending review queues are teacher operations |

## 10. Anti-Prototype Rules

Заборонено:

- один hardcoded test без assignment layer;
- one-question pseudo-attempt без status machine;
- відсутність attempt persistence;
- відсутність gradebook;
- перезапис попередніх attempts замість історії;
- відсутність manual grading path для open responses.

## 11. Acceptance Gate

Assessment component не приймається, якщо не виконані всі умови:

1. Teacher може створити question bank і test template окремо.
2. Student проходить реальну `TestAttempt` з autosave і final submit.
3. Gradebook показує всі attempts, final grade, comments і overrides.
4. Attempt outcome може бути використаний для student model features.
5. Overdue, retry, grading status і release status мають окремі стани.

## 12. First Implementation Target

1. Question bank
2. Test builder
3. Assignment flow
4. Attempt persistence
5. Autograde + manual review queue
6. Gradebook

## 13. Source List

- Moodle Quiz activity: https://docs.moodle.org/502/en/Quiz_activity
- Moodle Using Quiz: https://docs.moodle.org/en/Using_Quiz
- Moodle Question bank: https://docs.moodle.org/405/en/Question_bank
- Canvas Course Role Permissions: https://community.instructure.com/en/kb/articles/387080-unknown
- Open edX course components: https://docs.openedx.org/en/latest/educators/concepts/open_edx_platform/about_components.html
