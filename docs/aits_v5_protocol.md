# Протокол реалізації, тестування та експериментальної перевірки AITS v5

**Статус:** обов'язковий execution protocol для доробки GitHub-проєкту, підготовки розділу 3 «Розробка і тестування програмної системи» та розділу 4 «Експериментальне дослідження та оцінка результатів».  
**Тема:** проєктування та розробка адаптивної інтелектуальної навчальної системи на основі навчання з підкріпленням для динамічного вибору оптимальних навчальних стратегій.  
**Основний принцип:** система реалізується як адаптивна інтелектуальна навчальна система, а навчання з підкріпленням використовується лише як механізм адаптації та вибору педагогічної дії.

---

## 1. Призначення протоколу

Цей протокол визначає не тільки перелік вимог, а повний порядок їх виконання: які модулі потрібно реалізувати, які дані потрібно використати, які експерименти запустити, які артефакти зберегти, які тести виконати та які матеріали мають бути отримані для написання розділів 3 і 4 магістерської роботи.

Документ призначений для розробника або ШІ-агента, який працює з репозиторієм `LapioQu/AITS`. Усі твердження в дипломній роботі про реалізацію, тестування, експериментальне порівняння, наукову новизну та практичне значення повинні мати відповідний програмний, табличний або графічний артефакт у репозиторії.

---

## 2. Остаточна межа системи

Система повинна виконувати п'ять груп функцій.

| Група | Що має виконувати система | Артефакти доказу |
|---|---|---|
| Освітня система | надавати курс, теми, матеріали, завдання і зворотний зв'язок | демо-курс, сторінки студента, журнали сесій |
| Адаптація | формувати стан студента та обирати наступну навчальну стратегію | `state_log.csv`, `strategy_choices.csv` |
| RL-механізм | навчати Q-learning політику на взаємодіях студента із середовищем | `q_table.json`, `policy_updates.csv` |
| Тестування | підтвердити виконання FR/NFR відповідно до ISO/IEC/IEEE 29119 | Test Plan, Test Cases, RTM, Test Report |
| Експеримент | порівняти RL-policy з baseline-підходами на симульованих або датасетно-каліброваних профілях | `baseline_comparison.csv`, графіки, `hypothesis_results.md` |

Заборонено подавати систему як ізольований RL-прототип. Усі модулі, назви, звіти й пояснення мають бути пов'язані з адаптивним навчанням, персоналізацією, педагогічними стратегіями, аналізом поведінки та підтримкою прийняття рішень.

---

## 3. Цільова структура репозиторію після доробки

```text
README.md
package.json
configs/
  default_experiment.json
  reward_weights_default.json
  dataset_import_assistments.json
  dataset_import_oulad.json
  dataset_import_ednet.json
server/
  adaptive.ts
  auth.ts
  behavior.ts
  db.ts
  datasets.ts
  experiments.ts
  explainability.ts
  metrics.ts
  policy.ts
  reporting.ts
  reward.ts
  simulator.ts
  workspace.ts
shared/
  types.ts
  learningStrategies.ts
  experimentSchema.ts
src/
  ... UI pages ...
tests/
  system.test.ts
  reward.test.ts
  policy.test.ts
  simulator.test.ts
  experiment.test.ts
  rtm_coverage.test.ts
data/
  demo_course/
    course.json
    topics.json
    learning_objects.json
    tasks.json
  datasets/
    raw/
      assistments/.gitkeep
      oulad/.gitkeep
      ednet/.gitkeep
    processed/
      students.csv
      interactions.csv
      items.csv
      skills.csv
      dataset_profile_summary.csv
  experiments/
    .gitkeep
exports/
  test/
  experiments/
reports/
  test_plan.md
  test_cases.md
  rtm.csv
  test_report.md
  experiment_protocol.md
  experiment_summary.md
  hypothesis_results.md
  novelty_evidence.md
  practical_value_evidence.md
```

Якщо частина файлів уже існує, їх потрібно не дублювати, а привести до цієї структури та заповнити повними даними.

---

## 4. Датасети учнів і їх роль у системі

### 4.1. Призначення датасетів

Датасети використовуються не як самоціль, а для калібрування симульованих студентів і перевірки того, що система працює з реалістичними траєкторіями навчання. Вони мають дати значення для таких параметрів:

- початковий рівень знань;
- імовірність правильної відповіді;
- частота повторних помилок;
- час виконання завдань;
- рівень активності;
- швидкість засвоєння;
- імовірність пропуску або переривання сесії.

### 4.2. Рекомендовані джерела даних

| Датасет | Основна роль | Коли використовувати |
|---|---|---|
| ASSISTments 2009/2012 | task-level взаємодії, correctness, skill/problem mapping | основний датасет для симуляції відповідей і learning gain |
| OULAD | VLE-активність, оцінювання, демографічні/курсові таблиці | для моделювання engagement, risk status, completion/dropout |
| EdNet KT1 | великий журнал взаємодій з питаннями та лекціями | опційно для перевірки масштабованості імпорту та політик |

Першою реалізується інтеграція ASSISTments або OULAD. EdNet дозволено залишити як додатковий датасет через великий обсяг.

### 4.3. Єдина нормалізована схема для імпорту

Усі датасети перетворюються у спільний формат `data/datasets/processed/interactions.csv`.

| Поле | Тип | Призначення |
|---|---|---|
| `dataset_name` | string | назва джерела |
| `student_id` | string | знеособлений студент |
| `session_id` | string | сесія або група взаємодій |
| `timestamp` | datetime/int | час або порядок події |
| `topic_id` | string | тема або skill/tag |
| `item_id` | string | завдання, питання або навчальний об'єкт |
| `item_type` | enum | task/quiz/material/lecture/vle_event |
| `difficulty` | float/string | складність, якщо доступна або оцінена |
| `is_correct` | 0/1/null | правильність відповіді |
| `score` | float/null | оцінка 0..1 |
| `attempt_count` | int/null | кількість спроб |
| `hint_count` | int/null | використання підказок |
| `response_time_sec` | float/null | час відповіді |
| `event_type` | string | тип події |
| `error_type` | string/null | тип помилки після класифікації |
| `raw_payload_json` | json | оригінальні поля для відтворюваності |

### 4.4. Мапінг ASSISTments

| Поле датасету | Поле системи | Обробка |
|---|---|---|
| user/student id | `student_id` | хешування або псевдонімізація |
| problem id | `item_id` | пряме перенесення |
| skill id/name | `topic_id` | skill стає темою або підтемою |
| correct | `is_correct` | 0/1 |
| first response time / ms response | `response_time_sec` | переведення в секунди |
| hint count / hint | `hint_count` | кількість підказок |
| attempt count/opportunity | `attempt_count` | кількість спроб або порядковий номер |

### 4.5. Мапінг OULAD

| Поле датасету | Поле системи | Обробка |
|---|---|---|
| `id_student` | `student_id` | псевдонімізація |
| `code_module`, `code_presentation` | `course_id/session_id` | курс і сесія |
| `id_site` | `item_id` | навчальний об'єкт/VLE-ресурс |
| `activity_type` | `item_type/event_type` | тип навчальної активності |
| `sum_click` | `engagement` proxy | нормалізація за студентом/темою |
| `score` | `score` | 0..1 після нормалізації |
| `final_result` | `completion/dropout` | Pass/Fail/Withdrawn |

### 4.6. Мапінг EdNet KT1

| Поле датасету | Поле системи | Обробка |
|---|---|---|
| user id | `student_id` | псевдонімізація |
| question id | `item_id` | завдання |
| tags | `topic_id` | skill/topic |
| correct answer / user answer | `is_correct` | порівняння відповіді |
| elapsed_time | `response_time_sec` | час відповіді |
| timestamp | `timestamp` | порядок взаємодій |

---

## 5. Симулятор студентів на основі датасетів

### 5.1. Призначення симулятора

Симулятор потрібен для контрольованої перевірки RL-політики без ризику для реальних студентів. Він має створювати навчальні траєкторії, схожі на поведінку реальних користувачів, але придатні для багаторазового повторення експериментів.

### 5.2. Профілі студентів

| Профіль | Початковий knowledge | Learning speed | Error probability | Engagement decay | Поведінкова інтерпретація |
|---|---:|---:|---:|---:|---|
| Beginner | 0.10–0.30 | низька | висока | висока | часто помиляється, повільно засвоює, потребує пояснення |
| Intermediate | 0.35–0.65 | середня | середня | середня | реагує на приклади й тести, має стабільний прогрес |
| Advanced | 0.70–0.90 | висока | низька | низька | швидко проходить матеріал, потребує ускладнення |
| Unstable | 0.30–0.70 | змінна | змінна | висока | має коливання активності та випадкові пропуски |
| Low-engagement | 0.30–0.60 | середня | середня | дуже висока | основний ризик не знання, а втрата активності |

Мінімально обов'язкові три профілі: Beginner, Intermediate, Advanced. Два додаткові профілі використовуються для розширеного аналізу.

### 5.3. Калібрування профілів із датасету

Для кожного студента з датасету потрібно обчислити:

```text
initial_knowledge = mean(correctness in first N interactions)
learning_speed = slope(moving_average(correctness))
error_probability = 1 - mean(correctness)
response_time_factor = mean(response_time_sec / expected_time_sec)
engagement = normalized(active_days, completed_events, skipped_events)
dropout_risk = function(inactivity, low_score, repeated_errors)
```

Після цього студенти групуються у профілі за початковим знанням і швидкістю навчання. Якщо датасет не має частини полів, пропущені значення обчислюються з доступних проксі-ознак або задаються конфігураційно.

### 5.4. Механізм відповіді симульованого студента

Для кожного кроку симуляції система має:

1. отримати поточний стан студента `s_t`;
2. отримати стратегію `a_t`;
3. визначити складність поточного об'єкта;
4. обчислити імовірність правильної відповіді;
5. згенерувати `is_correct`, `response_time_sec`, `error_type`, `hint_usage`;
6. оновити знання, активність і історію;
7. записати подію в журнали.

Базова формула відповіді:

```text
p_correct = sigmoid(
  β0 + β1*knowledge + β2*strategy_effect(a) - β3*difficulty - β4*fatigue + β5*engagement
)
```

Стратегія має впливати на результат. Наприклад, `adaptive_explanation` і `repeat` повинні знижувати ймовірність повторної помилки для beginner, а `increase_difficulty` має бути ефективнішою для advanced, але ризикованою для beginner.

---

## 6. Реалізація RL і baseline-політик

### 6.1. Політики, які обов'язково реалізуються

| Політика | Призначення | Артефакт |
|---|---|---|
| RL Q-learning | основний адаптивний механізм | `q_table.json`, `policy_updates.csv` |
| Random Policy | нижній baseline | `baseline_comparison.csv` |
| Rule-based Policy | педагогічний baseline | `baseline_comparison.csv` |
| Fixed Strategy / Static Path | неадаптивний baseline | `baseline_comparison.csv` |

### 6.2. Action mask

Перед вибором дії система формує `action_mask`. Недоступна дія не може бути обрана жодною політикою.

Обов'язкові обмеження:

- якщо немає відповідного контенту, дія недоступна;
- якщо студент не бачив базову теорію, тестування може бути обмежене;
- якщо повторення застосовувалось кілька разів поспіль, нове повторення обмежується;
- якщо студент має високий knowledge і performance, `simplify` отримує низький пріоритет;
- якщо beginner має repeated error, `adaptive_explanation` має бути доступною і пріоритетною.

### 6.3. Q-learning

```text
Q(s,a) ← Q(s,a) + α [r + γ max_a' Q(s',a') - Q(s,a)]
```

Стан дискретизується:

```text
knowledge: low / medium / high
performance: low / medium / high
engagement: low / medium / high
error_rate: low / high
progress: early / middle / complete
profile: beginner / intermediate / advanced / unstable / low_engagement
```

Ключ стану:

```text
PROFILE_beginner|K_low|P_medium|E_high|ERR_high|PR_early
```

### 6.4. Логування політики

Кожен вибір стратегії повинен створити рядок у `strategy_choices.csv`.

| Поле | Обов'язкове |
|---|---:|
| `experiment_id` | так |
| `episode_id` | так |
| `student_id` | так |
| `profile_type` | так |
| `state_before_key` | так |
| `state_before_json` | так |
| `available_actions` | так |
| `action_mask_json` | так |
| `q_values_json` | для RL |
| `policy_type` | так |
| `selected_strategy` | так |
| `selection_reason` | так |
| `fallback_used` | так |
| `reward_id` | після reward |
| `state_after_key` | після оновлення |

---

## 7. Reward function і збереження результату

### 7.1. Формула

```text
R(s,a) = w1*Correctness + w2*LearningGain + w3*Engagement - w4*ErrorRate - w5*TimePenalty
```

### 7.2. Компоненти

| Компонент | Діапазон | Джерело |
|---|---:|---|
| `Correctness` | 0..1 | результат відповіді |
| `LearningGain` | 0..1 | `knowledge_after - knowledge_before` |
| `Engagement` | 0..1 | активність, завершення, реакція на рекомендації |
| `ErrorRate` | 0..1 | частка помилок у вікні N |
| `TimePenalty` | 0..1 | перевищення очікуваного часу |

### 7.3. Обов'язковий запис у `reward_log.csv`

| Поле | Призначення |
|---|---|
| `reward_id` | ідентифікатор |
| `experiment_id` | запуск |
| `student_id` | студент |
| `strategy_choice_id` | вибір стратегії |
| `correctness` | складова reward |
| `learning_gain` | складова reward |
| `engagement` | складова reward |
| `error_rate` | штраф |
| `time_penalty` | штраф |
| `raw_reward` | ненормалізоване значення |
| `normalized_reward` | 0..1 |
| `weights_json` | конфігурація ваг |

---

## 8. Експериментальний протокол

### 8.1. Головна мета

Експеримент має перевірити, чи адаптивний вибір навчальних стратегій на основі Q-learning забезпечує кращий навчальний ефект порівняно з Random Policy, Rule-based Policy і Fixed Strategy / Static Path.

### 8.2. Гіпотези

| ID | Гіпотеза | Дані для перевірки |
|---|---|---|
| H1 | RL-policy має вищий average reward, ніж Random Policy | `baseline_comparison.csv` |
| H2 | RL-policy має вищий learning gain, ніж Fixed Strategy | `student_metrics.csv` |
| H3 | RL-policy зменшує error rate порівняно з Random Policy | `error_reduction.csv` |
| H4 | RL-policy формує різні розподіли стратегій для beginner/intermediate/advanced | `strategy_distribution_by_profile.csv` |
| H5 | Explainability відображає фактичні параметри стану | `explanations.csv`, `explainability_audit.csv` |
| H6 | Teacher dashboard містить дані, достатні для педагогічного рішення | `teacher_dashboard_checklist.csv` |

### 8.3. Обов'язкові експерименти

| Код | Назва | Політики | Профілі | Мета |
|---|---|---|---|---|
| E1 | RL vs Random | RL, Random | 3 основні | перевірити базову перевагу адаптації |
| E2 | RL vs Rule-based | RL, Rule-based | 3 основні | порівняти навчання з правилами |
| E3 | RL vs Fixed | RL, Fixed | 3 основні | перевірити користь персоналізації |
| E4 | Аналіз профілів | RL | beginner/intermediate/advanced | показати різні траєкторії |
| E5 | Абляція reward | RL full, RL without engagement, RL without time penalty | 3 основні | довести внесок компонентів reward |
| E6 | Перевірка пояснюваності | RL, Rule-based | 3 основні | зіставити пояснення з фактичним станом |

### 8.4. Мінімальна конфігурація запуску

```json
{
  "experiment_name": "rl_vs_baselines_dataset_calibrated",
  "random_seed": 42,
  "dataset_source": "assistments_or_oulad",
  "student_profiles": ["beginner", "intermediate", "advanced"],
  "students_per_profile": 30,
  "episodes": 100,
  "topics": 3,
  "policies": ["rl_q_learning", "random", "rule_based", "fixed"],
  "repetitions": 5,
  "train_eval_split": 0.7,
  "reward_weights": {
    "correctness": 0.30,
    "learning_gain": 0.35,
    "engagement": 0.15,
    "error_rate": 0.10,
    "time_penalty": 0.10
  },
  "q_learning": {
    "alpha": 0.1,
    "gamma": 0.9,
    "epsilon_start": 0.3,
    "epsilon_min": 0.05,
    "epsilon_decay": 0.995
  }
}
```

### 8.5. Статистична обробка

Для кожної метрики потрібно зберегти:

- середнє значення;
- медіану;
- стандартне відхилення;
- 95% довірчий інтервал через bootstrap або повторні запуски;
- різницю RL-policy проти кожного baseline;
- effect size: Cohen's d або Cliff's delta;
- висновок за гіпотезою: підтверджено / частково підтверджено / не підтверджено.

### 8.6. Обов'язкові вихідні файли експерименту

Кожний запуск зберігається в окремій теці:

```text
exports/experiments/<experiment_id>/
  experiment_config.json
  dataset_profile_summary.csv
  state_log.csv
  interaction_log.csv
  strategy_choices.csv
  reward_log.csv
  policy_updates.csv
  q_table_final.json
  student_metrics.csv
  baseline_comparison.csv
  strategy_distribution.csv
  strategy_distribution_by_profile.csv
  error_reduction.csv
  explanations.csv
  explainability_audit.csv
  teacher_dashboard_checklist.csv
  hypothesis_results.md
  novelty_evidence.md
  practical_value_evidence.md
  metrics_summary.md
  charts/
    cumulative_reward.png
    average_reward_by_policy.png
    learning_gain.png
    error_reduction.png
    strategy_distribution.png
    strategy_by_profile.png
    engagement_curve.png
    convergence_curve.png
```

---

## 9. Протокол тестування відповідно до ISO/IEC/IEEE 29119

### 9.1. Test Plan

Файл: `reports/test_plan.md`.

Обов'язкові блоки:

1. ідентифікатор версії системи;
2. об'єкт тестування;
3. межі тестування;
4. функції, що тестуються;
5. функції, що не тестуються;
6. тестове середовище;
7. тестові дані;
8. підхід до тестування;
9. entry criteria;
10. exit criteria;
11. suspension/resumption criteria;
12. ризики;
13. ролі;
14. тестові артефакти;
15. критерії приймання.

### 9.2. Test Cases

Файл: `reports/test_cases.md` і машинна копія `reports/test_cases.csv`.

| ID | FR/NFR | Назва | Тип | Передумови | Тестові дані | Кроки | Очікуваний результат | Фактичний результат | Статус |
|---|---|---|---|---|---|---|---|---|---|
| TC-01 | FR-01 | Створення профілю студента | functional | користувач існує | student fixture | створити профіль | профіль збережено | заповнити після запуску | Passed/Failed |
| TC-02 | FR-02 | Додавання теми і матеріалу | functional | викладач авторизований | demo course | додати тему і матеріал | контент доступний | заповнити | Passed/Failed |
| TC-03 | FR-03 | Логування відповіді | integration | assignment активний | attempt fixture | подати відповідь | interaction event записано | заповнити | Passed/Failed |
| TC-04 | FR-04 | Оновлення стану | integration | є результат відповіді | state fixture | оновити state | knowledge/progress/performance змінено | заповнити | Passed/Failed |
| TC-05 | FR-05 | Вибір допустимої стратегії | unit/integration | state сформовано | action mask | запустити policy | стратегія належить action mask | заповнити | Passed/Failed |
| TC-06 | FR-06 | Зміна траєкторії | functional | стратегія обрана | course path | подати next step | траєкторія змінена | заповнити | Passed/Failed |
| TC-07 | FR-07 | Обчислення reward | unit | є state before/after | reward fixture | обчислити reward | усі складові збережено | заповнити | Passed/Failed |
| TC-08 | FR-08 | Оновлення Q-table | unit | є s,a,r,s' | q fixture | виконати update | Q-value змінено | заповнити | Passed/Failed |
| TC-09 | FR-09 | Пояснення рішення | functional | стратегія обрана | explanation fixture | сформувати пояснення | пояснення містить state factors | заповнити | Passed/Failed |
| TC-10 | FR-10 | Виявлення repeated error | unit | історія помилок | behavior fixture | запустити analytics | патерн знайдено | заповнити | Passed/Failed |
| TC-11 | FR-11 | Dashboard викладача | integration | є студенти і сесії | teacher fixture | відкрити dashboard | прогрес/помилки/стратегії відображені | заповнити | Passed/Failed |
| TC-12 | FR-12 | Експорт метрик | integration | experiment completed | experiment fixture | export csv/png/md | артефакти створено | заповнити | Passed/Failed |
| TC-13 | NFR-02 | Пояснюваність | quality | є різні стратегії | explanations | audit explanations | пояснення коректно посилаються на стан | заповнити | Passed/Failed |
| TC-14 | NFR-05 | Відтворюваність експерименту | quality | seed задано | config | повторити запуск | результати відтворювані в межах допуску | заповнити | Passed/Failed |
| TC-15 | NFR-06 | Обробка неповних даних | robustness | неповний state | null fixture | запустити selection | fallback без аварії | заповнити | Passed/Failed |

### 9.3. RTM

Файл: `reports/rtm.csv`.

| Вимога | Компонент | Тест | Експериментальний артефакт | Статус |
|---|---|---|---|---|
| FR-01 | Student Profile Service | TC-01 | `student_profiles.csv` | TBD |
| FR-02 | Content Management Service | TC-02 | `content_catalog.csv` | TBD |
| FR-03 | Interaction Tracking Service | TC-03 | `interaction_log.csv` | TBD |
| FR-04 | Student State Service | TC-04 | `state_log.csv` | TBD |
| FR-05 | Strategy Selection Service | TC-05 | `strategy_choices.csv` | TBD |
| FR-06 | Learning Path Service | TC-06 | `trajectory_log.csv` | TBD |
| FR-07 | Reward Service | TC-07 | `reward_log.csv` | TBD |
| FR-08 | Policy Update Service | TC-08 | `policy_updates.csv`, `q_table.json` | TBD |
| FR-09 | Explainability Service | TC-09 | `explanations.csv` | TBD |
| FR-10 | Behavior Analytics Service | TC-10 | `behavior_patterns.csv` | TBD |
| FR-11 | Dashboard Service | TC-11 | `teacher_dashboard_checklist.csv` | TBD |
| FR-12 | Experiment Service | TC-12 | `baseline_comparison.csv`, charts | TBD |

### 9.4. Test Report

Файл: `reports/test_report.md`.

Обов'язковий зміст:

- версія системи;
- дата запуску;
- команди виконання;
- середовище;
- кількість test cases;
- passed / failed / blocked;
- список дефектів;
- виправлені дефекти;
- невиправлені дефекти;
- відхилення від Test Plan;
- обмеження тестування;
- висновок щодо готовності до експериментального дослідження.

---

## 10. Команди, які потрібно додати до `package.json`

```json
{
  "scripts": {
    "data:import": "tsx server/datasets.ts import",
    "data:profile": "tsx server/datasets.ts profile",
    "simulate": "tsx server/simulator.ts run",
    "experiment": "tsx server/experiments.ts run --config configs/default_experiment.json",
    "experiment:report": "tsx server/reporting.ts experiment",
    "test:unit": "tsx --test tests/reward.test.ts tests/policy.test.ts tests/simulator.test.ts",
    "test:system": "tsx --test tests/system.test.ts",
    "test:experiment": "tsx --test tests/experiment.test.ts",
    "test:all": "npm run typecheck && npm run test:unit && npm run test:system && npm run test:experiment && npm run build",
    "diploma:artifacts": "npm run data:profile && npm run experiment && npm run experiment:report && npm run test:all"
  }
}
```

Якщо назви файлів у репозиторії відрізняються, скрипти треба адаптувати, але підсумкові артефакти мають залишитися тими самими.

---

## 11. Інструкція для ШІ-агента реалізації

Нижче наведено готовий інструктаж, який можна передати іншій ШІ-системі або розробнику.

```text
Ти працюєш у репозиторії LapioQu/AITS. Потрібно доробити систему як повноцінну адаптивну інтелектуальну навчальну систему для магістерської роботи, а не як демонстраційний RL-прототип.

Основна мета: система має навчати студентів через контент, збирати поведінкові дані, формувати стан студента, обирати навчальну стратегію через RL Q-learning з action mask, обчислювати педагогічний reward, оновлювати політику, пояснювати вибір стратегії, давати викладацьку аналітику, запускати експерименти на датасетно-каліброваних симульованих студентах і зберігати всі результати для розділів 3 і 4 дипломної роботи.

Виконай такі кроки:
1. Перевір поточну структуру репозиторію.
2. Додай або виправ модулі: datasets.ts, simulator.ts, metrics.ts, experiments.ts, reward.ts, policy.ts, explainability.ts, reporting.ts.
3. Реалізуй імпорт public educational datasets у normalized schema: students.csv, interactions.csv, items.csv, skills.csv.
4. Реалізуй simulator, який калібрує профілі beginner/intermediate/advanced/unstable/low-engagement на основі датасету або fallback-конфігурації.
5. Реалізуй Q-learning policy з ε-greedy, state discretization, action mask і policy update log.
6. Реалізуй Random, Rule-based і Fixed baselines.
7. Реалізуй reward function із компонентами correctness, learning_gain, engagement, error_rate, time_penalty.
8. Реалізуй пояснюваність: кожне рішення має містити strategy, state factors, expected pedagogical effect, alternatives, policy type.
9. Реалізуй experiment runner для E1–E6.
10. Збережи всі CSV/JSON/MD/PNG artifacts у exports/experiments/<experiment_id>/.
11. Розшир Test Plan, Test Cases, RTM і Test Report за структурою protocol v5.
12. Додай автоматичні тести reward, policy, simulator, experiment, system і RTM coverage.
13. Додай npm scripts для data import, simulation, experiment, report і test:all.
14. Запусти npm run diploma:artifacts.
15. Якщо будь-який тест або artifact відсутній, не вважай роботу завершеною.

Заборонено:
- вигадувати результати без збережених CSV/PNG/MD артефактів;
- називати систему AutoRL або чистим RL-агентом;
- подавати RL як самостійний продукт;
- залишати Test Report без фактичних команд і статусів;
- залишати RTM без зв'язку FR -> component -> test -> artifact;
- залишати експеримент без baseline comparison.

Definition of Done:
- npm run test:all passed;
- npm run diploma:artifacts створює всі required artifacts;
- є Test Plan, Test Cases, RTM, Test Report;
- є baseline_comparison.csv, hypothesis_results.md, novelty_evidence.md, practical_value_evidence.md;
- є графіки cumulative_reward, learning_gain, error_reduction, strategy_distribution, engagement_curve;
- розділи 3 і 4 можна написати без вигаданих даних.
```

---

## 12. Дані для наукової новизни

Наукова новизна підтверджується не твердженням «використано RL», а даними, які показують роботу педагогічно інтерпретованого RL-механізму в адаптивній навчальній системі.

| Новизна | Потрібний доказ | Файл |
|---|---|---|
| Модель стану студента використовується для вибору стратегії | різні стани ведуть до різних стратегій | `strategy_choices.csv`, `state_log.csv` |
| Reward оцінює педагогічну ефективність | reward складається з correctness, learning gain, engagement, error/time penalty | `reward_log.csv` |
| RL-policy формує персоналізовані траєкторії | розподіл стратегій відрізняється за профілем студента | `strategy_distribution_by_profile.csv` |
| RL можна порівняти з baseline | таблиця RL vs Random/Rule-based/Fixed | `baseline_comparison.csv` |
| Пояснюваність прив'язана до стану | пояснення містить фактичні state factors | `explanations.csv`, `explainability_audit.csv` |
| Викладач отримує нову інформацію | є аналітика помилок, прогресу, стратегій і ризику | `teacher_dashboard_checklist.csv` |

Файл `novelty_evidence.md` має містити підсумкову таблицю: «твердження про новизну — артефакт — результат — обмеження».

---

## 13. Дані для практичного значення

Практичне значення підтверджується тим, що система придатна для освітнього використання, а не лише для запуску алгоритму.

| Практична користь | Доказ | Файл |
|---|---|---|
| студент отримує адаптивний матеріал | recommendation або next material після дії | `trajectory_log.csv` |
| викладач бачить помилки студентів | таблиця помилок і risk status | `behavior_patterns.csv` |
| система пояснює рішення | текст пояснення після вибору | `explanations.csv` |
| результати можна експортувати | CSV/MD/PNG артефакти | `exports/experiments/<id>/` |
| система порівнює політики | baseline comparison | `baseline_comparison.csv` |

Файл `practical_value_evidence.md` має містити приклади користувацьких сценаріїв, отримані артефакти і короткий висновок щодо застосовності системи.

---

## 14. Definition of Done

### 14.1. Done для продукту

- студент проходить навчальну сесію;
- викладач створює або переглядає курс;
- система збирає поведінкові дані;
- стан студента оновлюється після взаємодії;
- система обирає допустиму стратегію;
- система подає відповідний контент;
- reward обчислюється і зберігається;
- Q-table оновлюється;
- пояснення створюється;
- dashboard викладача показує прогрес, помилки, стратегії і ризики.

### 14.2. Done для тестування

- `reports/test_plan.md` заповнений;
- `reports/test_cases.md` і `reports/test_cases.csv` заповнені;
- `reports/rtm.csv` зв'язує FR/NFR з компонентами, тестами і артефактами;
- `reports/test_report.md` містить фактичні результати;
- `npm run test:all` passed;
- ключові FR-04, FR-05, FR-07, FR-08, FR-09, FR-12 перевірені.

### 14.3. Done для експерименту

- запущено RL, Random, Rule-based, Fixed;
- експерименти виконані на однаковому контенті та однакових профілях;
- збережено state/action/reward/policy logs;
- побудовано графіки;
- сформовано baseline comparison;
- сформовано hypothesis results;
- підготовлено novelty і practical value evidence.

### 14.4. Done для дипломної доказовості

Розділ 3 можна писати, якщо є Test Plan, Test Cases, RTM, Test Report, логи команд, скріншоти або текстові докази виконання. Розділ 4 можна писати, якщо є експериментальні CSV, графіки, порівняння політик, висновки за гіпотезами, обмеження і докази новизни.

---

## 15. Порядок роботи

1. Оновити requirements/protocol у репозиторії.
2. Доробити імпорт датасетів.
3. Доробити симулятор студентів.
4. Доробити RL і baseline-політики.
5. Доробити логування state/action/reward/policy/explanations.
6. Доробити експериментальний runner.
7. Доробити експорти CSV/MD/PNG.
8. Доробити Test Plan/Test Cases/RTM/Test Report.
9. Доробити автоматичні тести.
10. Запустити повний pipeline.
11. Перевірити наявність усіх артефактів.
12. Лише після цього писати розділи 3 і 4.

---

## 16. Мінімальний набір файлів, який має бути після виконання

```text
reports/test_plan.md
reports/test_cases.md
reports/test_cases.csv
reports/rtm.csv
reports/test_report.md
reports/experiment_protocol.md
exports/experiments/<experiment_id>/experiment_config.json
exports/experiments/<experiment_id>/dataset_profile_summary.csv
exports/experiments/<experiment_id>/state_log.csv
exports/experiments/<experiment_id>/interaction_log.csv
exports/experiments/<experiment_id>/strategy_choices.csv
exports/experiments/<experiment_id>/reward_log.csv
exports/experiments/<experiment_id>/policy_updates.csv
exports/experiments/<experiment_id>/q_table_final.json
exports/experiments/<experiment_id>/student_metrics.csv
exports/experiments/<experiment_id>/baseline_comparison.csv
exports/experiments/<experiment_id>/strategy_distribution.csv
exports/experiments/<experiment_id>/strategy_distribution_by_profile.csv
exports/experiments/<experiment_id>/explanations.csv
exports/experiments/<experiment_id>/hypothesis_results.md
exports/experiments/<experiment_id>/novelty_evidence.md
exports/experiments/<experiment_id>/practical_value_evidence.md
exports/experiments/<experiment_id>/charts/cumulative_reward.png
exports/experiments/<experiment_id>/charts/learning_gain.png
exports/experiments/<experiment_id>/charts/error_reduction.png
exports/experiments/<experiment_id>/charts/strategy_distribution.png
exports/experiments/<experiment_id>/charts/engagement_curve.png
```

Якщо хоча б один із ключових файлів відсутній, результати не можна використовувати як доказ для магістерської роботи без пояснення обмежень.
