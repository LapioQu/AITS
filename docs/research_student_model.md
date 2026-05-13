# Student Model Research Spec

## 1. Purpose

Student model повинен відповідати на реальні питання викладача:

- які теми студент не засвоїв;
- хто з групи в зоні ризику;
- які типи помилок повторюються;
- чи знижувати складність, чи навпаки відкривати challenge;
- коли потрібне викладацьке втручання.

Він не може бути просто одним “knowledge score”.

## 2. Research Basis

| Source | What we take |
| --- | --- |
| OULAD | risk and engagement feature space |
| FoundationalASSIST | response-rich item-level data |
| KT survey | model families and applications |
| Deep Knowledge Tracing | sequential predictive baseline |
| Explainable KT survey | interpretability constraints |
| ITS and adaptive-learning meta-analyses | learning gain must remain the final target |

## 3. Findings From Sources

### 3.1 Knowledge Tracing

- KT є фундаментальною задачею student behavioral analysis.
- Production student model не повинен обмежуватись глобальним балом, а має відстежувати evolving knowledge state за topics/skills.
- Існують прозорі й black-box KT models; прозорість критична для teacher trust.

### 3.2 DKT and later neural models

- DKT корисний як сильний research baseline для sequence prediction.
- Але neural KT без достатньої пояснюваності слабко підходить як перший production controller.

### 3.3 Explainability

- Недостатня interpretability знижує stakeholder trust і прийняття рішень системи.
- Для освітньої системи недостатньо “модель дала high risk”; потрібні пояснювані фактори ризику.

### 3.4 Outcome evidence

- ITS та AI-enabled adaptive learning мають позитивний вплив на learning outcomes лише тоді, коли адаптація реально пов'язана з pedagogical decisions, а не з декоративною персоналізацією.

## 4. Production Principles

1. Перша production model має бути interpretable-first.
2. Mastery рахується по `topic/skill`, а не по одному загальному відсотку.
3. Student model поєднує outcome, process, engagement і risk features.
4. Teacher має бачити причини стану, а не тільки label.
5. Neural/advanced KT дозволені лише як research layer після стабільного event base.

## 5. Production Decision

### 5.1 Model layers

| Layer | Purpose |
| --- | --- |
| Topic mastery layer | оцінка засвоєння по темах і skill tags |
| Performance layer | correctness, partial credit, attempts, response time |
| Engagement layer | active days, material coverage, return frequency, session depth |
| Risk layer | overdue work, inactivity, repeated failure, unstable performance |
| Intervention layer | teacher overrides and intervention effects |

### 5.2 v1 model family

| Part | Choice |
| --- | --- |
| Mastery update | BKT-like / transparent Bayesian update |
| Risk score | interpretable weighted model or logistic baseline |
| Engagement score | feature-derived heuristic index |
| Explanation | rule-based explanation from observed factors |

### 5.3 v2 research layer

| Part | Choice |
| --- | --- |
| Sequence prediction | DKT / modern KT baselines |
| Explainability | post-hoc and transparent KT comparison |
| Validation | offline experiments on FoundationalASSIST, EdNet, internal logs |

## 6. Required Inputs

| Input area | Examples |
| --- | --- |
| Assessment outcomes | correctness, score, partial credit, attempts |
| Answer behavior | selected wrong options, change count, time on item |
| Content behavior | material opens, completions, time on content |
| Schedule behavior | lateness, overdue count, inactivity windows |
| Teacher actions | override, intervention, approved recommendations |

## 7. State Representation

### 7.1 Per-topic state

- `mastery_estimate`
- `attempt_count`
- `recent_error_count`
- `last_assessed_at`
- `last_material_at`
- `difficulty_tolerance`

### 7.2 Global student state

- `overall_risk_level`
- `engagement_level`
- `completion_rate`
- `overdue_count`
- `last_active_at`
- `recommended_next_action`

## 8. Required Outputs

| Output | Used by |
| --- | --- |
| weak topics | teacher dashboard, student results |
| mastery trajectory | progress screens, adaptive policy |
| pass / failure risk | teacher at-risk queue |
| engagement drop warning | reminders and interventions |
| confidence of recommendation | teacher approval workflow |

## 9. Explainability Requirements

Кожне teacher-facing пояснення має відповідати формі:

- що сталося;
- у якій темі;
- якими подіями це підтверджується;
- яку педагогічну дію система рекомендує;
- чому саме ця дія, а не інша.

Приклад шаблону пояснення:

`Повторне відпрацювання теми призначене через низький результат у двох останніх спробах, повторювані помилки в підтемі X і прострочену практичну роботу.`

## 10. Validation Strategy

### 10.1 Internal validation

- перевірка коректності feature derivation з event store;
- перевірка відтворюваності snapshot states;
- sanity-check на explainability.

### 10.2 External research validation

- `OULAD` для at-risk baseline;
- `FoundationalASSIST` для item-level KT and error patterns;
- `EdNet` для sequence robustness and richer activity traces.

## 11. Anti-Prototype Rules

Заборонено:

- один глобальний `knowledgeScore`;
- update state тільки після останнього питання;
- не зберігати per-topic mastery;
- не враховувати overdue та engagement;
- використовувати black-box prediction без teacher-facing explanation.

## 12. Acceptance Gate

Student model не приймається, якщо:

1. Він не може пояснити слабкі теми.
2. Він не відокремлює mastery від engagement і risk.
3. Teacher не може перевірити, які події сформували ризик.
4. Adaptive engine не отримує topic-level outputs.
5. Snapshot state не відтворюється з raw events.

## 13. First Implementation Target

1. Topic mastery store
2. Transparent update rules
3. Risk feature calculator
4. Engagement feature calculator
5. Explainable teacher/student summaries

## 14. Source List

- OULAD paper: https://www.nature.com/articles/sdata2017171
- FoundationalASSIST dataset card: https://huggingface.co/datasets/ASSISTments/FoundationalASSIST/blob/main/README.md
- Deep Knowledge Tracing: https://arxiv.org/abs/1506.05908
- A Survey of Knowledge Tracing: https://arxiv.org/abs/2105.15106
- A Survey of Explainable Knowledge Tracing: https://arxiv.org/abs/2403.07279
- Effectiveness of Intelligent Tutoring Systems: https://journals.sagepub.com/doi/10.3102/0034654315581420
- The Efficacy of AI-Enabled Adaptive Learning Systems: https://journals.sagepub.com/doi/10.1177/07356331241240459
