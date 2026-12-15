<?php
/** Chargement de l'application. */

declare(strict_types=0);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Indian/Antananarivo');

require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/password.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/calculs.php';
require __DIR__ . '/validation.php';
require __DIR__ . '/pdf.php';

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('isinfo_ecolage');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
