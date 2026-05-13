# Test Cases: Adaptive ITS v3 Full Product

## TC-01 Student Login
- Precondition: seeded student account exists
- Steps: login as `arsenii@adaptive.local`
- Expected: valid session token, student workspace bootstrap

## TC-02 Student Attempt Flow
- Precondition: active assignment exists
- Steps: start attempt, save answers, submit attempt
- Expected: graded attempt, stored task results, new adaptive decision

## TC-03 Material Action Flow
- Precondition: current learning object is available
- Steps: request example, request explanation, go to task
- Expected: strategy-selected decision and new recommended material or assessment transition

## TC-04 Teacher Dashboard
- Precondition: teacher account exists
- Steps: open bootstrap
- Expected: students table, topic analytics, strategy analytics, reports visible

## TC-05 Teacher Report Generation
- Precondition: teacher workspace loaded
- Steps: call report generation endpoint
- Expected: new teacher reports persisted and returned

## TC-06 Course Authoring API
- Precondition: teacher account exists
- Steps: create course/module/topic/learning object/task/test/assignment
- Expected: each entity persisted with valid relations

## TC-07 Policy Management
- Precondition: researcher or admin account exists
- Steps: update alpha/gamma/epsilon/reward weights
- Expected: new policy values persisted in `policy_config`

## TC-08 Experiment Run
- Precondition: at least one scenario exists
- Steps: launch experiment
- Expected: completed run with RL and baseline metrics, decision log and artifacts

## TC-09 Experiment Export
- Precondition: completed run exists
- Steps: export `json`, `csv`, `markdown`
- Expected: payload returned for each requested format
