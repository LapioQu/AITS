<?php

declare(strict_types=1);

function progress_store(): array {
    return runtime_read('progress', ['users' => []]);
}

function progress_save(array $store): void {
    runtime_write('progress', $store);
}

function progress_for(string $username): array {
    $store = progress_store();
    return $store['users'][$username] ?? [
        'completed' => [],
        'views' => [],
        'attempts' => [],
        'events' => [],
        'topic_sessions' => [],
    ];
}

function progress_update(string $username, array $progress): void {
    $progress['topic_sessions'] ??= [];
    $store = progress_store();
    $store['users'][$username] = $progress;
    progress_save($store);
}

function progress_mark_view(string $username, string $activityId): void {
    $progress = progress_for($username);
    if (!in_array($activityId, $progress['views'], true)) {
        $progress['views'][] = $activityId;
    }
    $progress['events'][] = ['type' => 'view', 'activity' => $activityId, 'time' => date(DATE_ATOM)];
    progress_update($username, $progress);
}

function progress_mark_complete(string $username, string $activityId): void {
    $progress = progress_for($username);
    if (!in_array($activityId, $progress['completed'], true)) {
        $progress['completed'][] = $activityId;
    }
    $progress['events'][] = ['type' => 'complete', 'activity' => $activityId, 'time' => date(DATE_ATOM)];
    progress_update($username, $progress);
}

function progress_latest_topic_session(array $progress, string $topicCode): ?array {
    foreach (array_reverse($progress['topic_sessions'] ?? []) as $session) {
        if (($session['topic'] ?? '') === $topicCode) {
            return $session;
        }
    }
    return null;
}

function progress_record_topic_session(string $username, string $topicCode, string $mode, array $activities): void {
    $progress = progress_for($username);
    $progress['topic_sessions'] ??= [];
    $latest = progress_latest_topic_session($progress, $topicCode);
    $activityIds = array_map(static fn(array $activity): string => (string)($activity['idnumber'] ?? ''), $activities);

    if ($latest && ($latest['mode'] ?? '') === $mode && ($latest['activity_ids'] ?? []) === $activityIds) {
        return;
    }

    $session = [
        'topic' => $topicCode,
        'mode' => $mode,
        'activity_ids' => $activityIds,
        'time' => date(DATE_ATOM),
    ];
    $progress['topic_sessions'][] = $session;
    $progress['events'][] = [
        'type' => 'topic_session_start',
        'topic' => $topicCode,
        'mode' => $mode,
        'time' => $session['time'],
    ];
    progress_update($username, $progress);

    adaptive_log_append('trajectory_log', [
        'timestamp' => $session['time'],
        'student_id' => $username,
        'current_activity' => $topicCode,
        'next_activity' => implode('|', $activityIds),
        'strategy_code' => $mode,
        'section_code' => $topicCode,
        'transition_reason' => 'topic_session_plan',
    ]);
}

function adaptive_log_store(): array {
    return runtime_read('adaptive_logs', [
        'state_log' => [],
        'interaction_log' => [],
        'strategy_choices' => [],
        'trajectory_log' => [],
        'reward_log' => [],
        'policy_updates' => [],
        'explanations' => [],
        'behavior_patterns' => [],
    ]);
}

function adaptive_log_save(array $store): void {
    runtime_write('adaptive_logs', $store);
}

function adaptive_log_append(string $bucket, array $row): void {
    $store = adaptive_log_store();
    $store[$bucket] ??= [];
    $store[$bucket][] = $row;
    adaptive_log_save($store);
}

function evaluate_quiz(array $activity, array $answers): array {
    $questions = $activity['questions'] ?? [];
    $results = [];
    $score = 0.0;

    foreach ($questions as $index => $question) {
        $submitted = trim((string)($answers[$index] ?? ''));
        $correct = false;

        if (($question['qtype'] ?? '') === 'truefalse') {
            $expected = !empty($question['correctanswer']) ? 'true' : 'false';
            $correct = strtolower($submitted) === $expected;
        } elseif (($question['qtype'] ?? '') === 'shortanswer') {
            foreach ($question['answers'] ?? [] as $candidate) {
                if ($candidate === '*') {
                    continue;
                }
                $normalize = static function (string $value): string {
                    $value = trim($value);
                    return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
                };
                if ($normalize((string)$candidate) === $normalize($submitted)) {
                    $correct = true;
                    break;
                }
            }
        }

        if ($correct) {
            $score += 1.0;
        }

        $results[] = [
            'question' => $question['name'] ?? ('Question ' . ($index + 1)),
            'submitted' => $submitted,
            'correct' => $correct,
        ];
    }

    $ratio = count($questions) > 0 ? $score / count($questions) : 0.0;
    return ['score' => $ratio, 'results' => $results];
}

function evaluate_questions(array $questions, array $answers): array {
    $results = [];
    $score = 0.0;

    foreach ($questions as $index => $question) {
        $submitted = trim((string)($answers[$index] ?? ''));
        $correct = false;

        if (($question['qtype'] ?? '') === 'truefalse') {
            $expected = !empty($question['correctanswer']) ? 'true' : 'false';
            $correct = strtolower($submitted) === $expected;
        } elseif (($question['qtype'] ?? '') === 'shortanswer') {
            foreach ($question['answers'] ?? [] as $candidate) {
                $normalize = static function (string $value): string {
                    $value = trim($value);
                    return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
                };
                if ($normalize((string)$candidate) === $normalize($submitted)) {
                    $correct = true;
                    break;
                }
            }
        }

        if ($correct) {
            $score += 1.0;
        }

        $results[] = [
            'question' => $question['name'] ?? ('Question ' . ($index + 1)),
            'submitted' => $submitted,
            'correct' => $correct,
        ];
    }

    $ratio = count($questions) > 0 ? $score / count($questions) : 0.0;
    return ['score' => $ratio, 'results' => $results];
}

function adaptive_qtable(): array {
    return runtime_read('policy', ['qvalues' => []]);
}

function adaptive_save_qtable(array $table): void {
    runtime_write('policy', $table);
}

function adaptive_student_state(array $course, string $username): array {
    $progress = progress_for($username);
    $activities = course_activities($course);
    $total = max(1, count($activities));
    $attempts = $progress['attempts'] ?? [];
    $quizScores = array_map(static fn(array $attempt): float => (float)($attempt['score'] ?? 0.0), $attempts);
    $basePerformance = count($quizScores) ? array_sum($quizScores) / count($quizScores) : 0.0;
    $completedRatio = count($progress['completed']) / $total;
    $topicSessions = $progress['topic_sessions'] ?? [];
    $topicEngagement = min(1.0, count($topicSessions) / max(1, count(course_sections($course))));
    $eventEngagement = min(1.0, count($progress['events']) / max(6, $total * 2));
    $oatutor = oatutor_student_interaction_summary($username);
    $feedbackAccuracy = $oatutor['feedback_accuracy'];
    $tutorPerformance = $feedbackAccuracy === null ? $basePerformance : (float)$feedbackAccuracy;
    $performance = min(1.0, ($basePerformance * 0.55) + ($tutorPerformance * 0.45));
    $interactionEngagement = (float)$oatutor['interaction_ratio'];
    $engagement = min(1.0, ($topicEngagement * 0.35) + ($eventEngagement * 0.3) + ($interactionEngagement * 0.35));
    $helpPenalty = min(0.16, ((float)$oatutor['help_dependency']) * 0.08);
    $tutorContribution = $feedbackAccuracy === null ? 0.0 : max(0.0, ((float)$feedbackAccuracy * 0.22) - $helpPenalty);
    $knowledge = min(1.0, ($performance * 0.48) + ($completedRatio * 0.24) + ($engagement * 0.18) + $tutorContribution);

    return [
        'progress' => $completedRatio,
        'performance' => $performance,
        'knowledge' => $knowledge,
        'engagement' => $engagement,
        'oatutor_interactions' => $oatutor,
    ];
}

function adaptive_profile_label(array $state): string {
    if (($state['knowledge'] ?? 0.0) < 0.4) {
        return 'beginner';
    }
    if (($state['knowledge'] ?? 0.0) < 0.7) {
        return 'intermediate';
    }
    return 'advanced';
}

function adaptive_risk_label(array $state): string {
    if (($state['engagement'] ?? 0.0) < 0.35 || ($state['performance'] ?? 0.0) < 0.4) {
        return 'high';
    }
    if (($state['engagement'] ?? 0.0) < 0.6 || ($state['performance'] ?? 0.0) < 0.7) {
        return 'medium';
    }
    return 'low';
}

function adaptive_bucket(array $state): string {
    if ($state['performance'] < 0.5 || $state['engagement'] < 0.35) {
        return 'support';
    }
    if ($state['performance'] < 0.78) {
        return 'practice';
    }
    return 'advance';
}

function adaptive_explanation_text(array $state, array $activity): string {
    $profile = adaptive_profile_label($state);
    $risk = adaptive_risk_label($state);
    $strategy = (string)($activity['strategy'] ?? 'guided_practice');

    return match ($strategy) {
        'adaptive_explanation' => "Adaptive explanation selected because the learner is {$profile} with {$risk} risk and needs error-focused support.",
        'theory_reinforcement' => "Theory reinforcement selected because progress and performance indicate the need to stabilize conceptual understanding.",
        'worked_example' => "Worked example selected to bridge current knowledge and practice through step-by-step modeling.",
        'guided_practice' => "Guided practice selected because the learner can apply the topic with structured scaffolding.",
        'challenge_extension' => "Challenge extension selected because the learner shows advanced knowledge and can benefit from harder material.",
        'mastery_check' => "Mastery check selected to verify understanding after the current learning segment.",
        default => "Adaptive next step selected from the current learner state and trajectory.",
    };
}

function adaptive_recommended_section(array $course, string $username, ?string $topicCode = null): ?array {
    $progress = progress_for($username);
    return course_find_section($course, $topicCode) ?? course_recommended_section($course, $progress);
}

function adaptive_topic_recommendation_summary(array $course, string $username, ?string $topicCode = null): array {
    $state = adaptive_student_state($course, $username);
    $section = adaptive_recommended_section($course, $username, $topicCode);
    if (!$section) {
        return [
            'state' => $state,
            'profile' => adaptive_profile_label($state),
            'risk' => adaptive_risk_label($state),
            'section' => null,
            'plan' => null,
            'label' => 'Course completed',
            'explanation' => 'All topics are completed.',
        ];
    }

    $plan = course_topic_learning_plan($section, $state, progress_for($username));
    return [
        'state' => $state,
        'profile' => adaptive_profile_label($state),
        'risk' => adaptive_risk_label($state),
        'section' => $section,
        'plan' => $plan,
        'label' => ($section['name'] ?? 'Topic') . ' · ' . ucfirst((string)($plan['mode'] ?? 'guided')) . ' path',
        'explanation' => (string)($plan['message'] ?? 'Adaptive topic path selected from current learner state.'),
    ];
}

function adaptive_topic_guidance(array $course, string $username, ?string $topicCode = null): array {
    $summary = adaptive_topic_recommendation_summary($course, $username, $topicCode);
    $section = $summary['section'];
    $plan = $summary['plan'];
    $timestamp = date(DATE_ATOM);
    $state = $summary['state'];
    $profile = $summary['profile'];
    $risk = $summary['risk'];
    if (!$section || !$plan) {
        return $summary;
    }

    $topicCode = (string)($section['topiccode'] ?? '');
    $activityIds = array_map(static fn(array $activity): string => (string)($activity['idnumber'] ?? ''), $plan['activities'] ?? []);
    $latestSession = progress_latest_topic_session(progress_for($username), $topicCode);
    $shouldLog = !$latestSession || ($latestSession['mode'] ?? '') !== ($plan['mode'] ?? 'guided') || ($latestSession['activity_ids'] ?? []) !== $activityIds;
    if (!$shouldLog) {
        return $summary;
    }

    $stateHash = substr(md5($username . json_encode($state) . $topicCode . ($plan['mode'] ?? 'guided')), 0, 12);
    adaptive_log_append('state_log', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $profile,
        'current_activity' => $topicCode,
        'knowledge' => round((float)$state['knowledge'], 5),
        'progress' => round((float)$state['progress'], 5),
        'performance' => round((float)$state['performance'], 5),
        'engagement' => round((float)$state['engagement'], 5),
        'risk' => $risk,
        'state_hash' => $stateHash,
    ]);
    adaptive_log_append('strategy_choices', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $profile,
        'state_hash' => $stateHash,
        'strategy_code' => $plan['mode'] ?? 'guided',
        'activity_id' => $topicCode,
        'activity_name' => $section['name'] ?? 'Topic session',
        'policy_type' => 'q_learning',
        'confidence' => round((float)$state['knowledge'], 5),
    ]);
    adaptive_log_append('trajectory_log', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'current_activity' => $topicCode,
        'next_activity' => implode('|', $activityIds),
        'strategy_code' => $plan['mode'] ?? 'guided',
        'section_code' => $topicCode,
        'transition_reason' => 'topic_guidance',
    ]);
    adaptive_log_append('explanations', [
        'timestamp' => $timestamp,
        'student_id' => $username,
        'profile_level' => $profile,
        'strategy_code' => $plan['mode'] ?? 'guided',
        'activity_id' => $topicCode,
        'knowledge' => round((float)$state['knowledge'], 5),
        'progress' => round((float)$state['progress'], 5),
        'performance' => round((float)$state['performance'], 5),
        'engagement' => round((float)$state['engagement'], 5),
        'risk' => $risk,
        'explanation' => (string)($plan['message'] ?? 'Adaptive topic path selected from current learner state.'),
    ]);
    return $summary;
}

function adaptive_submit_quiz(array $course, string $username, array $activity, array $answers): array {
    $evaluation = evaluate_quiz($activity, $answers);
    $progress = progress_for($username);
    $progress['attempts'][] = [
        'activity' => $activity['idnumber'],
        'score' => $evaluation['score'],
        'time' => date(DATE_ATOM),
    ];
    $progress['events'][] = ['type' => 'quiz_submit', 'activity' => $activity['idnumber'], 'score' => $evaluation['score'], 'time' => date(DATE_ATOM)];
    if ($evaluation['score'] >= 0.6) {
        if (!in_array($activity['idnumber'], $progress['completed'], true)) {
            $progress['completed'][] = $activity['idnumber'];
        }
        if (($activity['strategy'] ?? '') === 'mastery_check' && !empty($activity['section_code'])) {
            foreach (course_activities($course) as $courseActivity) {
                if (($courseActivity['section_code'] ?? '') === ($activity['section_code'] ?? '') && !in_array((string)$courseActivity['idnumber'], $progress['completed'], true)) {
                    $progress['completed'][] = (string)$courseActivity['idnumber'];
                }
            }
        }
    }
    progress_update($username, $progress);

    $state = adaptive_student_state($course, $username);
    $bucket = adaptive_bucket($state);
    $strategy = (string)($activity['strategy'] ?? 'unknown');
    $profile = adaptive_profile_label($state);
    $risk = adaptive_risk_label($state);
    $correctness = (float)$evaluation['score'];
    $learningGain = max(0.0, min(1.0, ($state['knowledge'] * 0.5) + ($correctness * 0.5)));
    $engagement = (float)$state['engagement'];
    $errorRate = max(0.0, 1.0 - $correctness);
    $timePenalty = 0.08;
    $rawReward = ($correctness * 0.4) + ($learningGain * 0.3) + ($engagement * 0.2) - ($errorRate * 0.08) - $timePenalty;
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
        'activity_id' => $activity['idnumber'] ?? '',
        'strategy_code' => $strategy,
        'correctness' => round($correctness, 5),
        'learning_gain' => round($learningGain, 5),
        'engagement' => round($engagement, 5),
        'error_rate' => round($errorRate, 5),
        'time_penalty' => round($timePenalty, 5),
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
        'alpha' => $alpha,
        'gamma' => $gamma,
    ]);

    $wrongQuestions = array_values(array_filter($evaluation['results'], static fn(array $row): bool => empty($row['correct'])));
    if ($wrongQuestions !== []) {
        foreach ($wrongQuestions as $question) {
            adaptive_log_append('behavior_patterns', [
                'timestamp' => $timestamp,
                'student_id' => $username,
                'profile_level' => $profile,
                'activity_id' => $activity['idnumber'] ?? '',
                'pattern_type' => 'repeated_error_candidate',
                'severity' => $risk,
                'evidence' => $question['question'] ?? '',
            ]);
        }
    } else {
        adaptive_log_append('behavior_patterns', [
            'timestamp' => $timestamp,
            'student_id' => $username,
            'profile_level' => $profile,
            'activity_id' => $activity['idnumber'] ?? '',
            'pattern_type' => 'successful_checkpoint',
            'severity' => 'low',
            'evidence' => 'Mastery checkpoint passed without detected errors',
        ]);
    }

    return $evaluation + [
        'reward' => $reward,
        'state' => $state,
        'profile' => $profile,
        'risk' => $risk,
    ];
}
