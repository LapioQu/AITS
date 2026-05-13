# Event Schema Research Spec

## 1. Purpose

Event schema є фундаментом для:

- teacher analytics;
- student model;
- adaptive recommendation;
- offline RL evaluation;
- research export;
- audit and reproducibility.

Якщо події зібрані на рівні “загальний score оновився”, то система не зможе бути дослідницьки й педагогічно придатною.

## 2. Research Basis

| Source | What we take |
| --- | --- |
| OULAD | course-level interactions and assessments |
| EdNet | long sequential activity traces across learning actions |
| FoundationalASSIST | answer-level response data |
| PSLC DataShop / Tutor Message | fine-grained tutor and learner transactions |
| xAPI | actor-verb-object-context-result envelope |
| IMS Caliper | analytics-oriented event structuring |

## 3. Findings From Sources

### 3.1 Learning datasets

- OULAD показує, що course-level engagement events впливають на risk analytics.
- FoundationalASSIST показує потребу в answer-level and option-level data.
- EdNet показує, що policy learning потребує mixed sequences: content, questions, outcomes, timing.

### 3.2 Logging standards

- xAPI дає сильну базову модель `actor + verb + object + result + context`.
- Caliper підкреслює структурований analytics release model.
- PSLC Tutor Message format важливий як референс для дуже детального step logging.

## 4. Production Decision

Ми не копіюємо жоден стандарт буквально, але будуємо internal append-only schema, сумісну за змістом із xAPI/Caliper і достатньо granular для DataShop/EdNet-like research usage.

## 5. Event Envelope

| Field | Purpose |
| --- | --- |
| `event_id` | унікальний ідентифікатор |
| `occurred_at` | час події |
| `actor_user_id` | хто виконав дію |
| `actor_role` | student / teacher / admin / system |
| `session_id` | сесія користувача |
| `course_id` | курс |
| `group_id` | група / секція |
| `verb` | тип дії |
| `object_type` | material / question / test / assignment / recommendation / grade |
| `object_id` | конкретний об'єкт |
| `attempt_id` | якщо подія стосується спроби |
| `context_json` | контекст події |
| `result_json` | результат або наслідок |
| `duration_ms` | тривалість дії, якщо доречно |
| `source` | web, import, system, job |

## 6. Required Event Families

### 6.1 Auth and access

- `user_logged_in`
- `user_logged_out`
- `role_scope_resolved`
- `access_denied`

### 6.2 Learning content

- `material_opened`
- `material_progressed`
- `material_completed`
- `feedback_viewed`

### 6.3 Assignment and testing

- `assignment_opened`
- `attempt_started`
- `answer_saved`
- `answer_changed`
- `attempt_submitted`
- `attempt_autograded`
- `attempt_sent_for_review`
- `grade_published`
- `grade_overridden`

### 6.4 Adaptive flow

- `recommendation_generated`
- `recommendation_shown`
- `recommendation_applied`
- `recommendation_rejected`
- `teacher_intervention_created`
- `teacher_intervention_completed`

### 6.5 Administration and policy

- `policy_changed`
- `content_published`
- `role_grant_changed`
- `research_export_created`

## 7. Event Payload Requirements

### 7.1 `answer_saved`

Має містити:

- `question_id`
- `question_type`
- `response_payload`
- `selected_options`
- `is_final_for_item`
- `client_duration_ms`
- `attempt_position`

### 7.2 `attempt_submitted`

Має містити:

- `attempt_id`
- `test_id`
- `submitted_item_count`
- `time_spent_ms`
- `submission_mode`
- `late_submission_flag`

### 7.3 `recommendation_generated`

Має містити:

- `recommendation_type`
- `trigger_features`
- `student_state_snapshot_id`
- `policy_version`
- `confidence`
- `requires_teacher_approval`

### 7.4 `grade_overridden`

Має містити:

- `grade_id`
- `old_score`
- `new_score`
- `reason_code`
- `teacher_comment`

## 8. Derived Data Layers

| Layer | Purpose |
| --- | --- |
| Raw events | immutable audit/research source |
| Attempt projections | reconstructed test attempts |
| Student features | mastery, error counts, engagement, late risk |
| Course aggregates | dashboards for teachers |
| Policy logs | recommendation audit and offline RL dataset |

## 9. Privacy and Research Export

| Area | Requirement |
| --- | --- |
| PII separation | event store uses stable internal IDs, not exposed personal fields |
| Research export | de-identified extracts only |
| Teacher visibility | teacher sees scoped learner data, not raw global event history |
| Retention | audit retention and research retention defined separately |

## 10. Reconstruction Requirement

Із raw events має бути можливо відтворити:

1. повний test attempt;
2. послідовність material -> assignment -> attempt -> grade;
3. recommendation chain `state -> decision -> teacher approval -> student outcome`;
4. teacher intervention history;
5. derived student features for any snapshot date.

## 11. Anti-Prototype Rules

Заборонено:

- зберігати тільки агрегати без raw events;
- логувати лише “натиснув кнопку тест” без answer-level detail;
- змішувати audit log і analytics як один неструктурований список;
- оновлювати student model без event provenance;
- генерувати recommendations без збереження input state і policy version.

## 12. Acceptance Gate

Event layer приймається лише якщо:

1. `TestAttempt` можна відновити з raw events.
2. Student model features можна перерахувати з подій.
3. Teacher override і adaptive decision мають окремий audit trail.
4. Export schema придатна для external research notebooks.
5. Event vocabulary покриває content, assessment, teacher control і policy actions.

## 13. First Implementation Target

1. Append-only event table
2. Typed event vocabulary
3. Attempt reconstruction service
4. Student feature derivation pipeline
5. Course analytics projections

## 14. Source List

- OULAD paper: https://www.nature.com/articles/sdata2017171
- EdNet paper: https://arxiv.org/abs/1912.03072
- FoundationalASSIST dataset card: https://huggingface.co/datasets/ASSISTments/FoundationalASSIST/blob/main/README.md
- PSLC DataShop downloads: https://pslcdatashop.web.cmu.edu/about/downloads.html
- PSLC Tutor Message format guide: https://pslcdatashop.web.cmu.edu/dtd/guide/
- xAPI specification: https://github.com/adlnet/xAPI-Spec
- IMS Caliper specification: https://www.imsglobal.org/sites/default/files/caliper/v1p1/caliper-spec-v1p1/caliper-spec-v1p1.html
