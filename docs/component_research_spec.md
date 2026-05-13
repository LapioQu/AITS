# Component Research Spec

## 1. Research Gates

Кожен production-компонент дозволено реалізовувати тільки після трьох артефактів:

| Артефакт | Зміст |
| --- | --- |
| Source-backed rationale | Які офіційні системи або papers визначають дизайн |
| Data contract | Які сутності й події компонент читає/пише |
| Acceptance rule | Яка умова доводить, що компонент не є прототипом |

## 2. Auth and RBAC

### Research basis

| Source | Relevance |
| --- | --- |
| Moodle Permissions | Контекстні course/activity permissions |
| Canvas Teacher Role / Course Permissions | Teacher-controlled course management, analytics, grades, enrollments |
| Open edX Aspects roles | Course-team analytics access without full system admin |

### Findings

1. Ролі мають бути контекстними, а не глобально перемикатися простим selector у UI.
2. Teacher role повинен мати доступ до course content, assignments, quizzes, gradebook, analytics і student data.
3. Analytics roles можуть мати доступ до dashboard без повних admin-permissions.
4. Пермішени мають бути окремо для `course`, `assessment`, `gradebook`, `analytics`, `admin`.

### Production decision

| Decision | Choice |
| --- | --- |
| Authentication | Backend session/JWT, не local-only role switch |
| Identity scope | User -> global account, Enrollment -> course/group context |
| Authorization | RBAC + course-context permissions |
| Roles | `student`, `teacher`, `course_analyst`, `admin` |

### Blockers before implementation

- Потрібен `User`, `Role`, `Enrollment`, `PermissionGrant`.
- Потрібен session flow `login -> role resolution -> course scope`.
- Потрібні protected routes по ролях.

### Acceptance rule

Система не приймається, якщо користувач може одночасно бачити teacher/admin/student workspaces без входу й перевірки контексту.

## 3. Course and Content Management

### Research basis

| Source | Relevance |
| --- | --- |
| Open edX Course Components | Content built from units/components; problems are first-class course objects |
| Moodle Quiz / Question bank | Questions live separately and are reused across quizzes |
| Canvas Teacher role | Teachers create and modify content, assignments, rubrics, sections |

### Findings

1. Content має бути ієрархічним: `course -> module -> topic -> content/problem`.
2. Problem/question bank не повинен бути зашитий у конкретний тест.
3. Контент має бути versioned і publishable.
4. Призначення й оцінювання мають бути прив'язані до course objects, а не до довільних “карточок”.

### Production decision

| Decision | Choice |
| --- | --- |
| Content hierarchy | `Course`, `Module`, `Topic`, `Material`, `Question`, `Test` |
| Reuse model | Question bank shared at course level |
| Versioning | `LearningMaterial.version`, `Question.version`, publish status |
| Teacher operations | Create, edit, publish, archive |

### Acceptance rule

Система не приймається, якщо тест не може бути побудований із незалежного банку питань або якщо матеріал не має зв'язку з курсом і темою.

## 4. Assessment System

### Research basis

| Source | Relevance |
| --- | --- |
| Moodle Quiz activity | Attempts, question navigation, saved state, quiz results |
| Moodle Question bank | Reusable categorized questions with course-level management |
| Canvas Gradebook / Teacher role | Graded assignments, analytics, moderation, audit trail |

### Findings

1. Повноцінне тестування в LMS базується на `Question bank -> Quiz/Test -> Attempt -> Result -> Gradebook`.
2. Student attempt має бути окремою сутністю з історією, часом, збереженими відповідями й статусом.
3. Gradebook не зводиться до `score`; потрібні overrides, comments, audit.
4. Тести повинні підтримувати formative і summative usage.

### Production decision

| Decision | Choice |
| --- | --- |
| Core entities | `Question`, `Test`, `Assignment`, `TestAttempt`, `StudentAnswer`, `Grade` |
| Attempt persistence | autosave + final submission |
| Question types v1 | single-choice, multiple-choice, short-answer |
| Grading v1 | autograde for closed items, teacher review for open items |
| Gradebook v1 | final score, status, override, teacher comment, audit trail |

### Acceptance rule

Система не приймається, якщо студент не може пройти повноцінний тест зі збереженням спроби та якщо викладач не бачить gradebook.

## 5. Event Logging and Analytics Schema

### Research basis

| Source | Relevance |
| --- | --- |
| OULAD | Demographics + assessment results + daily VLE interaction summaries |
| EdNet | Large sequential interaction logs including question solving and content consumption |
| PSLC DataShop | Fine-grained student-software transaction logging |
| xAPI / Caliper | Standardized event schemas for learning activities |

### Findings

1. Для production analytics потрібні event-level logs, а не лише aggregate student scores.
2. Події мають охоплювати не тільки answers, а й content consumption, attempt start, attempt submit, feedback view, overdue, assignment open.
3. Події бажано проектувати сумісно з xAPI/Caliper vocabulary.
4. Без якісного event store knowledge tracing і offline RL будуть слабкими або недійсними.

### Production decision

| Decision | Choice |
| --- | --- |
| Event standard | Internal schema, сумісна з xAPI/Caliper concepts |
| Core events | `assignment_opened`, `question_answered`, `attempt_submitted`, `grade_overridden`, `material_viewed`, `recommendation_applied` |
| Storage | Append-only event table + derived aggregates |
| Analytics layers | raw events, derived features, dashboards |

### Acceptance rule

Система не приймається, якщо learning analytics будуються без event-level logs або якщо неможливо відтворити test attempt із сирих подій.

## 6. Student Model and Knowledge Tracing

### Research basis

| Source | Relevance |
| --- | --- |
| Corbett & Anderson KT paper | Інтерпретована базова mastery-модель |
| Deep Knowledge Tracing | Sequential neural baseline |
| KT survey | Класи моделей, застосування, варіанти й обмеження |
| ITS effectiveness meta-analysis | Student model and adaptation мають бути прив'язані до learning gains |

### Findings

1. Перша production student model має бути інтерпретованою.
2. KT потрібен для topic/skill mastery, а не лише для глобального “knowledge score”.
3. DKT корисний як research baseline, але не як перший production controller.
4. Student model має зберігати `topic mastery`, `recent errors`, `engagement`, `attempt patterns`, `overdue risk`.

### Production decision

| Decision | Choice |
| --- | --- |
| v1 student model | interpretable topic mastery + performance + engagement + risk |
| v1 KT | BKT-like or transparent Bayesian/HMM-style update |
| v2 research model | DKT on imported/internal interaction logs |
| Output | topic mastery, weak topics, predicted pass risk, next recommended action |

### Acceptance rule

Система не приймається, якщо student model не пояснює слабкі теми або якщо адаптація спирається лише на один загальний відсоток успішності.

## 7. Adaptive Engine and RL

### Research basis

| Source | Relevance |
| --- | --- |
| RLTutor | RL in tutoring requires virtual student / low-risk setting before direct deployment |
| Offline RL survey | Safer learning from static logged data than online trial-and-error |
| Offline RL learning path recommendation paper | Education-specific concern about unsafe immature online strategies |
| EdNet / ASSISTments / OULAD | Logged educational interactions needed for offline policy learning |

### Findings

1. Прямий online RL на реальних студентах є ризиковим.
2. Перший production adaptive engine має бути rule-constrained.
3. RL має тренуватися offline на logged interactions.
4. Teacher approval потрібен для low-confidence або high-impact actions.

### Production decision

| Decision | Choice |
| --- | --- |
| v1 adaptive controller | rule-constrained policy using student model outputs |
| v1 RL usage | offline evaluation only, not direct autonomous controller |
| v2 policy learning | contextual bandit / offline RL on logged educational sequences |
| Reward | pass improvement, mastery growth, error reduction, completion, engagement |
| Safety | approval gates, action caps, no challenge for high-risk students |

### Acceptance rule

Система не приймається, якщо RL безпосередньо керує реальними студентами без offline validation, guardrails і teacher override.

## 8. Teacher Control Center

### Research basis

| Source | Relevance |
| --- | --- |
| Canvas Teacher role | Teacher manages content, grades, analytics, enrollment |
| Open edX Aspects role | At-risk dashboard and learner dashboard |
| ASSISTments teacher-facing reports | Real-time instruction uses class, student, assignment and progress reports |

### Findings

1. Teacher dashboard має відповідати на operational questions, а не показувати ML internals.
2. Викладачу потрібні at-risk students, overdue work, weak topics, low-attempt completion, recommendation review.
3. Gradebook і interventions повинні бути основними точками керування.

### Production decision

| Decision | Choice |
| --- | --- |
| Dashboard v1 | group health, overdue, risk, weak topics, new grades |
| Teacher actions | assign, review, override, reopen, approve recommendation |
| Student drill-down | attempts, weak topics, event history, pending recommendations |

### Acceptance rule

Система не приймається, якщо teacher workspace не дозволяє виконати навчальне рішення без переходу в технічні або debug-екрани.

## 9. What This Means for Implementation

1. Поточний frontend слід вважати throwaway prototype.
2. Перед новим кодом потрібно окремо зробити component specs для:
   `auth/rbac`, `course-authoring`, `assessment`, `event-store`, `student-model`, `adaptive-engine`.
3. Перший production milestone:
   `auth + course + question bank + test attempts + gradebook + event logging`.
4. Другий milestone:
   `interpretable student model + teacher risk dashboard + adaptive assignments`.
5. Третій milestone:
   `offline RL evaluation on logged data`.

## 10. Source List

- Moodle Quiz activity: https://docs.moodle.org/502/en/Quiz
- Moodle Question bank: https://docs.moodle.org/405/en/Question_bank
- Moodle Permissions: https://docs.moodle.org/502/en/Permissions
- Canvas Teacher role: https://community.instructure.com/en/kb/articles/662731-what-is-the-teacher-role
- Canvas Course Role Permissions: https://community.instructure.com/en/kb/articles/387080-unknown
- Open edX Course Components: https://docs.openedx.org/en/latest/educators/concepts/open_edx_platform/about_components.html
- Open edX Aspects roles: https://docs.openedx.org/projects/openedx-aspects/en/latest/course_team/concepts/role_and_permissions.html
- OULAD paper: https://www.nature.com/articles/sdata2017171
- EdNet paper: https://arxiv.org/abs/1912.03072
- Deep Knowledge Tracing: https://arxiv.org/abs/1506.05908
- Knowledge Tracing survey: https://arxiv.org/abs/2105.15106
- Offline RL survey: https://arxiv.org/abs/2203.01387
- RLTutor: https://arxiv.org/abs/2108.00268
- ITS effectiveness meta-analysis: https://journals.sagepub.com/doi/10.3102/0034654315581420
- xAPI spec: https://github.com/adlnet/xAPI-Spec
- Caliper Analytics 1.2: https://www.imsglobal.org/spec/caliper/v1p2
