<?php
/**
 * Configuration : lecture du fichier .env (même format que la version Python).
 * Si .env est absent, les valeurs de .env.example sont utilisées.
 */

function charger_env(string $fichier): array
{
    $valeurs = [];
    if (!is_file($fichier)) {
        return $valeurs;
    }
    foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || $ligne[0] === '#' || strpos($ligne, '=') === false) {
            continue;
        }
        [$cle, $val] = explode('=', $ligne, 2);
        $val = trim($val);
        if (strlen($val) >= 2 && ($val[0] === '"' || $val[0] === "'") && substr($val, -1) === $val[0]) {
            $val = substr($val, 1, -1);
        }
        $valeurs[trim($cle)] = $val;
    }
    return $valeurs;
}

$racine = dirname(__DIR__);
$env = charger_env($racine . '/.env') ?: charger_env($racine . '/.env.example');

function env(string $cle, $defaut = null)
{
    global $env;
    $v = getenv($cle);
    if ($v !== false && $v !== '') {
        return $v;
    }
    return array_key_exists($cle, $env) ? $env[$cle] : $defaut;
}

define('APP_ROOT', $racine);
define('SECRET_KEY', env('SECRET_KEY', 'dev-secret-changez-moi'));
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASSWORD', env('DB_PASSWORD', ''));
define('DB_NAME', env('DB_NAME', 'gestion_ecolage'));
// Jour du mois pour le rappel email (page Paramètres)
define('JOUR_RAPPEL_EMAIL', (int) env('JOUR_RAPPEL_EMAIL', 5));
// Option de test uniquement : DB_DSN=sqlite:/chemin/base.db
define('DB_DSN', env('DB_DSN', ''));
