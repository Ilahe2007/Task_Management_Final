<?php
// Small actions on one task: change status, archive, restore, duplicate, delete.
// POST only + CSRF token. When the board calls it with AJAX it answers in JSON.

require __DIR__ . '/includes/bootstrap.php';
requirePost();

$repo = new TaskRepository();
$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$back = safeBack();

switch ($action) {
    case 'status':
        [$error, $task] = $repo->updateStatus($id, (string) ($_POST['status'] ?? ''));
        if (isAjax()) {
            if ($error !== null) {
                jsonResponse(['ok' => false, 'message' => $error], 422);
            }
            $counts = $repo->countByStatus(TaskFilter::fromArray([]));
            jsonResponse([
                'ok' => true,
                'message' => '"' . $task->name . '" is now ' . $task->status . '.',
                'task' => ['id' => $task->id, 'status' => $task->status, 'progress' => $task->progress],
                'counts' => $counts,
            ]);
        }
        $error === null
            ? flash('success', '"' . $task->name . '" is now ' . $task->status . '.')
            : flash('error', $error);
        break;

    case 'archive':
    case 'restore':
        $error = $repo->setArchived($id, $action === 'archive');
        $error === null
            ? flash('success', $action === 'archive' ? 'Task moved to the archive.' : 'Task restored to the dashboard.')
            : flash('error', $error);
        break;

    case 'archive_old':
        $count = $repo->archiveOld(30);
        flash('success', $count > 0
            ? plural($count, 'finished task') . ' moved to the archive.'
            : 'Nothing to tidy: no task was finished more than 30 days ago.');
        break;

    case 'duplicate':
        $newId = $repo->duplicate($id);
        if ($newId === null) {
            flash('error', 'That task no longer exists.');
            break;
        }
        flash('success', 'Task duplicated. You can edit the copy now.');
        redirect('task_form.php?id=' . $newId);

    case 'delete':
        $task = $repo->find($id);
        if ($task) {
            $repo->delete($id);
            flash('success', '"' . $task->name . '" was deleted.');
        }
        // if we came from the edit page of the task we just deleted, that page doesn't exist anymore
        if (str_starts_with($back, 'task_form.php')) {
            $back = 'index.php';
        }
        break;

    default:
        flash('error', 'Unknown action.');
}

redirect($back);
