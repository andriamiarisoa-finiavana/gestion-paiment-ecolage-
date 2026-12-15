<?php
/** Authentification, tableau de bord et journal (routes/auth.py + routes/main.py). */

function auth_login(): void
{
    if (current_user()) {
        redirect(url('/'));
    }
    if (is_post()) {
        $nom = trim(form_str('nom_utilisateur'));
        $mdp = form_str('mot_de_passe');
        if ($nom === '' || $mdp === '') {
            flash('Identifiant et mot de passe obligatoires.', 'danger');
            render('login');
            return;
        }
        $user = Utilisateur::first('nom_utilisateur = ?', [$nom]);
        if ($user && verifier_mot_de_passe((string) $user->mot_de_passe, $mdp)) {
            // Conversion transparente de l'ancien hachage Python vers bcrypt.
            if (hash_est_ancien((string) $user->mot_de_passe)) {
                q('UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?', [hacher_mot_de_passe($mdp), $user->id_utilisateur]);
            }
            login_user($user);
            Journal::log('Connexion', $nom, 'Connexion réussie', $nom);
            flash('Connexion réussie.', 'success');
            $next = arg_str('next');
            // Redirection interne uniquement.
            if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
                $next = url('/');
            }
            redirect($next);
        }
        flash('Identifiant ou mot de passe incorrect.', 'danger');
    }
    render('login');
}

function auth_logout(): void
{
    login_required();
    $nom = nom_utilisateur();
    Journal::log('Déconnexion', $nom, null, $nom);
    logout_user();
    flash('Vous êtes déconnecté.', 'info');
    redirect(url('login'));
}

function main_accueil(): void
{
    login_required();
    $annee = Annee::enCours();

    // CA total année
    $chiffre_affaires = 0.0;
    if ($annee) {
        $chiffre_affaires = (float) q_val(
            'SELECT COALESCE(SUM(p.montant_total), 0) FROM paiement p
             JOIN inscription i ON i.id_inscription = p.inscription_id
             WHERE i.annee_universitaire_id = ?',
            [$annee->id_annee]
        );
    }

    // Inscriptions actives
    $inscriptions = $annee
        ? Inscription::where("annee_universitaire_id = ? AND statut = 'en cours'", [$annee->id_annee])
        : [];

    $a_jour = [];
    $en_retard = [];
    foreach ($inscriptions as $insc) {
        $st = statut_inscription($insc);
        $item = ['inscription' => $insc, 'statut' => $st];
        if ($st['statut'] === 'a_jour') {
            $a_jour[] = $item;
        } elseif ($st['statut'] === 'en_retard') {
            $en_retard[] = $item;
        }
    }
    usort($en_retard, fn($a, $b) => $b['statut']['nb_mois_impayes'] <=> $a['statut']['nb_mois_impayes']);
    $nb_total = count($inscriptions);
    $pct_a_jour = $nb_total ? (int) round(100 * count($a_jour) / $nb_total) : 0;

    // Graphique : encaissements réels classés selon la date du paiement.
    // Chaque paiement est comptabilisé une seule fois dans le mois où il a été reçu.
    $mois_academiques = $annee ? $annee->mois_academiques() : [];
    $ca_par_mois = [];
    foreach ($mois_academiques as [$m, $an]) {
        $ca_par_mois["$m-$an"] = 0.0;
    }
    if ($annee) {
        $rows = q_all(
            'SELECT p.date_paiement, p.montant_total FROM paiement p
             JOIN inscription i ON i.id_inscription = p.inscription_id
             WHERE i.annee_universitaire_id = ?',
            [$annee->id_annee]
        );
        foreach ($rows as $p) {
            if (!$p['date_paiement']) continue;
            $cle = (int) substr($p['date_paiement'], 5, 2) . '-' . (int) substr($p['date_paiement'], 0, 4);
            if (isset($ca_par_mois[$cle])) {
                // Montant total réellement encaissé : écolage + droits + frais.
                $ca_par_mois[$cle] += (float) $p['montant_total'];
            }
        }
    }
    $max_ca = max($ca_par_mois ?: [0]) ?: 1;
    // Abréviations distinctes (Juin / Juil. ne doivent pas s'afficher tous deux « Jui »).
    $abrev = [1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juil', 8 => 'Août', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc'];
    $mois_courant = [(int) date('n'), (int) date('Y')];
    $bars = [];
    foreach ($mois_academiques as [$m, $an]) {
        $v = $ca_par_mois["$m-$an"];
        $bars[] = [
            'mois' => $abrev[$m],
            'mois_complet' => mois_nom($m) . " $an",
            'montant' => (int) round($v),
            'pct' => (int) round(100 * $v / $max_ca),
            'courant' => [$m, $an] === $mois_courant,
        ];
    }

    $prochaine = $annee ? Annee::first('date_debut > ?', [$annee->date_fin]) : null;

    render('accueil', [
        'annee' => $annee,
        'chiffre_affaires' => $chiffre_affaires,
        'nb_total' => $nb_total,
        'nb_a_jour' => count($a_jour),
        'pct_a_jour' => $pct_a_jour,
        'nb_en_retard' => count($en_retard),
        'en_retard' => array_slice($en_retard, 0, 10),
        'bars' => $bars,
        'prochaine' => $prochaine,
    ]);
}

function main_journal(): void
{
    login_required();
    $page = arg_int('page') ?? 1;
    $q = trim(arg_str('q'));
    $action = trim(arg_str('action'));
    $utilisateur = trim(arg_str('utilisateur'));
    $date_du = trim(arg_str('date_du'));
    $date_au = trim(arg_str('date_au'));

    $where = ['1=1'];
    $params = [];
    if ($q !== '') {
        $where[] = '(objet LIKE ? OR detail LIKE ? OR action LIKE ?)';
        array_push($params, "%$q%", "%$q%", "%$q%");
    }
    if ($action !== '') {
        $where[] = 'action = ?';
        $params[] = $action;
    }
    if ($utilisateur !== '') {
        $where[] = 'utilisateur LIKE ?';
        $params[] = "%$utilisateur%";
    }
    if ($date_du !== '' && date_valide($date_du)) {
        $where[] = 'date_heure >= ?';
        $params[] = gmdate('Y-m-d H:i:s', strtotime($date_du . ' 00:00:00')); // journal stocké en UTC
    }
    if ($date_au !== '' && date_valide($date_au)) {
        $where[] = 'date_heure < ?';
        $params[] = gmdate('Y-m-d H:i:s', strtotime($date_au . ' 00:00:00 +1 day'));
    }
    $pagination = paginer('FROM journal WHERE ' . implode(' AND ', $where), $params, 'date_heure DESC', $page, 40);
    $actions = array_values(array_filter(array_column(q_all('SELECT DISTINCT action FROM journal ORDER BY action'), 'action')));

    render('journal', compact('pagination', 'q', 'action', 'utilisateur', 'date_du', 'date_au', 'actions'));
}
