<?php
/** Rapports (routes/rapports.py). */

function _pagination_params(): array
{
    $page = max(arg_int('page') ?? 1, 1);
    $per_page = arg_int('per_page') ?? 20;
    if (!in_array($per_page, [10, 20, 50, 100], true)) $per_page = 20;
    return [$page, $per_page];
}

function rapports_index(): void
{
    login_required();
    render('rapports/index');
}

function rapports_etat_paiements(): void
{
    login_required();
    $annee_id = arg_int('annee_id');
    $filiere_id = arg_int('filiere_id');
    $mois = arg_int('mois');
    [$page, $per_page] = _pagination_params();

    $annee = $annee_id ? Annee::find($annee_id) : Annee::enCours();
    $lignes = [];
    if ($annee) {
        $where = ["i.annee_universitaire_id = ?", "i.statut = 'en cours'"];
        $params = [$annee->id_annee];
        if ($filiere_id) { $where[] = 'i.filiere_id = ?'; $params[] = $filiere_id; }
        if ($mois) {
            $where[] = 'EXISTS (SELECT 1 FROM mois_paye mp WHERE mp.paiement_id = p.id_paiement AND mp.mois = ?)';
            $params[] = $mois;
        }
        $rows = q_all(
            'SELECT f.code_filiere, n.libelle, n.ordre, COUNT(DISTINCT i.id_inscription) AS nb,
                    COALESCE(SUM(p.montant_total), 0) AS ca
             FROM inscription i
             JOIN filiere f ON f.id_filiere = i.filiere_id
             JOIN niveau n ON n.id_niveau = i.niveau_id
             LEFT JOIN paiement p ON p.inscription_id = i.id_inscription
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY f.code_filiere, n.libelle, n.ordre
             ORDER BY f.code_filiere, n.ordre',
            $params
        );
        foreach ($rows as $r) {
            // Taux : étudiants à jour / total
            $inscs = Inscription::fromRows(q_all(
                "SELECT i.* FROM inscription i JOIN filiere f ON f.id_filiere = i.filiere_id JOIN niveau n ON n.id_niveau = i.niveau_id
                 WHERE i.annee_universitaire_id = ? AND i.statut = 'en cours' AND f.code_filiere = ? AND n.libelle = ?",
                [$annee->id_annee, $r['code_filiere'], $r['libelle']]
            ));
            $a_jour = count(array_filter($inscs, fn($i) => statut_inscription($i)['statut'] === 'a_jour'));
            $nb = (int) $r['nb'];
            $lignes[] = [
                'filiere' => $r['code_filiere'], 'niveau' => $r['libelle'], 'nb' => $nb,
                'ca' => (float) $r['ca'], 'taux' => $nb ? (int) round(100 * $a_jour / $nb) : 0,
            ];
        }
    }
    [$lignes_page, $pagination] = paginer_lignes($lignes, $page, $per_page);
    render('rapports/etat_paiements', [
        'annee' => $annee, 'lignes' => $lignes_page, 'pagination' => $pagination,
        'annees' => Annee::toutes(), 'filieres' => Filiere::toutes(),
        'filiere_id' => $filiere_id, 'mois' => $mois, 'mois_liste' => NOMS_MOIS,
        'page' => $pagination['page'], 'per_page' => $per_page,
    ]);
}

/** Tous les étudiants en retard de l'année en cours. */
function _liste_retards(?Annee $annee, bool $triParNom): array
{
    $res = [];
    if (!$annee) return $res;
    foreach (Inscription::where("annee_universitaire_id = ? AND statut = 'en cours'", [$annee->id_annee]) as $insc) {
        $st = statut_inscription($insc);
        if ($st['statut'] === 'en_retard') $res[] = ['inscription' => $insc, 'statut' => $st];
    }
    usort($res, function ($a, $b) use ($triParNom) {
        $c = $b['statut']['nb_mois_impayes'] <=> $a['statut']['nb_mois_impayes'];
        if ($c === 0 && $triParNom) $c = strcmp((string) $b['inscription']->etudiant->nom, (string) $a['inscription']->etudiant->nom);
        return $c;
    });
    return $res;
}

function rapports_impayes(): void
{
    login_required();
    $annee = Annee::enCours();
    $page = max(arg_int('page') ?? 1, 1);
    $per_page = arg_int('per_page') ?? 20;
    if (!in_array($per_page, [10, 20, 50, 100], true)) $per_page = 20;
    $tous = _liste_retards($annee, true);
    $total = count($tous);
    $total_pages = max(intdiv($total + $per_page - 1, $per_page), 1);
    $page = min($page, $total_pages);
    $debut = ($page - 1) * $per_page;
    render('rapports/impayes', [
        'annee' => $annee, 'en_retard' => array_slice($tous, $debut, $per_page), 'total_en_retard' => $total,
        'page' => $page, 'per_page' => $per_page, 'total_pages' => $total_pages,
        'premier_resultat' => $total ? $debut + 1 : 0, 'dernier_resultat' => min($debut + $per_page, $total),
    ]);
}

function rapports_effectifs(): void
{
    login_required();
    $annee = Annee::enCours();
    [$page, $per_page] = _pagination_params();
    $lignes = [];
    if ($annee) {
        $rows = q_all(
            'SELECT f.code_filiere, n.libelle, n.ordre, i.statut, COUNT(i.id_inscription) AS nb
             FROM inscription i JOIN filiere f ON f.id_filiere = i.filiere_id JOIN niveau n ON n.id_niveau = i.niveau_id
             WHERE i.annee_universitaire_id = ?
             GROUP BY f.code_filiere, n.libelle, n.ordre, i.statut
             ORDER BY f.code_filiere, n.ordre, i.statut',
            [$annee->id_annee]
        );
        foreach ($rows as $r) {
            $lignes[] = ['filiere' => $r['code_filiere'], 'niveau' => $r['libelle'], 'statut' => $r['statut'], 'nb' => (int) $r['nb']];
        }
    }
    [$lignes_page, $pagination] = paginer_lignes($lignes, $page, $per_page);
    render('rapports/effectifs', [
        'annee' => $annee, 'lignes' => $lignes_page, 'pagination' => $pagination,
        'page' => $pagination['page'], 'per_page' => $per_page,
    ]);
}

/** Export PDF de la liste des impayés. */
function rapports_impayes_pdf(): void
{
    login_required();
    $annee = Annee::enCours();
    $en_retard = _liste_retards($annee, false);

    $pdf = new MiniPdf('A4');
    $pdf->lm = $pdf->rm = $pdf->tm = $pdf->bm = 15;
    $pdf->addPage();
    $pdf->setFont(true, 14); $pdf->setColor('#173f56');
    $pdf->para('IS-INFO — Liste des impayés', 'C', 6);
    $pdf->setFont(false, 9); $pdf->setColor('#667985');
    $pdf->y += 1;
    $pdf->para('Année ' . ($annee ? $annee->libelle : '—') . ' · ' . count($en_retard) . ' étudiant(s) en retard', 'C', 4.5);
    $pdf->y += 4;
    $pdf->line($pdf->lm, $pdf->y, $pdf->lm + $pdf->contentWidth(), $pdf->y, '#173f56', 0.35);
    $pdf->y += 3;

    if (!$en_retard) {
        $pdf->setFont(false, 8); $pdf->setColor('#243542');
        $pdf->para('Aucun étudiant en retard.', 'L', 4);
    } else {
        $rows = [['Étudiant', 'Matricule', 'Classe', 'Mois impayés', 'Montant dû']];
        foreach ($en_retard as $item) {
            $etu = $item['inscription']->etudiant;
            $rows[] = [$etu->nom_complet, $etu->matricule, $item['inscription']->libelle_classe,
                implode(', ', $item['statut']['mois_impayes_libelle']), ariary($item['statut']['montant_du'])];
        }
        $pdf->table($rows, [45, 28, 40, 42, 25], ['header' => true, 'size' => 8, 'pad' => 1.4, 'plain_bold_color' => true]);
    }
    $pdf->send('impayes.pdf');
}
