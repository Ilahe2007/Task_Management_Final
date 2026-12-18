<?php
// printable version (or save as PDF from the browser)

require __DIR__ . '/includes/bootstrap.php';

$filter = TaskFilter::fromArray($_GET + ['sort' => 'status']);

$tasks = (new TaskRepository())->search($filter, false);
$stats = new StatsRepository($filter);
$summary = $stats->summary();
$byStatus = $stats->byStatus();
$byPriority = $stats->byPriority();
$byCategory = $stats->byCategory();

$described = [];
if ($filter->search !== '') $described[] = 'search "' . $filter->search . '"';
if ($filter->status !== '') $described[] = 'status ' . $filter->status;
if ($filter->priority !== '') $described[] = 'priority ' . $filter->priority;
if ($filter->category > 0 && ($c = Category::find($filter->category))) $described[] = 'category ' . $c->name;
if ($filter->tag > 0 && ($t = Tag::find($filter->tag))) $described[] = 'tag #' . $t->name;
if ($filter->due !== '') $described[] = strtolower(TaskFilter::DUE_OPTIONS[$filter->due]);
if ($filter->from !== '') $described[] = 'from ' . $filter->from;
if ($filter->to !== '') $described[] = 'to ' . $filter->to;
if ($filter->archived === '1') $described[] = 'archived only';
if ($filter->archived === 'all') $described[] = 'archive included';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task summary <?= e(date('Y-m-d')) ?></title>
    <link rel="stylesheet" href="css/print.css">
</head>
<body>
<div class="toolbar">
    <a href="index.php">Back to the dashboard</a>
    <button type="button" onclick="window.print()">Print or save as PDF</button>
</div>

<header>
    <h1>Task summary</h1>
    <p>Generated <?= e(date('l, F j, Y \a\t H:i')) ?>. Filters: <?= $described ? e(implode(', ', $described)) : 'none (active tasks)' ?>.</p>
</header>

<section class="figures">
    <div><span><?= $summary['total'] ?></span>tasks</div>
    <div><span><?= $summary['open'] ?></span>open</div>
    <div><span><?= $summary['completionRate'] ?>%</span>completion rate</div>
    <div><span><?= $summary['overdue'] ?></span>overdue</div>
    <div><span><?= $summary['dueWeek'] ?></span>due in 7 days</div>
</section>

<section class="counts">
    <table>
        <caption>By status</caption>
        <?php foreach ($byStatus as $row): ?>
            <tr><th scope="row"><?= e(ucfirst($row['label'])) ?></th><td><?= $row['total'] ?></td></tr>
        <?php endforeach; ?>
    </table>
    <table>
        <caption>By priority</caption>
        <?php foreach ($byPriority as $row): ?>
            <tr><th scope="row"><?= e(ucfirst($row['label'])) ?></th><td><?= $row['total'] ?></td></tr>
        <?php endforeach; ?>
    </table>
    <table>
        <caption>By category</caption>
        <?php foreach ($byCategory as $row): ?>
            <tr><th scope="row"><?= e($row['label']) ?></th><td><?= $row['total'] ?></td></tr>
        <?php endforeach; ?>
    </table>
</section>

<table class="tasks">
    <caption>Tasks (<?= count($tasks) ?>)</caption>
    <thead>
        <tr><th>Task</th><th>Category</th><th>Priority</th><th>Status</th><th>Progress</th><th>Due</th></tr>
    </thead>
    <tbody>
    <?php foreach ($tasks as $task): ?>
        <tr class="<?= $task->isOverdue() ? 'late' : '' ?>">
            <td>
                <strong><?= e($task->name) ?></strong>
                <?php if ($task->tagNames): ?><br><small>#<?= e(implode(' #', $task->tagNames)) ?></small><?php endif; ?>
            </td>
            <td><?= e(implode(', ', array_column($task->categories, 'name'))) ?></td>
            <td><?= e($task->priorityObject()->label()) ?></td>
            <td><?= e($task->statusObject()->label()) ?></td>
            <td><?= $task->progress ?>%</td>
            <td><?= e($task->deadline ? formatDate($task->deadline) : '-') ?><?= $task->isOverdue() ? ' (late)' : '' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
