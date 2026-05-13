# Test Plan: Adaptive ITS v3 Full Product

## Scope
- Authentication and role-based access for `student`, `teacher`, `researcher`, `admin`
- Course/content/assessment lifecycle
- Student material flow and topic progression
- Task attempt lifecycle and grading
- Student state update, strategy selection, reward, explanation
- Teacher dashboard, student profile, reports, interventions
- Experiment scenario creation, execution, metrics, export

## Levels
- Unit-level checks for reward/policy/analytics helpers
- API integration tests for role workflows
- End-to-end browser-facing verification through `bootstrap -> action -> refresh`
- Build verification for production bundle

## Environments
- Local Node/Express server on `http://localhost:4000`
- SQLite database `data/adaptive-learning-v3.db`
- React/Vite client bundle

## Acceptance
- Student can complete a full assignment and receive a new adaptive recommendation
- Teacher sees updated analytics and can generate reports
- Researcher can run at least one baseline comparison and export artifacts
- `npm run typecheck`, `npm test`, `npm run build` pass
