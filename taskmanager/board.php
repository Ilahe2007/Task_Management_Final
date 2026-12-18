<?php
// Kanban board: one column per status. Cards are dragged with jQuery UI,
// board.js sends the move to task_action.php and PHP decides if it's allowed.

require __DIR__ . '/includes/bootstrap.php';

$category = max(0, (int) ($_GET['category'] ?? ($_SESSION['board_category'] ?? 0)));
$_SESSION['board_category'] = $category;

$repo = new TaskRepository();
$columns = $repo->board($category);
$categories = Category::all();

$pageTitle = 'Board';
$activePage = 'board';
$useJqueryUi = true;
$extraScripts = '<script src="js/board.js"></script>';
require __DIR__ . '/includes/header.php';
$backUrl = 'board.php';
?>

<header class="page-header">
    <div>
        <p class="eyebrow">Drag a card to change its status</p>
        <h1>Board</h1>
    </div>
    <form method="get" class="header-actions">
        <label>
            <span class="visually-hidden">Show category</span>
            <select name="category" data-autosubmit>
                <option value="0">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c->id ?>" <?= $category === $c->id ? 'selected' : '' ?>><?= e($c->name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit" class="button">Show</button></noscript>
    </form>
</header>

<div class="board" data-csrf="<?= e(csrfToken()) ?>">
    <?php foreach (Status::all() as $status): ?>
        <section class="board-column status-<?= e($status->slug()) ?>" aria-labelledby="col-<?= e($status->slug()) ?>">
            <header class="column-head">
                <h2 id="col-<?= e($status->slug()) ?>"><span class="dot" aria-hidden="true"></span><?= e($status->label()) ?></h2>
                <span class="count" data-count="<?= e($status->id) ?>"><?= count($columns[$status->id]) ?></span>
            </header>
            <ul class="card-list" data-status="<?= e($status->id) ?>">
                <?php foreach ($columns[$status->id] as $task): ?>
                    <li class="card <?= $task->isOverdue() ? 'is-overdue' : '' ?>" data-id="<?= $task->id ?>">
                        <div class="card-top">
                            <?= priorityBadge($task->priority) ?>
                            <span class="grip" aria-hidden="true"><?= icon('grip') ?></span>
                        </div>
                        <a class="card-title" href="task_form.php?id=<?= $task->id ?>"><?= e($task->name) ?></a>
                        <div class="chips"><?= categoryChips($task->categories) ?></div>
                        <?php if ($task->tagNames): ?><div class="tags"><?= tagChips($task->tagNames) ?></div><?php endif; ?>
                        <div class="card-progress"><?= progressBar($task->progress, $task->status) ?></div>
                        <div class="card-foot">
                            <span class="due <?= $task->dueClass() ?>"><?= icon('calendar', 'icon icon-sm') ?><?= e($task->dueText()) ?></span>
                            <form method="post" action="task_action.php" class="card-move">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= $task->id ?>">
                                <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                <label>
                                    <span class="visually-hidden">Move <?= e($task->name) ?> to</span>
                                    <select name="status" data-autosubmit>
                                        <?php foreach (Status::all() as $s): ?>
                                            <option value="<?= e($s->id) ?>" <?= $s->id === $task->status ? 'selected' : '' ?>><?= e($s->label()) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="column-empty" <?= $columns[$status->id] ? 'hidden' : '' ?>>No tasks here</p>
        </section>
    <?php endforeach; ?>
</div>

<div class="toast" role="status" aria-live="polite" hidden></div>

<?php require __DIR__ . '/includes/footer.php'; ?>
