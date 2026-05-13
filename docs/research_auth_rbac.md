# Auth and RBAC Research Spec

## 1. Purpose

Auth/RBAC у нашій системі має не просто відокремити “екрани”, а реально контролювати:

- хто може проходити тести;
- хто може бачити оцінки та student state;
- хто може втручатися в adaptive process;
- хто може змінювати policy, content і permissions.

Без цього система лишається демо з ручним перемиканням ролей.

## 2. Research Basis

| Source | What we take |
| --- | --- |
| Moodle roles and permissions | контекстні ролі та capability-based permissions |
| Canvas course role permissions | teacher operations over students, grades, content, enrollments |
| Open edX Aspects roles | analytics access окремо від full admin |

## 3. Findings From Sources

### 3.1 Moodle

- Role assignment має сенс лише в конкретному context, а не як глобальний UI toggle.
- Effective permissions визначаються комбінацією `role + context`.
- Permissions треба вміти перевіряти на course level і activity level.

### 3.2 Canvas

- Teacher role реально керує course content, grades, people, sections і student access.
- Permissions деталізовані на рівні дій, а не на рівні “бачить весь teacher dashboard”.
- Enrollment-related actions відокремлені від grading/content permissions.

### 3.3 Open edX Aspects

- Course-delivery team може бачити course dashboard, at-risk dashboard і learner dashboard.
- Доступ до analytics повинен бути row-scoped: викладач бачить тільки свої курси.
- Analytics role не обов'язково є system admin.

## 4. Production Principles

1. Не існує “перемикача ролей” усередині одного незахищеного інтерфейсу.
2. User identity глобальна, але role grants контекстні.
3. Доступ до course data і student data завжди проходить через course-scoped authorization.
4. Analytics читає ті самі course-scoped grants, а не окрему неформальну логіку.
5. Teacher не може бачити або змінювати дані поза своїм course context.

## 5. Production Decisions

### 5.1 Role model

| Role | Scope | Main permissions |
| --- | --- | --- |
| `student` | enrollment in course/group | проходження матеріалів, тестів, перегляд власних оцінок, отримання рекомендацій |
| `teacher` | assigned course(s) | course authoring, assignments, gradebook, student drill-down, intervention review |
| `course_analyst` | assigned course(s) | read-only analytics, at-risk views, exports within scope |
| `admin` | system-wide | user management, role grants, policy management, audit, exports |

### 5.2 Identity model

| Entity | Purpose |
| --- | --- |
| `User` | базовий обліковий запис |
| `AuthIdentity` | login provider, credential binding |
| `Session` | authenticated runtime session |
| `CourseEnrollment` | student/teacher membership in course/group |
| `RoleGrant` | which role is active in which scope |
| `PermissionGrant` | optional fine-grained override |

### 5.3 Scope model

| Scope | Why needed |
| --- | --- |
| System | admin-only operations |
| Course | content, tests, grades, analytics |
| Group | academic group or section restrictions |
| Activity/Test | optional activity-level overrides |

## 6. Required Flows

### 6.1 Student auth flow

1. User enters credentials.
2. Backend creates authenticated session.
3. System resolves active course enrollments.
4. User sees only student workspace for enrolled courses.

### 6.2 Teacher auth flow

1. Teacher signs in.
2. Backend resolves assigned course scopes.
3. Teacher lands in teacher control center for allowed courses only.
4. Gradebook, student profiles and recommendations are restricted to those scopes.

### 6.3 Analyst/admin flow

1. Analyst/admin signs in.
2. Backend checks role grants and optional row filters.
3. Analyst sees only permitted course analytics.
4. Admin sees management screens and policy controls.

## 7. Permission Matrix

| Action | Student | Teacher | Course analyst | Admin |
| --- | --- | --- | --- | --- |
| Start test attempt | Yes | No | No | No |
| View own grades | Yes | No | No | No |
| View student list | No | Yes | Yes | Yes |
| Edit course content | No | Yes | No | Yes |
| Override grade | No | Yes | No | Yes |
| Approve adaptive recommendation | No | Yes | No | Yes |
| Change system policy | No | No | No | Yes |
| Export course analytics | No | Yes, scoped | Yes, scoped | Yes |

## 8. Security and NFR Requirements

| Area | Requirement |
| --- | --- |
| Authentication | backend session or JWT; no client-only pseudo-auth |
| Authorization | server-side enforcement, not only hidden buttons in UI |
| Privacy | student data isolated by course/group scope |
| Audit | role grants, login, export, override, policy changes logged |
| Traceability | every denied access can be traced in audit logs |

## 9. Anti-Prototype Rules

Заборонено:

- показувати student, teacher і admin workspaces одночасно;
- керувати role access лише станом `useState`;
- дозволяти teacher access без course binding;
- відкривати gradebook або analytics без справжнього auth context;
- зберігати “authorization state” лише в local storage як production behavior.

## 10. Acceptance Gate

Компонент `auth/rbac` вважається готовим до реалізації лише якщо:

1. Усі business actions описані через permission checks.
2. Доступ до student records і grades визначається через course scope.
3. Teacher analytics і student analytics не змішуються.
4. UI не може відобразити рольову область без підтвердженого session context.
5. Audit trail включає login, logout, access denied, role grant changes, exports і overrides.

## 11. First Implementation Target

Перший production milestone для цього компонента:

1. `login`
2. `session persistence`
3. `protected routes`
4. `course-scoped enrollments`
5. `teacher/student/admin workspace separation`
6. `audit logging for security-relevant actions`

## 12. Source List

- Moodle Roles and permissions: https://docs.moodle.org/501/en/capabilities
- Moodle Permissions: https://docs.moodle.org/502/en/Permissions
- Moodle Assign roles: https://docs.moodle.org/24/en/Assign_roles
- Canvas Course Role Permissions: https://community.instructure.com/en/kb/articles/387080-unknown
- Open edX Aspects role description: https://docs.openedx.org/projects/openedx-aspects/en/latest/course_team/concepts/role_and_permissions.html
- Open edX Aspects authentication and permissions: https://docs.openedx.org/projects/openedx-aspects/en/open-release-redwood.master/concepts/authentication_permissions.html
