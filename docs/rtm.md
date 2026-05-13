# Requirements Traceability Matrix

| Requirement Group | Coverage |
|---|---|
| AUTH-01..03 | `server/auth.ts`, session routes, role-restricted endpoints |
| COURSE-01..04 | `server/db.ts` schema, teacher authoring endpoints, teacher studio UI |
| CONTENT-01..04 | `learning_objects` schema, seeded 10 objects per topic, student learning screen |
| ASSESS-01..04 | `tasks`, `tests`, `assignments`, `attempts`, `task_attempts`, attempt screen |
| STUDENT-01..05 | `student_profiles`, `student_states`, adaptive state persistence |
| ANALYTICS-01..04 | `behavior_events`, pattern detection, teacher/researcher visibility |
| STRATEGY-01..03 | v3 strategy catalog, action mask, decision persistence |
| RL-01..06 | Q-learning policy, epsilon-greedy, policy updates, decision log |
| REWARD-01..04 | multi-component reward in `server/reward.ts`, configurable weights |
| EXPLAIN-01..03 | student/teacher/researcher explanation payloads |
| UI-ST-01..04 | student dashboard, material screen, attempt screen, progress screen |
| UI-T-01..05 | teacher dashboard, student profile, topic/strategy analytics, interventions |
| UI-R-01..02 | experiment panel, JSON-based scenario configuration, exports |
| EXP-01..08 | simulation/replay modes, baselines, metrics, artifacts, decision logs |
| TEST-01..04 | this `docs` set plus `tests/system.test.ts` |
