<?php
// Database settings. These are my localhost (XAMPP) values.
// On Alwaysdata I put the real values in config.local.php (same folder),
// that file is not in git and not in the zip, so the password stays on the server.

if (is_file(__DIR__ . '/config.local.php')) {
    return require __DIR__ . '/config.local.php';
}

return [
    'db_host' => 'localhost',
    'db_name' => 'taskmanager',
    'db_user' => 'root',
    'db_pass' => '',
    'debug'   => false,   // true shows the real error message on the error page
    'timezone' => 'Asia/Baku',
];
