# Дослідницька програма перед реалізацією компонентів

## 1. Рішення щодо процесу розробки

Подальша реалізація має виконуватися не як швидке додавання екранів, а як послідовність:

`research -> component specification -> data model -> algorithm choice -> implementation -> validation`.

Жоден компонент адаптивного навчання, тестування або викладацького контролю не має реалізовуватися без попереднього дослідницького обґрунтування.

## 2. Джерела для product-level LMS/ITS архітектури

| Джерело | Що беремо для системи |
| --- | --- |
| Moodle Quiz / Question bank | Повноцінні спроби тесту, банк питань, різні типи питань, оцінювання, повторні спроби |
| Canvas Gradebook / Assignments | Зв'язок assignment -> gradebook, призначення групам або окремим студентам |
| Open edX Assessment | Розділення graded content і practice content, course-level assessment |
| PSLC DataShop | Fine-grained transaction logs, learning curves, knowledge components |

## 3. Датасети для дослідження навчальної поведінки

| Датасет | Чому релевантний | Для якого компонента |
| --- | --- | --- |
| OULAD | Курси, студенти, VLE-взаємодії, оцінювання, понад 30 000 студентів | Student risk, engagement, completion, dashboard викладача |
| PSLC DataShop | Fine-grained student-software transactions, knowledge components, pre/post tests | Knowledge tracing, item-level analytics, learning curves |
| ASSISTments / FoundationalASSIST | Спроби студентів, задачі, відповіді, skills, 1.7M interaction instances | Question bank, KT, error analysis, feedback |
| EdNet | 131M+ interaction records, ієрархічні дії, question solving і learning activities | Sequential recommendation, RL state/action design |

## 4. Моделі, які треба дослідити перед реалізацією адаптації

| Напрям | Мета | Рішення для системи |
| --- | --- | --- |
| Bayesian Knowledge Tracing | Оцінити mastery за knowledge components | Базова інтерпретована модель для першої версії |
| Deep Knowledge Tracing | Прогнозувати наступну відповідь за історією взаємодій | Дослідницький baseline для складнішої версії |
| Transformer-based KT | Враховувати час, skill/question relations, довші послідовності | Пізніша версія після накопичення даних |
| Offline RL / Contextual Bandits | Обирати наступну навчальну дію без online-experiment ризику | Безпечний шлях для adaptive engine |
| Rule-constrained recommendation | Не дозволяти педагогічно небезпечні дії | Guardrails поверх ML/RL |

## 5. Компоненти й обов'язкове дослідження перед реалізацією

### 5.1 Авторизація та ролі

| Питання | Рішення, яке треба прийняти |
| --- | --- |
| Які ролі потрібні? | student, teacher, admin |
| Які права має кожна роль? | Студент проходить, викладач керує курсом, admin керує системою |
| Чи може один користувач мати кілька ролей? | Так, але активна роль обирається після входу |
| Що реалізувати першим? | Mock-auth з session state, потім backend JWT/session |

### 5.2 Course Management

| Питання | Рішення |
| --- | --- |
| Що є головною одиницею навчання? | Course -> Module -> Topic |
| Чи контент hardcoded? | Ні, тільки data-driven |
| Чи потрібна версійність матеріалів? | Так, для академічності та аудиту |

### 5.3 Assessment System

| Питання | Рішення |
| --- | --- |
| Чи достатньо single-choice? | Ні |
| Які типи питань першої production-версії? | single-choice, multiple-choice, short-answer |
| Що є головною сутністю оцінювання? | TestAttempt |
| Чи потрібна історія спроб? | Так, усі спроби зберігаються |
| Чи потрібне ручне оцінювання? | Так, для short-answer/practical |

### 5.4 Student Model

| Питання | Рішення |
| --- | --- |
| Що прогнозуємо? | mastery за темами, risk, expected performance |
| Які події потрібні? | answer, attempt, time, retry, completion, overdue, teacher override |
| Яка перша модель? | Інтерпретована mastery-модель + BKT-подібне оновлення |
| Коли DKT/RL? | Після імпорту або генерації достатніх interaction logs |

### 5.5 Adaptive Engine

| Питання | Рішення |
| --- | --- |
| State | mastery by topic, recent errors, attempts, time, engagement, overdue |
| Actions | assign repeat, assign practice, assign test, unlock challenge, teacher review |
| Reward | learning gain, correctness, completion, reduced errors, engagement |
| Safety | teacher approval, action caps, no challenge for high-risk students |
| First implementation | Contextual bandit / rule-constrained policy, not DQN |

### 5.6 Teacher Control Center

| Питання | Рішення |
| --- | --- |
| Що викладач має робити щодня? | Перевірити ризики, оцінки, прострочення, рекомендації |
| Яка головна дія? | Assign / Review / Override |
| Чого не має бути? | Технічних RL/NFR пояснень |

## 6. Дослідницькі артефакти, які треба створити перед наступним кодом

| Артефакт | Зміст |
| --- | --- |
| Dataset selection memo | Який датасет беремо першим і чому |
| Event schema | Які події система має логувати |
| KT baseline spec | Формула оновлення mastery |
| Adaptive policy spec | State/action/reward/constraints |
| Assessment spec | Типи питань, спроби, оцінювання, gradebook |
| Auth/RBAC spec | Ролі, дозволи, маршрути |

## 7. Перший дослідницький висновок

Для нашої системи правильний перший шлях:

1. Побудувати LMS-core з авторизацією, курсами, тестами, спробами й журналом оцінок.
2. Логувати всі навчальні події у форматі, сумісному з OULAD/ASSISTments/EdNet-подібною аналітикою.
3. Реалізувати інтерпретовану student model.
4. Додати rule-constrained adaptive policy.
5. Після цього імпортувати/порівняти поведінку на відкритих датасетах.
6. Тільки після цього переходити до RL/KT-моделей складнішого рівня.

## 8. Набір обов'язкових component specs

Перед наступною реалізацією мають бути використані такі документи:

| Компонент | Документ |
| --- | --- |
| Dataset selection | `docs/research_dataset_selection.md` |
| Auth and RBAC | `docs/research_auth_rbac.md` |
| Assessment system | `docs/research_assessment.md` |
| Event schema | `docs/research_event_schema.md` |
| Student model | `docs/research_student_model.md` |
| Adaptive policy and RL | `docs/research_adaptive_policy.md` |

Жоден production-компонент не повинен реалізовуватися, якщо для нього не виконані:

1. research basis;
2. production decision;
3. acceptance gate;
4. first implementation target.
