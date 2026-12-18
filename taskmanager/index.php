<?php
require __DIR__ . '/includes/bootstrap.php';

// the filters are kept in the session so you dont lose them when you come back from a task
// TODO maybe a "reset filters" link would be nice here
if (isset($_GET['reset'])) {
    unset($_SESSION['filters']);
    redirect('index.php');
}
$input = $_GET;
if ($input === [] && !empty($_SESSION['filters'])) {
    $input = $_SESSION['filters'];
}

$filter = TaskFilter::fromArray($input);
$isArchive = $filter->archived === '1';
if (!$isArchive) {
    $_SESSION['filters'] = $filter->toArray();
}

$repo = new TaskRepository();
$total = $repo->count($filter);
$pages = max(1, (int) ceil($total / TaskFilter::PER_PAGE));
if ($filter->page > $pages) {
    $filter->page = $pages;
}
$tasks = $repo->search($filter);
$statusCounts = $repo->countByStatus($filter);
$archivedCount = $repo->archivedCount();

$categories = Category::all();
$tags = Tag::allWithCounts();
$filterValues = $filter->toArray();

if (!$isArchive) {
    $summary = (new StatsRepository(TaskFilter::fromArray(['archived' => 'all'])))->summary();
    $alerts = $repo->dueAlerts();
    $showAlert = ($alerts['overdue'] + $alerts['today']) > 0 && ($_SESSION['alerts_dismissed'] ?? '') !== date('Y-m-d');
    $overdueList = $repo->dueList('overdue');
    $upcomingList = $repo->dueList('upcoming');
}

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$advancedOpen = $filter->priority !== '' || $filter->tag > 0 || $filter->due !== '' || $filter->from !== '' || $filter->to !== '';
$backUrl = 'index.php' . ($filter->toArray(true) ? '?' . http_build_query($filter->toArray(true)) : '');

$pageTitle = $isArchive ? 'Archive' : 'Dashboard';
$activePage = $isArchive ? 'archive' : 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<header class="page-header">
    <div>
        <?php if ($isArchive): ?>
            <p class="eyebrow">Finished and put away</p>
            <h1>Archive</h1>
            <p class="lede">Completed and cancelled tasks you archived. Restore one to work on it again.</p>
        <?php else: ?>
            <p class="eyebrow"><?= e(date('l, F j')) ?></p>
            <h1><?= e($greeting) ?></h1>
            <p class="lede">
                You have <strong><?= plural($summary['open'], 'open task') ?></strong><?php if ($summary['dueWeek'] > 0): ?>, <?= $summary['dueWeek'] ?> due this week<?php endif; ?>.
            </p>
        <?php endif; ?>
    </div>
    <div class="header-actions">
        <a class="button ghost" href="<?= e(urlWith($filterValues, [], 'export.php')) ?>"><?= icon('download') ?> Export CSV</a>
        <a class="button ghost" href="<?= e(urlWith($filterValues, [], 'print.php')) ?>"><?= icon('print') ?> Print</a>
        <?php if ($isArchive): ?>
            <a class="button ghost" href="index.php?archived=0"><?= icon('dashboard') ?> Active tasks</a>
        <?php else: ?>
            <form method="post" action="task_action.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="archive_old">
                <button type="submit" class="button ghost" title="Archive tasks finished more than 30 days ago"><?= icon('archive') ?> Tidy up</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<?php if (!$isArchive && $showAlert): ?>
    <section class="alert-banner" aria-label="Reminders">
        <span class="alert-icon"><?= icon('bell') ?></span>
        <p>
            <?php
            $bits = [];
            if ($alerts['overdue'] > 0) {
                $bits[] = '<a href="index.php?due=overdue">' . plural($alerts['overdue'], 'task') . ' overdue</a>';
            }
            if ($alerts['today'] > 0) {
                $bits[] = '<a href="index.php?due=today">' . plural($alerts['today'], 'task') . ' due today</a>';
            }
            if ($alerts['tomorrow'] > 0) {
                $bits[] = plural($alerts['tomorrow'], 'task') . ' due tomorrow';
            }
            echo 'Heads up: ' . implode(', ', $bits) . '.';
            ?>
        </p>
        <form method="post" action="prefs.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="dismiss_alerts">
            <input type="hidden" name="back" value="<?= e($backUrl) ?>">
            <button type="submit" class="icon-button" aria-label="Hide reminders for today"><?= icon('close') ?></button>
        </form>
    </section>
<?php endif; ?>

<?php if (!$isArchive): ?>
    <section class="kpis" aria-label="Key figures">
        <a class="kpi" href="index.php?reset=1">
            <span class="kpi-label">Open tasks</span>
            <span class="kpi-value"><?= $summary['open'] ?></span>
            <span class="kpi-note">average progress <?= $summary['avgProgress'] ?>%</span>
        </a>
        <a class="kpi" href="stats.php">
            <span class="kpi-label">Completion rate</span>
            <span class="kpi-value"><?= $summary['completionRate'] ?><small>%</small></span>
            <span class="meter" aria-hidden="true"><span style="width:<?= $summary['completionRate'] ?>%"></span></span>
            <span class="kpi-note"><?= $summary['completed'] ?> of <?= $summary['total'] - $summary['cancelled'] ?> tasks done</span>
        </a>
        <a class="kpi <?= $summary['overdue'] > 0 ? 'kpi-alert' : '' ?>" href="index.php?due=overdue">
            <span class="kpi-label">Overdue</span>
            <span class="kpi-value"><?= $summary['overdue'] ?></span>
            <span class="kpi-note"><?= $summary['overdue'] > 0 ? 'need attention' : 'nothing late' ?></span>
        </a>
        <a class="kpi" href="index.php?due=week">
            <span class="kpi-label">Due in 7 days</span>
            <span class="kpi-value"><?= $summary['dueWeek'] ?></span>
            <span class="kpi-note"><?= $summary['completedThisMonth'] ?> completed this month</span>
        </a>
    </section>
<?php endif; ?>

<div class="dashboard-grid <?= $isArchive ? 'is-full' : '' ?>">
    <section class="panel tasks-panel" aria-labelledby="tasks-title">
        <div class="panel-head">
            <h2 id="tasks-title"><?= $isArchive ? 'Archived tasks' : 'Tasks' ?></h2>
            <span class="muted"><?= plural($total, 'task') ?></span>
        </div>

        <nav class="status-tabs" aria-label="Filter by status">
            <?php $allCount = array_sum($statusCounts); ?>
            <a href="<?= e(urlWith($filterValues, ['status' => '', 'page' => ''])) ?>" <?= $filter->status === '' ? 'aria-current="true"' : '' ?>>
                All <span class="count"><?= $allCount ?></span>
            </a>
            <?php foreach (Status::all() as $status): ?>
                <a class="tab-<?= e($status->slug()) ?>" href="<?= e(urlWith($filterValues, ['status' => $status->id, 'page' => ''])) ?>"
                   <?= $filter->status === $status->id ? 'aria-current="true"' : '' ?>>
                    <span class="dot" aria-hidden="true"></span><?= e($status->label()) ?>
                    <span class="count"><?= $statusCounts[$status->id] ?? 0 ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="filters" method="get" action="index.php" role="search">
            <?php if ($filter->status !== ''): ?><input type="hidden" name="status" value="<?= e($filter->status) ?>"><?php endif; ?>
            <?php if ($isArchive): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
            <?php if ($filter->sort !== 'due'): ?><input type="hidden" name="sort" value="<?= e($filter->sort) ?>"><?php endif; ?>
            <?php if ($filter->dir !== 'asc'): ?><input type="hidden" name="dir" value="<?= e($filter->dir) ?>"><?php endif; ?>

            <div class="filter-row">
                <label class="search-field">
                    <span class="visually-hidden">Search tasks</span>
                    <?= icon('search') ?>
                    <input type="search" name="q" value="<?= e($filter->search) ?>" placeholder="Search title, description or tag" data-shortcut="/">
                </label>
                <label>
                    <span class="visually-hidden">Category</span>
                    <select name="category" data-autosubmit>
                        <option value="">All categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c->id ?>" <?= $filter->category === $c->id ? 'selected' : '' ?>><?= e($c->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="button">Apply</button>
                <?php if ($filter->hasFilters()): ?>
                    <a class="button ghost" href="<?= $isArchive ? 'index.php?archived=1' : 'index.php?reset=1' ?>">Clear</a>
                <?php endif; ?>
            </div>

            <details class="more-filters" <?= $advancedOpen ? 'open' : '' ?>>
                <summary><?= icon('filter') ?> More filters</summary>
                <div class="filter-grid">
                    <label>
                        <span>Priority</span>
                        <select name="priority" data-autosubmit>
                            <option value="">Any priority</option>
                            <?php foreach (Priority::all() as $p): ?>
                                <option value="<?= e($p->id) ?>" <?= $filter->priority === $p->id ? 'selected' : '' ?>><?= e($p->label()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span>Tag</span>
                        <select name="tag" data-autosubmit>
                            <option value="">Any tag</option>
                            <?php foreach ($tags as $t): ?>
                                <option value="<?= $t->id ?>" <?= $filter->tag === $t->id ? 'selected' : '' ?>>#<?= e($t->name) ?> (<?= $t->taskCount ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span>Due</span>
                        <select name="due" data-autosubmit>
                            <option value="">Any time</option>
                            <?php foreach (TaskFilter::DUE_OPTIONS as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $filter->due === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span>Date</span>
                        <select name="field">
                            <option value="deadline" <?= $filter->dateField === 'deadline' ? 'selected' : '' ?>>Due date</option>
                            <option value="created" <?= $filter->dateField === 'created' ? 'selected' : '' ?>>Created</option>
                            <option value="completed" <?= $filter->dateField === 'completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </label>
                    <label>
                        <span>From</span>
                        <input type="date" name="from" value="<?= e($filter->from) ?>">
                    </label>
                    <label>
                        <span>To</span>
                        <input type="date" name="to" value="<?= e($filter->to) ?>">
                    </label>
                </div>
            </details>
        </form>

        <?php if ($tasks === []): ?>
            <div class="empty-state">
                <div class="empty-art" aria-hidden="true"><?= icon($isArchive ? 'archive' : 'check') ?></div>
                <h3><?= $filter->hasFilters() ? 'No task matches these filters' : ($isArchive ? 'The archive is empty' : 'No tasks yet') ?></h3>
                <p class="muted">
                    <?= $filter->hasFilters() ? 'Try removing a filter or searching for something else.'
                        : ($isArchive ? 'Archive completed or cancelled tasks to keep the dashboard tidy.' : 'Create your first task to get started.') ?>
                </p>
                <?php if (!$isArchive && !$filter->hasFilters()): ?>
                    <a class="button primary" href="task_form.php"><?= icon('plus') ?> New task</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="task-table">
                    <caption class="visually-hidden">Tasks, page <?= $filter->page ?> of <?= $pages ?>. Column headers sort the table.</caption>
                    <thead>
                        <tr>
                            <th scope="col"<?= ariaSort($filter, 'title') ?>><?= sortLink($filter, 'title', 'Task') ?></th>
                            <th scope="col">Category</th>
                            <th scope="col"<?= ariaSort($filter, 'priority') ?>><?= sortLink($filter, 'priority', 'Priority') ?></th>
                            <th scope="col"<?= ariaSort($filter, 'status') ?>><?= sortLink($filter, 'status', 'Status') ?></th>
                            <th scope="col"<?= ariaSort($filter, 'progress') ?>><?= sortLink($filter, 'progress', 'Progress') ?></th>
                            <th scope="col"<?= ariaSort($filter, 'due') ?>><?= sortLink($filter, 'due', 'Due') ?></th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <tr class="<?= $task->isOverdue() ? 'is-overdue' : '' ?> <?= $task->isClosed() ? 'is-closed' : '' ?>">
                            <td class="cell-task" data-label="Task">
                                <a class="task-title" href="task_form.php?id=<?= $task->id ?>"><?= e($task->name) ?></a>
                                <?php if ($task->description !== ''): ?>
                                    <p class="task-desc"><?= e(mb_strimwidth($task->description, 0, 90, '...')) ?></p>
                                <?php endif; ?>
                                <?php if ($task->tagNames): ?><div class="tags"><?= tagChips($task->tagNames) ?></div><?php endif; ?>
                            </td>
                            <td data-label="Category"><div class="chips"><?= categoryChips($task->categories, true) ?></div></td>
                            <td data-label="Priority"><?= priorityBadge($task->priority) ?></td>
                            <td data-label="Status">
                                <?php if ($task->archived): ?>
                                    <?= statusBadge($task->status) ?>
                                <?php else: ?>
                                    <form method="post" action="task_action.php" class="status-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?= $task->id ?>">
                                        <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                        <label class="status-select status-<?= e($task->statusObject()->slug()) ?>">
                                            <span class="visually-hidden">Status of <?= e($task->name) ?></span>
                                            <select name="status" data-autosubmit>
                                                <?php foreach (Status::all() as $status): ?>
                                                    <option value="<?= e($status->id) ?>" <?= $task->status === $status->id ? 'selected' : '' ?>><?= e($status->label()) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <noscript><button type="submit" class="button small">Save</button></noscript>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td data-label="Progress" class="cell-progress"><div class="progress-row"><?= progressBar($task->progress, $task->status) ?></div></td>
                            <td data-label="Due">
                                <span class="due <?= $task->dueClass() ?>">
                                    <?= icon($task->isOverdue() ? 'alert' : 'calendar', 'icon icon-sm') ?><?= e($task->dueText()) ?>
                                </span>
                            </td>
                            <td class="cell-actions">
                                <div class="row-actions">
                                    <a class="icon-button" href="task_form.php?id=<?= $task->id ?>" title="Edit">
                                        <?= icon('edit') ?><span class="visually-hidden">Edit <?= e($task->name) ?></span>
                                    </a>
                                    <form method="post" action="task_action.php">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= $task->id ?>">
                                        <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                        <?php if ($task->archived): ?>
                                            <button type="submit" name="action" value="restore" class="icon-button" title="Restore">
                                                <?= icon('restore') ?><span class="visually-hidden">Restore <?= e($task->name) ?></span>
                                            </button>
                                        <?php elseif ($task->isClosed()): ?>
                                            <button type="submit" name="action" value="archive" class="icon-button" title="Archive">
                                                <?= icon('archive') ?><span class="visually-hidden">Archive <?= e($task->name) ?></span>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="duplicate" class="icon-button" title="Duplicate">
                                                <?= icon('copy') ?><span class="visually-hidden">Duplicate <?= e($task->name) ?></span>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                    <form method="post" action="task_action.php" data-confirm="Delete &quot;<?= e($task->name) ?>&quot;? This cannot be undone.">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $task->id ?>">
                                        <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                                        <button type="submit" class="icon-button danger" title="Delete">
                                            <?= icon('trash') ?><span class="visually-hidden">Delete <?= e($task->name) ?></span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php if ($filter->page > 1): ?>
                        <a class="button ghost small" href="<?= e(urlWith($filterValues, ['page' => $filter->page - 1])) ?>">Previous</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="page-link" href="<?= e(urlWith($filterValues, ['page' => $i])) ?>" <?= $i === $filter->page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($filter->page < $pages): ?>
                        <a class="button ghost small" href="<?= e(urlWith($filterValues, ['page' => $filter->page + 1])) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if (!$isArchive): ?>
        <aside class="side-column">
            <section class="panel" aria-labelledby="overdue-title">
                <div class="panel-head">
                    <h2 id="overdue-title"><?= icon('alert', 'icon icon-title danger-text') ?> Overdue</h2>
                    <?php if ($summary['overdue'] > 0): ?><a class="small-link" href="index.php?due=overdue">See all</a><?php endif; ?>
                </div>
                <?php if ($overdueList === []): ?>
                    <p class="muted small">Nothing is late. Nice work.</p>
                <?php else: ?>
                    <ul class="mini-list">
                        <?php foreach ($overdueList as $t): ?>
                            <li>
                                <a href="task_form.php?id=<?= $t->id ?>"><?= e($t->name) ?></a>
                                <span class="due due-overdue"><?= e($t->dueText()) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="panel" aria-labelledby="upcoming-title">
                <div class="panel-head">
                    <h2 id="upcoming-title"><?= icon('clock', 'icon icon-title') ?> Next 7 days</h2>
                    <?php if ($summary['dueWeek'] > 0): ?><a class="small-link" href="index.php?due=week">See all</a><?php endif; ?>
                </div>
                <?php if ($upcomingList === []): ?>
                    <p class="muted small">No deadlines this week.</p>
                <?php else: ?>
                    <ul class="mini-list">
                        <?php foreach ($upcomingList as $t): ?>
                            <li>
                                <a href="task_form.php?id=<?= $t->id ?>"><?= e($t->name) ?></a>
                                <span class="due <?= $t->dueClass() ?>"><?= e($t->dueText()) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="panel" aria-labelledby="mix-title">
                <div class="panel-head"><h2 id="mix-title">Status mix</h2></div>
                <?php $mixTotal = max(1, array_sum($statusCounts)); ?>
                <div class="stack-bar" aria-hidden="true">
                    <?php foreach (Status::all() as $status): ?>
                        <?php if (($statusCounts[$status->id] ?? 0) > 0): ?>
                            <span class="status-<?= e($status->slug()) ?>" style="flex:<?= $statusCounts[$status->id] ?>"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <ul class="legend-list">
                    <?php foreach (Status::all() as $status): ?>
                        <li>
                            <span class="dot status-<?= e($status->slug()) ?>" aria-hidden="true"></span>
                            <?= e($status->label()) ?>
                            <strong><?= $statusCounts[$status->id] ?? 0 ?></strong>
                            <span class="muted"><?= round(($statusCounts[$status->id] ?? 0) * 100 / $mixTotal) ?>%</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </aside>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
