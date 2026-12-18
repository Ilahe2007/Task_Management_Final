<?php
/** @var string $pageTitle */
/** @var string $activePage */
$currentUrl = basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
$navItems = [
    'dashboard'  => ['index.php', 'Dashboard', 'dashboard'],
    'board'      => ['board.php', 'Board', 'board'],
    'stats'      => ['stats.php', 'Statistics', 'chart'],
    'categories' => ['categories.php', 'Categories & tags', 'tag'],
    'archive'    => ['index.php?archived=1', 'Archive', 'archive'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= theme() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Personal task manager built with PHP and MySQL">
    <title><?= e($pageTitle) ?> | Task Manager</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23d6336c'/><path d='M9 16.5l4.5 4.5L23 11.5' stroke='white' stroke-width='3.2' fill='none' stroke-linecap='round' stroke-linejoin='round'/></svg>">
    <link rel="stylesheet" href="css/fonts.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true"><?= icon('check') ?></span>
                <span class="brand-name">Task Manager</span>
            </a>
            <button type="button" class="icon-button menu-toggle" aria-controls="sidebar-nav" aria-expanded="false">
                <?= icon('menu') ?><span class="visually-hidden">Menu</span>
            </button>
        </div>

        <nav class="sidebar-nav" id="sidebar-nav" aria-label="Main">
            <a class="button primary new-task" href="task_form.php"><?= icon('plus') ?> New task</a>
            <ul>
                <?php foreach ($navItems as $key => [$href, $label, $iconName]): ?>
                    <li>
                        <a href="<?= e($href) ?>" <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
                            <?= icon($iconName) ?><span><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="prefs.php" class="theme-form">
                <?= csrfField() ?>
                <input type="hidden" name="back" value="<?= e($currentUrl) ?>">
                <input type="hidden" name="theme" value="<?= theme() === 'dark' ? 'light' : 'dark' ?>">
                <button type="submit" class="theme-toggle">
                    <?= theme() === 'dark' ? icon('sun') . '<span>Light mode</span>' : icon('moon') . '<span>Dark mode</span>' ?>
                </button>
            </form>
        </nav>
    </aside>

    <div class="content">
        <div class="flash-stack" aria-live="polite">
            <?php foreach (takeFlashes() as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
                    <?= icon($flash['type'] === 'error' ? 'alert' : 'check') ?>
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="flash-close" aria-label="Dismiss message"><?= icon('close') ?></button>
                </div>
            <?php endforeach; ?>
        </div>

        <main id="main" class="page" tabindex="-1">
