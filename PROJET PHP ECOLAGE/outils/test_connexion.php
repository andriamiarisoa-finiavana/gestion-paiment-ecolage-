<?php
/** Diagnostic en lecture seule de la connexion et du schéma MariaDB/MySQL. Usage : php outils/test_connexion.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement'); }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $pdo = db();
    if (db_driver() === 'mysql') {
        $base = q_val('SELECT DATABASE()');
        $tables = array_map(fn($r) => array_values($r)[0], q_all('SHOW TABLES'));
    } else {
        $base = DB_DSN;
        $tables = array_column(q_all("SELECT name FROM sqlite_master WHERE type='table'"), 'name');
    }
    echo "✓ Connexion OK — base sélectionnée : $base\n";
    $attendues = ['annee_universitaire', 'niveau', 'filiere', 'tarif', 'etudiant', 'inscription',
                  'paiement', 'mois_paye', 'utilisateur', 'journal', 'parametre'];
    sort($tables);
    echo "\nTables trouvées (" . count($tables) . ") :\n";
    foreach ($tables as $t) echo '  ' . (in_array($t, $attendues, true) ? '✓' : '•') . " $t\n";
    $manquantes = array_values(array_diff($attendues, $tables));
    if ($manquantes) {
        echo "\n⚠ Tables attendues absentes : " . implode(', ', $manquantes) . "\n";
        echo "N'importez PAS le schéma complet sur votre base existante.\n";
        echo "Vérifiez d'abord que DB_NAME désigne bien la base contenant vos données.\n";
        exit(2);
    }
    echo "\n✓ Étudiants présents dans cette base : " . q_val('SELECT COUNT(*) FROM etudiant') . "\n";
    echo "\n✓ Structure principale reconnue. Diagnostic effectué en lecture seule.\n";
} catch (Throwable $e) {
    echo '✗ Échec de connexion : ' . $e->getMessage() . "\n";
    echo "\nVérifiez XAMPP/MySQL, DB_HOST, DB_PORT, DB_USER, DB_PASSWORD et DB_NAME dans .env.\n";
    exit(1);
}
