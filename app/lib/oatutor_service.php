<?php

declare(strict_types=1);

function oatutor_catalog(): array {
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }

    $path = project_path('vendor/OATutor/aws/lti-middleware/coursePlans.json');
    $catalog = json_read_file($path, []);
    return $catalog;
}

function oatutor_default_policy(): array {
    return [
        'policy_mode' => 'adaptive_auto',
        'student_locks' => [],
    ];
}

function oatutor_runtime_store(): array {
    return runtime_read('oatutor_runtime', [
        'students' => [],
        'assignments' => [],
        'policy' => oatutor_default_policy(),
        'interaction_events' => [],
    ]);
}

function oatutor_runtime_save(array $store): void {
    runtime_write('oatutor_runtime', $store);
}

function oatutor_policy(): array {
    $store = oatutor_runtime_store();
    return array_replace(oatutor_default_policy(), $store['policy'] ?? []);
}

function oatutor_save_policy(array $policy): void {
    $store = oatutor_runtime_store();
    $store['policy'] = array_replace(oatutor_default_policy(), $policy);
    oatutor_runtime_save($store);
}

function oatutor_set_policy_mode(string $mode): void {
    $allowed = ['adaptive_auto', 'teacher_guided'];
    $policy = oatutor_policy();
    $policy['policy_mode'] = in_array($mode, $allowed, true) ? $mode : 'adaptive_auto';
    oatutor_save_policy($policy);
}

function oatutor_set_student_lock(string $username, string $lock): void {
    $allowed = ['support', 'practice', 'advance'];
    $policy = oatutor_policy();
    if (in_array($lock, $allowed, true)) {
        $policy['student_locks'][$username] = $lock;
    } else {
        unset($policy['student_locks'][$username]);
    }
    oatutor_save_policy($policy);
}

function oatutor_student_lock(string $username): ?string {
    $policy = oatutor_policy();
    $lock = $policy['student_locks'][$username] ?? null;
    return is_string($lock) && $lock !== '' ? $lock : null;
}

function oatutor_student_runtime(string $username): array {
    $store = oatutor_runtime_store();
    return $store['students'][$username] ?? [
        'launches' => [],
        'route_log' => [],
        'completed_lessons' => [],
        'current_session' => null,
        'interaction_counts' => [],
    ];
}

function oatutor_save_student_runtime(string $username, array $payload): void {
    $store = oatutor_runtime_store();
    $store['students'][$username] = $payload;
    oatutor_runtime_save($store);
}

function oatutor_course_options(): array {
    $rows = [];
    foreach (oatutor_catalog() as $index => $course) {
        $rows[] = [
            'course_index' => (int)$index,
            'course_name' => (string)($course['courseName'] ?? ('Course ' . $index)),
            'lesson_count' => count($course['lessons'] ?? []),
        ];
    }
    return $rows;
}

function oatutor_course_by_index(int $courseIndex): ?array {
    $catalog = oatutor_catalog();
    return $catalog[$courseIndex] ?? null;
}

function oatutor_lesson_by_id(int $courseIndex, string $lessonId): ?array {
    $course = oatutor_course_by_index($courseIndex);
    if (!$course) {
        return null;
    }
    foreach (($course['lessons'] ?? []) as $lesson) {
        if ((string)($lesson['id'] ?? '') === $lessonId) {
            return $lesson;
        }
    }
    return null;
}

function oatutor_assignment_for_student(string $username): ?array {
    $store = oatutor_runtime_store();
    $assignment = $store['assignments'][$username] ?? null;
    return is_array($assignment) ? $assignment : null;
}

function oatutor_save_assignment(string $username, array $assignment): void {
    $store = oatutor_runtime_store();
    $store['assignments'][$username] = $assignment;
    oatutor_runtime_save($store);
}

function oatutor_clear_assignment(string $username): void {
    $store = oatutor_runtime_store();
    unset($store['assignments'][$username]);
    oatutor_runtime_save($store);
}

function oatutor_assignment_rows(): array {
    $rows = [];
    foreach (oatutor_runtime_store()['assignments'] ?? [] as $username => $assignment) {
        if (!is_array($assignment)) {
            continue;
        }
        $rows[] = [
            'username' => (string)$username,
            'course_index' => (int)($assignment['course_index'] ?? -1),
            'lesson_id' => (string)($assignment['lesson_id'] ?? ''),
            'assigned_by' => (string)($assignment['assigned_by'] ?? ''),
            'assigned_at' => (string)($assignment['assigned_at'] ?? ''),
            'note' => (string)($assignment['note'] ?? ''),
        ];
    }
    return $rows;
}

function oatutor_track_map(): array {
    $catalog = oatutor_catalog();
    $map = [
        'support' => 0,
        'practice' => 1,
        'advance' => 2,
    ];

    $tracks = [];
    foreach ($map as $bucket => $index) {
        if (!isset($catalog[$index])) {
            continue;
        }
        $course = $catalog[$index];
        $tracks[$bucket] = [
            'bucket' => $bucket,
            'course_index' => $index,
            'course_name' => (string)($course['courseName'] ?? ('Course ' . $index)),
            'course' => $course,
        ];
    }
    return $tracks;
}

function oatutor_track_for_bucket(string $bucket): array {
    $tracks = oatutor_track_map();
    return $tracks[$bucket] ?? reset($tracks);
}

function oatutor_next_lesson(array $track, array $studentRuntime): ?array {
    $completed = array_values(array_unique(array_map(
        static fn(array $row): string => (string)($row['lesson_id'] ?? ''),
        $studentRuntime['completed_lessons'] ?? []
    )));

    foreach (($track['course']['lessons'] ?? []) as $lesson) {
        $lessonId = (string)($lesson['id'] ?? '');
        if ($lessonId === '') {
            continue;
        }
        if (!in_array($lessonId, $completed, true)) {
            return $lesson;
        }
    }

    return $track['course']['lessons'][0] ?? null;
}

function oatutor_lesson_url(array $user, array $lesson): string {
    $query = http_build_query([
        'lis_person_name_full' => (string)($user['displayName'] ?? $user['username'] ?? 'Student'),
        'locale' => 'en',
    ]);
    return '/OATutor/index.html?' . $query . '#/lessons/' . rawurlencode((string)$lesson['id']);
}

function oatutor_runtime_plan(array $course, array $user): array {
    $username = (string)$user['username'];
    $state = adaptive_student_state($course, $username);
    $derivedBucket = adaptive_bucket($state);
    $profile = adaptive_profile_label($state);
    $risk = adaptive_risk_label($state);
    $policy = oatutor_policy();
    $studentRuntime = oatutor_student_runtime($username);
    $assignment = oatutor_assignment_for_student($username);
    $lock = oatutor_student_lock($username);

    $bucket = $lock ?? $derivedBucket;
    $track = oatutor_track_for_bucket($bucket);
    $lesson = oatutor_next_lesson($track, $studentRuntime);
    $assignmentMode = 'rl';
    $controller = 'q_learning';

    if ($policy['policy_mode'] === 'teacher_guided' && $lock !== null) {
        $assignmentMode = 'teacher_lock';
        $controller = 'teacher_lock';
    }

    if ($assignment) {
        $assignedCourseIndex = (int)($assignment['course_index'] ?? -1);
        $assignedLessonId = (string)($assignment['lesson_id'] ?? '');
        $assignedCourse = oatutor_course_by_index($assignedCourseIndex);
        $assignedLesson = oatutor_lesson_by_id($assignedCourseIndex, $assignedLessonId);
        if ($assignedCourse && $assignedLesson) {
            $track = [
                'bucket' => 'teacher_override',
                'course_index' => $assignedCourseIndex,
                'course_name' => (string)($assignedCourse['courseName'] ?? ('Course ' . $assignedCourseIndex)),
                'course' => $assignedCourse,
            ];
            $lesson = $assignedLesson;
            $assignmentMode = 'teacher_override';
            $controller = 'teacher_override';
        }
    }

    if (!$lesson) {
        return [
            'state' => $state,
            'bucket' => $bucket,
            'derived_bucket' => $derivedBucket,
            'profile' => $profile,
            'risk' => $risk,
            'track' => $track,
            'lesson' => null,
            'url' => '/OATutor/index.html#/',
            'label' => 'OATutor course catalog',
            'message' => 'No lesson recommendation was produced. Open the OATutor catalog directly.',
            'assignment_mode' => $assignmentMode,
            'controller' => $controller,
            'assignment' => $assignment,
            'student_lock' => $lock,
            'policy_mode' => (string)$policy['policy_mode'],
        ];
    }

    $lessonName = trim((string)($lesson['name'] ?? 'Lesson'));
    $lessonTopic = trim((string)($lesson['topics'] ?? ''));
    $message = match ($assignmentMode) {
        'teacher_override' => 'Teacher override is active. The learner is sent to the manually assigned OATutor lesson.',
        'teacher_lock' => 'Teacher path lock is active. The learner stays on the teacher-constrained OATutor track while RL continues monitoring.',
        default => match ($bucket) {
            'support' => 'Support path selected. The system sends the learner into a more foundational OATutor lesson track.',
            'practice' => 'Practice path selected. The system sends the learner into a guided OATutor lesson with moderate challenge.',
            default => 'Extension path selected. The system sends the learner into a more advanced OATutor lesson track.',
        },
    };

    return [
        'state' => $state,
        'bucket' => $bucket,
        'derived_bucket' => $derivedBucket,
        'profile' => $profile,
        'risk' => $risk,
        'track' => $track,
        'lesson' => $lesson,
        'url' => oatutor_lesson_url($user, $lesson),
        'label' => $track['course_name'] . ' · ' . $lessonName,
        'message' => $message,
        'topic' => $lessonTopic,
        'assignment_mode' => $assignmentMode,
        'controller' => $controller,
        'assignment' => $assignment,
        'student_lock' => $lock,
        'policy_mode' => (string)$policy['policy_mode'],
    ];
}

function oatutor_strategy_code(array $plan): string {
    return match ($plan['controller'] ?? 'q_learning') {
        'teacher_override' => 'oatutor_teacher_override',
        'teacher_lock' => 'oatutor_teacher_lock_' . (string)($plan['bucket'] ?? 'practice'),
        default => 'oatutor_' . (string)($plan['bucket'] ?? 'practice'),
    };
}

function oatutor_begin_session(array $course, array $user): array {
    $username = (string)$user['username'];
    $plan = oatutor_runtime_plan($course, $user);
    $lesson = $plan['lesson'] ?? null;
    if (!$lesson) {
        return $plan;
    }

    $runtime = oatutor_student_runtime($username);
    $strategyCode = oatutor_strategy_code($plan);
    $sessionId = substr(md5($username . '|' . ($lesson['id'] ?? '') . '|' . $strategyCode . '|' . date('Y-m-d-H')), 0, 16);
    $current = $runtime['current_session'] ?? null;
    if (($current['session_id'] ?? '') === $sessionId) {
        return $plan + ['session_id' => $sessionId];
    }

    $timestamp = date(DATE_ATOM);
    $runtime['current_session'] = [
        'session_id' => $sessionId,
        'lesson_id' => (string)$lesson['id'],
        'lesson_name' => (string)($lesson['name'] ?? 'Lesson'),
        'lesson_topic' => (string)($lesson['topics'] ?? ''),
        'course_name' => (string)($plan['track']['course_name'] ?? ''),
        'bucket' => (string)($plan['bucket'] ?? 'practice'),
        'assignment_mode' => (string)($plan['assignment_mode'] ?? 'rl'),
        'controller' => (string)($plan['controller'] ?? 'q_learning'),
        'started_at' => $timestamp,
        'interaction_counts' => [],
        'feedback_correct' => 0,
        'feedback_incorrect' => 0,
    ];
    $runtime['launches'][] = $runtime['current_session'];
    oatutor_save_student_runtime($username, $runtime);

    $state = $plan['state'];
    $stateHash = substr(md5($username . json_encode($state) . ($lesson['id'] ?? '') . $strategyCode), 0, 12);
    adaptive_log_append('state_log', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $plan['profile'],
        'current_activity' => (string)$lesson['id'],
        'knowledge' => round((float)$state['knowledge'], 5),
        'progress' => round((float)$state['progress'], 5),
        'performance' => round((float)$state['performance'], 5),
        'engagement' => round((float)$state['engagement'], 5),
        'risk' => $plan['risk'],
        'state_hash' => $stateHash,
    ]);
    adaptive_log_append('strategy_choices', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $plan['profile'],
        'state_hash' => $stateHash,
        'strategy_code' => $strategyCode,
        'activity_id' => (string)$lesson['id'],
        'activity_name' => (string)($lesson['name'] ?? 'Lesson'),
        'policy_type' => (string)($plan['controller'] ?? 'q_learning'),
        'confidence' => round((float)$state['knowledge'], 5),
    ]);
    adaptive_log_append('trajectory_log', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'current_activity' => (string)$lesson['id'],
        'next_activity' => (string)$lesson['id'],
        'strategy_code' => $strategyCode,
        'section_code' => (string)$lesson['id'],
        'transition_reason' => (string)($plan['controller'] ?? 'q_learning'),
    ]);
    adaptive_log_append('explanations', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $plan['profile'],
        'strategy_code' => $strategyCode,
        'activity_id' => (string)$lesson['id'],
        'knowledge' => round((float)$state['knowledge'], 5),
        'progress' => round((float)$state['progress'], 5),
        'performance' => round((float)$state['performance'], 5),
        'engagement' => round((float)$state['engagement'], 5),
        'risk' => $plan['risk'],
        'explanation' => (string)$plan['message'],
    ]);

    return $plan + ['session_id' => $sessionId];
}

function oatutor_session_interaction_summary(?array $session): array {
    $counts = is_array($session) ? ($session['interaction_counts'] ?? []) : [];
    $feedbackCorrect = (int)($session['feedback_correct'] ?? 0);
    $feedbackIncorrect = (int)($session['feedback_incorrect'] ?? 0);
    $totalInteractions = array_sum(array_map('intval', $counts));
    $answerSubmits = (int)($counts['answer_submit'] ?? 0);
    $hintClicks = (int)($counts['hint_click'] ?? 0);
    $routeCount = (int)($counts['route'] ?? 0);
    $inputChanges = (int)($counts['input_change'] ?? 0);
    $feedbackSignals = $feedbackCorrect + $feedbackIncorrect;
    $feedbackAccuracy = $feedbackSignals > 0 ? $feedbackCorrect / $feedbackSignals : null;
    $helpDependency = ($hintClicks > 0 || $answerSubmits > 0) ? $hintClicks / max(1, $answerSubmits + $feedbackCorrect) : 0.0;

    return [
        'total_interactions' => $totalInteractions,
        'route_count' => $routeCount,
        'answer_submits' => $answerSubmits,
        'hint_clicks' => $hintClicks,
        'input_changes' => $inputChanges,
        'feedback_correct' => $feedbackCorrect,
        'feedback_incorrect' => $feedbackIncorrect,
        'feedback_accuracy' => $feedbackAccuracy,
        'help_dependency' => round($helpDependency, 5),
        'interaction_ratio' => min(1.0, $totalInteractions / 18),
    ];
}

function oatutor_append_interaction_event(array $row): void {
    $store = oatutor_runtime_store();
    $store['interaction_events'][] = $row;
    if (count($store['interaction_events']) > 4000) {
        $store['interaction_events'] = array_slice($store['interaction_events'], -4000);
    }
    oatutor_runtime_save($store);
}

function oatutor_interaction_rows(int $limit = 120): array {
    $store = oatutor_runtime_store();
    return array_slice(array_reverse($store['interaction_events'] ?? []), 0, $limit);
}

function oatutor_student_interaction_summary(string $username): array {
    $runtime = oatutor_student_runtime($username);
    $counts = $runtime['interaction_counts'] ?? [];
    $events = array_values(array_filter(
        oatutor_runtime_store()['interaction_events'] ?? [],
        static fn(array $row): bool => (string)($row['student_id'] ?? '') === $username
    ));

    $feedbackCorrect = 0;
    $feedbackIncorrect = 0;
    foreach ($events as $event) {
        if (($event['type'] ?? '') !== 'feedback_signal') {
            continue;
        }
        $label = strtolower((string)($event['label'] ?? ''));
        if (str_contains($label, 'correct')) {
            $feedbackCorrect++;
        } elseif (str_contains($label, 'incorrect') || str_contains($label, 'hint')) {
            $feedbackIncorrect++;
        }
    }

    $totalInteractions = array_sum(array_map('intval', $counts));
    $answerSubmits = (int)($counts['answer_submit'] ?? 0);
    $hintClicks = (int)($counts['hint_click'] ?? 0);
    $routeCount = (int)($counts['route'] ?? 0);
    $inputChanges = (int)($counts['input_change'] ?? 0);
    $feedbackSignals = $feedbackCorrect + $feedbackIncorrect;
    $feedbackAccuracy = $feedbackSignals > 0 ? $feedbackCorrect / $feedbackSignals : null;
    $helpDependency = ($hintClicks > 0 || $answerSubmits > 0) ? $hintClicks / max(1, $answerSubmits + $feedbackCorrect) : 0.0;

    return [
        'total_interactions' => $totalInteractions,
        'route_count' => $routeCount,
        'answer_submits' => $answerSubmits,
        'hint_clicks' => $hintClicks,
        'input_changes' => $inputChanges,
        'feedback_correct' => $feedbackCorrect,
        'feedback_incorrect' => $feedbackIncorrect,
        'feedback_accuracy' => $feedbackAccuracy,
        'help_dependency' => round($helpDependency, 5),
        'interaction_ratio' => min(1.0, $totalInteractions / 24),
    ];
}

function oatutor_log_route_event(string $username, string $hash, string $title = '', string $heading = ''): void {
    oatutor_log_interaction($username, 'route', [
        'hash' => $hash,
        'title' => $title,
        'heading' => $heading,
    ]);
}

function oatutor_log_interaction(string $username, string $type, array $payload = []): void {
    $runtime = oatutor_student_runtime($username);
    $timestamp = date(DATE_ATOM);
    $session = $runtime['current_session'] ?? null;
    if (!$session && !empty($runtime['launches'])) {
        $session = end($runtime['launches']);
    }

    $row = [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'type' => $type,
        'hash' => (string)($payload['hash'] ?? ''),
        'title' => (string)($payload['title'] ?? ''),
        'heading' => (string)($payload['heading'] ?? ''),
        'label' => (string)($payload['label'] ?? ''),
        'value' => (string)($payload['value'] ?? ''),
        'session_id' => (string)($session['session_id'] ?? ''),
        'lesson_id' => (string)($session['lesson_id'] ?? ''),
        'controller' => (string)($session['controller'] ?? ''),
    ];

    if ($type === 'route') {
        $latest = end($runtime['route_log']);
        if (is_array($latest) && ($latest['hash'] ?? '') === $row['hash'] && ($latest['heading'] ?? '') === $row['heading']) {
            return;
        }
        $runtime['route_log'][] = $row;
    }

    $runtime['interaction_counts'][$type] = (int)($runtime['interaction_counts'][$type] ?? 0) + 1;
    if (is_array($runtime['current_session'])) {
        $runtime['current_session']['interaction_counts'][$type] = (int)(($runtime['current_session']['interaction_counts'][$type] ?? 0)) + 1;
        if ($type === 'feedback_signal') {
            $label = strtolower((string)($payload['label'] ?? ''));
            if (str_contains($label, 'correct')) {
                $runtime['current_session']['feedback_correct'] = (int)($runtime['current_session']['feedback_correct'] ?? 0) + 1;
            } elseif (str_contains($label, 'incorrect') || str_contains($label, 'hint')) {
                $runtime['current_session']['feedback_incorrect'] = (int)($runtime['current_session']['feedback_incorrect'] ?? 0) + 1;
            }
        }
    }
    oatutor_save_student_runtime($username, $runtime);
    oatutor_append_interaction_event($row);
    adaptive_log_append('interaction_log', $row);

    $patternType = match ($type) {
        'hint_click' => 'help_seeking',
        'answer_submit' => 'submission_attempt',
        'feedback_signal' => 'feedback_signal',
        'input_change' => 'response_edit',
        default => 'oatutor_' . $type,
    };
    adaptive_log_append('behavior_patterns', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => '',
        'activity_id' => (string)$row['lesson_id'],
        'pattern_type' => $patternType,
        'severity' => $type === 'hint_click' ? 'medium' : 'low',
        'evidence' => trim($row['hash'] . ' ' . $row['heading'] . ' ' . $row['label']),
    ]);
}

function oatutor_complete_current_session(array $course, array $user): ?array {
    $username = (string)$user['username'];
    $runtime = oatutor_student_runtime($username);
    $session = $runtime['current_session'] ?? null;
    if (!$session) {
        return null;
    }

    $lessonId = (string)($session['lesson_id'] ?? '');
    $runtime['completed_lessons'][] = [
        'lesson_id' => $lessonId,
        'lesson_name' => (string)($session['lesson_name'] ?? 'Lesson'),
        'course_name' => (string)($session['course_name'] ?? ''),
        'bucket' => (string)($session['bucket'] ?? 'practice'),
        'completed_at' => date(DATE_ATOM),
    ];
    $runtime['current_session'] = null;
    oatutor_save_student_runtime($username, $runtime);

    if (($session['assignment_mode'] ?? 'rl') === 'teacher_override') {
        oatutor_clear_assignment($username);
    }

    progress_mark_complete($username, 'oatutor:' . $lessonId);

    $state = adaptive_student_state($course, $username);
    $sessionSummary = oatutor_session_interaction_summary($session);
    $profile = adaptive_profile_label($state);
    $bucket = (string)($session['bucket'] ?? 'practice');
    $strategy = match ($session['controller'] ?? 'q_learning') {
        'teacher_override' => 'oatutor_teacher_override',
        'teacher_lock' => 'oatutor_teacher_lock_' . $bucket,
        default => 'oatutor_' . $bucket,
    };
    $sessionAccuracy = $sessionSummary['feedback_accuracy'];
    $correctness = $sessionAccuracy === null
        ? min(1.0, max(0.35, (float)$state['knowledge'] + 0.1))
        : min(1.0, max(0.25, ((float)$state['performance'] * 0.4) + ((float)$sessionAccuracy * 0.6)));
    $learningGain = min(1.0, (float)$state['knowledge']);
    $engagement = min(1.0, max(0.3, ((float)$state['engagement'] * 0.65) + ((float)$sessionSummary['interaction_ratio'] * 0.35)));
    $errorRate = max(0.0, 1.0 - $correctness);
    $timePenalty = 0.04 + min(0.06, max(0, ((int)$sessionSummary['route_count']) - 6) * 0.005);
    $helpPenalty = min(0.1, (float)$sessionSummary['help_dependency'] * 0.1);
    $rawReward = ($correctness * 0.38) + ($learningGain * 0.28) + ($engagement * 0.18) - ($errorRate * 0.08) - $timePenalty - $helpPenalty;
    $reward = max(0.0, min(1.0, $rawReward));

    $table = adaptive_qtable();
    $current = (float)($table['qvalues'][$bucket][$strategy] ?? 0.0);
    $alpha = 0.18;
    $gamma = 0.9;
    $maxNext = max(array_map('floatval', array_values($table['qvalues'][$bucket] ?? [$strategy => 0.0])));
    $updated = $current + $alpha * ($reward + ($gamma * $maxNext) - $current);
    $table['qvalues'][$bucket][$strategy] = $updated;
    adaptive_save_qtable($table);

    $timestamp = date(DATE_ATOM);
    adaptive_log_append('reward_log', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $profile,
        'activity_id' => $lessonId,
        'strategy_code' => $strategy,
        'correctness' => round($correctness, 5),
        'learning_gain' => round($learningGain, 5),
        'engagement' => round($engagement, 5),
        'error_rate' => round($errorRate, 5),
        'session_accuracy' => $sessionAccuracy === null ? '' : round((float)$sessionAccuracy, 5),
        'session_interaction_ratio' => round((float)$sessionSummary['interaction_ratio'], 5),
        'session_help_dependency' => round((float)$sessionSummary['help_dependency'], 5),
        'session_answer_submits' => (int)$sessionSummary['answer_submits'],
        'session_hint_clicks' => (int)$sessionSummary['hint_clicks'],
        'time_penalty' => round($timePenalty, 5),
        'help_penalty' => round($helpPenalty, 5),
        'raw_reward' => round($rawReward, 5),
        'normalized_reward' => round($reward, 5),
    ]);
    adaptive_log_append('policy_updates', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $profile,
        'state_bucket' => $bucket,
        'strategy_code' => $strategy,
        'previous_q' => round($current, 5),
        'reward' => round($reward, 5),
        'max_next_q' => round($maxNext, 5),
        'updated_q' => round($updated, 5),
        'session_accuracy' => $sessionAccuracy === null ? '' : round((float)$sessionAccuracy, 5),
        'session_interaction_ratio' => round((float)$sessionSummary['interaction_ratio'], 5),
        'session_help_dependency' => round((float)$sessionSummary['help_dependency'], 5),
        'alpha' => $alpha,
        'gamma' => $gamma,
    ]);

    return [
        'lesson_id' => $lessonId,
        'lesson_name' => (string)($session['lesson_name'] ?? 'Lesson'),
        'bucket' => $bucket,
        'reward' => $reward,
    ];
}

function oatutor_student_rows(array $course): array {
    $rows = [];
    foreach (auth_users() as $user) {
        if (($user['role'] ?? '') !== 'student') {
            continue;
        }
        $runtime = oatutor_student_runtime((string)$user['username']);
        $plan = oatutor_runtime_plan($course, $user);
        $assignment = oatutor_assignment_for_student((string)$user['username']);
        $rows[] = [
            'username' => (string)$user['username'],
            'student' => (string)$user['displayName'],
            'group' => (string)$user['group'],
            'bucket' => (string)($plan['bucket'] ?? 'practice'),
            'course_name' => (string)($plan['track']['course_name'] ?? ''),
            'lesson_name' => trim((string)(($plan['lesson']['name'] ?? '') . ' ' . ($plan['lesson']['topics'] ?? ''))),
            'launches' => count($runtime['launches'] ?? []),
            'completed' => count($runtime['completed_lessons'] ?? []),
            'route_events' => count($runtime['route_log'] ?? []),
            'active_session' => (string)(($runtime['current_session']['lesson_name'] ?? '') ?: 'None'),
            'assignment_mode' => (string)($plan['assignment_mode'] ?? 'rl'),
            'controller' => (string)($plan['controller'] ?? 'q_learning'),
            'student_lock' => (string)($plan['student_lock'] ?? ''),
            'assignment_note' => (string)($assignment['note'] ?? ''),
            'interaction_counts' => $runtime['interaction_counts'] ?? [],
        ];
    }
    return $rows;
}
