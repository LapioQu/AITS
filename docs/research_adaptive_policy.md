# Adaptive Policy and RL Research Spec

## 1. Purpose

Adaptive policy у нашій системі має керувати навчальною траєкторією студентів без небезпечної “вільної” експлуатації реальних студентів. Її ціль:

- підвищувати mastery;
- знижувати повторювані помилки;
- покращувати completion;
- зменшувати ризик відставання;
- допомагати викладачу, а не заміщати його непрозорими діями.

## 2. Research Basis

| Source | What we take |
| --- | --- |
| RLTutor | RL в освіті потребує virtual student / low-risk setting |
| Offline RL survey | static logged data as safer source for policy learning |
| RL recommender offline evaluation papers | online exploration and naive offline evaluation are unsafe and misleading |
| EdNet / OULAD / FoundationalASSIST | logged educational sequences required for policy research |
| ITS and adaptive-learning meta-analyses | adaptation must optimize learning outcomes, not interface novelty |

## 3. Findings From Sources

### 3.1 Safety first

- Direct online RL на реальних студентах є ризиковим.
- Навіть у recommender literature offline evaluation має серйозні обмеження, якщо ігнорувати support mismatch і logging bias.
- Освітня система не повинна тестувати недозрілі policy strategies на студентах.

### 3.2 Practical first controller

- Перший production controller має бути rule-constrained.
- RL має починатися як offline evaluation layer, а не як autonomous runtime brain.

### 3.3 Pedagogical objective

- Ціль policy не “maximize clicks”, а maximize learning gain with constraints.
- Reward design повинен враховувати mastery, completion, error reduction і healthy engagement.

## 4. Production Principles

1. No autonomous high-impact action without guardrails.
2. Recommendation policy повинна бути auditable.
3. High-risk students не можуть бути об'єктом агресивного experimentation.
4. Teacher approval потрібен для low-confidence або high-impact decisions.
5. RL rollout починається в shadow mode.

## 5. Production Decision

### 5.1 Policy evolution path

| Stage | Policy type | Allowed autonomy |
| --- | --- | --- |
| Stage 1 | deterministic rule-constrained policy | low-risk recommendations only |
| Stage 2 | contextual bandit evaluated offline | teacher-approved recommendations |
| Stage 3 | conservative offline RL with strong support constraints | limited automation for low-impact actions |

### 5.2 State definition

Policy state повинен включати:

- topic mastery by course topic;
- recent errors by topic and type;
- attempt history;
- lateness and overdue load;
- engagement trend;
- current assignment queue;
- teacher intervention flags;
- recommendation cooldown state.

### 5.3 Action space

| Action | Meaning |
| --- | --- |
| `assign_review_material` | повторення теорії |
| `assign_guided_practice` | практика зі зниженим ризиком |
| `assign_mastery_check` | коротка перевірка після повторення |
| `unlock_next_topic` | перехід уперед при достатньому mastery |
| `unlock_challenge_task` | підвищення складності для стійко сильного студента |
| `send_deadline_reminder` | м'яке втручання при відставанні |
| `request_teacher_intervention` | передача ситуації викладачу |

## 6. Reward Design

### 6.1 Primary objectives

- mastery growth;
- reduced repeated errors;
- assignment completion;
- on-time completion;
- pass-risk reduction.

### 6.2 Secondary objectives

- sustainable engagement;
- lower abandonment;
- stable progression without overload.

### 6.3 Explicitly forbidden proxy-only rewards

- raw page views;
- raw click counts;
- arbitrary “activity score” without learning link.

## 7. Guardrails

| Guardrail | Requirement |
| --- | --- |
| High-risk protection | no automatic challenge escalation for high-risk students |
| Workload cap | system cannot stack unlimited remediation assignments |
| Cooldown | same action cannot be recommended repeatedly without new evidence |
| Approval gate | high-impact actions require teacher approval |
| Policy audit | every recommendation stores input state, policy version, confidence |
| Rollback | teacher can cancel or replace recommendation |

## 8. Teacher Control Requirements

Teacher must be able to:

- approve or reject recommendation;
- replace recommended action;
- mark recommendation as pedagogically unsuitable;
- create manual intervention;
- inspect why recommendation was generated.

## 9. Evaluation Strategy

### 9.1 Before live usage

1. Validate event/data quality.
2. Run heuristic policy in shadow mode.
3. Evaluate contextual bandit or offline RL on logged data.
4. Check off-policy metrics and qualitative safety review.

### 9.2 During limited deployment

1. Allow only low-impact recommendations.
2. Keep teacher override mandatory for risky actions.
3. Track learning and fairness metrics by subgroup and topic.

## 10. Anti-Prototype Rules

Заборонено:

- “RL” як випадковий selector наступної дії;
- online exploration на студенті без offline validation;
- reward, що не містить learning outcomes;
- рекомендації без stored decision context;
- повністю автономне призначення high-stakes activities.

## 11. Acceptance Gate

Adaptive policy не приймається, якщо:

1. Вона не зберігає `state -> action -> reward -> outcome`.
2. Вона не має teacher override.
3. Вона не проходить offline evaluation path.
4. Вона оптимізує behavioral proxies без learning evidence.
5. Вона не накладає workload і risk guardrails.

## 12. First Implementation Target

1. Rule-constrained recommendation engine
2. Decision logging with policy versioning
3. Teacher approval workflow
4. Reward ledger for later offline evaluation
5. Shadow-mode evaluation harness

## 13. Source List

- OULAD paper: https://www.nature.com/articles/sdata2017171
- EdNet paper: https://arxiv.org/abs/1912.03072
- FoundationalASSIST dataset card: https://huggingface.co/datasets/ASSISTments/FoundationalASSIST/blob/main/README.md
- RLTutor: https://arxiv.org/abs/2108.00268
- Offline RL survey: https://arxiv.org/abs/2203.01387
- Offline RL for interactive recommendation: https://arxiv.org/abs/2310.00678
- Offline evaluation for RL-based recommendation: https://arxiv.org/abs/2301.00993
- Effectiveness of Intelligent Tutoring Systems: https://journals.sagepub.com/doi/10.3102/0034654315581420
- The Efficacy of AI-Enabled Adaptive Learning Systems: https://journals.sagepub.com/doi/10.1177/07356331241240459
