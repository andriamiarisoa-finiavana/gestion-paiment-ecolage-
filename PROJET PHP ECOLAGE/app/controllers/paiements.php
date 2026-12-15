<?php
/** Paiements et reçus (routes/paiements.py). Montants calculés en centimes entiers (exacts). */

function paiements_liste(): void
{
    login_required();
    $q = trim(arg_str('q'));
    $page = max(arg_int('page') ?? 1, 1);
    $per_page = arg_int('per_page') ?? 25;
    if (!in_array($per_page, [10, 25, 50], true)) $per_page = 25;
    $date_debut = trim(arg_str('date_debut'));
    $date_fin = trim(arg_str('date_fin'));
    $filiere_id = arg_int('filiere_id');
    $niveau_id = arg_int('niveau_id');

    $where = ['1=1'];
    $params = [];
    if ($q !== '') {
        $where[] = '(e.matricule LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ? OR p.numero_recu LIKE ?)';
        array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
    }
    if ($date_debut !== '' && date_valide($date_debut)) { $where[] = 'p.date_paiement >= ?'; $params[] = $date_debut; }
    if ($date_fin !== '' && date_valide($date_fin)) { $where[] = 'p.date_paiement <= ?'; $params[] = $date_fin; }
    if ($filiere_id) { $where[] = 'i.filiere_id = ?'; $params[] = $filiere_id; }
    if ($niveau_id) { $where[] = 'i.niveau_id = ?'; $params[] = $niveau_id; }

    $from = 'FROM paiement p JOIN inscription i ON i.id_inscription = p.inscription_id
             JOIN etudiant e ON e.id_etudiant = i.etudiant_id WHERE ' . implode(' AND ', $where);
    $pagination = paginer($from, $params, 'p.date_paiement DESC, p.id_paiement DESC', $page, $per_page, 'p.*');
    $pagination['items'] = Paiement::fromRows($pagination['items']);

    render('paiements/liste', [
        'pagination' => $pagination, 'per_page' => $per_page, 'q' => $q,
        'date_debut' => $date_debut, 'date_fin' => $date_fin,
        'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id,
        'filieres' => Filiere::toutes(), 'niveaux' => Niveau::tous(),
    ]);
}

function paiements_nouveau(): void
{
    login_required();
    $annee = Annee::enCours();
    $etudiant_id = arg_int('etudiant_id') ?: form_int('etudiant_id');
    $etudiant = $etudiant_id ? Etudiant::find($etudiant_id) : null;

    $inscription = null;
    $mois_dispo = [];
    $droit_config = to_cents(Parametre::get('droit_inscription', '0') ?: '0');
    $generaux_config = to_cents(Parametre::get('frais_generaux', '0') ?: '0');
    $premiere_inscription = false;
    $frais_deja_payes = false;
    $droit_deja_paye = false;
    $generaux_deja_payes = false;
    $tarif = 0;

    if ($etudiant && $annee) {
        $inscription = Inscription::first("etudiant_id = ? AND annee_universitaire_id = ? AND statut = 'en cours'", [$etudiant->id_etudiant, $annee->id_annee]);
        if ($inscription) {
            $tarif = to_cents($inscription->montant_mensuel ?: '0');
            $mois_dispo = mois_disponibles($inscription);
            // Chaque frais n'est dû qu'une seule fois dans toute la scolarité.
            $base = 'SELECT COUNT(*) FROM paiement p JOIN inscription i ON i.id_inscription = p.inscription_id WHERE i.etudiant_id = ? AND ';
            $droit_deja_paye = (bool) q_val($base . 'p.droit_inscription > 0', [$etudiant->id_etudiant]);
            $generaux_deja_payes = (bool) q_val($base . 'p.frais_generaux > 0', [$etudiant->id_etudiant]);
            $frais_deja_payes = $droit_deja_paye && $generaux_deja_payes;
            $premiere_inscription = !$droit_deja_paye || !$generaux_deja_payes;
        }
    }

    $vars = [
        'etudiant' => $etudiant, 'inscription' => $inscription, 'annee' => $annee,
        'premiere_inscription' => $premiere_inscription,
        'droit_config' => $droit_config / 100, 'generaux_config' => $generaux_config / 100,
        'frais_deja_payes' => $frais_deja_payes,
        'droit_deja_paye' => $droit_deja_paye, 'generaux_deja_payes' => $generaux_deja_payes,
    ];

    if (is_post()) {
        if (!$inscription) {
            flash('Étudiant sans inscription active.', 'danger');
            redirect(url('paiements/nouveau'));
        }
        $date_str = trim(form_str('date_paiement'));
        $montant_str = str_replace([' ', ','], ['', '.'], trim(form_str('montant_total')));
        $mois_sel = isset($_POST['mois']) && is_array($_POST['mois']) ? $_POST['mois'] : [];
        $erreurs = [];

        // Date
        if ($date_str === '') {
            $date_paiement = aujourdhui();
        } elseif (date_valide($date_str)) {
            $date_paiement = $date_str;
        } else {
            $date_paiement = aujourdhui();
            $erreurs[] = 'Date de paiement invalide.';
        }

        // Montant
        if ($montant_str !== '' && is_numeric($montant_str)) {
            $montant = to_cents($montant_str);
            if ($montant <= 0) $erreurs[] = 'Le montant doit être strictement positif.';
        } else {
            $montant = 0;
            $erreurs[] = 'Montant invalide.';
        }

        // Mois sélectionnés
        $mois_a_payer = [];
        foreach ($mois_sel as $m_str) {
            if (preg_match('/^(\d+)-(\d+)$/', (string) $m_str, $mm)) {
                [$mv, $av] = [(int) $mm[1], (int) $mm[2]];
                if (mois_deja_paye($inscription, $mv, $av)) {
                    $erreurs[] = mois_nom($mv) . " $av est déjà payé.";
                } else {
                    $mois_a_payer[] = [$mv, $av];
                }
            } else {
                $erreurs[] = 'Mois invalide : ' . $m_str;
            }
        }

        if ($date_paiement > aujourdhui()) {
            $erreurs[] = 'La date de paiement ne peut pas être dans le futur.';
        }

        // Frais uniques
        $payer_frais = $premiere_inscription;
        $droit = $payer_frais ? $droit_config : 0;
        $generaux = $payer_frais ? $generaux_config : 0;
        if ($payer_frais && $droit_config <= 0) $erreurs[] = "Le montant du droit d'inscription n'est pas configuré dans Paramétrage.";
        if ($payer_frais && $generaux_config <= 0) $erreurs[] = "Le montant des frais généraux n'est pas configuré dans Paramétrage.";

        $attendu = $tarif * count($mois_a_payer) + $droit + $generaux;
        if (!$mois_a_payer && $droit === 0 && $generaux === 0) {
            $erreurs[] = 'Sélectionnez au moins un mois ou un frais à régler.';
        }
        if ($montant !== $attendu) {
            $erreurs[] = 'Le montant doit être exactement ' . ariary($attendu / 100) . '.';
        }

        if ($erreurs) {
            foreach ($erreurs as $er) flash($er, 'danger');
            render('paiements/formulaire', $vars + [
                'mois_dispo' => mois_disponibles($inscription),
                'date_paiement' => $date_str ?: aujourdhui(),
                'montant_total' => $montant_str,
                'suggestions' => [], 'recherche' => '', 'statut' => null,
            ]);
            return;
        }

        $numero = generer_numero_recu();
        $id = db_transaction(function () use ($inscription, $date_paiement, $montant, $droit, $generaux, $numero, $mois_a_payer, $etudiant) {
            $id = q_insert('paiement', [
                'inscription_id' => $inscription->id_inscription,
                'date_paiement' => $date_paiement,
                'montant_total' => cents_str($montant),
                'droit_inscription' => cents_str($droit),
                'frais_generaux' => cents_str($generaux),
                'mode_paiement' => 'espèces',
                'numero_recu' => $numero,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            foreach ($mois_a_payer as [$mv, $av]) {
                q_insert('mois_paye', ['paiement_id' => $id, 'mois' => $mv, 'annee' => $av]);
            }
            $parts = [];
            if ($droit) $parts[] = "droit d'inscription";
            if ($generaux) $parts[] = 'frais généraux';
            if ($mois_a_payer) $parts[] = count($mois_a_payer) . ' mois d’écolage';
            Journal::log('Paiement', $etudiant->nom_complet,
                implode(' + ', $parts) . ' — ' . ariary($montant / 100) . " — reçu $numero", nom_utilisateur());
            return $id;
        });
        flash("Paiement enregistré (reçu n° $numero).", 'success');
        // Après paiement : reçu imprimable
        redirect(url("paiements/$id/recu"));
    }

    // Affichage du formulaire
    $recherche = trim(arg_str('recherche'));
    $suggestions = [];
    if ($recherche !== '' && mb_strlen($recherche) >= 2) {
        $like = "%$recherche%";
        $suggestions = Etudiant::fromRows(q_all('SELECT * FROM etudiant WHERE matricule LIKE ? OR nom LIKE ? OR prenom LIKE ? ORDER BY nom LIMIT 15', [$like, $like, $like]));
    }
    render('paiements/formulaire', $vars + [
        'mois_dispo' => $mois_dispo,
        'suggestions' => $suggestions,
        'recherche' => $recherche,
        'date_paiement' => aujourdhui(),
        'montant_total' => '',
        'statut' => $inscription ? statut_inscription($inscription) : null,
    ]);
}

function paiements_api_recherche(): void
{
    login_required();
    $q = trim(arg_str('q'));
    if (mb_strlen($q) < 2) json_response([]);
    $like = "%$q%";
    $rows = Etudiant::fromRows(q_all('SELECT * FROM etudiant WHERE matricule LIKE ? OR nom LIKE ? OR prenom LIKE ? ORDER BY nom LIMIT 12', [$like, $like, $like]));
    json_response(array_map(fn($e) => ['id' => (int) $e->id_etudiant, 'nom' => $e->nom_complet, 'matricule' => $e->matricule], $rows));
}

function paiements_recus(): void
{
    login_required();
    $page = max(arg_int('page') ?? 1, 1);
    $per_page = arg_int('per_page') ?? 20;
    if (!in_array($per_page, [10, 20, 50], true)) $per_page = 20;
    $pagination = paginer('FROM paiement', [], 'date_paiement DESC, id_paiement DESC', $page, $per_page);
    $pagination['items'] = Paiement::fromRows($pagination['items']);
    render('paiements/recus', ['pagination' => $pagination, 'per_page' => $per_page]);
}

function paiements_recu(int $id): void
{
    login_required();
    $paiement = Paiement::findOr404($id);
    // ?imprimer=1 : ouvre automatiquement la fenêtre d'impression.
    render('paiements/recu', ['paiement' => $paiement, 'imprimer' => arg_str('imprimer') === '1']);
}

/** Reçu PDF (A5) — équivalent du PDF ReportLab de la version Python. */
function paiements_recu_pdf(int $id): void
{
    login_required();
    $paiement = Paiement::findOr404($id);
    $insc = $paiement->inscription;
    $etu = $insc->etudiant;
    $numero = $paiement->numero_recu ?: (string) $paiement->id_paiement;

    $pdf = new MiniPdf('A5');
    $pdf->lm = $pdf->rm = 12;
    $pdf->tm = $pdf->bm = 10;
    $pdf->addPage();
    $cw = $pdf->contentWidth();

    $logo = APP_ROOT . '/static/img/logo-isinfo.png';
    if (is_file($logo) && $pdf->png($logo, ($pdf->pageWidth() - 19.4) / 2, $pdf->y, 19.4, 19.4)) {
        $pdf->y += 20.5;
    }
    $pdf->setFont(true, 12); $pdf->setColor('#173f56');
    $pdf->para("INSTITUT SUPÉRIEUR D'INFORMATIQUE", 'C', 5);
    $pdf->setFont(false, 8); $pdf->setColor('#667985');
    $pdf->para('IS-INFO — Madagascar', 'C', 4.2);
    $pdf->y += 1.5;
    $pdf->setFont(true, 10); $pdf->setColor('#173f56');
    $pdf->para("REÇU DE PAIEMENT D'ÉCOLAGE", 'C', 4.6);
    $pdf->y += 3;
    $pdf->line($pdf->lm, $pdf->y, $pdf->lm + $cw, $pdf->y, '#173f56', 0.55);
    $pdf->y += 6;

    $pdf->setFont(false, 8.5); $pdf->setColor('#243542');
    $pdf->setFont(true, 8.5); $pdf->text($pdf->lm, $pdf->y, 'N° reçu :');
    $pdf->setFont(false, 8.5); $pdf->text($pdf->lm + $pdf->textWidth('N° reçu : ') + 1.5, $pdf->y, $numero);
    $dt = 'Date : ' . fdate($paiement->date_paiement);
    $pdf->setFont(false, 8.5);
    $wDate = $pdf->textWidth(fdate($paiement->date_paiement));
    $pdf->text($pdf->lm + $cw - $wDate, $pdf->y, fdate($paiement->date_paiement));
    $pdf->setFont(true, 8.5);
    $pdf->text($pdf->lm + $cw - $wDate - $pdf->textWidth('Date : ') - 0.5, $pdf->y, 'Date :');
    $pdf->y += 4;

    $rows = [
        ['Étudiant', $etu->nom_complet],
        ['Matricule', $etu->matricule],
        ['Adresse', $etu->adresse ?: '—'],
        ['Classe', $insc->libelle_classe],
        ['Année universitaire', $insc->annee_universitaire ? $insc->annee_universitaire->libelle : '—'],
        ["Droit d'inscription", ariary($paiement->droit_inscription)],
        ['Frais généraux', ariary($paiement->frais_generaux)],
        ["Mois d'écolage", $paiement->mois_couverts_libelle],
        ['Montant reçu', ariary($paiement->montant_total)],
        ['Mode de paiement', capitalize($paiement->mode_paiement ?: 'espèces')],
    ];
    $pdf->table($rows, [52 / 150 * $cw, 98 / 150 * $cw], [
        'bold_first_col' => true, 'first_col_fill' => '#f2f5f7', 'size' => 8.5, 'pad' => 1.8,
        'sizes' => [8 => [1 => 11]], 'bold_cells' => [8 => [1 => true]],
    ]);
    $pdf->y += 12;
    $pdf->setFont(false, 8); $pdf->setColor('#788894');
    $half = $cw / 2;
    foreach (['Responsable du suivi', 'Signature / Cachet'] as $i => $lib) {
        $x = $pdf->lm + $i * $half;
        $pdf->text($x + ($half - $pdf->textWidth($lib)) / 2, $pdf->y, $lib);
        $pdf->line($x + 12, $pdf->y + 14, $x + $half - 12, $pdf->y + 14, '#999999', 0.25);
    }
    $pdf->y += 22;
    $pdf->setFont(false, 7); $pdf->setColor('#89969e');
    $pdf->para("Document généré par Gestion Paiement Écolage ISINFO · Reçu $numero", 'C', 3.5);

    $pdf->send('recu_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $numero) . '.pdf');
}

function paiements_annuler(int $id): void
{
    login_required();
    $paiement = Paiement::findOr404($id);
    $etu_id = (int) $paiement->inscription->etudiant_id;
    $motif = trim(form_str('motif'));
    if (mb_strlen($motif) < 5) {
        flash("Un motif d'annulation d'au moins 5 caractères est obligatoire.", 'danger');
        redirect(url("etudiants/$etu_id"));
    }
    $numero = $paiement->numero_recu ?: '#' . $paiement->id_paiement;
    $nom = $paiement->inscription->etudiant->nom_complet;
    db_transaction(function () use ($id, $numero, $nom, $motif) {
        Journal::log('Annulation', "Paiement $numero", "Étudiant $nom — motif : $motif", nom_utilisateur());
        q('DELETE FROM mois_paye WHERE paiement_id = ?', [$id]);
        q('DELETE FROM paiement WHERE id_paiement = ?', [$id]);
    });
    flash("Paiement $numero annulé. Les mois sont à nouveau impayés.", 'info');
    redirect(url("etudiants/$etu_id"));
}

/** API : mois disponibles d'un étudiant. */
function paiements_api_mois(int $id_etudiant): void
{
    login_required();
    $annee = Annee::enCours();
    $etu = Etudiant::find($id_etudiant);
    if (!$etu) json_response(['error' => 'Étudiant introuvable'], 404);
    if (!$annee) json_response(['error' => "Pas d'année en cours"], 400);
    $insc = Inscription::first("etudiant_id = ? AND annee_universitaire_id = ? AND statut = 'en cours'", [$etu->id_etudiant, $annee->id_annee]);
    if (!$insc) json_response(['error' => "Pas d'inscription active"], 400);
    json_response([
        'tarif' => (float) ($insc->montant_mensuel ?: 0),
        'tarif_fmt' => ariary($insc->montant_mensuel),
        'classe' => $insc->libelle_classe,
        'mois' => array_map(fn($ma) => ['mois' => $ma[0], 'annee' => $ma[1], 'libelle' => mois_nom($ma[0]) . ' ' . $ma[1]], mois_disponibles($insc)),
    ]);
}
