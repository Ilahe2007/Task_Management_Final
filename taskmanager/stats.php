<?php
// Statistics page. The numbers come from StatsRepository (SQL aggregates),
// PHP prints them as JSON and charts.js only draws them.
// TODO: the months chart is always the last 6 months, it should follow the date filter too

require __DIR__ . '/includes/bootstrap.php';

$filter = TaskFilter::fromArray($_GET, ['archived' => 'all', 'field' => 'created']);
$stats = new StatsRepository($filter);

$summary = $stats->summary();
$byStatus = $stats->byStatus();
$byPriority = $stats->byPriority();
$byCategory = $stats->byCategory();
$topTags = $stats->topTags();
$monthly = $stats->monthly(6);
$categories = Category::all();

$chartData = [
    'status' => $byStatus,
    'priority' => $byPriority,
    'category' => $byCategory,
    'tags' => $topTags,
    'monthly' => $monthly,
];

$pageTitle = 'Statistics';
$activePage = 'stats';
$extraScripts = '<script src="js/vendor/chart.umd.min.js"></script><script src="js/charts.js"></script>';
require __DIR__ . '/includes/header.php';

$totalForShare = max(1, $summary['total']);
?>

<header class="page-header">
    <div>
        <p class="eyebrow">Reports</p>
        <h1>Statistics</h1>
        <p class="lede">Every figure below follows the filters. Archived tasks are counted unless you hide them.</p>
    </div>
    <div class="header-actions">
        <a class="button ghost" href="<?= e(urlWith($filter->toArray(), [], 'print.php')) ?>"><?= icon('print') ?> Printable summary</a>
    </div>
</header>

<form class="panel stats-filters" method="get" action="stats.php">
    <label>
        <span>Date</span>
        <select name="field">
            <option value="created" <?= $filter->dateField === 'created' ? 'selected' : '' ?>>Created</option>
            <option value="deadline" <?= $filter->dateField === 'deadline' ? 'selected' : '' ?>>Due date</option>
            <option value="completed" <?= $filter->dateField === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
    </label>
    <label><span>From</span><input type="date" name="from" value="<?= e($filter->from) ?>"></label>
    <label><span>To</span><input type="date" name="to" value="<?= e($filter->to) ?>"></label>
    <label>
        <span>Category</span>
        <select name="category">
            <option value="">All</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c->id ?>" <?= $filter->category === $c->id ? 'selected' : '' ?>><?= e($c->name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Status</span>
        <select name="status">
            <option value="">All</option>
            <?php foreach (Status::all() as $s): ?>
                <option value="<?= e($s->id) ?>" <?= $filter->status === $s->id ? 'selected' : '' ?>><?= e($s->label()) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Priority</span>
        <select name="priority">
            <option value="">All</option>
            <?php foreach (Priority::all() as $p): ?>
                <option value="<?= e($p->id) ?>" <?= $filter->priority === $p->id ? 'selected' : '' ?>><?= e($p->label()) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Archive</span>
        <select name="archived">
            <option value="all" <?= $filter->archived === 'all' ? 'selected' : '' ?>>Include</option>
            <option value="0" <?= $filter->archived === '0' ? 'selected' : '' ?>>Hide</option>
            <option value="1" <?= $filter->archived === '1' ? 'selected' : '' ?>>Only archived</option>
        </select>
    </label>
    <div class="stats-filter-buttons">
        <button type="submit" class="button primary">Update</button>
        <a class="button ghost" href="stats.php">Reset</a>
    </div>
</form>

<section class="kpis" aria-label="Key figures">
    <div class="kpi">
        <span class="kpi-label">Tasks</span>
        <span class="kpi-value"><?= $summary['total'] ?></span>
        <span class="kpi-note"><?= $summary['open'] ?> open, <?= $summary['cancelled'] ?> cancelled</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Completion rate</span>
        <span class="kpi-value"><?= $summary['completionRate'] ?><small>%</small></span>
        <span class="meter" aria-hidden="true"><span style="width:<?= $summary['completionRate'] ?>%"></span></span>
        <span class="kpi-note">cancelled tasks not counted</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">On time</span>
        <span class="kpi-value"><?= $summary['onTimeRate'] === null ? '-' : $summary['onTimeRate'] . '<small>%</small>' ?></span>
        <span class="kpi-note">of completed tasks with a due date</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Average time to finish</span>
        <span class="kpi-value"><?= $summary['avgDays'] ?><small> days</small></span>
        <span class="kpi-note"><?= $summary['completedThisMonth'] ?> completed this month</span>
    </div>
    <div class="kpi <?= $summary['overdue'] > 0 ? 'kpi-alert' : '' ?>">
        <span class="kpi-label">Overdue</span>
        <span class="kpi-value"><?= $summary['overdue'] ?></span>
        <span class="kpi-note"><?= $summary['dueWeek'] ?> due in the next 7 days</span>
    </div>
</section>

<script type="application/json" id="chart-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<div class="chart-grid">
    <section class="panel chart-panel">
        <div class="panel-head"><h2>Tasks by status</h2></div>
        <div class="chart-box chart-box-doughnut">
            <canvas id="chart-status" role="img" aria-label="Doughnut chart of tasks by status"></canvas>
            <div class="doughnut-center"><strong><?= $summary['total'] ?></strong><span>tasks</span></div>
        </div>
        <details class="chart-table">
            <summary>Show as table</summary>
            <table>
                <thead><tr><th scope="col">Status</th><th scope="col">Tasks</th><th scope="col">Share</th></tr></thead>
                <tbody>
                <?php foreach ($byStatus as $row): ?>
                    <tr><th scope="row"><?= statusBadge($row['label']) ?></th><td><?= $row['total'] ?></td><td><?= round($row['total'] * 100 / $totalForShare) ?>%</td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </section>

    <section class="panel chart-panel">
        <div class="panel-head"><h2>Tasks by priority</h2></div>
        <div class="chart-box"><canvas id="chart-priority" role="img" aria-label="Bar chart of tasks by priority"></canvas></div>
        <details class="chart-table">
            <summary>Show as table</summary>
            <table>
                <thead><tr><th scope="col">Priority</th><th scope="col">Tasks</th><th scope="col">Still open</th></tr></thead>
                <tbody>
                <?php foreach ($byPriority as $row): ?>
                    <tr><th scope="row"><?= priorityBadge($row['label']) ?></th><td><?= $row['total'] ?></td><td><?= $row['open'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </section>

    <section class="panel chart-panel chart-wide">
        <div class="panel-head">
            <h2>Monthly productivity</h2>
            <span class="muted small">last 6 months</span>
        </div>
        <div class="chart-box"><canvas id="chart-monthly" role="img" aria-label="Line chart of tasks created and completed per month"></canvas></div>
        <details class="chart-table">
            <summary>Show as table</summary>
            <table>
                <thead><tr><th scope="col">Month</th><th scope="col">Created</th><th scope="col">Completed</th></tr></thead>
                <tbody>
                <?php foreach ($monthly as $row): ?>
                    <tr><th scope="row"><?= e($row['label']) ?></th><td><?= $row['created'] ?></td><td><?= $row['completed'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </section>

    <section class="panel chart-panel">
        <div class="panel-head"><h2>Tasks by category</h2></div>
        <div class="chart-box"><canvas id="chart-category" role="img" aria-label="Bar chart of tasks by category"></canvas></div>
        <details class="chart-table">
            <summary>Show as table</summary>
            <table>
                <thead><tr><th scope="col">Category</th><th scope="col">Tasks</th><th scope="col">Completed</th></tr></thead>
                <tbody>
                <?php foreach ($byCategory as $row): ?>
                    <tr><th scope="row"><?= e($row['label']) ?></th><td><?= $row['total'] ?></td><td><?= $row['completed'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
        <p class="hint">A task in two categories counts in both.</p>
    </section>

    <section class="panel chart-panel">
        <div class="panel-head"><h2>Completion progress by category</h2></div>
        <ul class="progress-list">
            <?php foreach ($byCategory as $row): ?>
                <li>
                    <div class="progress-list-head">
                        <span><span class="swatch" style="background:<?= e($row['color']) ?>" aria-hidden="true"></span><?= e($row['label']) ?></span>
                        <span class="muted small"><?= $row['completed'] ?>/<?= $row['total'] ?> done</span>
                    </div>
                    <div class="progress-row">
                        <div class="progress" role="progressbar" aria-valuenow="<?= $row['progress'] ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Average progress in <?= e($row['label']) ?>">
                            <span style="width:<?= $row['progress'] ?>%; background:<?= e($row['color']) ?>"></span>
                        </div>
                        <span class="progress-value"><?= $row['progress'] ?>%</span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="hint">Average progress of the tasks in each category, cancelled tasks left out.</p>
    </section>

    <section class="panel chart-panel">
        <div class="panel-head"><h2>Most used tags</h2></div>
        <?php if ($topTags === []): ?>
            <p class="muted">No tags in this selection.</p>
        <?php else: ?>
            <div class="chart-box"><canvas id="chart-tags" role="img" aria-label="Bar chart of the most used tags"></canvas></div>
            <details class="chart-table">
                <summary>Show as table</summary>
                <table>
                    <thead><tr><th scope="col">Tag</th><th scope="col">Tasks</th></tr></thead>
                    <tbody>
                    <?php foreach ($topTags as $row): ?>
                        <tr><th scope="row">#<?= e($row['label']) ?></th><td><?= (int) $row['total'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
