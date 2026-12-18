<?php
// Page to manage categories and tags (the two many-to-many lists).

require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $action = (string) ($_POST['action'] ?? '');

    switch ($action) {
        case 'add_category':
        case 'edit_category':
            $category = $action === 'edit_category' ? Category::find((int) ($_POST['id'] ?? 0)) : new Category(null, '');
            if ($category === null) {
                flash('error', 'That category no longer exists.');
                break;
            }
            $category->name = trim((string) ($_POST['name'] ?? ''));
            $category->color = (string) ($_POST['color'] ?? '');
            $errors = $category->validate();
            if ($errors) {
                flash('error', implode(' ', $errors));
                $_SESSION['category_draft'] = ['name' => $category->name, 'color' => $category->color, 'id' => $category->id];
                break;
            }
            $category->save();
            flash('success', $action === 'add_category' ? 'Category "' . $category->name . '" added.' : 'Category saved.');
            break;

        case 'delete_category':
            $category = Category::find((int) ($_POST['id'] ?? 0));
            if ($category) {
                $error = $category->delete();
                $error === null ? flash('success', 'Category "' . $category->name . '" deleted.') : flash('error', $error);
            }
            break;

        case 'rename_tag':
            $tag = Tag::find((int) ($_POST['id'] ?? 0));
            if ($tag) {
                $error = $tag->rename((string) ($_POST['name'] ?? ''));
                $error === null ? flash('success', 'Tag renamed to #' . $tag->name . '.') : flash('error', $error);
            }
            break;

        case 'delete_tag':
            $tag = Tag::find((int) ($_POST['id'] ?? 0));
            if ($tag) {
                $tag->delete();
                flash('success', 'Tag #' . $tag->name . ' deleted and removed from its tasks.');
            }
            break;

        case 'clean_tags':
            $count = Tag::deleteUnused();
            flash('success', $count > 0 ? plural($count, 'unused tag') . ' removed.' : 'Every tag is in use.');
            break;
    }
    redirect('categories.php');
}

$draft = $_SESSION['category_draft'] ?? null;
unset($_SESSION['category_draft']);

$categories = Category::allWithCounts();
$tags = Tag::allWithCounts();

$pageTitle = 'Categories & tags';
$activePage = 'categories';
require __DIR__ . '/includes/header.php';

function colorPicker(string $name, string $selected, string $idPrefix): string
{
    $html = '<div class="color-picker" role="radiogroup" aria-label="Colour">';
    foreach (Category::COLORS as $hex => $label) {
        $id = $idPrefix . substr($hex, 1);
        $html .= '<input type="radio" id="' . e($id) . '" name="' . e($name) . '" value="' . e($hex) . '"' . ($hex === $selected ? ' checked' : '') . '>'
               . '<label for="' . e($id) . '" style="--c:' . e($hex) . '"><span class="visually-hidden">' . e($label) . '</span></label>';
    }
    return $html . '</div>';
}
?>

<header class="page-header">
    <div>
        <p class="eyebrow">Lists</p>
        <h1>Categories &amp; tags</h1>
        <p class="lede">Both are linked to tasks many-to-many: a task can have several categories and several tags.</p>
    </div>
</header>

<div class="manage-grid">
    <section class="panel" aria-labelledby="cat-title">
        <div class="panel-head">
            <h2 id="cat-title">Categories</h2>
            <span class="muted"><?= count($categories) ?></span>
        </div>

        <form method="post" class="add-category">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_category">
            <div class="inline-fields">
                <label class="grow">
                    <span>New category</span>
                    <input type="text" name="name" maxlength="<?= Category::NAME_MAX ?>" required placeholder="e.g. Travel"
                           value="<?= e($draft && $draft['id'] === null ? $draft['name'] : '') ?>">
                </label>
                <button type="submit" class="button primary"><?= icon('plus') ?> Add</button>
            </div>
            <?= colorPicker('color', $draft && $draft['id'] === null ? $draft['color'] : '#ee7fac', 'new-') ?>
        </form>

        <ul class="manage-list">
            <?php foreach ($categories as $c): ?>
                <li>
                    <details>
                        <summary>
                            <span class="swatch big" style="background:<?= e($c->color) ?>" aria-hidden="true"></span>
                            <span class="manage-name"><?= e($c->name) ?></span>
                            <a class="count-link" href="index.php?category=<?= $c->id ?>"><?= plural($c->taskCount, 'task') ?></a>
                            <span class="edit-hint"><?= icon('edit', 'icon icon-sm') ?> Edit</span>
                        </summary>
                        <div class="manage-edit">
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="edit_category">
                                <input type="hidden" name="id" value="<?= $c->id ?>">
                                <div class="inline-fields">
                                    <label class="grow">
                                        <span>Name</span>
                                        <input type="text" name="name" value="<?= e($c->name) ?>" maxlength="<?= Category::NAME_MAX ?>" required>
                                    </label>
                                    <button type="submit" class="button">Save</button>
                                </div>
                                <?= colorPicker('color', $c->color, 'c' . $c->id . '-') ?>
                            </form>
                            <form method="post" data-confirm="Delete the category &quot;<?= e($c->name) ?>&quot;?">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="id" value="<?= $c->id ?>">
                                <button type="submit" class="button danger small" <?= $c->taskCount > 0 ? 'disabled title="Still used by tasks"' : '' ?>>
                                    <?= icon('trash') ?> Delete
                                </button>
                                <?php if ($c->taskCount > 0): ?>
                                    <span class="hint">Used by <?= plural($c->taskCount, 'task') ?>, so it can't be deleted.</span>
                                <?php endif; ?>
                            </form>
                        </div>
                    </details>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel" aria-labelledby="tag-title">
        <div class="panel-head">
            <h2 id="tag-title">Tags</h2>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="clean_tags">
                <button type="submit" class="button ghost small">Remove unused</button>
            </form>
        </div>
        <p class="hint">Tags are created when you type them in a task. Rename or delete them here.</p>

        <?php if ($tags === []): ?>
            <p class="muted">No tags yet.</p>
        <?php else: ?>
            <ul class="manage-list">
                <?php foreach ($tags as $t): ?>
                    <li>
                        <details>
                            <summary>
                                <span class="tag">#<?= e($t->name) ?></span>
                                <a class="count-link" href="index.php?tag=<?= $t->id ?>"><?= plural($t->taskCount, 'task') ?></a>
                                <span class="edit-hint"><?= icon('edit', 'icon icon-sm') ?> Edit</span>
                            </summary>
                            <div class="manage-edit">
                                <form method="post" class="inline-fields">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="rename_tag">
                                    <input type="hidden" name="id" value="<?= $t->id ?>">
                                    <label class="grow">
                                        <span>Name</span>
                                        <input type="text" name="name" value="<?= e($t->name) ?>" maxlength="<?= Tag::NAME_MAX ?>" required>
                                    </label>
                                    <button type="submit" class="button">Rename</button>
                                </form>
                                <form method="post" data-confirm="Delete #<?= e($t->name) ?>? It will be removed from <?= plural($t->taskCount, 'task') ?>.">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_tag">
                                    <input type="hidden" name="id" value="<?= $t->id ?>">
                                    <button type="submit" class="button danger small"><?= icon('trash') ?> Delete</button>
                                </form>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
