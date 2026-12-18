<?php
// Create (no id) or edit (?id=...) a task. The checks are in Task::validate().

require __DIR__ . '/includes/bootstrap.php';

$repo = new TaskRepository();
$id = (int) ($_GET['id'] ?? 0);
$task = $id > 0 ? $repo->find($id) : new Task();
if ($task === null) {
    flash('error', 'That task no longer exists.');
    redirect('index.php');
}
$isNew = $task->id === null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $task->fill($_POST);
    $errors = $task->validate();

    if ($errors === []) {
        if ($isNew) {
            $repo->create($task);
            flash('success', '"' . $task->name . '" was added.');
        } else {
            $repo->update($task);
            flash('success', 'Changes to "' . $task->name . '" were saved.');
        }
        redirect(($_POST['after'] ?? '') === 'another' ? 'task_form.php' : 'index.php');
    }
}

$categories = Category::all();
$tagNames = Tag::names();
$pageTitle = $isNew ? 'New task' : 'Edit task';
$activePage = '';
$useJqueryUi = true;
require __DIR__ . '/includes/header.php';

function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '';
}
?>

<header class="page-header">
    <div>
        <p class="eyebrow"><a href="index.php">Dashboard</a> / <?= $isNew ? 'New task' : 'Edit' ?></p>
        <h1><?= $isNew ? 'New task' : e($task->name) ?></h1>
        <?php if (!$isNew): ?>
            <p class="lede meta-line">
                <span><?= icon('calendar', 'icon icon-sm') ?> Created <?= e(formatDate($task->dateMade, 'M j, Y \a\t H:i')) ?></span>
                <span><?= icon('edit', 'icon icon-sm') ?> Updated <?= e(formatDate($task->updatedAt, 'M j, Y \a\t H:i')) ?></span>
                <?php if ($task->completedAt): ?>
                    <span><?= icon('check', 'icon icon-sm') ?> Completed <?= e(formatDate($task->completedAt, 'M j, Y')) ?></span>
                <?php endif; ?>
                <?php if ($task->archived): ?><span class="badge">Archived</span><?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</header>

<?php if ($errors): ?>
    <div class="form-summary" role="alert" tabindex="-1" id="error-summary">
        <?= icon('alert') ?>
        <div>
            <strong>Please fix <?= count($errors) === 1 ? 'this problem' : 'these ' . count($errors) . ' problems' ?>:</strong>
            <ul>
                <?php foreach ($errors as $field => $message): ?>
                    <li><a href="#field-<?= e($field) ?>"><?= e($message) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form method="post" class="task-form" novalidate>
    <?= csrfField() ?>

    <div class="form-main panel">
        <div class="field">
            <label for="field-name">Title <span class="required" aria-hidden="true">*</span></label>
            <input type="text" id="field-name" name="name" value="<?= e($task->name) ?>" maxlength="<?= Task::NAME_MAX ?>"
                   required autofocus data-counter placeholder="What needs to be done?"<?= invalid($errors, 'name') ?>>
            <?= fieldError($errors, 'name') ?>
        </div>

        <div class="field">
            <label for="field-description">Description <span class="optional">optional</span></label>
            <textarea id="field-description" name="description" rows="6" maxlength="<?= Task::DESCRIPTION_MAX ?>"
                      placeholder="Notes, links, steps..."<?= invalid($errors, 'description') ?>><?= e($task->description) ?></textarea>
            <?= fieldError($errors, 'description') ?>
        </div>

        <fieldset class="field" id="field-categories"<?= invalid($errors, 'categories') ?>>
            <legend>Categories <span class="required" aria-hidden="true">*</span> <span class="optional">one or more</span></legend>
            <div class="option-chips">
                <?php foreach ($categories as $c): ?>
                    <label class="option-chip">
                        <input type="checkbox" name="categories[]" value="<?= $c->id ?>" <?= in_array($c->id, $task->categoryIds, true) ? 'checked' : '' ?>>
                        <span><span class="swatch" style="background:<?= e($c->color) ?>" aria-hidden="true"></span><?= e($c->name) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= fieldError($errors, 'categories') ?>
            <p class="hint"><a href="categories.php">Manage categories</a></p>
        </fieldset>

        <div class="field">
            <label for="field-tags">Tags <span class="optional">comma separated, up to <?= Tag::PER_TASK_MAX ?></span></label>
            <input type="text" id="field-tags" name="tags" value="<?= e($task->tagString()) ?>" autocomplete="off"
                   placeholder="exam, reading, online" data-tags="<?= e(json_encode($tagNames)) ?>"<?= invalid($errors, 'tags') ?>>
            <?= fieldError($errors, 'tags') ?>
        </div>
    </div>

    <div class="form-side panel">
        <fieldset class="field" id="field-priority"<?= invalid($errors, 'priority') ?>>
            <legend>Priority <span class="required" aria-hidden="true">*</span></legend>
            <div class="segmented">
                <?php foreach (array_reverse(Priority::all()) as $p): ?>
                    <label class="priority-<?= e($p->id) ?>">
                        <input type="radio" name="priority" value="<?= e($p->id) ?>" <?= $task->priority === $p->id ? 'checked' : '' ?> required>
                        <span><?= e($p->label()) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= fieldError($errors, 'priority') ?>
        </fieldset>

        <div class="field">
            <label for="field-status">Status <span class="required" aria-hidden="true">*</span></label>
            <select id="field-status" name="status"<?= invalid($errors, 'status') ?>>
                <?php foreach (Status::all() as $s): ?>
                    <option value="<?= e($s->id) ?>" <?= $task->status === $s->id ? 'selected' : '' ?>><?= e($s->label()) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fieldError($errors, 'status') ?>
        </div>

        <div class="field">
            <label for="field-progress">Progress <output for="field-progress" id="progress-output"><?= max(0, $task->progress) ?>%</output></label>
            <input type="range" id="field-progress" name="progress" min="0" max="100" step="5" value="<?= max(0, $task->progress) ?>"<?= invalid($errors, 'progress') ?>>
            <p class="hint" id="progress-hint">100% marks the task as completed.</p>
            <?= fieldError($errors, 'progress') ?>
        </div>

        <div class="field">
            <label for="field-deadline">Due date <span class="optional">optional</span></label>
            <input type="date" id="field-deadline" name="deadline" value="<?= e($task->deadlineInput()) ?>"
                   min="<?= $isNew ? date('Y-m-d') : e(substr($task->dateMade, 0, 10)) ?>"<?= invalid($errors, 'deadline') ?>>
            <?= fieldError($errors, 'deadline') ?>
        </div>

        <div class="field">
            <label for="field-difficulty">Difficulty</label>
            <select id="field-difficulty" name="difficulty"<?= invalid($errors, 'difficulty') ?>>
                <?php foreach (Difficulty::all() as $d): ?>
                    <option value="<?= $d->level ?>" <?= $task->difficulty === $d->level ? 'selected' : '' ?>><?= e($d->label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fieldError($errors, 'difficulty') ?>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="button primary"><?= icon('check') ?> <?= $isNew ? 'Add task' : 'Save changes' ?></button>
        <?php if ($isNew): ?>
            <button type="submit" name="after" value="another" class="button">Add and create another</button>
        <?php endif; ?>
        <a class="button ghost" href="index.php">Cancel</a>
    </div>
</form>

<?php if (!$isNew): ?>
    <section class="panel danger-zone" aria-labelledby="more-title">
        <h2 id="more-title">More actions</h2>
        <div class="danger-actions">
            <form method="post" action="task_action.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $task->id ?>">
                <input type="hidden" name="back" value="task_form.php?id=<?= $task->id ?>">
                <button type="submit" name="action" value="duplicate" class="button ghost"><?= icon('copy') ?> Duplicate</button>
                <?php if ($task->archived): ?>
                    <button type="submit" name="action" value="restore" class="button ghost"><?= icon('restore') ?> Restore from archive</button>
                <?php elseif ($task->isClosed()): ?>
                    <button type="submit" name="action" value="archive" class="button ghost"><?= icon('archive') ?> Archive</button>
                <?php endif; ?>
            </form>
            <form method="post" action="task_action.php" data-confirm="Delete &quot;<?= e($task->name) ?>&quot;? This cannot be undone.">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $task->id ?>">
                <input type="hidden" name="back" value="task_form.php?id=<?= $task->id ?>">
                <button type="submit" class="button danger"><?= icon('trash') ?> Delete task</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
