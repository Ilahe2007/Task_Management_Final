<?php
// CSV export of the tasks matching the current filters.

require __DIR__ . '/includes/bootstrap.php';

$filter = TaskFilter::fromArray($_GET);
$tasks = (new TaskRepository())->search($filter, false);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tasks-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, otherwise Excel shows the accents wrong (ə, ö...)
fputcsv($out, ['ID', 'Title', 'Description', 'Categories', 'Tags', 'Priority', 'Status', 'Progress (%)',
               'Difficulty', 'Due date', 'Created', 'Last updated', 'Completed', 'Archived']);

foreach ($tasks as $task) {
    fputcsv($out, [
        $task->id,
        $task->name,
        $task->description,
        implode(', ', array_column($task->categories, 'name')),
        $task->tagString(),
        $task->priorityObject()->label(),
        $task->statusObject()->label(),
        $task->progress,
        $task->difficultyObject()->label,
        $task->deadline ?? '',
        $task->dateMade,
        $task->updatedAt,
        $task->completedAt ?? '',
        $task->archived ? 'yes' : 'no',
    ]);
}
fclose($out);
