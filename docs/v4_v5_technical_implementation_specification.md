# Технічна специфікація реалізації AITS за протоколами v4 та v5

## 1. Призначення документа

Цей документ фіксує поточну технічну реалізацію активної версії системи `AITS` у новому корені репозиторію після відмови від старого прототипного UI та після переходу до гібридної архітектури:

- власна оболонка курсу, ролей, аналітики, експериментів і звітності;
- upstream `OATutor` як реальний adaptive tutoring runtime;
- локальний RL/RL-like orchestration layer, який формує стан студента, обирає стратегію, визначає шлях подання, логує рішення та порівнюється з baseline-політиками.

Документ не є оглядовим описом. Він фіксує:

- структуру системи по шарах;
- потоки даних;
- джерела контенту;
- механізми адаптації;
- інтеграцію `OATutor`;
- симуляційний та експериментальний контур;
- відповідність функціональним вимогам `requirements_adaptive_its_system_v4_implementation_ready`;
- відповідність execution-протоколу `aits_v5_protocol`;
- межі поточного рішення.

## 2. Активна архітектура системи

### 2.1. Архітектурний принцип

Активна система реалізована як локальний PHP-based product core з JSON persistence, у якому:

1. `public/index.php` є єдиною точкою входу у вебзастосунок.
2. `app/bootstrap.php` ініціалізує application root, session layer і підключає всі сервісні модулі.
3. `app/lib/*.php` містять доменну логіку по окремих підсистемах.
4. `public/OATutor/` містить синхронізований upstream-built runtime системи `OATutor`.
5. `app/support/oatutor-bridge.js` інжектується в `OATutor` і передає telemetry назад у наш application shell.
6. `storage/runtime/*.json` використовується як persistence layer поточного продуктового зрізу.
7. `data/datasets/processed/*.csv`, `exports/*`, `reports/*` покривають експериментальний і доказовий контур диплома.

### 2.2. Топологія модулів

Активні шари:

- `app/bootstrap.php`
- `app/lib/store.php`
- `app/lib/auth.php`
- `app/lib/course_service.php`
- `app/lib/adaptive_service.php`
- `app/lib/oatutor_service.php`
- `app/lib/analytics_service.php`
- `app/lib/dataset_service.php`
- `app/lib/reporting_service.php`
- `app/lib/experiments_service.php`
- `public/index.php`
- `public/assets/styles.css`
- `public/OATutor/*`
- `scripts/dev/*.ps1`

### 2.3. Принцип гібридизації

Система є не чистою LMS і не чистим ITS.

- Власна система відповідає за:
  - авторизацію;
  - курси;
  - учасників;
  - навчальні матеріали;
  - checkpoint-оцінювання;
  - teacher/research workspaces;
  - student model;
  - RL-policy;
  - experiments;
  - reporting.
- `OATutor` відповідає за:
  - реальний tutor runtime;
  - adaptive problem-solving interaction;
  - step/hint/feedback-level user behavior;
  - навчальну практику в стилі intelligent tutoring.

Отже, у системі застосовано модель:

`course shell + adaptive orchestration + upstream tutoring runtime + reporting/evaluation stack`

## 3. Шар ініціалізації та persistence

### 3.1. Bootstrap

`app/bootstrap.php`:

- визначає `APP_ROOT` і `PROJECT_ROOT`;
- ініціалізує PHP session через `session_name('aits_product_core')` і `session_start()`;
- встановлює часову зону `Europe/Bucharest`;
- надає загальні helpers:
  - `app_path(...)`
  - `project_path(...)`
  - `redirect_to(...)`
  - `h(...)`
- підключає всі доменні сервіси.

Це означає, що вся система побудована не як набір ізольованих сторінок, а як один завантажуваний application core.

### 3.2. Persistence layer

`app/lib/store.php` реалізує файловий persistence layer:

- `ensure_runtime_dir()`
- `json_read_file(...)`
- `json_write_file(...)`
- `runtime_store_path(...)`
- `runtime_read(...)`
- `runtime_write(...)`

Усі runtime-state об’єкти зберігаються в `storage/runtime/`.

### 3.3. Runtime stores

Активно використовуються такі runtime stores:

- `storage/runtime/progress.json`
- `storage/runtime/adaptive_logs.json`
- `storage/runtime/policy.json`
- `storage/runtime/oatutor_runtime.json`
- `storage/runtime/experiments.json`
- `storage/runtime/custom_materials.json`

Їхня роль:

- `progress.json`: завершені активності, спроби, події, topic sessions.
- `adaptive_logs.json`: state log, interaction log, strategy choices, trajectory log, reward log, policy updates, explanations, behavior patterns.
- `policy.json`: Q-table для adaptive policy.
- `oatutor_runtime.json`: student launches, current session, completed lessons, manual assignments, teacher locks, interaction feed.
- `experiments.json`: історія experiment runs.
- `custom_materials.json`: матеріали, додані викладачем у Course Studio.

## 4. Шар авторизації та ролей

### 4.1. Зберігання користувачів

`app/lib/auth.php` працює з `app/data/users.json`.

Базові операції:

- `auth_users()`
- `auth_save_users(...)`
- `auth_find_user(...)`
- `auth_current_user()`
- `auth_login(...)`
- `auth_logout()`
- `auth_require_user()`
- `auth_add_student(...)`

### 4.2. Активні ролі

Система підтримує щонайменше ролі:

- `student`
- `teacher`
- `researcher`

Практичне розділення:

- `student` потрапляє в `/?view=learn`;
- `teacher` потрапляє у teacher workspace;
- `researcher` потрапляє у research workspace.

### 4.3. Рівень RBAC у поточній реалізації

RBAC зараз реалізований через перевірки ролі в `public/index.php` на рівні POST actions та route selection.

Наприклад:

- тільки `student` може:
  - `log_oatutor_route`
  - `log_oatutor_interaction`
  - `complete_oatutor_session`
  - `submit_quiz`
- тільки `teacher` або `researcher` можуть:
  - `add_student`
  - `add_material`
  - `assign_oatutor_lesson`
  - `clear_oatutor_assignment`
  - `save_oatutor_policy`
  - `set_oatutor_student_lock`
  - `run_experiment`

## 5. Шар курсу та навчального контенту

### 5.1. Кореневий курс

`app/data/courses/python_fundamentals.json` є базовим демо-курсом поточної системи.

Він використовується через `course_root()` з `app/lib/course_service.php`.

### 5.2. Контентна модель

`course_service.php` реалізує такі рівні:

- курс;
- секції/теми;
- активності;
- learning pages;
- mastery checkpoints;
- material blocks;
- topic session plans.

Базові функції:

- `course_root()`
- `course_sections(...)`
- `course_section_map(...)`
- `course_find_section(...)`
- `course_activities(...)`
- `course_activity_map(...)`
- `course_find_activity(...)`
- `course_section_mastery_activity(...)`
- `course_section_learning_activities(...)`
- `course_section_completed(...)`
- `course_recommended_section(...)`
- `course_add_material(...)`
- `course_question_bank(...)`

### 5.3. Матеріали уроків

Для сторінок типу `page` використовуються `lesson blocks`.

Вони формуються через:

- `app/data/lesson_blueprints.php`
- `course_material_blocks(...)`

Типи блоків у практичному контурі:

- `overview`
- `content`
- `source`
- а також richer block-структури, якщо для activity є blueprint.

### 5.4. Topic-session model

Після педагогічного перероблення навчання система більше не використовує дрібний `lesson check`-flow як головний режим.

Замість цього реалізовано `topic session`:

- `app/data/topic_session_blueprints.php`
- `topic_session_blueprint_bank()`
- `course_topic_session_focus(...)`
- `course_topic_session_mode_blueprint(...)`
- `course_topic_segment_activities(...)`
- `course_topic_session_segments(...)`
- `course_topic_learning_plan(...)`

Сесія теми формує:

- mode;
- title;
- message;
- teaching intent;
- driving question;
- success criteria;
- reflection prompt;
- segment list;
- deferred activities;
- mastery checkpoint.

### 5.5. Режими подання теми

Для теми обирається один із режимів:

- `support`
- `application`
- `extension`

Практично це означає, що одна й та сама тема може бути подана по-різному залежно від learner state.

## 6. Шар student modeling і адаптації

### 6.1. Progress model

`app/lib/adaptive_service.php` містить шар student progress.

Базові структури:

- `progress_store()`
- `progress_save(...)`
- `progress_for(...)`
- `progress_update(...)`
- `progress_mark_view(...)`
- `progress_mark_complete(...)`
- `progress_latest_topic_session(...)`
- `progress_record_topic_session(...)`

Прогрес студента включає:

- `completed`
- `views`
- `attempts`
- `events`
- `topic_sessions`

### 6.2. Adaptive logs

`adaptive_log_store()` і `adaptive_log_append(...)` підтримують buckets:

- `state_log`
- `interaction_log`
- `strategy_choices`
- `trajectory_log`
- `reward_log`
- `policy_updates`
- `explanations`
- `behavior_patterns`

Ці журнали є центральним доказовим артефактом для диплома.

### 6.3. Формалізація стану студента

`adaptive_student_state(...)` обчислює normalized learner state:

- `progress`
- `performance`
- `knowledge`
- `engagement`
- `oatutor_interactions`

Вхідні джерела для обчислення:

- completed ratio по course activities;
- quiz attempt scores;
- topic session engagement;
- generic event engagement;
- `OATutor` interaction summary:
  - `feedback_accuracy`
  - `interaction_ratio`
  - `help_dependency`
  - `hint_clicks`
  - `answer_submits`

Таким чином state формується не тільки з тестів, а з суміші:

`course progress + checkpoint results + session activity + tutor telemetry`

### 6.4. Похідні інтерпретації стану

`adaptive_service.php` також реалізує:

- `adaptive_profile_label(...)`
- `adaptive_risk_label(...)`
- `adaptive_bucket(...)`

Практичні рівні:

- profile:
  - `beginner`
  - `intermediate`
  - `advanced`
- risk:
  - `high`
  - `medium`
  - `low`
- bucket:
  - `support`
  - `practice`
  - `advance`

### 6.5. Адаптивний вибір навчальної траєкторії

Для локального курсового контенту адаптація відбувається через:

- `adaptive_recommended_section(...)`
- `adaptive_topic_recommendation_summary(...)`
- `adaptive_topic_guidance(...)`

Цей контур:

1. бере state студента;
2. обирає рекомендовану тему;
3. формує topic plan;
4. логує:
   - state snapshot;
   - strategy choice;
   - trajectory;
   - explanation.

### 6.6. Mastery checkpoint

Checkpoint-оцінювання виконується через:

- `evaluate_quiz(...)`
- `evaluate_questions(...)`
- `adaptive_submit_quiz(...)`

`submit_quiz` у `public/index.php`:

- приймає відповіді студента;
- знаходить activity;
- обчислює score;
- записує attempt;
- обчислює reward;
- створює flash/result;
- повертає студента до поточної теми.

## 7. Шар інтеграції upstream OATutor

### 7.1. Роль OATutor у системі

`OATutor` використовується не як повна LMS, а як:

- реальний upstream tutor runtime;
- adaptive practice environment;
- джерело детальної interaction telemetry.

### 7.2. Runtime synchronization

`scripts/dev/common.ps1` виконує `Sync-OATutorRuntime`:

1. бере built runtime з `vendor/OATutor-gh-pages`;
2. дзеркалить його в `public/OATutor`;
3. копіює `app/support/oatutor-bridge.js` у `public/OATutor/aits-bridge.js`;
4. інжектує bridge script у `public/OATutor/index.html`.

### 7.3. Telemetry bridge

`app/support/oatutor-bridge.js`:

- відстежує route changes;
- відстежує clicks;
- класифікує:
  - `hint_click`
  - `answer_submit`
  - `next_step`
  - `button_click`
- відстежує `input_change`;
- аналізує feedback markers:
  - `correct`
  - `incorrect`
  - `hint`
- через `window.parent.postMessage(...)` відправляє події в parent shell.

### 7.4. OATutor orchestration service

`app/lib/oatutor_service.php` є ключовим гібридним модулем.

Він реалізує:

- доступ до upstream catalog:
  - `oatutor_catalog()`
  - `oatutor_course_by_index(...)`
  - `oatutor_lesson_by_id(...)`
- runtime store:
  - `oatutor_runtime_store()`
  - `oatutor_runtime_save(...)`
- teacher policy layer:
  - `oatutor_default_policy()`
  - `oatutor_policy()`
  - `oatutor_save_policy(...)`
  - `oatutor_set_policy_mode(...)`
  - `oatutor_set_student_lock(...)`
  - `oatutor_student_lock(...)`
- teacher manual override:
  - `oatutor_assignment_for_student(...)`
  - `oatutor_save_assignment(...)`
  - `oatutor_clear_assignment(...)`
  - `oatutor_assignment_rows()`
- adaptive routing:
  - `oatutor_track_map()`
  - `oatutor_track_for_bucket(...)`
  - `oatutor_next_lesson(...)`
  - `oatutor_lesson_url(...)`
  - `oatutor_runtime_plan(...)`
- session lifecycle:
  - `oatutor_begin_session(...)`
  - `oatutor_complete_current_session(...)`
- telemetry ingestion:
  - `oatutor_append_interaction_event(...)`
  - `oatutor_interaction_rows(...)`
  - `oatutor_log_route_event(...)`
  - `oatutor_log_interaction(...)`
  - `oatutor_student_interaction_summary(...)`
  - `oatutor_session_interaction_summary(...)`

### 7.5. OATutor routing logic

`oatutor_runtime_plan(...)`:

1. бере learner state;
2. обчислює `derivedBucket`;
3. враховує global policy mode;
4. враховує student lock;
5. враховує manual teacher override;
6. підбирає track/course;
7. підбирає next lesson;
8. повертає URL lesson runtime;
9. повертає message/explanation для learner shell;
10. повертає controller metadata.

Можливі контролери:

- `q_learning`
- `teacher_lock`
- `teacher_override`

### 7.6. OATutor session logging

`oatutor_begin_session(...)`:

- створює `current_session`;
- додає session в `launches`;
- генерує `state_hash`;
- логує:
  - `state_log`
  - `strategy_choices`
  - `trajectory_log`
  - `explanations`

### 7.7. OATutor telemetry → student model

`oatutor_log_interaction(...)`:

- записує interaction у student runtime;
- зберігає current-session counters;
- пише raw feed у `interaction_events`;
- пише unified row в `adaptive_logs.interaction_log`;
- пише `behavior_patterns`.

Типи telemetry мають значення для state:

- `hint_click`
- `answer_submit`
- `input_change`
- `route`
- `feedback_signal`

### 7.8. OATutor session reward

`oatutor_complete_current_session(...)`:

1. закриває поточну session;
2. позначає lesson completed;
3. очищає manual override, якщо session була teacher override;
4. оновлює student state;
5. зчитує session-level interaction summary;
6. обчислює reward з урахуванням:
   - correctness;
   - learning gain;
   - engagement;
   - error rate;
   - time penalty;
   - help penalty;
   - session accuracy;
   - session interaction ratio;
   - session help dependency;
7. виконує Q-update;
8. пише рядки в:
   - `reward_log`
   - `policy_updates`

Це важливо: RL у поточній версії не реагує лише на “відкрив/закрив урок”, а використовує поведінковий сигнал з реального tutor runtime.

## 8. Шар teacher і researcher workspaces

### 8.1. Єдина точка входу UI

`public/index.php` є фронтовим entrypoint для:

- login;
- student OATutor shell;
- teacher workspace;
- researcher workspace.

### 8.2. POST action layer

В `public/index.php` реалізовано центральний request dispatcher.

Ключові student actions:

- `login`
- `logout`
- `log_oatutor_route`
- `log_oatutor_interaction`
- `complete_oatutor_session`
- `refresh_oatutor_plan`
- `submit_quiz`

Ключові teacher/research actions:

- `add_student`
- `add_material`
- `assign_oatutor_lesson`
- `clear_oatutor_assignment`
- `save_oatutor_policy`
- `set_oatutor_student_lock`
- `run_experiment`

### 8.3. Student runtime

`render_student_oatutor_shell(...)`:

- викликає `oatutor_begin_session(...)`;
- показує:
  - adaptive lesson assignment;
  - knowledge;
  - performance;
  - engagement;
  - progress;
  - profile;
  - risk;
- вставляє `iframe` з upstream `OATutor`;
- слухає `postMessage` від bridge;
- пересилає telemetry назад у backend через `fetch("/", { method: "POST" ... })`.

### 8.4. Teacher workspace

Teacher shell містить такі підпростори:

- `overview`
- `participants`
- `gradebook`
- `questionbank`
- `studio`

В teacher overview включені:

- learner overview;
- OATutor lesson orchestration;
- OATutor policy mode;
- student path lock;
- assign OATutor lesson;
- clear manual assignment;
- manual OATutor assignments;
- OATutor interaction feed;
- topic analytics;
- topic session log;
- path effectiveness.

### 8.5. Participants

Teacher може:

- переглядати студентів;
- бачити completed items;
- бачити attempts;
- додавати нового студента через `auth_add_student(...)`.

### 8.6. Gradebook

Gradebook відображає:

- attempts;
- performance;
- knowledge;
- adaptive recommendation.

### 8.7. Question Bank

Question bank формується через `course_question_bank(...)`.

У системі він відображає:

- section;
- activity;
- question name;
- question type;
- prompt text.

### 8.8. Course Studio

Course Studio дозволяє:

- переглядати section/activity matrix;
- додавати новий learning material;
- вказувати:
  - section;
  - title;
  - intro;
  - source URL;
  - strategy;
  - difficulty;
  - estimated minutes;
  - content.

Матеріали додаються через `course_add_material(...)` і зберігаються в `custom_materials.json`.

### 8.9. Research workspace

Research shell дозволяє:

- запускати baseline comparison;
- бачити history experiment runs;
- працювати з generated artifacts;
- використовувати систему як platform for chapter 3/4 evidence generation.

## 9. Шар аналітики

`app/lib/analytics_service.php` реалізує:

- `analytics_student_rows(...)`
- `analytics_section_rows(...)`
- `analytics_topic_session_rows(...)`
- `analytics_path_effectiveness_rows(...)`

### 9.1. Student analytics

Кожен student row містить:

- username;
- displayName;
- group;
- completed;
- attempts;
- profile;
- risk;
- progress;
- performance;
- knowledge;
- engagement;
- recommendation.

### 9.2. Section analytics

Для кожної теми обчислюється:

- activityCount;
- avgCompletion.

### 9.3. Topic-session analytics

Для кожної recorded session зберігається:

- student;
- group;
- topic;
- mode;
- activityCount;
- time.

### 9.4. Path effectiveness

Path effectiveness агрегує:

- sessions per mode;
- avgKnowledge;
- avgPerformance;
- avgProgress.

Цей шар безпосередньо підтримує вимогу диплома про teacher-visible understanding of how students learn.

## 10. Шар датасетів і нормалізації

### 10.1. Processed dataset root

`app/lib/dataset_service.php` реалізує:

- `dataset_processed_root()`
- `dataset_raw_root()`
- `dataset_file(...)`
- `csv_read_assoc(...)`
- `dataset_write_profile_summary()`
- `dataset_profile_summary()`
- `dataset_status_rows()`

### 10.2. Нормалізовані файли

Система використовує:

- `data/datasets/processed/students.csv`
- `data/datasets/processed/interactions.csv`
- `data/datasets/processed/items.csv`
- `data/datasets/processed/skills.csv`
- `data/datasets/processed/dataset_profile_summary.csv`

### 10.3. Роль датасетів

У поточній системі датасети використовуються не як заміна live runtime, а як:

- джерело normalized learner profiles;
- калібрувальний контур;
- експериментальний контур;
- доказовий шар для baseline comparisons.

## 11. Шар RL, симулятора і baseline comparisons

### 11.1. Experiment store

`app/lib/experiments_service.php` зберігає runs у `storage/runtime/experiments.json`.

Ключові функції:

- `experiment_store()`
- `experiment_save(...)`
- `experiment_runs()`
- `experiment_profile_seed(...)`
- `experiment_strategy_for(...)`
- `experiment_strategy_effect(...)`
- `experiment_reward_components(...)`
- `experiment_simulate_policy(...)`
- `experiment_run_suite()` (використовується з UI та CLI)

### 11.2. Student profile simulation

Підтримуються принаймні профілі:

- `beginner`
- `intermediate`
- `advanced`

Кожен профіль має:

- initial knowledge;
- engagement;
- performance;
- error rate.

### 11.3. Baseline policies

У симуляторі реалізовано:

- `q_learning`
- `random`
- `rule_based`
- `fixed`

### 11.4. Synthetic trajectory generation

`experiment_simulate_policy(...)`:

1. створює профіль студента;
2. проганяє серію кроків;
3. обирає стратегію;
4. моделює ефект стратегії;
5. оновлює knowledge/progress/engagement/performance/error rate;
6. рахує reward;
7. оновлює Q-table;
8. записує повний набір логів:
   - `state_log`
   - `interaction_log`
   - `strategy_choices`
   - `trajectory_log`
   - `reward_log`
   - `policy_updates`
   - `student_metrics`
   - `strategy_distribution`
   - `strategy_distribution_by_profile`
   - `error_reduction`
   - `explanations`
   - `explainability_audit`
   - `behavior_patterns`

### 11.5. Поточні практичні результати

За актуальним `exports/baseline_comparison.csv`:

- `fixed`: average reward `0.51546`, learning gain `0.34`, error reduction `0.23261`
- `q_learning`: average reward `0.62379`, learning gain `0.47`, error reduction `0.36424`
- `random`: average reward `0.5296`, learning gain `0.35467`, error reduction `0.24433`
- `rule_based`: average reward `0.60045`, learning gain `0.44`, error reduction `0.33921`

Тобто в поточному evaluation contour:

- RL > Random
- RL > Fixed
- RL > Rule-based за average reward

## 12. Шар звітності й доказових артефактів

### 12.1. Reporting service

`app/lib/reporting_service.php` є головним сервісом генерації root-level exports і reports.

Основні helpers:

- `ensure_dir(...)`
- `exports_root()`
- `charts_root()`
- `export_root()`
- `reports_root()`
- `write_csv_file(...)`
- `write_markdown_file(...)`
- `reporting_copy_if_exists(...)`

### 12.2. Root exports

Сервіс генерує або дзеркалить у `exports/`:

- `state_log.csv`
- `interaction_log.csv`
- `strategy_choices.csv`
- `trajectory_log.csv`
- `reward_log.csv`
- `policy_updates.csv`
- `baseline_comparison.csv`
- `error_reduction.csv`
- `explanations.csv`
- `explainability_audit.csv`
- `behavior_patterns.csv`
- `content_catalog.csv`
- `student_profiles.csv`
- `teacher_dashboard_checklist.csv`
- `metrics_summary.csv`
- `q_table.json`
- `progress_report.html`
- `oatutor_policy.csv`
- `oatutor_assignments.csv`
- `oatutor_orchestration.csv`
- `oatutor_interaction_feed.csv`

### 12.3. Reports

У `reports/` генеруються:

- `test_plan.md`
- `test_cases.md`
- `test_cases.csv`
- `rtm.csv`
- `test_report.md`
- `experiment_protocol.md`
- `experiment_summary.md`
- `hypothesis_results.md`
- `novelty_evidence.md`
- `practical_value_evidence.md`

### 12.4. Progress report

`reporting_progress_report_html(...)` генерує teacher-readable HTML report, який містить:

- student;
- group;
- profile;
- risk;
- knowledge;
- progress;
- checkpoint performance;
- engagement;
- recommendation.

## 13. Шар CLI і локальної експлуатації

### 13.1. Local startup

`scripts/dev/start-local.ps1`:

1. імпортує `common.ps1`;
2. знаходить PHP;
3. виконує `Sync-OATutorRuntime`;
4. запускає PHP built-in server на `127.0.0.1:8181`;
5. використовує `public/` як document root;
6. запускає router `scripts/dev/php-router.php`;
7. зберігає PID;
8. логує доступні credentials.

### 13.2. Stop script

`scripts/dev/stop-local.ps1` завершує локальний сервер за збереженим PID.

### 13.3. CLI scripts

Через `package.json` доступні:

- `npm run data:import`
- `npm run data:profile`
- `npm run experiment`
- `npm run experiment:report`
- `npm run typecheck`
- `npm run test:unit`
- `npm run test:system`
- `npm run test:experiment`
- `npm run test:all`
- `npm run diploma:artifacts`

### 13.4. CLI entrypoints

`app/cli/` містить:

- `data_profile.php`
- `run_experiment.php`
- `build_reports.php`
- `verify_protocol.php`
- `generate_charts.py`

### 13.5. build_reports

`app/cli/build_reports.php`:

- бере останній валідний experiment run;
- якщо runs немає, запускає новий;
- викликає `reporting_build_root_exports(...)`.

### 13.6. Protocol verification

`app/cli/verify_protocol.php`:

- перевіряє наявність required reports;
- перевіряє наявність required exports;
- перевіряє chart files;
- перевіряє processed datasets;
- перевіряє ключові гіпотези:
  - RL reward > Random
  - RL reward > Fixed
  - RL error reduction > Random
  - RL learning gain > Fixed

## 14. Відповідність вимогам v4

Нижче наведено систематичне трасування `FR-01..FR-12`.

### FR-01. Ведення профілю студента

Реалізація:

- `auth.php` зберігає базовий user profile.
- `adaptive_student_state(...)` формує runtime profile.
- `reporting_student_profile_rows(...)` експортує learner profile.

Артефакти:

- `exports/student_profiles.csv`
- `exports/state_log.csv`

### FR-02. Керування навчальним контентом

Реалізація:

- `python_fundamentals.json`
- `course_service.php`
- `course_add_material(...)`
- Course Studio у `public/index.php`

Артефакти:

- `exports/content_catalog.csv`

### FR-03. Збір результатів взаємодії

Реалізація:

- `progress.events`
- `adaptive_logs.interaction_log`
- `oatutor_log_route_event(...)`
- `oatutor_log_interaction(...)`
- bridge script

Артефакти:

- `exports/interaction_log.csv`
- `exports/oatutor_interaction_feed.csv`

### FR-04. Формування стану студента

Реалізація:

- `adaptive_student_state(...)`
- `adaptive_profile_label(...)`
- `adaptive_risk_label(...)`

Артефакти:

- `exports/state_log.csv`

### FR-05. Вибір навчальної стратегії

Реалізація:

- `adaptive_topic_guidance(...)`
- `adaptive_bucket(...)`
- `oatutor_runtime_plan(...)`

Артефакти:

- `exports/strategy_choices.csv`

### FR-06. Адаптація освітньої траєкторії

Реалізація:

- `course_topic_learning_plan(...)`
- `course_topic_session_segments(...)`
- `oatutor_track_map()`
- `oatutor_next_lesson(...)`
- teacher lock / override

Артефакти:

- `exports/trajectory_log.csv`
- `exports/oatutor_orchestration.csv`

### FR-07. Оцінювання результату навчальної дії

Реалізація:

- `adaptive_submit_quiz(...)`
- `experiment_reward_components(...)`
- reward logic in `oatutor_complete_current_session(...)`

Артефакти:

- `exports/reward_log.csv`

### FR-08. Оновлення політики вибору

Реалізація:

- `adaptive_qtable()`
- `adaptive_save_qtable(...)`
- Q-update у `oatutor_complete_current_session(...)`
- Q-update у `experiment_simulate_policy(...)`

Артефакти:

- `exports/policy_updates.csv`
- `exports/q_table.json`

### FR-09. Пояснення рішення

Реалізація:

- `adaptive_explanation_text(...)`
- explanation rows у `adaptive_topic_guidance(...)`
- explanation rows у `oatutor_begin_session(...)`
- explanation rows у experiment layer

Артефакти:

- `exports/explanations.csv`
- `exports/explainability_audit.csv`

### FR-10. Аналіз поведінкових патернів

Реалізація:

- `oatutor_log_interaction(...)` -> `behavior_patterns`
- experiment behavior rows
- `oatutor_student_interaction_summary(...)`

Артефакти:

- `exports/behavior_patterns.csv`

### FR-11. Відображення прогресу

Реалізація:

- teacher learner overview
- gradebook
- topic analytics
- path effectiveness
- progress report generation

Артефакти:

- `exports/teacher_dashboard_checklist.csv`
- `exports/progress_report.html`

### FR-12. Підготовка експериментальних метрик

Реалізація:

- `experiment_run_suite()`
- `reporting_build_root_exports(...)`
- `generate_charts.py`
- `verify_protocol.php`

Артефакти:

- `exports/baseline_comparison.csv`
- `exports/metrics_summary.csv`
- `exports/charts/*`
- `reports/hypothesis_results.md`

## 15. Відповідність execution-протоколу v5

### 15.1. Система подана як освітня система, а не ізольований RL-прототип

Виконано через:

- login/role shell;
- course content;
- checkpoints;
- teacher analytics;
- research mode;
- RL як механізм адаптації, а не як окремий інтерфейс.

### 15.2. Освітня межа системи

Виконано:

- student experience;
- teacher experience;
- researcher experience;
- adaptive engine;
- dataset-calibrated experiment layer.

### 15.3. Нормалізовані датасети

Виконано через:

- `data/datasets/processed/students.csv`
- `interactions.csv`
- `items.csv`
- `skills.csv`
- `dataset_profile_summary.csv`

### 15.4. Симулятор студентів

Виконано через `experiments_service.php`.

Покрито:

- seeded student profiles;
- knowledge/performance/error dynamics;
- policy-dependent strategy effects;
- repeated episodes;
- reward accumulation;
- error reduction tracking.

### 15.5. RL + baseline contour

Виконано через:

- `q_learning`
- `random`
- `rule_based`
- `fixed`

### 15.6. Доказові артефакти

Виконано через:

- root exports;
- experiment artifacts;
- charts;
- reports;
- protocol verifier.

### 15.7. Тестовий контур

Виконано через:

- `test:unit`
- `test:system`
- `test:experiment`
- `test:all`
- `diploma:artifacts`

### 15.8. OATutor-specific expansion поверх v5

Додатково до базового `v5` execution contour реалізовано:

- реальний upstream tutor runtime;
- route telemetry;
- interaction telemetry;
- teacher lesson override;
- teacher path locks;
- OATutor-specific exports:
  - `oatutor_policy.csv`
  - `oatutor_assignments.csv`
  - `oatutor_orchestration.csv`
  - `oatutor_interaction_feed.csv`

## 16. Поточні межі реалізації

Система вже виконує формальний execution contour `v4/v5`, але має межі, які важливо фіксувати технічно:

1. Persistence layer JSON-based, а не DB-based.
2. RBAC реалізований процедурно через role checks, а не через окрему permission model.
3. Student experience вже працює через реальний `OATutor`, але instructional shell навколо нього ще простіший, ніж повна production LMS.
4. Dataset pipeline у поточному активному контурі орієнтований на processed CSVs і simulation/evaluation, а не на повний live learner ingestion із зовнішніх платформ.
5. Teacher authoring покриває material append і adaptive control, але ще не є повним industrial content authoring studio.

Ці межі не скасовують виконання формального дипломного execution contour, але окреслюють технічний стан поточної реалізації.

## 17. Підсумок

Поточна версія системи є гібридною adaptive ITS-платформою, в якій:

- course shell, analytics, experiments і reporting реалізовані у власному продукті;
- реальний intelligent tutoring runtime забезпечує upstream `OATutor`;
- RL-механізм адаптації керує вибором шляху, уроку, пояснення та teacher-controlled restrictions;
- behavior telemetry повертається з tutor runtime назад у student model;
- формальні вимоги `v4` і execution contour `v5` закриті через логи, policy updates, baseline comparisons, exports, charts і reports.

Саме ця конфігурація і є поточною технічною реалізацією дипломної системи.
