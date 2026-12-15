<?php
/**
 * Gestion Paiement Écolage ISINFO — point d'entrée unique (version PHP).
 * Mêmes adresses que la version Python : /etudiants/, /paiements/nouveau, /rapports/impayes...
 */

// Serveur PHP intégré (php -S) : laisser servir les fichiers statiques directement.
if (PHP_SAPI === 'cli-server') {
    $fichier = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($fichier) && !str_ends_with($fichier, '.php')) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
foreach (glob(__DIR__ . '/app/controllers/*.php') as $c) {
    require $c;
}

$routes = [
    // [méthodes, motif, fonction]
    ['GET|POST', '#^/login$#', 'auth_login'],
    ['GET', '#^/logout$#', 'auth_logout'],

    ['GET', '#^/$#', 'main_accueil'],
    ['GET', '#^/journal$#', 'main_journal'],

    ['GET', '#^/etudiants/?$#', 'etudiants_liste'],
    ['GET|POST', '#^/etudiants/nouveau$#', 'etudiants_nouveau'],
    ['GET', '#^/etudiants/api/matricule-suivant$#', 'etudiants_api_matricule_suivant'],
    ['GET', '#^/etudiants/api/code-classe$#', 'etudiants_api_code_classe'],
    ['GET', '#^/etudiants/api/tarif/(\d+)$#', 'etudiants_api_tarif'],
    ['GET', '#^/etudiants/(\d+)$#', 'etudiants_fiche'],
    ['GET|POST', '#^/etudiants/(\d+)/modifier$#', 'etudiants_modifier'],
    ['POST', '#^/etudiants/(\d+)/abandonner$#', 'etudiants_abandonner'],

    ['GET', '#^/paiements/?$#', 'paiements_liste'],
    ['GET|POST', '#^/paiements/nouveau$#', 'paiements_nouveau'],
    ['GET', '#^/paiements/api/recherche$#', 'paiements_api_recherche'],
    ['GET', '#^/paiements/api/etudiant/(\d+)/mois$#', 'paiements_api_mois'],
    ['GET', '#^/paiements/recus$#', 'paiements_recus'],
    ['GET', '#^/paiements/(\d+)/recu$#', 'paiements_recu'],
    ['GET', '#^/paiements/(\d+)/recu\.pdf$#', 'paiements_recu_pdf'],
    ['POST', '#^/paiements/(\d+)/annuler$#', 'paiements_annuler'],

    ['GET', '#^/parametrage/?$#', 'parametrage_index'],
    ['GET|POST', '#^/parametrage/settings$#', 'parametrage_settings'],
    ['POST', '#^/parametrage/annees/ajouter$#', 'parametrage_annee_ajouter'],
    ['POST', '#^/parametrage/annees/modifier$#', 'parametrage_annee_modifier'],
    ['POST', '#^/parametrage/annees/(\d+)/supprimer$#', 'parametrage_annee_supprimer'],
    ['POST', '#^/parametrage/filieres/ajouter$#', 'parametrage_filiere_ajouter'],
    ['POST', '#^/parametrage/filieres/modifier$#', 'parametrage_filiere_modifier'],
    ['POST', '#^/parametrage/filieres/(\d+)/supprimer$#', 'parametrage_filiere_supprimer'],
    ['POST', '#^/parametrage/niveaux/ajouter$#', 'parametrage_niveau_ajouter'],
    ['POST', '#^/parametrage/niveaux/modifier$#', 'parametrage_niveau_modifier'],
    ['POST', '#^/parametrage/niveaux/(\d+)/supprimer$#', 'parametrage_niveau_supprimer'],
    ['POST', '#^/parametrage/tarifs/ajouter$#', 'parametrage_tarif_ajouter'],
    ['POST', '#^/parametrage/tarifs/(\d+)/supprimer$#', 'parametrage_tarif_supprimer'],

    ['GET', '#^/rapports/?$#', 'rapports_index'],
    ['GET', '#^/rapports/paiements$#', 'rapports_etat_paiements'],
    ['GET', '#^/rapports/impayes$#', 'rapports_impayes'],
    ['GET', '#^/rapports/impayes\.pdf$#', 'rapports_impayes_pdf'],
    ['GET', '#^/rapports/effectifs$#', 'rapports_effectifs'],
];

$chemin = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$base = base_path();
if ($base !== '' && str_starts_with($chemin, $base)) {
    $chemin = substr($chemin, strlen($base));
}
if (str_starts_with($chemin, '/index.php')) {
    $chemin = substr($chemin, strlen('/index.php'));
}
$chemin = $chemin === '' ? '/' : $chemin;
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if (empty($_SESSION['_maj_ok'])) {
        ensure_compatibility_updates();
        $_SESSION['_maj_ok'] = 1;
    }

    foreach ($routes as [$methodes, $motif, $fonction]) {
        if (preg_match($motif, $chemin, $m)) {
            if (!in_array($methode, explode('|', $methodes), true) && !($methode === 'HEAD' && str_contains($methodes, 'GET'))) {
                http_response_code(405);
                echo 'Méthode non autorisée';
                exit;
            }
            array_shift($m);
            $fonction(...array_map('intval', $m));
            exit;
        }
    }
    abort(404);
} catch (Throwable $e) {
    error_log('[ISINFO] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (db_connecte_ou_null() === false) {
        http_response_code(500);
        include __DIR__ . '/views/errors/db.php';
        exit;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    try {
        render('errors/500', [], 500);
    } catch (Throwable $e2) {
        http_response_code(500);
        echo 'Erreur interne.';
    }
}

function db_connecte_ou_null(): ?bool
{
    try {
        db();
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
