# Dataset Selection Memo

## 1. Purpose

Цей документ фіксує, на яких відкритих датасетах і в якому порядку треба валідувати компоненти системи, щоб adaptive logic, student model і teacher analytics не будувалися на вигаданих припущеннях.

## 2. Research Basis

| Dataset / source | Що дає | Чому важливо |
| --- | --- | --- |
| OULAD | demographics, course registrations, assessments, VLE interactions | потрібен для risk modeling, engagement analytics, completion analysis |
| EdNet | very large sequential interaction logs across questions and learning activities | потрібен для sequence modeling і offline policy learning |
| FoundationalASSIST | full question text, student responses, chosen wrong options, standards alignment | потрібен для question-level KT, error analysis, feedback design |
| PSLC DataShop / Tutor Message format | fine-grained tutor and learner transactions | потрібен як референс для granular event schema |
| xAPI | vocabulary для learning activity events | потрібен для інтероперабельного event envelope |
| IMS Caliper | learning analytics event structure | потрібен для структурованого analytics-compatible logging |

## 3. Source Findings

### 3.1 OULAD

- OULAD включає student demographics, assessment results і взаємодії з VLE.
- Датасет придатний для виявлення студентів ризику, аналізу активності й прогнозу completion.
- Він ближчий до LMS-рівня, ніж до tutor step-level, тому не покриває детальне question-by-question tracing.

### 3.2 EdNet

- EdNet містить `131,441,538` interactions від `784,309` students.
- У ньому є не тільки розв'язування питань, а й lecture/content consumption та інші learning actions.
- Це головний зовнішній референс для state/action design у sequential recommendation та offline RL.

### 3.3 FoundationalASSIST

- FoundationalASSIST дає не тільки `correct/incorrect`, а й повний текст питання, реальні student responses і обрані wrong options.
- Це важливо для future-ready error analysis, explainable feedback і topic/skill-level KT.
- Датасет gated, тому його треба використовувати як research/validation input, а не як жорстку runtime dependency.

### 3.4 PSLC DataShop

- PSLC DataShop орієнтує на fine-grained tutor/learner transactions.
- Tutor Message format корисний як structural reference для внутрішнього event store, навіть якщо ми не копіюємо цей формат буквально.

### 3.5 xAPI and Caliper

- xAPI і Caliper дають стандартну структуру для actor, verb, object, context, result.
- Вони потрібні не для того, щоб ускладнити систему, а щоб не створити analytics schema, яка потім не масштабується на реальні експорти й дослідження.

## 4. Production Decision

### 4.1 Dataset-to-component mapping

| Component | Primary dataset / standard | Secondary source |
| --- | --- | --- |
| Student risk and teacher at-risk dashboard | OULAD | Open edX Aspects role model |
| Knowledge tracing baseline | FoundationalASSIST | KT survey, DKT |
| Fine-grained event schema | PSLC DataShop, xAPI, Caliper | EdNet |
| Offline sequential recommendation / RL research | EdNet | offline RL survey, RLTutor |
| Assessment content and answer modeling | FoundationalASSIST | Moodle Quiz / Question bank |

### 4.2 Validation order

1. `OULAD` для course-level risk, engagement, completion features.
2. `FoundationalASSIST` для question-level modeling і feedback/error taxonomy.
3. `EdNet` для long-sequence policy and recommendation research.
4. `PSLC/xAPI/Caliper` як schema references для production event logging.

## 5. Internal Data Compatibility Target

Внутрішня production-схема повинна вміти відобразити такі класи даних:

| Data area | Required fields |
| --- | --- |
| Identity | `user_id`, `course_id`, `group_id`, `role`, `session_id` |
| Learning object | `module_id`, `topic_id`, `material_id`, `question_id`, `test_id`, `assignment_id` |
| Interaction | `event_type`, `occurred_at`, `duration_ms`, `attempt_id`, `answer_payload`, `result_payload` |
| Pedagogy | `topic_skill_id`, `difficulty`, `feedback_type`, `recommendation_type`, `teacher_override` |
| Outcome | `score`, `correctness`, `mastery_delta`, `risk_delta`, `completion_state` |

Якщо наш event layer не покриває ці поля, то подальші KT/RL роботи будуть штучно обмежені.

## 6. Research Constraints

| Constraint | Requirement |
| --- | --- |
| No fake evidence | Жодна adaptive decision не може вважатися “дослідницьки підтвердженою” без validation plan на відкритому датасеті або нашому production log |
| No direct dataset coupling | Runtime система не залежить від зовнішніх dataset schemas |
| Privacy-first | Дослідницькі експорти мають бути de-identified і не дублювати PII |
| Mapping required | Для кожного дослідницького експерименту потрібен mapping `internal events -> benchmark format` |

## 7. Acceptance Gate

Система не переходить до повноцінної adaptive implementation, якщо не виконані всі умови:

1. Внутрішній event schema може виразити course-level, attempt-level і question-level interactions.
2. Student model features можна відобразити принаймні на `OULAD` і `FoundationalASSIST`.
3. Adaptive policy research має окремий offline validation path на `EdNet` або внутрішніх логах схожої структури.
4. Research export не залежить від UI mock data.

## 8. Source List

- OULAD paper: https://www.nature.com/articles/sdata2017171
- EdNet paper: https://arxiv.org/abs/1912.03072
- FoundationalASSIST dataset card: https://huggingface.co/datasets/ASSISTments/FoundationalASSIST/blob/main/README.md
- FoundationalASSIST paper card: https://huggingface.co/papers/2602.00070
- PSLC DataShop downloads: https://pslcdatashop.web.cmu.edu/about/downloads.html
- PSLC Tutor Message format guide: https://pslcdatashop.web.cmu.edu/dtd/guide/
- xAPI specification: https://github.com/adlnet/xAPI-Spec
- IMS Caliper specification: https://www.imsglobal.org/sites/default/files/caliper/v1p1/caliper-spec-v1p1/caliper-spec-v1p1.html
