<?php

declare(strict_types=1);

function lesson_blueprint_bank(): array {
    static $bank = null;
    if ($bank === null) {
        $bank = require app_path('data/lesson_blueprints.php');
    }
    return $bank;
}

function topic_session_blueprint_bank(): array {
    static $bank = null;
    if ($bank === null) {
        $bank = require app_path('data/topic_session_blueprints.php');
    }
    return $bank;
}

function course_material_blocks(array $activity): array {
    $blueprint = lesson_blueprint_bank()[$activity['idnumber'] ?? ''] ?? null;
    if ($blueprint && !empty($blueprint['blocks'])) {
        $blocks = $blueprint['blocks'];
        if (!empty($activity['sourceurl'])) {
            $blocks[] = [
                'type' => 'source',
                'title' => 'Primary Source',
                'content' => '<p><a href="' . h((string)$activity['sourceurl']) . '" target="_blank" rel="noreferrer">Open source material</a></p>',
            ];
        }
        return $blocks;
    }

    $strategyLabels = [
        'theory_reinforcement' => 'Core Concept',
        'worked_example' => 'Worked Example',
        'adaptive_explanation' => 'Error Recovery',
        'guided_practice' => 'Guided Practice',
        'challenge_extension' => 'Challenge Extension',
    ];

    $blocks = [
        [
            'type' => 'overview',
            'title' => $strategyLabels[$activity['strategy'] ?? 'guided_practice'] ?? 'Learning Block',
            'content' => $activity['intro'] ?? '',
        ],
        [
            'type' => 'content',
            'title' => 'Learning Material',
            'content' => $activity['content'] ?? '',
        ],
    ];

    if (!empty($activity['sourceurl'])) {
        $blocks[] = [
            'type' => 'source',
            'title' => 'Primary Source',
            'content' => '<p><a href="' . h((string)$activity['sourceurl']) . '" target="_blank" rel="noreferrer">Open source material</a></p>',
        ];
    }

    return $blocks;
}

function course_topic_session_focus(array $section, string $mode): array {
    $bank = topic_session_blueprint_bank();
    $topicCode = (string)($section['topiccode'] ?? '');
    return $bank[$topicCode]['focus'][$mode] ?? [
        'driving_question' => 'How should this topic be learned most effectively in the current route?',
        'success_criteria' => [
            'The learner can explain the central idea of the topic.',
            'The learner can use the idea in a guided example.',
            'The learner can show enough understanding to reach the topic checkpoint.',
        ],
        'reflection_prompt' => 'Which part of this topic still feels least stable, and why?',
    ];
}

function course_topic_session_mode_blueprint(string $mode): array {
    $bank = topic_session_blueprint_bank();
    return $bank['modes'][$mode] ?? $bank['modes']['application'];
}

function course_topic_segment_activities(array $byStrategy, array $strategies, array &$usedIds): array {
    $activities = [];
    foreach ($strategies as $strategy) {
        foreach (($byStrategy[$strategy] ?? []) as $activity) {
            $id = (string)($activity['idnumber'] ?? '');
            if ($id === '' || in_array($id, $usedIds, true)) {
                continue;
            }
            $activities[] = $activity;
            $usedIds[] = $id;
        }
    }
    return $activities;
}

function course_topic_session_segments(array $section, string $mode, array $byStrategy): array {
    $modeBlueprint = course_topic_session_mode_blueprint($mode);
    $focus = course_topic_session_focus($section, $mode);
    $usedIds = [];
    $segments = [];

    foreach (($modeBlueprint['phase_order'] ?? []) as $phase) {
        $activities = course_topic_segment_activities($byStrategy, $phase['strategies'] ?? [], $usedIds);
        if ($activities === []) {
            continue;
        }
        $segments[] = [
            'key' => $phase['key'] ?? 'phase',
            'title' => $phase['title'] ?? 'Learning Phase',
            'purpose' => $phase['purpose'] ?? '',
            'coach_note' => $phase['coach_note'] ?? '',
            'activities' => $activities,
        ];
    }

    if ($segments === []) {
        $fallbackActivities = [];
        foreach ($byStrategy as $strategyActivities) {
            foreach ($strategyActivities as $activity) {
                $fallbackActivities[] = $activity;
                $usedIds[] = (string)($activity['idnumber'] ?? '');
            }
        }
        if ($fallbackActivities !== []) {
            $segments[] = [
                'key' => 'full-session',
                'title' => 'Full Topic Session',
                'purpose' => 'Use the full available topic material because a more specific pedagogical split is not yet available for this topic configuration.',
                'coach_note' => 'Keep the learner focused on coherence and completion rather than on route specialization in this fallback case.',
                'activities' => $fallbackActivities,
            ];
        }
    }

    return [
        'segments' => $segments,
        'used_ids' => $usedIds,
        'focus' => $focus,
        'mode_blueprint' => $modeBlueprint,
    ];
}

function course_root(): array {
    $custom = runtime_read('custom_materials', ['materials' => []]);
    $course = json_read_file(app_path('data/courses/python_fundamentals.json'), []);
    if (empty($custom['materials'])) {
        return $course;
    }

    foreach ($course['sections'] as &$section) {
        foreach ($custom['materials'] as $material) {
            if (($material['section'] ?? '') === ($section['topiccode'] ?? '')) {
                $section['activities'][] = $material['activity'];
            }
        }
    }
    unset($section);

    foreach ($course['sections'] as &$section) {
        foreach ($section['activities'] as &$activity) {
            if (($activity['type'] ?? '') === 'page') {
                $activity['lesson_blocks'] = course_material_blocks($activity);
            }
        }
        unset($activity);
    }
    unset($section);

    return $course;
}

function course_sections(array $course): array {
    return $course['sections'] ?? [];
}

function course_section_map(array $course): array {
    $map = [];
    foreach (course_sections($course) as $section) {
        $map[$section['topiccode']] = $section;
    }
    return $map;
}

function course_find_section(array $course, ?string $topicCode): ?array {
    if (!$topicCode) {
        return null;
    }
    $map = course_section_map($course);
    return $map[$topicCode] ?? null;
}

function course_activities(array $course): array {
    $activities = [];
    foreach (course_sections($course) as $section) {
        foreach ($section['activities'] ?? [] as $activity) {
            $activity['section_name'] = $section['name'] ?? '';
            $activity['section_code'] = $section['topiccode'] ?? '';
            $activities[] = $activity;
        }
    }
    return $activities;
}

function course_activity_map(array $course): array {
    $map = [];
    foreach (course_activities($course) as $activity) {
        $map[$activity['idnumber']] = $activity;
    }
    return $map;
}

function course_find_activity(array $course, ?string $idnumber): ?array {
    if (!$idnumber) {
        return null;
    }
    $map = course_activity_map($course);
    return $map[$idnumber] ?? null;
}

function course_first_activity(array $course): ?array {
    $activities = course_activities($course);
    return $activities[0] ?? null;
}

function course_section_mastery_activity(array $section): ?array {
    foreach (($section['activities'] ?? []) as $activity) {
        if (($activity['type'] ?? '') === 'quiz' && ($activity['strategy'] ?? '') === 'mastery_check') {
            return $activity;
        }
    }
    return null;
}

function course_section_learning_activities(array $section): array {
    return array_values(array_filter(
        $section['activities'] ?? [],
        static fn(array $activity): bool => ($activity['type'] ?? '') === 'page'
    ));
}

function course_section_completed(array $section, array $progress): bool {
    $mastery = course_section_mastery_activity($section);
    if ($mastery) {
        return in_array((string)$mastery['idnumber'], $progress['completed'] ?? [], true);
    }

    $pages = course_section_learning_activities($section);
    foreach ($pages as $page) {
        if (!in_array((string)$page['idnumber'], $progress['completed'] ?? [], true)) {
            return false;
        }
    }
    return $pages !== [];
}

function course_recommended_section(array $course, array $progress): ?array {
    foreach (course_sections($course) as $section) {
        if (!course_section_completed($section, $progress)) {
            return $section;
        }
    }
    $sections = course_sections($course);
    return $sections[0] ?? null;
}

function course_topic_learning_plan(array $section, array $state, array $progress): array {
    $pages = course_section_learning_activities($section);
    $byStrategy = [];
    foreach ($pages as $activity) {
        $byStrategy[$activity['strategy'] ?? 'unknown'][] = $activity;
    }

    $profile = function_exists('adaptive_profile_label') ? adaptive_profile_label($state) : 'intermediate';
    $risk = function_exists('adaptive_risk_label') ? adaptive_risk_label($state) : 'medium';
    $performance = (float)($state['performance'] ?? 0.0);
    $knowledge = (float)($state['knowledge'] ?? 0.0);

    $mode = 'application';

    if ($risk === 'high' || $profile === 'beginner' || $performance < 0.45) {
        $mode = 'support';
    } elseif ($risk === 'low' && $profile === 'advanced' && $knowledge >= 0.72) {
        $mode = 'extension';
    }

    $sessionModel = course_topic_session_segments($section, $mode, $byStrategy);
    $activities = [];
    foreach ($sessionModel['segments'] as $segment) {
        foreach (($segment['activities'] ?? []) as $activity) {
            $activities[] = $activity;
        }
    }

    $deferredActivities = [];
    foreach ($pages as $activity) {
        if (!in_array((string)($activity['idnumber'] ?? ''), $sessionModel['used_ids'], true)) {
            $deferredActivities[] = $activity;
        }
    }

    $modeBlueprint = $sessionModel['mode_blueprint'];
    $focus = $sessionModel['focus'];

    return [
        'mode' => $mode,
        'title' => $modeBlueprint['title'] ?? 'Topic Session',
        'message' => $modeBlueprint['message'] ?? 'Adaptive topic session selected for the current learner state.',
        'teaching_intent' => $modeBlueprint['teaching_intent'] ?? '',
        'driving_question' => $focus['driving_question'] ?? '',
        'success_criteria' => $focus['success_criteria'] ?? [],
        'reflection_prompt' => $focus['reflection_prompt'] ?? '',
        'segments' => $sessionModel['segments'],
        'activities' => $activities,
        'deferred_activities' => $deferredActivities,
        'mastery' => course_section_mastery_activity($section),
    ];
}

function course_add_material(string $sectionCode, array $activity): void {
    $store = runtime_read('custom_materials', ['materials' => []]);
    $store['materials'][] = [
        'section' => $sectionCode,
        'activity' => $activity,
    ];
    runtime_write('custom_materials', $store);
}

function course_question_bank(array $course): array {
    $questions = [];
    foreach (course_activities($course) as $activity) {
        if (($activity['type'] ?? '') !== 'quiz') {
            continue;
        }
        foreach (($activity['questions'] ?? []) as $question) {
            $questions[] = [
                'activity' => $activity['name'],
                'section' => $activity['section_name'] ?? '',
                'idnumber' => $question['idnumber'] ?? '',
                'name' => $question['name'] ?? '',
                'qtype' => $question['qtype'] ?? '',
                'questiontext' => strip_tags((string)($question['questiontext'] ?? '')),
            ];
        }
    }
    return $questions;
}
