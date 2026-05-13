import csv
import sys
from pathlib import Path

import matplotlib.pyplot as plt


def read_csv(path: Path):
    if not path.is_file():
        return []
    with path.open("r", encoding="utf-8", newline="") as handle:
        return list(csv.DictReader(handle))


def bar_chart(labels, values, title, output: Path):
    if not labels:
        return
    plt.figure(figsize=(10, 5))
    plt.bar(labels, values, color="#2f6fb2")
    plt.title(title)
    plt.xticks(rotation=20, ha="right")
    plt.tight_layout()
    output.parent.mkdir(parents=True, exist_ok=True)
    plt.savefig(output, dpi=160)
    plt.close()


def line_chart(labels, values, title, output: Path):
    if not labels:
        return
    plt.figure(figsize=(10, 5))
    plt.plot(labels, values, marker="o", color="#228b68")
    plt.title(title)
    plt.xticks(rotation=25, ha="right")
    plt.tight_layout()
    output.parent.mkdir(parents=True, exist_ok=True)
    plt.savefig(output, dpi=160)
    plt.close()


def make_charts(experiment_dir: Path, root_chart_dir: Path):
    charts_dir = experiment_dir / "charts"
    charts_dir.mkdir(parents=True, exist_ok=True)
    root_chart_dir.mkdir(parents=True, exist_ok=True)

    baseline = read_csv(experiment_dir / "baseline_comparison.csv")
    distribution = read_csv(experiment_dir / "strategy_distribution.csv")
    state_log = read_csv(experiment_dir / "state_log.csv")

    labels = [row["policy"] for row in baseline]
    cumulative = [float(row.get("cumulative_reward", 0) or 0) for row in baseline]
    avg_reward = [float(row.get("average_reward", 0) or 0) for row in baseline]
    learning_gain = [float(row.get("learning_gain", 0) or 0) for row in baseline]
    error_reduction = [float(row.get("error_reduction", 0) or 0) for row in baseline]

    bar_chart(labels, cumulative, "Cumulative Reward by Policy", charts_dir / "cumulative_reward.png")
    bar_chart(labels, avg_reward, "Average Reward by Policy", charts_dir / "average_reward_by_policy.png")
    bar_chart(labels, learning_gain, "Learning Gain by Policy", charts_dir / "learning_gain.png")
    bar_chart(labels, error_reduction, "Error Reduction by Policy", charts_dir / "error_reduction.png")

    strategy_labels = [row["strategy_code"] for row in distribution]
    strategy_share = [float(row.get("share", 0) or 0) for row in distribution]
    bar_chart(strategy_labels, strategy_share, "Strategy Distribution", charts_dir / "strategy_distribution.png")

    engagement_by_step = {}
    for row in state_log:
        step = row.get("step", "")
        engagement_by_step.setdefault(step, []).append(float(row.get("engagement", 0) or 0))

    engagement_labels = sorted(engagement_by_step.keys(), key=lambda value: int(value))
    engagement_values = [
        sum(engagement_by_step[label]) / max(1, len(engagement_by_step[label]))
        for label in engagement_labels
    ]
    line_chart(engagement_labels, engagement_values, "Engagement Curve", charts_dir / "engagement_curve.png")

    for chart_name in [
        "cumulative_reward.png",
        "average_reward_by_policy.png",
        "learning_gain.png",
        "error_reduction.png",
        "strategy_distribution.png",
        "engagement_curve.png",
    ]:
        source = charts_dir / chart_name
        if source.is_file():
            (root_chart_dir / chart_name).write_bytes(source.read_bytes())


if __name__ == "__main__":
    if len(sys.argv) != 3:
        raise SystemExit("usage: generate_charts.py <experiment_dir> <root_chart_dir>")
    make_charts(Path(sys.argv[1]), Path(sys.argv[2]))

