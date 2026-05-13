<?php

declare(strict_types=1);

function analytics_student_rows(array $course): array {
    $rows = [];
    foreach (auth_users() as $user) {
        if (($user['role'] ?? '') !== 'student') {
            continue;
        }
        $progress = progress_for($user['username']);
        $state = adaptive_student_state($course, $user['username']);
        $rows[] = [
            'username' => $user['username'],
            'displayName' => $user['displayName'],
            'group' => $user['group'],
            'completed' => count($progress['completed']),
            'attempts' => count($progress['attempts']),
            'profile' => adaptive_profile_label($state),
            'risk' => adaptive_risk_label($state),
            'progress' => $state['progress'],
            'performance' => $state['performance'],
            'knowledge' => $state['knowledge'],
            'engagement' => $state['engagement'],
            'recommendation' => adaptive_topic_recommendation_summary($course, $user['username'])['label'] ?? 'Course completed',
        ];
    }
    return $rows;
}

function analytics_section_rows(array $course): array {
    $students = array_values(array_filter(auth_users(), static fn(array $user): bool => ($user['role'] ?? '') === 'student'));
    $rows = [];
    foreach (course_sections($course) as $section) {
        $sectionActivities = $section['activities'] ?? [];
        $activityIds = array_map(static fn(array $activity): string => $activity['idnumber'], $sectionActivities);
        $completionSum = 0.0;
        foreach ($students as $student) {
            $progress = progress_for($student['username']);
            $completed = count(array_intersect($activityIds, $progress['completed']));
            $completionSum += count($activityIds) ? $completed / count($activityIds) : 0.0;
        }
        $rows[] = [
            'section' => $section['name'],
            'activityCount' => count($activityIds),
            'avgCompletion' => count($students) ? $completionSum / count($students) : 0.0,
        ];
    }
    return $rows;
}

function analytics_topic_session_rows(array $course): array {
    $rows = [];
    foreach (auth_users() as $user) {
        if (($user['role'] ?? '') !== 'student') {
            continue;
        }
        $progress = progress_for($user['username']);
        foreach ($progress['topic_sessions'] ?? [] as $session) {
            $topic = course_find_section($course, (string)($session['topic'] ?? ''));
            $rows[] = [
                'student' => $user['displayName'],
                'group' => $user['group'],
                'topic' => $topic['name'] ?? ($session['topic'] ?? ''),
                'mode' => $session['mode'] ?? 'guided',
                'activityCount' => count($session['activity_ids'] ?? []),
                'time' => $session['time'] ?? '',
            ];
        }
    }
    return $rows;
}

function analytics_path_effectiveness_rows(array $course): array {
    $aggregates = [];
    foreach (auth_users() as $user) {
        if (($user['role'] ?? '') !== 'student') {
            continue;
        }
        $progress = progress_for($user['username']);
        $state = adaptive_student_state($course, $user['username']);
        foreach ($progress['topic_sessions'] ?? [] as $session) {
            $mode = (string)($session['mode'] ?? 'guided');
            $aggregates[$mode] ??= [
                'mode' => $mode,
                'students' => 0,
                'knowledgeSum' => 0.0,
                'performanceSum' => 0.0,
                'progressSum' => 0.0,
            ];
            $aggregates[$mode]['students'] += 1;
            $aggregates[$mode]['knowledgeSum'] += (float)$state['knowledge'];
            $aggregates[$mode]['performanceSum'] += (float)$state['performance'];
            $aggregates[$mode]['progressSum'] += (float)$state['progress'];
        }
    }

    $rows = [];
    foreach ($aggregates as $mode => $row) {
        $count = max(1, (int)$row['students']);
        $rows[] = [
            'mode' => $mode,
            'students' => $row['students'],
            'avgKnowledge' => $row['knowledgeSum'] / $count,
            'avgPerformance' => $row['performanceSum'] / $count,
            'avgProgress' => $row['progressSum'] / $count,
        ];
    }
    return $rows;
}
