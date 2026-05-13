# Enterprise Reference Architecture

## 1. Принцип вибору аналогів

Для production-архітектури системи за основу беруться не маленькі open-source демо, а великі LMS-платформи, чия якість і зрілість верифікується роками реального використання:

- `Canvas LMS` від Instructure;
- `Blackboard Learn Ultra` від Anthology;
- `Brightspace` від D2L.

## 2. Що беремо з великих платформ

### 2.1 Canvas LMS

Ключові орієнтири:

- Gradebook як центральний робочий інструмент викладача;
- Assignments, які автоматично інтегруються з gradebook і курсом;
- Quizzes як повноцінний graded assessment;
- Course analytics як operational layer, а не технічне демо.

Архітектурне рішення для нашого проєкту:

- призначення, тести й оцінки пов’язані єдиним workflow;
- student work не існує окремо від gradebook;
- teacher workspace організований навколо курсу та оцінювання.

### 2.2 Blackboard Learn Ultra

Ключові орієнтири:

- Gradebook має кілька teacher views;
- є course activity / performance layer для контролю роботи студентів;
- gradable items і student performance є частиною центральної course experience.

Архітектурне рішення для нашого проєкту:

- teacher dashboard показує ризики, спроби, оцінки та рекомендації в одному просторі;
- course activity будується на event store;
- оцінювання і monitoring не винесені в окремі “міні-віджети”.

### 2.3 D2L Brightspace

Ключові орієнтири:

- Grade Book налаштовується як окремий production-контур;
- Quizzes мають повний evaluation workflow;
- Content, Quizzes і Grades утворюють пов’язаний цикл навчання.

Архітектурне рішення для нашого проєкту:

- content layer, assessment layer і gradebook зв’язані через course structure;
- викладач працює з course content і evaluation в єдиній системі;
- student results переходять у teacher control center без проміжних mock-контурів.

## 3. Наслідки для структури проєкту

Поточна production-структура репозиторію вже відповідає цьому підходу:

- `server/db.ts` — централізоване сховище системи;
- `server/auth.ts` — реальна session-based авторизація;
- `server/index.ts` — server API для course, attempts, grades, policy;
- `server/workspace.ts` — role-based workspace assembly;
- `server/adaptive.ts` — adaptive policy, student state, reward logic;
- `src/App.tsx` — централізований role-based shell, а не набір незалежних demo-панелей.

## 4. Enterprise mapping

| Наш модуль | Enterprise аналог |
| --- | --- |
| Role-based course access | Canvas course roles / Blackboard course access / Brightspace course roles |
| Assignment lifecycle | Canvas Assignments / Brightspace Quizzes + Grade Book |
| Gradebook | Canvas Gradebook / Blackboard Ultra Gradebook / Brightspace Grades |
| Student monitoring | Blackboard Course Activity / Canvas analytics patterns |
| Course content flow | Brightspace Content / Canvas course structure |
| Adaptive policy governance | власний research-driven шар поверх LMS core |

## 5. Правило для подальшої реалізації

Кожен наступний production-компонент має перевірятись на відповідність enterprise-pattern, а не лише на “чи працює локально”.

Це означає:

1. Роль і доступ мають бути server-side.
2. Assessment має працювати через assignment/attempt/gradebook.
3. Teacher control center має бути operational, а не demo-аналітикою.
4. Adaptive engine має бути вбудований у LMS-core, а не намальований окремим блоком.
5. Усі нові UI-рішення повинні зберігати centralized system behavior.

## 6. Джерела

- Canvas Gradebook: https://community.canvaslms.com/t5/Instructor-Guide/How-do-I-use-the-Gradebook/ta-p/701
- Canvas Assignments: https://community.canvaslms.com/t5/Canvas-Basics-Guide/What-are-Assignments/ta-p/9
- Canvas Quizzes: https://community.canvaslms.com/t5/Canvas-Basics-Guide/What-are-Quizzes/ta-p/68
- Blackboard Ultra Gradebook: https://help.blackboard.com/Learn/Instructor/Ultra/Grade/Navigate_Grading
- Blackboard Course Activity report: https://help.blackboard.com/Learn/Instructor/Ultra/Performance/Course_Reports/Course_Activity_Related_to_Grades
- Brightspace Grade Book: https://community.d2l.com/brightspace/kb/articles/1716-set-up-your-grade-book
- Brightspace Enter Grades: https://community.d2l.com/brightspace/kb/articles/34125-enter-grades-in-the-grades-tool
- Brightspace Quizzes evaluation: https://community.d2l.com/brightspace/kb/articles/5205-evaluate-quizzes
- Brightspace quiz configuration: https://community.d2l.com/brightspace/kb/articles/3413-create-and-configure-a-quiz
