<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$course = course_root();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $ok = auth_login((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
        $_SESSION['flash'] = $ok ? ['type' => 'success', 'message' => 'Login successful.'] : ['type' => 'error', 'message' => 'Invalid username or password.'];
        if ($ok) {
            $loggedUser = auth_current_user();
            if (($loggedUser['role'] ?? '') === 'student') {
                redirect_to('/?view=learn');
            }
        }
        redirect_to('/');
    }

    $user = auth_require_user();

    if ($action === 'logout') {
        auth_logout();
        redirect_to('/?view=login');
    }

    if ($action === 'log_oatutor_route' && $user['role'] === 'student') {
        oatutor_log_route_event(
            (string)$user['username'],
            trim((string)($_POST['hash'] ?? '')),
            trim((string)($_POST['title'] ?? '')),
            trim((string)($_POST['heading'] ?? ''))
        );
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'log_oatutor_interaction' && $user['role'] === 'student') {
        oatutor_log_interaction(
            (string)$user['username'],
            trim((string)($_POST['interaction_type'] ?? 'button_click')),
            [
                'hash' => trim((string)($_POST['hash'] ?? '')),
                'title' => trim((string)($_POST['title'] ?? '')),
                'heading' => trim((string)($_POST['heading'] ?? '')),
                'label' => trim((string)($_POST['label'] ?? '')),
                'value' => trim((string)($_POST['value'] ?? '')),
            ]
        );
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'complete_oatutor_session' && $user['role'] === 'student') {
        $result = oatutor_complete_current_session($course, $user);
        if ($result) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Study session completed for ' . ($result['lesson_name'] ?? 'lesson') . '. Reward: ' . number_format((float)($result['reward'] ?? 0.0), 2),
            ];
        }
        redirect_to('/?view=learn');
    }

    if ($action === 'refresh_oatutor_plan' && $user['role'] === 'student') {
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Adaptive OATutor recommendation refreshed.',
        ];
        redirect_to('/?view=learn');
    }

    if ($action === 'submit_quiz' && $user['role'] === 'student') {
        $activity = course_find_activity($course, (string)($_POST['activity'] ?? ''));
        if ($activity) {
            $result = adaptive_submit_quiz($course, $user['username'], $activity, (array)($_POST['answers'] ?? []));
            $_SESSION['flash'] = [
                'type' => $result['score'] >= 0.6 ? 'success' : 'warning',
                'message' => 'Mastery checkpoint submitted. Score: ' . number_format($result['score'] * 100, 0) . '%. Reward: ' . number_format($result['reward'], 2),
            ];
        }
        $topic = $activity['section_code'] ?? $_POST['topic'] ?? '';
        redirect_to('/?topic=' . urlencode((string)$topic));
    }

    if ($action === 'add_student' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        auth_add_student([
            'username' => trim((string)$_POST['username']),
            'password' => trim((string)$_POST['password']),
            'role' => 'student',
            'displayName' => trim((string)$_POST['displayName']),
            'group' => trim((string)$_POST['group']),
            'email' => trim((string)$_POST['email']),
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Student added to the active system.'];
        redirect_to('/?view=teacher&tab=participants');
    }

    if ($action === 'add_material' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        $sectionCode = trim((string)$_POST['section']);
        $title = trim((string)$_POST['name']);
        $content = trim((string)$_POST['content']);
        if ($sectionCode !== '' && $title !== '' && $content !== '') {
            course_add_material($sectionCode, [
                'type' => 'page',
                'strategy' => trim((string)($_POST['strategy'] ?? 'guided_practice')),
                'difficulty' => trim((string)($_POST['difficulty'] ?? 'core')),
                'estimatedminutes' => max(5, (int)($_POST['estimatedminutes'] ?? 10)),
                'idnumber' => 'custom-' . preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($title)) . '-' . substr(md5($title . microtime(true)), 0, 6),
                'name' => $title,
                'intro' => '<p>' . h((string)($_POST['intro'] ?? $title)) . '</p>',
                'sourceurl' => trim((string)($_POST['sourceurl'] ?? '')),
                'content' => $content,
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Learning material added to the active course.'];
        }
        redirect_to('/?view=teacher&tab=studio');
    }

    if ($action === 'assign_oatutor_lesson' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        $studentUsername = trim((string)($_POST['student_username'] ?? ''));
        $courseIndex = (int)($_POST['course_index'] ?? -1);
        $lessonId = trim((string)($_POST['lesson_id'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));
        $assignedCourse = oatutor_course_by_index($courseIndex);
        $assignedLesson = oatutor_lesson_by_id($courseIndex, $lessonId);
        if ($studentUsername !== '' && $assignedCourse && $assignedLesson) {
            oatutor_save_assignment($studentUsername, [
                'course_index' => $courseIndex,
                'lesson_id' => $lessonId,
                'assigned_by' => (string)($user['username'] ?? 'teacher'),
                'assigned_at' => date(DATE_ATOM),
                'note' => $note,
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'OATutor lesson assigned manually for ' . $studentUsername . '.'];
        }
        redirect_to('/?view=teacher&tab=overview');
    }

    if ($action === 'clear_oatutor_assignment' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        $studentUsername = trim((string)($_POST['student_username'] ?? ''));
        if ($studentUsername !== '') {
            oatutor_clear_assignment($studentUsername);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Manual OATutor assignment removed for ' . $studentUsername . '.'];
        }
        redirect_to('/?view=teacher&tab=overview');
    }

    if ($action === 'save_oatutor_policy' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        oatutor_set_policy_mode(trim((string)($_POST['policy_mode'] ?? 'adaptive_auto')));
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'OATutor policy mode updated.'];
        redirect_to('/?view=teacher&tab=overview');
    }

    if ($action === 'set_oatutor_student_lock' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        $studentUsername = trim((string)($_POST['student_username'] ?? ''));
        $lock = trim((string)($_POST['lock_bucket'] ?? ''));
        if ($studentUsername !== '') {
            oatutor_set_student_lock($studentUsername, $lock);
            $_SESSION['flash'] = ['type' => 'success', 'message' => $lock !== '' ? 'Student path lock updated.' : 'Student path lock removed.'];
        }
        redirect_to('/?view=teacher&tab=overview');
    }

    if ($action === 'run_experiment' && in_array($user['role'], ['teacher', 'researcher'], true)) {
        $run = experiment_run_suite();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Research experiment completed: ' . $run['id']];
        redirect_to('/?view=research');
    }
}

$user = auth_current_user();
$view = $_GET['view'] ?? ($user ? (($user['role'] === 'student') ? 'student' : (($user['role'] === 'researcher') ? 'research' : 'teacher')) : 'login');
$tab = (string)($_GET['tab'] ?? 'overview');
$activityId = isset($_GET['activity']) ? (string)$_GET['activity'] : null;
$topicCode = isset($_GET['topic']) ? (string)$_GET['topic'] : null;

$currentSection = null;

function render_flash(?array $flash): string {
    if (!$flash) {
        return '';
    }
    return '<div class="flash flash--' . h($flash['type']) . '">' . h($flash['message']) . '</div>';
}

function render_header(?array $user, string $title): string {
    $actions = $user ? '<form method="post"><input type="hidden" name="action" value="logout"><button class="aits-button aits-button--secondary" type="submit">Logout</button></form>' : '';
    return <<<HTML
    <header class="topbar">
        <div>
            <div class="topbar__eyebrow">Adaptive ITS Product Core</div>
            <h1>{$title}</h1>
        </div>
        <div class="topbar__actions">{$actions}</div>
    </header>
HTML;
}

function render_workspace_nav(array $items, string $active): string {
    $links = '';
    foreach ($items as $item) {
        $class = 'workspace-nav__link' . (($item['key'] === $active) ? ' is-active' : '');
        $links .= '<a class="' . $class . '" href="' . h($item['href']) . '">' . h($item['label']) . '</a>';
    }
    return '<nav class="workspace-nav">' . $links . '</nav>';
}

function render_login(?array $flash): string {
    return render_header(null, 'Adaptive ITS Login') . render_flash($flash) . <<<HTML
    <main class="auth-shell">
        <section class="auth-card">
            <div class="aits-hero auth-hero">
                <div class="aits-hero__eyebrow">Rebuilt Product Root</div>
                <h2>Sign in to the active diploma system</h2>
                <p>The archived Moodle implementation is no longer the active root. This product keeps only the learning-critical workflow: authentication, course delivery, mastery checkpoints, participants, gradebook, tracking, analytics and adaptive guidance.</p>
            </div>
            <form method="post" class="auth-form">
                <input type="hidden" name="action" value="login">
                <label><span>Username</span><input name="username" required></label>
                <label><span>Password</span><input name="password" type="password" required></label>
                <button class="aits-button" type="submit">Open workspace</button>
            </form>
            <div class="demo-credentials">
                <strong>Demo accounts</strong>
                <p><code>teacher.pyf / Teacher!123456a</code></p>
                <p><code>research.pyf / Research!123456a</code></p>
                <p><code>arsenii.chebakov / Student!123456a</code></p>
            </div>
        </section>
    </main>
HTML;
}

function student_oatutor_url(array $user): string {
    $query = http_build_query([
        'lis_person_name_full' => (string)($user['displayName'] ?? $user['username'] ?? 'Student'),
        'locale' => 'en',
    ]);

    return '/OATutor/index.html?' . $query . '#/';
}

function render_student_oatutor_shell(array $user, ?array $flash): string {
    $course = course_root();
    $plan = oatutor_begin_session($course, $user);
    $runtimeUrl = (string)($plan['url'] ?? student_oatutor_url($user));
    $flashHtml = render_flash($flash);
    $studentName = h((string)($user['displayName'] ?? 'Student'));
    $group = h((string)($user['group'] ?? ''));
    $lesson = $plan['lesson'] ?? null;
    $courseName = h((string)($plan['track']['course_name'] ?? 'OATutor'));
    $lessonName = h((string)(($lesson['name'] ?? 'Lesson') . (($lesson['topics'] ?? '') !== '' ? ' · ' . $lesson['topics'] : '')));
    $path = h((string)($plan['bucket'] ?? 'practice'));
    $message = h((string)($plan['message'] ?? 'Adaptive OATutor path selected.'));
    $profile = h((string)($plan['profile'] ?? 'intermediate'));
    $risk = h((string)($plan['risk'] ?? 'medium'));
    $knowledge = number_format((float)(($plan['state']['knowledge'] ?? 0.0) * 100), 0);
    $performance = number_format((float)(($plan['state']['performance'] ?? 0.0) * 100), 0);
    $engagement = number_format((float)(($plan['state']['engagement'] ?? 0.0) * 100), 0);
    $progress = number_format((float)(($plan['state']['progress'] ?? 0.0) * 100), 0);
    $lessonDescription = h((string)($plan['topic'] ?? ''));

    return render_header($user, 'OATutor Learning Runtime') . <<<HTML
    {$flashHtml}
    <main class="oatutor-shell">
        <section class="oatutor-shell__bar">
            <div>
                <div class="aits-hero__eyebrow">Upstream OATutor</div>
                <h2>{$studentName}</h2>
                <p>{$group}</p>
            </div>
            <div class="oatutor-shell__actions">
                <form method="post">
                    <input type="hidden" name="action" value="refresh_oatutor_plan">
                    <button class="aits-button aits-button--secondary" type="submit">Refresh adaptive path</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="complete_oatutor_session">
                    <button class="aits-button" type="submit">Finish session and get next lesson</button>
                </form>
                <a class="aits-button aits-button--secondary" href="{$runtimeUrl}" target="_blank" rel="noreferrer">Open in new tab</a>
            </div>
        </section>
        <section class="oatutor-summary-grid">
            <article class="aits-panel oatutor-plan-card">
                <div class="aits-panel__heading"><div><h3>Adaptive lesson assignment</h3><p>{$courseName}</p></div><span class="aits-chip">{$path}</span></div>
                <h4>{$lessonName}</h4>
                <p>{$message}</p>
                <p class="aits-note">{$lessonDescription}</p>
            </article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$knowledge}%</span><span class="aits-stat-card__label">Knowledge</span></article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$performance}%</span><span class="aits-stat-card__label">Performance</span></article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$engagement}%</span><span class="aits-stat-card__label">Engagement</span></article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$progress}%</span><span class="aits-stat-card__label">Product progress</span></article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$profile}</span><span class="aits-stat-card__label">Profile</span></article>
            <article class="aits-stat-card"><span class="aits-stat-card__value">{$risk}</span><span class="aits-stat-card__label">Risk</span></article>
        </section>
        <section class="oatutor-shell__stage">
            <iframe class="oatutor-frame" src="{$runtimeUrl}" title="OATutor Learning Runtime"></iframe>
        </section>
    </main>
    <script>
    (function () {
        var lastKey = "";
        window.addEventListener("message", function (event) {
            if (!event.data || event.data.source !== "aits-oatutor") {
                return;
            }
            var action = event.data.type === "route" ? "log_oatutor_route" : "log_oatutor_interaction";
            if (event.data.type === "route") {
                var key = String(event.data.hash || "") + "|" + String(event.data.heading || "");
                if (key === lastKey) {
                    return;
                }
                lastKey = key;
            }
            var body = new URLSearchParams();
            body.set("action", action);
            body.set("interaction_type", String(event.data.type || "button_click"));
            body.set("hash", String(event.data.hash || ""));
            body.set("title", String(event.data.title || ""));
            body.set("heading", String(event.data.heading || ""));
            body.set("label", String(event.data.label || ""));
            body.set("value", String(event.data.value || ""));
            fetch("/", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: body.toString()
            });
        });
    })();
    </script>
HTML;
}

function render_student_topic_runtime(array $user, array $course, ?array $section, ?array $flash): string {
    $progress = progress_for($user['username']);
    $requestedTopicCode = $section['topiccode'] ?? null;
    $guidance = adaptive_topic_guidance($course, $user['username'], $requestedTopicCode);
    $state = $guidance['state'];
    $recommendedSection = adaptive_recommended_section($course, $user['username']);
    $currentSection = $section ?? ($guidance['section'] ?? $recommendedSection);
    $plan = ($currentSection && ($guidance['section']['topiccode'] ?? null) === ($currentSection['topiccode'] ?? null))
        ? ($guidance['plan'] ?? null)
        : course_topic_learning_plan($currentSection, $state, $progress);

    if ($currentSection && $plan) {
        progress_record_topic_session($user['username'], (string)($currentSection['topiccode'] ?? ''), (string)($plan['mode'] ?? 'guided'), $plan['activities'] ?? []);
        $progress = progress_for($user['username']);
    }

    $sectionsHtml = '';
    foreach (course_sections($course) as $navSection) {
        $active = $currentSection && ($currentSection['topiccode'] ?? '') === ($navSection['topiccode'] ?? '') ? ' is-active' : '';
        $done = course_section_completed($navSection, $progress) ? ' is-done' : '';
        $sectionsHtml .= '<section class="sidebar-section"><a class="nav-link' . $active . $done . '" href="/?topic=' . urlencode((string)$navSection['topiccode']) . '">' . h((string)$navSection['name']) . '</a><p class="aits-note">' . strip_tags((string)($navSection['summary'] ?? '')) . '</p></section>';
    }

    $mainHtml = '<section class="aits-panel"><p class="aits-empty">No active learning topic found.</p></section>';
    if ($currentSection && $plan) {
        $segmentsHtml = '';
        foreach (($plan['segments'] ?? []) as $segment) {
            $segmentActivitiesHtml = '';
            foreach (($segment['activities'] ?? []) as $topicActivity) {
                $source = !empty($topicActivity['sourceurl']) ? '<a class="source-link" href="' . h((string)$topicActivity['sourceurl']) . '" target="_blank" rel="noreferrer">Source material</a>' : '';
                $blocksHtml = '';
                foreach (course_material_blocks($topicActivity) as $block) {
                    $blocksHtml .= '<article class="lesson-block lesson-block--' . h((string)($block['type'] ?? 'content')) . '"><div class="lesson-block__header"><h4>' . h((string)($block['title'] ?? 'Learning Block')) . '</h4></div><div class="lesson-block__body">' . ($block['content'] ?? '') . '</div></article>';
                }
                $segmentActivitiesHtml .= '<section class="topic-segment"><div class="topic-segment__header"><div><h3>' . h((string)$topicActivity['name']) . '</h3><p>' . ($topicActivity['intro'] ?? '') . '</p></div><span class="aits-chip">' . h((string)($topicActivity['strategy'] ?? 'learning_variant')) . '</span></div><div class="lesson-meta">' . $source . '<span>' . h((string)($topicActivity['difficulty'] ?? 'core')) . '</span><span>' . h((string)($topicActivity['estimatedminutes'] ?? 0)) . ' min</span></div><div class="lesson-sequence">' . $blocksHtml . '</div></section>';
            }
            $segmentsHtml .= '<section class="session-phase"><div class="session-phase__header"><div><p class="session-phase__eyebrow">' . h((string)($segment['key'] ?? 'phase')) . '</p><h3>' . h((string)($segment['title'] ?? 'Learning Phase')) . '</h3></div><span class="aits-chip">Pedagogical phase</span></div><p class="session-phase__purpose">' . h((string)($segment['purpose'] ?? '')) . '</p><div class="session-phase__coach"><strong>Teaching note:</strong> ' . h((string)($segment['coach_note'] ?? '')) . '</div>' . $segmentActivitiesHtml . '</section>';
        }

        $includedHtml = '';
        foreach (($plan['activities'] ?? []) as $topicActivity) {
            $includedHtml .= '<li class="topic-path-list__item"><strong>' . h((string)$topicActivity['name']) . '</strong><span>' . h((string)($topicActivity['strategy'] ?? 'learning_variant')) . '</span></li>';
        }

        $deferredHtml = '';
        foreach (($plan['deferred_activities'] ?? []) as $topicActivity) {
            $deferredHtml .= '<li class="topic-path-list__item"><strong>' . h((string)$topicActivity['name']) . '</strong><span>' . h((string)($topicActivity['strategy'] ?? 'learning_variant')) . '</span></li>';
        }

        $masteryHtml = '';
        $mastery = $plan['mastery'] ?? null;
        if ($mastery) {
            $latestAttempt = null;
            foreach (array_reverse($progress['attempts'] ?? []) as $attempt) {
                if (($attempt['activity'] ?? '') === ($mastery['idnumber'] ?? '')) {
                    $latestAttempt = $attempt;
                    break;
                }
            }
            $questionsHtml = '';
            foreach (($mastery['questions'] ?? []) as $index => $question) {
                $body = '';
                if (($question['qtype'] ?? '') === 'truefalse') {
                    $body = '<label><input type="radio" name="answers[' . $index . ']" value="true" required> True</label><label><input type="radio" name="answers[' . $index . ']" value="false"> False</label>';
                } else {
                    $body = '<input name="answers[' . $index . ']" required>';
                }
                $questionsHtml .= '<div class="question-card"><h4>' . h((string)$question['name']) . '</h4><div class="question-text">' . ($question['questiontext'] ?? '') . '</div><div class="question-answer">' . $body . '</div></div>';
            }
            $attemptHtml = $latestAttempt
                ? '<p class="aits-note"><strong>Latest mastery result:</strong> ' . number_format(((float)$latestAttempt['score']) * 100, 0) . '%</p>'
                : '<p class="aits-note">This is the single checkpoint for the full topic session. It is used only to decide whether the system should move forward or change the next teaching route.</p>';
            $masteryHtml = '<section class="aits-panel lesson-check-panel"><div class="aits-panel__heading"><div><h3>' . h((string)$mastery['name']) . '</h3><p>Topic mastery checkpoint after the full learning session.</p></div><span class="aits-chip">Mastery checkpoint</span></div>' . $attemptHtml . '<form method="post" class="mini-test-form"><input type="hidden" name="action" value="submit_quiz"><input type="hidden" name="activity" value="' . h((string)$mastery['idnumber']) . '"><input type="hidden" name="topic" value="' . h((string)($currentSection['topiccode'] ?? '')) . '">' . $questionsHtml . '<button class="aits-button" type="submit">Submit mastery checkpoint</button></form></section>';
        }

        $criteriaHtml = '';
        foreach (($plan['success_criteria'] ?? []) as $criterion) {
            $criteriaHtml .= '<li>' . h((string)$criterion) . '</li>';
        }
        $criteriaHtml = $criteriaHtml !== '' ? '<ul class="session-criteria">' . $criteriaHtml . '</ul>' : '';

        $pathSummaryHtml = '<section class="adaptive-topic-path"><div class="topic-session-headergrid"><div><h3>' . h((string)$plan['title']) . '</h3><p>' . h((string)$plan['message']) . '</p><p class="adaptive-topic-path__intent">' . h((string)($plan['teaching_intent'] ?? '')) . '</p></div><div class="session-driving-question"><span>Driving question</span><strong>' . h((string)($plan['driving_question'] ?? '')) . '</strong></div></div><div class="session-success-card"><h4>Success criteria for this session</h4>' . $criteriaHtml . '</div><div class="topic-path-grid"><div><h4>Included in this session</h4><ul class="topic-path-list">' . $includedHtml . '</ul></div><div><h4>Deferred for later or only if needed</h4><ul class="topic-path-list">' . ($deferredHtml !== '' ? $deferredHtml : '<li class="topic-path-list__item"><strong>None</strong><span>This path already includes the full instructional route.</span></li>') . '</ul></div></div></section>';

        $reflectionCard = '<section class="aits-panel session-reflection"><div class="aits-panel__heading"><div><h3>Reflection before checkpoint</h3><p>Use one short written answer or mental rehearsal before opening the mastery checkpoint.</p></div><span class="aits-chip">Reflection</span></div><p>' . h((string)($plan['reflection_prompt'] ?? 'Think about what evidence would show real understanding of this topic.')) . '</p></section>';

        $mainHtml = '<section class="aits-panel lesson-panel"><div class="aits-panel__heading"><div><h3>' . h((string)$currentSection['name']) . '</h3><p>' . ($currentSection['summary'] ?? '') . '</p></div><span class="aits-chip">Topic session</span></div><div class="lesson-meta"><span>Path: ' . h((string)$plan['mode']) . '</span><span>' . h((string)$currentSection['topiccode']) . '</span></div>' . $pathSummaryHtml . $segmentsHtml . $reflectionCard . $masteryHtml . '</section>';
    }

    $attemptRows = '';
    foreach (array_slice(array_reverse($progress['attempts'] ?? []), 0, 5) as $attempt) {
        $attemptRows .= '<div class="timeline-item"><strong>' . h((string)$attempt['activity']) . '</strong><span>' . number_format(((float)$attempt['score']) * 100, 0) . '%</span></div>';
    }

    $guidanceText = $guidance['explanation'] ?? '';
    $nextTopicHtml = $recommendedSection
        ? '<p><strong>Recommended topic:</strong> ' . h((string)$recommendedSection['name']) . '</p><p class="aits-note">' . strip_tags((string)($recommendedSection['summary'] ?? '')) . '</p><p class="aits-note">' . h((string)$guidanceText) . '</p>'
        : '<p>All topics are completed.</p>';

    $courseTitle = h((string)($course['course']['fullname'] ?? 'Course'));
    $studentName = h((string)$user['displayName']);
    $group = h((string)$user['group']);
    $flashHtml = render_flash($flash);
    $progressValue = number_format((float)$state['progress'] * 100, 0);
    $knowledgeValue = number_format((float)$state['knowledge'] * 100, 0);
    $performanceValue = number_format((float)$state['performance'] * 100, 0);
    $engagementValue = number_format((float)$state['engagement'] * 100, 0);
    $profileLabel = h((string)adaptive_profile_label($state));
    $riskLabel = h((string)adaptive_risk_label($state));

    return render_header($user, 'Learner Runtime') . <<<HTML
    {$flashHtml}
    <main class="app-shell">
        <section class="aits-hero">
            <div class="aits-hero__eyebrow">Adaptive Learner Workspace</div>
            <h2>{$courseTitle}</h2>
            <p>{$studentName} &middot; {$group}</p>
            <div class="aits-summary-grid">
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$progressValue}%</span><span class="aits-stat-card__label">Course progress</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$knowledgeValue}%</span><span class="aits-stat-card__label">Knowledge state</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$performanceValue}%</span><span class="aits-stat-card__label">Mastery checkpoint performance</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$engagementValue}%</span><span class="aits-stat-card__label">Engagement</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$profileLabel}</span><span class="aits-stat-card__label">Learner profile</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$riskLabel}</span><span class="aits-stat-card__label">Current risk</span></article>
            </div>
        </section>
        <div class="runtime-grid">
            <aside class="runtime-sidebar aits-panel">{$sectionsHtml}</aside>
            <section class="runtime-main">{$mainHtml}</section>
            <aside class="runtime-sidecar aits-stack">
                <section class="aits-panel"><div class="aits-panel__heading"><h3>Adaptive guidance</h3></div>{$nextTopicHtml}</section>
                <section class="aits-panel"><div class="aits-panel__heading"><h3>Recent checkpoints</h3></div><div class="timeline-list">{$attemptRows}</div></section>
            </aside>
        </div>
    </main>
HTML;
}

function render_teacher_or_research(array $user, array $course, ?array $flash, string $view, string $tab): string {
    $students = analytics_student_rows($course);
    $sections = analytics_section_rows($course);
    $topicSessions = analytics_topic_session_rows($course);
    $pathEffectiveness = analytics_path_effectiveness_rows($course);
    $questions = course_question_bank($course);
    $activities = course_activities($course);
    $runs = array_reverse(experiment_runs());
    $oatutorStudents = oatutor_student_rows($course);
    $oatutorCourses = oatutor_course_options();
    $oatutorAssignments = oatutor_assignment_rows();

    $isResearch = $view === 'research' || $user['role'] === 'researcher';
    $title = $isResearch ? 'Research Lab' : 'Teaching Control Center';
    $nav = $isResearch
        ? render_workspace_nav([
            ['key' => 'research', 'label' => 'Research Lab', 'href' => '/?view=research'],
            ['key' => 'overview', 'label' => 'Teacher Overview', 'href' => '/?view=teacher&tab=overview'],
        ], 'research')
        : render_workspace_nav([
            ['key' => 'overview', 'label' => 'Overview', 'href' => '/?view=teacher&tab=overview'],
            ['key' => 'participants', 'label' => 'Participants', 'href' => '/?view=teacher&tab=participants'],
            ['key' => 'gradebook', 'label' => 'Gradebook', 'href' => '/?view=teacher&tab=gradebook'],
            ['key' => 'questionbank', 'label' => 'Question Bank', 'href' => '/?view=teacher&tab=questionbank'],
            ['key' => 'studio', 'label' => 'Course Studio', 'href' => '/?view=teacher&tab=studio'],
            ['key' => 'research', 'label' => 'Research', 'href' => '/?view=research'],
        ], $tab);

    $flashHtml = render_flash($flash);
    $courseTitle = h((string)($course['course']['fullname'] ?? 'Course'));
    $studentCount = count($students);
    $sectionCount = count($sections);
    $activityCount = count($activities);
    $questionCount = count($questions);

    $content = '';

    if ($isResearch) {
        $baselineRows = '';
        foreach ($runs as $run) {
            $items = '';
            foreach ($run['baseline'] as $row) {
                $items .= '<tr><td>' . h((string)($row['policy'] ?? '')) . '</td><td>' . h((string)($row['average_reward'] ?? '')) . '</td><td>' . h((string)($row['learning_gain'] ?? '')) . '</td><td>' . h((string)($row['error_reduction'] ?? '')) . '</td></tr>';
            }
            $baselineRows .= '<section class="aits-panel"><div class="aits-panel__heading"><div><h3>' . h($run['id']) . '</h3><p>' . h($run['createdAt']) . '</p></div><span class="aits-chip">Artifact export</span></div><p class="aits-note">' . h($run['artifactDir']) . '</p><table class="data-table"><thead><tr><th>Policy</th><th>Avg reward</th><th>Learning gain</th><th>Error reduction</th></tr></thead><tbody>' . $items . '</tbody></table></section>';
        }
        $content = '<section class="aits-panel"><div class="aits-panel__heading"><div><h3>Experiment launcher</h3><p>Run RL vs Random / Rule-based / Fixed on dataset-calibrated simulated learners.</p></div></div><form method="post" class="inline-action"><input type="hidden" name="action" value="run_experiment"><button class="aits-button" type="submit">Run baseline comparison</button></form></section>' . ($baselineRows ?: '<section class="aits-panel"><p class="aits-empty">No experiment runs yet.</p></section>');
    } elseif ($tab === 'participants') {
        $rows = '';
        foreach (auth_users() as $account) {
            if (($account['role'] ?? '') !== 'student') {
                continue;
            }
            $studentProgress = progress_for($account['username']);
            $rows .= '<tr><td>' . h($account['displayName']) . '</td><td>' . h($account['username']) . '</td><td>' . h($account['group']) . '</td><td>' . count($studentProgress['completed']) . '</td><td>' . count($studentProgress['attempts']) . '</td></tr>';
        }
        $content = <<<HTML
        <section class="aits-panel">
            <div class="aits-panel__heading"><div><h3>Participants</h3><p>Course participant management copied from the Moodle teaching flow.</p></div></div>
            <table class="data-table"><thead><tr><th>Student</th><th>Username</th><th>Group</th><th>Completed</th><th>Attempts</th></tr></thead><tbody>{$rows}</tbody></table>
        </section>
        <section class="aits-panel">
            <div class="aits-panel__heading"><div><h3>Add student</h3><p>Create a new learner directly in the active system.</p></div></div>
            <form method="post" class="editor-form">
                <input type="hidden" name="action" value="add_student">
                <label><span>Full name</span><input name="displayName" required></label>
                <label><span>Username</span><input name="username" required></label>
                <label><span>Password</span><input name="password" value="Student!123456a" required></label>
                <label><span>Group</span><input name="group" value="IPZm-21" required></label>
                <label><span>Email</span><input name="email" required></label>
                <button class="aits-button" type="submit">Add student</button>
            </form>
        </section>
HTML;
    } elseif ($tab === 'gradebook') {
        $rows = '';
        foreach ($students as $student) {
            $rows .= '<tr><td>' . h($student['displayName']) . '</td><td>' . (int)$student['attempts'] . '</td><td>' . number_format($student['performance'] * 100, 0) . '%</td><td>' . number_format($student['knowledge'] * 100, 0) . '%</td><td>' . h($student['recommendation']) . '</td></tr>';
        }
        $content = '<section class="aits-panel"><div class="aits-panel__heading"><div><h3>Gradebook</h3><p>Assessment and checkpoint results in a dedicated grading workspace.</p></div></div><table class="data-table"><thead><tr><th>Student</th><th>Attempts</th><th>Performance</th><th>Knowledge</th><th>Adaptive recommendation</th></tr></thead><tbody>' . $rows . '</tbody></table></section>';
    } elseif ($tab === 'questionbank') {
        $rows = '';
        foreach ($questions as $question) {
            $rows .= '<tr><td>' . h($question['section']) . '</td><td>' . h($question['activity']) . '</td><td>' . h($question['name']) . '</td><td>' . h($question['qtype']) . '</td><td>' . h($question['questiontext']) . '</td></tr>';
        }
        $content = '<section class="aits-panel"><div class="aits-panel__heading"><div><h3>Question Bank</h3><p>Mastery checkpoint item inventory copied from the course checkpoint flow.</p></div></div><table class="data-table"><thead><tr><th>Section</th><th>Checkpoint</th><th>Question</th><th>Type</th><th>Prompt</th></tr></thead><tbody>' . $rows . '</tbody></table></section>';
    } elseif ($tab === 'studio') {
        $sectionOptions = '';
        foreach (course_sections($course) as $sectionRow) {
            $sectionOptions .= '<option value="' . h((string)$sectionRow['topiccode']) . '">' . h((string)$sectionRow['name']) . '</option>';
        }
        $rows = '';
        foreach ($activities as $activity) {
            $rows .= '<tr><td>' . h((string)($activity['section_name'] ?? '')) . '</td><td>' . h((string)$activity['name']) . '</td><td>' . h((string)($activity['type'] ?? '')) . '</td><td>' . h((string)($activity['strategy'] ?? '')) . '</td><td>' . h((string)($activity['difficulty'] ?? '')) . '</td></tr>';
        }
        $content = <<<HTML
        <section class="aits-panel">
            <div class="aits-panel__heading"><div><h3>Course Studio</h3><p>Structured curriculum and material management flow modeled after Moodle course editing.</p></div></div>
            <table class="data-table"><thead><tr><th>Section</th><th>Activity</th><th>Type</th><th>Strategy</th><th>Difficulty</th></tr></thead><tbody>{$rows}</tbody></table>
        </section>
        <section class="aits-panel">
            <div class="aits-panel__heading"><div><h3>Add learning material</h3><p>Append a new learning page to a selected section.</p></div></div>
            <form method="post" class="editor-form">
                <input type="hidden" name="action" value="add_material">
                <label><span>Section</span><select name="section">{$sectionOptions}</select></label>
                <label><span>Title</span><input name="name" required></label>
                <label><span>Intro</span><input name="intro"></label>
                <label><span>Source URL</span><input name="sourceurl"></label>
                <label><span>Strategy</span><select name="strategy"><option>guided_practice</option><option>worked_example</option><option>adaptive_explanation</option><option>challenge_extension</option><option>theory_reinforcement</option></select></label>
                <label><span>Difficulty</span><select name="difficulty"><option>core</option><option>support</option><option>advanced</option></select></label>
                <label><span>Estimated minutes</span><input name="estimatedminutes" type="number" min="5" value="10"></label>
                <label><span>Content</span><textarea name="content" rows="8" required></textarea></label>
                <button class="aits-button" type="submit">Add material</button>
            </form>
        </section>
HTML;
    } else {
        $studentRows = '';
        foreach ($students as $student) {
            $studentRows .= '<tr><td>' . h($student['displayName']) . '</td><td>' . h($student['group']) . '</td><td>' . h((string)$student['profile']) . '</td><td>' . h((string)$student['risk']) . '</td><td>' . number_format($student['progress'] * 100, 0) . '%</td><td>' . number_format($student['performance'] * 100, 0) . '%</td><td>' . number_format($student['knowledge'] * 100, 0) . '%</td><td>' . number_format($student['engagement'] * 100, 0) . '%</td><td>' . h($student['recommendation']) . '</td></tr>';
        }
        $sectionRows = '';
        foreach ($sections as $sectionRow) {
            $sectionRows .= '<tr><td>' . h($sectionRow['section']) . '</td><td>' . (int)$sectionRow['activityCount'] . '</td><td>' . number_format($sectionRow['avgCompletion'] * 100, 0) . '%</td></tr>';
        }
        $sessionRows = '';
        foreach ($topicSessions as $session) {
            $sessionRows .= '<tr><td>' . h((string)$session['student']) . '</td><td>' . h((string)$session['topic']) . '</td><td>' . h((string)$session['mode']) . '</td><td>' . (int)$session['activityCount'] . '</td><td>' . h((string)$session['time']) . '</td></tr>';
        }
        $pathRows = '';
        foreach ($pathEffectiveness as $path) {
            $pathRows .= '<tr><td>' . h((string)$path['mode']) . '</td><td>' . (int)$path['students'] . '</td><td>' . number_format((float)$path['avgKnowledge'] * 100, 0) . '%</td><td>' . number_format((float)$path['avgPerformance'] * 100, 0) . '%</td><td>' . number_format((float)$path['avgProgress'] * 100, 0) . '%</td></tr>';
        }
        $oatutorRows = '';
        foreach ($oatutorStudents as $row) {
            $controller = match ((string)($row['controller'] ?? 'q_learning')) {
                'teacher_override' => 'teacher override',
                'teacher_lock' => 'teacher lock',
                default => 'rl',
            };
            $oatutorRows .= '<tr><td>' . h((string)$row['student']) . '</td><td>' . h((string)$row['group']) . '</td><td>' . h((string)$row['bucket']) . '</td><td>' . h($controller) . '</td><td>' . h((string)$row['course_name']) . '</td><td>' . h((string)$row['lesson_name']) . '</td><td>' . (int)$row['launches'] . '</td><td>' . (int)$row['completed'] . '</td><td>' . (int)$row['route_events'] . '</td><td>' . h((string)$row['active_session']) . '</td></tr>';
        }
        $assignmentRows = '';
        foreach ($oatutorAssignments as $assignment) {
            $assignedCourseTitle = '';
            $lessonTitle = $assignment['lesson_id'];
            $courseData = oatutor_course_by_index((int)$assignment['course_index']);
            if ($courseData) {
                $assignedCourseTitle = (string)($courseData['courseName'] ?? '');
                $lesson = oatutor_lesson_by_id((int)$assignment['course_index'], (string)$assignment['lesson_id']);
                if ($lesson) {
                    $lessonTitle = trim((string)(($lesson['name'] ?? '') . ' ' . ($lesson['topics'] ?? '')));
                }
            }
            $assignmentRows .= '<tr><td>' . h((string)$assignment['username']) . '</td><td>' . h($assignedCourseTitle) . '</td><td>' . h($lessonTitle) . '</td><td>' . h((string)$assignment['assigned_by']) . '</td><td>' . h((string)$assignment['assigned_at']) . '</td><td>' . h((string)$assignment['note']) . '</td></tr>';
        }
        $studentOptions = '';
        foreach ($oatutorStudents as $row) {
            $studentOptions .= '<option value="' . h((string)$row['username']) . '">' . h((string)$row['student']) . ' (' . (string)$row['group'] . ')</option>';
        }
        $courseOptions = '';
        foreach ($oatutorCourses as $courseOption) {
            $courseOptions .= '<option value="' . (int)$courseOption['course_index'] . '">' . h((string)$courseOption['course_name']) . ' · ' . (int)$courseOption['lesson_count'] . ' lessons</option>';
        }
        $policy = oatutor_policy();
        $interactionRows = '';
        foreach (oatutor_interaction_rows(30) as $interaction) {
            $interactionRows .= '<tr><td>' . h((string)$interaction['timestamp']) . '</td><td>' . h((string)$interaction['student_id']) . '</td><td>' . h((string)$interaction['type']) . '</td><td>' . h((string)$interaction['heading']) . '</td><td>' . h((string)$interaction['label']) . '</td><td>' . h((string)$interaction['controller']) . '</td></tr>';
        }
        $policyModeValue = (string)($policy['policy_mode'] ?? 'adaptive_auto');
        $policyAutoSelected = $policyModeValue === 'adaptive_auto' ? ' selected' : '';
        $policyTeacherSelected = $policyModeValue === 'teacher_guided' ? ' selected' : '';
        $lockOptions = '<option value="">No lock</option><option value="support">Support</option><option value="practice">Practice</option><option value="advance">Advance</option>';
        $content = '<section class="aits-panel"><div class="aits-panel__heading"><div><h3>Learner overview</h3><p>Live cohort-level view with current progress, checkpoint performance, knowledge state, engagement, profile, risk and recommended topic path.</p></div></div><table class="data-table"><thead><tr><th>Student</th><th>Group</th><th>Profile</th><th>Risk</th><th>Progress</th><th>Checkpoint Performance</th><th>Knowledge</th><th>Engagement</th><th>Recommendation</th></tr></thead><tbody>' . $studentRows . '</tbody></table></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>OATutor lesson orchestration</h3><p>Adaptive control over the upstream OATutor lesson flow, route telemetry and teacher constraints.</p></div></div><table class="data-table"><thead><tr><th>Student</th><th>Group</th><th>Path</th><th>Controller</th><th>OATutor course</th><th>Recommended lesson</th><th>Launches</th><th>Completed sessions</th><th>Route events</th><th>Active session</th></tr></thead><tbody>' . ($oatutorRows !== '' ? $oatutorRows : '<tr><td colspan="10">No OATutor learner sessions recorded yet.</td></tr>') . '</tbody></table></section><section class="teacher-grid"><section class="aits-panel"><div class="aits-panel__heading"><div><h3>OATutor policy mode</h3><p>Choose whether RL drives the default routing or teachers constrain the adaptive path more aggressively.</p></div></div><form method="post" class="editor-form"><input type="hidden" name="action" value="save_oatutor_policy"><label><span>Policy mode</span><select name="policy_mode"><option value="adaptive_auto"' . $policyAutoSelected . '>Adaptive auto</option><option value="teacher_guided"' . $policyTeacherSelected . '>Teacher guided</option></select></label><button class="aits-button" type="submit">Save policy mode</button></form></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Student path lock</h3><p>Pin one learner to support, practice or advance while keeping the rest under adaptive control.</p></div></div><form method="post" class="editor-form"><input type="hidden" name="action" value="set_oatutor_student_lock"><label><span>Student</span><select name="student_username">' . $studentOptions . '</select></label><label><span>Lock bucket</span><select name="lock_bucket">' . $lockOptions . '</select></label><button class="aits-button" type="submit">Save path lock</button></form></section></section><section class="teacher-grid"><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Assign OATutor lesson</h3><p>Override RL and route a selected learner to a specific OATutor course lesson.</p></div></div><form method="post" class="editor-form"><input type="hidden" name="action" value="assign_oatutor_lesson"><label><span>Student</span><select name="student_username">' . $studentOptions . '</select></label><label><span>OATutor course</span><select name="course_index">' . $courseOptions . '</select></label><label><span>Lesson ID</span><input name="lesson_id" placeholder="Paste exact OATutor lesson id" required></label><label><span>Teacher note</span><input name="note" placeholder="Reason for override"></label><button class="aits-button" type="submit">Assign lesson override</button></form></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Clear manual assignment</h3><p>Return the selected learner back to RL-controlled OATutor routing.</p></div></div><form method="post" class="editor-form"><input type="hidden" name="action" value="clear_oatutor_assignment"><label><span>Student</span><select name="student_username">' . $studentOptions . '</select></label><button class="aits-button aits-button--secondary" type="submit">Remove override</button></form></section></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Manual OATutor assignments</h3><p>Active teacher-controlled OATutor routing overrides.</p></div></div><table class="data-table"><thead><tr><th>Student</th><th>Course</th><th>Lesson</th><th>Assigned by</th><th>Assigned at</th><th>Note</th></tr></thead><tbody>' . ($assignmentRows !== '' ? $assignmentRows : '<tr><td colspan="6">No active manual assignments.</td></tr>') . '</tbody></table></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>OATutor interaction feed</h3><p>Live learner telemetry collected from the upstream tutor runtime.</p></div></div><table class="data-table"><thead><tr><th>Time</th><th>Student</th><th>Type</th><th>Heading</th><th>Label</th><th>Controller</th></tr></thead><tbody>' . ($interactionRows !== '' ? $interactionRows : '<tr><td colspan="6">No OATutor interaction events recorded yet.</td></tr>') . '</tbody></table></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Topic analytics</h3><p>Checkpoint coverage and weak-topic density across the course.</p></div></div><table class="data-table"><thead><tr><th>Section</th><th>Activities</th><th>Avg completion</th></tr></thead><tbody>' . $sectionRows . '</tbody></table></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Topic Session Log</h3><p>Which pedagogical path each learner actually received in each topic session.</p></div></div><table class="data-table"><thead><tr><th>Student</th><th>Topic</th><th>Path</th><th>Activities</th><th>Time</th></tr></thead><tbody>' . ($sessionRows !== '' ? $sessionRows : '<tr><td colspan="5">No topic sessions recorded yet.</td></tr>') . '</tbody></table></section><section class="aits-panel"><div class="aits-panel__heading"><div><h3>Path Effectiveness</h3><p>Aggregated effectiveness of support, application and extension delivery paths.</p></div></div><table class="data-table"><thead><tr><th>Path</th><th>Sessions</th><th>Avg knowledge</th><th>Avg performance</th><th>Avg progress</th></tr></thead><tbody>' . ($pathRows !== '' ? $pathRows : '<tr><td colspan="5">No path data yet.</td></tr>') . '</tbody></table></section>';
    }

    return render_header($user, $title) . $nav . $flashHtml . <<<HTML
    <main class="app-shell">
        <section class="aits-hero">
            <div class="aits-hero__eyebrow">{$title}</div>
            <h2>{$courseTitle}</h2>
            <p>Course delivery, participants, gradebook, question bank, content authoring and research flow aligned to the active diploma system.</p>
            <div class="aits-summary-grid">
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$studentCount}</span><span class="aits-stat-card__label">Active students</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$sectionCount}</span><span class="aits-stat-card__label">Course sections</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$activityCount}</span><span class="aits-stat-card__label">Learning activities</span></article>
                <article class="aits-stat-card"><span class="aits-stat-card__value">{$questionCount}</span><span class="aits-stat-card__label">Question bank items</span></article>
            </div>
        </section>
        <div class="teacher-stack">
            {$content}
        </div>
    </main>
HTML;
}

?><!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Adaptive ITS Product Core</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body class="local-adaptiveits-page">
<?php
if (!$user || $view === 'login') {
    echo render_login($flash);
} elseif ($user['role'] === 'student' && $view !== 'teacher' && $view !== 'research') {
    echo render_student_oatutor_shell($user, $flash);
} else {
    echo render_teacher_or_research($user, $course, $flash, $view, $tab);
}
?>
</body>
</html>
