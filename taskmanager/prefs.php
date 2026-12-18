<?php
// session preferences: light/dark theme and "hide reminders for today"

require __DIR__ . '/includes/bootstrap.php';
requirePost();

$action = (string) ($_POST['action'] ?? 'theme');

if ($action === 'dismiss_alerts') {
    $_SESSION['alerts_dismissed'] = date('Y-m-d');
} else {
    $_SESSION['theme'] = ($_POST['theme'] ?? '') === 'dark' ? 'dark' : 'light';
}

redirect(safeBack());
