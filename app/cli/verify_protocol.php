<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$required = [
    'reports/test_plan.md',
    'reports/test_cases.md',
    'reports/test_cases.csv',
    'reports/rtm.csv',
    'reports/test_report.md',
    'reports/experiment_protocol.md',
    'reports/experiment_summary.md',
    'reports/hypothesis_results.md',
    'reports/novelty_evidence.md',
    'reports/practical_value_evidence.md',
    'exports/state_log.csv',
    'exports/interaction_log.csv',
    'exports/strategy_choices.csv',
    'exports/trajectory_log.csv',
    'exports/reward_log.csv',
    'exports/policy_updates.csv',
    'exports/baseline_comparison.csv',
    'exports/error_reduction.csv',
    'exports/explanations.csv',
    'exports/explainability_audit.csv',
    'exports/behavior_patterns.csv',
    'exports/content_catalog.csv',
    'exports/student_profiles.csv',
    'exports/teacher_dashboard_checklist.csv',
    'exports/oatutor_policy.csv',
    'exports/oatutor_assignments.csv',
    'exports/oatutor_orchestration.csv',
    'exports/oatutor_interaction_feed.csv',
    'exports/metrics_summary.csv',
    'exports/q_table.json',
    'exports/charts/cumulative_reward.png',
    'exports/charts/learning_gain.png',
    'exports/charts/error_reduction.png',
    'exports/charts/strategy_distribution.png',
    'exports/charts/engagement_curve.png',
    'data/datasets/processed/students.csv',
    'data/datasets/processed/interactions.csv',
    'data/datasets/processed/items.csv',
    'data/datasets/processed/skills.csv',
    'data/datasets/processed/dataset_profile_summary.csv',
];

$missing = [];
foreach ($required as $relative) {
    $path = project_path($relative);
    if (!is_file($path)) {
        $missing[] = $relative;
        echo "MISSING {$relative}\n";
    } else {
        echo "OK {$relative}\n";
    }
}

$baseline = csv_read_assoc(project_path('exports/baseline_comparison.csv'));
$byPolicy = [];
foreach ($baseline as $row) {
    $byPolicy[$row['policy'] ?? ''] = $row;
}
$checks = [
    'rl_reward_gt_random' => ((float)($byPolicy['q_learning']['average_reward'] ?? -1) > (float)($byPolicy['random']['average_reward'] ?? 999)),
    'rl_reward_gt_fixed' => ((float)($byPolicy['q_learning']['average_reward'] ?? -1) > (float)($byPolicy['fixed']['average_reward'] ?? 999)),
    'rl_error_reduction_gt_random' => ((float)($byPolicy['q_learning']['error_reduction'] ?? -1) > (float)($byPolicy['random']['error_reduction'] ?? 999)),
    'rl_learning_gain_gt_fixed' => ((float)($byPolicy['q_learning']['learning_gain'] ?? -1) > (float)($byPolicy['fixed']['learning_gain'] ?? 999)),
];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}

if ($missing !== [] || in_array(false, $checks, true)) {
    exit(1);
}

echo "Protocol verification passed.\n";
