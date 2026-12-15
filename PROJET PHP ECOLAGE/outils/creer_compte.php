<?php
/**
 * Créer ou mettre à jour le compte responsable.
 * Usage : php outils/creer_compte.php [--user=responsable] [--password=xxx]
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement'); }
require dirname(__DIR__) . '/app/bootstrap.php';

$opts = getopt('', ['user::', 'password::']);
$user = trim($opts['user'] ?? '') ?: 'responsable';
$password = $opts['password'] ?? null;
if ($password === null || $password === '') {
    echo "Mot de passe pour « $user » : ";
    $password = trim((string) fgets(STDIN));
}
if ($password === '') {
    fwrite(STDERR, "Mot de passe vide — abandon.\n");
    exit(1);
}
try {
    $existant = q_one('SELECT id_utilisateur FROM utilisateur WHERE nom_utilisateur = ?', [$user]);
    $hash = hacher_mot_de_passe($password);
    if ($existant) {
        q('UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?', [$hash, $existant['id_utilisateur']]);
        echo "Compte « $user » mis à jour.\n";
    } else {
        q_insert('utilisateur', ['nom_utilisateur' => $user, 'mot_de_passe' => $hash, 'role' => 'responsable']);
        echo "Compte « $user » créé.\n";
    }
    echo "OK.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}
