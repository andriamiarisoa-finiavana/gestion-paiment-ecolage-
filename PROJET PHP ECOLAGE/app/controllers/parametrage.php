<?php
/** Paramétrage : années, filières, niveaux + tarifs, paramètres (routes/parametrage.py). */

/** Conserve l'onglet actif après une action POST. */
function _retour_onglet(string $nom): void
{
    redirect(url('parametrage/', ['tab' => $nom]) . "#tab-$nom");
}

function parametrage_index(): void
{
    login_required();
    $onglet = arg_str('tab', 'annees');
    if (!in_array($onglet, ['annees', 'filieres', 'niveaux'], true)) $onglet = 'annees';
    render('parametrage/index', [
        'onglet' => $onglet,
        'annees' => Annee::toutes(),
        'filieres' => Filiere::toutes(),
        'niveaux' => Niveau::tous(),
    ]);
}

function _montant_valide(string $raw, bool $strictementPositif): ?string
{
    $raw = str_replace([' ', ','], ['', '.'], trim($raw));
    if ($raw === '' || !preg_match('/^\d+(\.\d+)?$/', $raw)) return null;
    $c = to_cents($raw);
    if ($strictementPositif && $c <= 0) return null;
    return cents_str($c);
}

function parametrage_settings(): void
{
    login_required();
    if (is_post()) {
        $valeurs = [];
        foreach (['droit_inscription' => "droit d'inscription", 'frais_generaux' => 'frais généraux'] as $cle => $label) {
            $v = _montant_valide(form_str($cle, '0'), false);
            if ($v === null) {
                flash("Montant $label invalide.", 'danger');
                redirect(url('parametrage/settings'));
            }
            $valeurs[$cle] = $v;
        }
        $jour = trim(form_str('jour_rappel', '5'));
        if (!preg_match('/^\d+$/', $jour) || (int) $jour < 1 || (int) $jour > 28) {
            flash('Jour de rappel invalide (1-28).', 'danger');
            redirect(url('parametrage/settings'));
        }
        db_transaction(function () use ($valeurs, $jour) {
            Parametre::set('nom_etablissement', trim(form_str('nom_etablissement')));
            Parametre::set('nom_application', trim(form_str('nom_application')));
            foreach ($valeurs as $c => $v) Parametre::set($c, $v);
            Parametre::set('jour_rappel_email', (string) (int) $jour);
            Journal::log('Paramètres', 'Configuration', 'Paramètres mis à jour', nom_utilisateur());
        });
        flash('Paramètres enregistrés.', 'success');
        redirect(url('parametrage/settings'));
    }
    $nom_application = Parametre::get('nom_application', 'Gestion Paiement Écolage ISINFO');
    if (mb_strtolower(trim($nom_application)) === mb_strtolower('IS-INFO Écolage Nexus')) {
        $nom_application = 'Gestion Paiement Écolage ISINFO';
    }
    render('parametrage/settings', [
        'nom_etablissement' => Parametre::get('nom_etablissement', "Institut Supérieur d'Informatique (IS-INFO)"),
        'nom_application' => $nom_application,
        'jour_rappel' => Parametre::get('jour_rappel_email', '5'),
        'droit_inscription' => Parametre::get('droit_inscription', '0'),
        'frais_generaux' => Parametre::get('frais_generaux', '0'),
    ]);
}

/* ---- Années ---- */
function _parse_dates_annee(): array
{
    $libelle = trim(form_str('libelle'));
    $d1 = trim(form_str('date_debut'));
    $d2 = trim(form_str('date_fin'));
    if ($libelle === '' || $d1 === '' || $d2 === '') {
        return [null, null, null, 'Tous les champs année sont obligatoires.'];
    }
    if (!date_valide($d1) || !date_valide($d2)) {
        return [null, null, null, 'Dates invalides : format de date incorrect.'];
    }
    if ($d2 <= $d1) {
        return [null, null, null, 'Dates invalides : La date de fin doit être après le début.'];
    }
    return [$libelle, $d1, $d2, null];
}

function parametrage_annee_ajouter(): void
{
    login_required();
    [$libelle, $d1, $d2, $err] = _parse_dates_annee();
    if ($err) { flash($err, 'danger'); _retour_onglet('annees'); }
    if (Annee::first('libelle = ?', [$libelle])) { flash("L'année « $libelle » existe déjà.", 'danger'); _retour_onglet('annees'); }
    q_insert('annee_universitaire', ['libelle' => $libelle, 'date_debut' => $d1, 'date_fin' => $d2]);
    Journal::log('Création', "Année $libelle", null, nom_utilisateur());
    flash("Année $libelle ajoutée.", 'success');
    _retour_onglet('annees');
}

function parametrage_annee_modifier(): void
{
    login_required();
    $id = form_int('id_annee');
    Annee::findOr404($id);
    [$libelle, $d1, $d2, $err] = _parse_dates_annee();
    if ($err) { flash($err, 'danger'); _retour_onglet('annees'); }
    if (Annee::first('libelle = ? AND id_annee <> ?', [$libelle, $id])) { flash("L'année « $libelle » existe déjà.", 'danger'); _retour_onglet('annees'); }
    q_update('annee_universitaire', ['libelle' => $libelle, 'date_debut' => $d1, 'date_fin' => $d2], 'id_annee = ?', [$id]);
    Journal::log('Modification', "Année $libelle", null, nom_utilisateur());
    flash("Année $libelle mise à jour.", 'success');
    _retour_onglet('annees');
}

function parametrage_annee_supprimer(int $id): void
{
    login_required();
    $a = Annee::findOr404($id);
    if ($a->nbInscriptions() > 0) { flash('Impossible : des inscriptions y sont liées.', 'danger'); _retour_onglet('annees'); }
    Journal::log('Suppression', "Année {$a->libelle}", null, nom_utilisateur());
    q('DELETE FROM annee_universitaire WHERE id_annee = ?', [$id]);
    flash('Année supprimée.', 'info');
    _retour_onglet('annees');
}

/* ---- Filières ---- */
function _parse_filiere(): array
{
    $nom = clean_spaces(form_str('nom_filiere'));
    $code = strtoupper(trim(form_str('code_filiere')));
    if ($nom === '' || $code === '') return [null, null, 'Code et nom de filière obligatoires.'];
    if (!preg_match('/^[A-Z0-9]{2,6}$/', $code)) return [null, null, 'Code filière : 2 à 6 caractères majuscules/chiffres.'];
    return [$code, $nom, null];
}

function parametrage_filiere_ajouter(): void
{
    login_required();
    [$code, $nom, $err] = _parse_filiere();
    if ($err) { flash($err, 'danger'); _retour_onglet('filieres'); }
    if (Filiere::first('code_filiere = ?', [$code])) { flash("Le code « $code » existe déjà.", 'danger'); _retour_onglet('filieres'); }
    q_insert('filiere', ['nom_filiere' => $nom, 'code_filiere' => $code]);
    Journal::log('Création', "Filière $code", $nom, nom_utilisateur());
    flash("Filière $code ajoutée.", 'success');
    _retour_onglet('filieres');
}

function parametrage_filiere_modifier(): void
{
    login_required();
    $id = form_int('id_filiere');
    Filiere::findOr404($id);
    [$code, $nom, $err] = _parse_filiere();
    if ($err) { flash($err, 'danger'); _retour_onglet('filieres'); }
    if (Filiere::first('code_filiere = ? AND id_filiere <> ?', [$code, $id])) { flash("Le code « $code » existe déjà.", 'danger'); _retour_onglet('filieres'); }
    q_update('filiere', ['code_filiere' => $code, 'nom_filiere' => $nom], 'id_filiere = ?', [$id]);
    Journal::log('Modification', "Filière $code", $nom, nom_utilisateur());
    flash("Filière $code mise à jour.", 'success');
    _retour_onglet('filieres');
}

function parametrage_filiere_supprimer(int $id): void
{
    login_required();
    $f = Filiere::findOr404($id);
    if ($f->nbInscriptions() > 0) { flash('Impossible : des inscriptions y sont liées.', 'danger'); _retour_onglet('filieres'); }
    Journal::log('Suppression', "Filière {$f->code_filiere}", null, nom_utilisateur());
    q('DELETE FROM filiere WHERE id_filiere = ?', [$id]);
    flash('Filière supprimée.', 'info');
    _retour_onglet('filieres');
}

/* ---- Niveaux (+ tarif en même temps) ---- */
function _parse_montant(): array
{
    $raw = form_str('montant_mensuel');
    if (trim($raw) === '') return [null, 'Montant mensuel obligatoire.'];
    $v = _montant_valide($raw, true);
    return $v === null ? [null, 'Montant invalide (montant positif attendu).'] : [$v, null];
}

function _parse_ordre(): array
{
    $ordre = form_int('ordre');
    if ($ordre === null || $ordre < 1 || $ordre > 20) return [null, "L'ordre du niveau doit être compris entre 1 et 20."];
    return [$ordre, null];
}

function parametrage_niveau_ajouter(): void
{
    login_required();
    $libelle = trim(form_str('libelle'));
    [$ordre, $oerr] = _parse_ordre();
    if ($libelle === '') { flash('Libellé du niveau obligatoire.', 'danger'); _retour_onglet('niveaux'); }
    if ($oerr) { flash($oerr, 'danger'); _retour_onglet('niveaux'); }
    if (Niveau::first('libelle = ?', [$libelle])) { flash("Le niveau « $libelle » existe déjà.", 'danger'); _retour_onglet('niveaux'); }
    [$montant, $err] = _parse_montant();
    if ($err) { flash($err, 'danger'); _retour_onglet('niveaux'); }
    db_transaction(function () use ($libelle, $ordre, $montant) {
        $id = q_insert('niveau', ['libelle' => $libelle, 'ordre' => $ordre]);
        q_insert('tarif', ['niveau_id' => $id, 'montant_mensuel' => $montant]);
        Journal::log('Création', "Niveau $libelle", "$montant Ar/mois", nom_utilisateur());
    });
    flash("Niveau $libelle et tarif ajoutés.", 'success');
    _retour_onglet('niveaux');
}

function parametrage_niveau_modifier(): void
{
    login_required();
    $id = form_int('id_niveau');
    $n = Niveau::findOr404($id);
    $libelle = trim(form_str('libelle'));
    [$ordre, $oerr] = _parse_ordre();
    if ($libelle === '') { flash('Libellé du niveau obligatoire.', 'danger'); _retour_onglet('niveaux'); }
    if ($oerr) { flash($oerr, 'danger'); _retour_onglet('niveaux'); }
    if (Niveau::first('libelle = ? AND id_niveau <> ?', [$libelle, $id])) { flash("Le niveau « $libelle » existe déjà.", 'danger'); _retour_onglet('niveaux'); }
    [$montant, $err] = _parse_montant();
    if ($err) { flash($err, 'danger'); _retour_onglet('niveaux'); }
    db_transaction(function () use ($n, $id, $libelle, $ordre, $montant) {
        q_update('niveau', ['libelle' => $libelle, 'ordre' => $ordre], 'id_niveau = ?', [$id]);
        if ($n->tarif) {
            q('UPDATE tarif SET montant_mensuel = ? WHERE id_tarif = ?', [$montant, $n->tarif->id_tarif]);
        } else {
            q_insert('tarif', ['niveau_id' => $id, 'montant_mensuel' => $montant]);
        }
        Journal::log('Modification', "Niveau $libelle", "$montant Ar/mois", nom_utilisateur());
    });
    flash("Niveau $libelle mis à jour.", 'success');
    _retour_onglet('niveaux');
}

function parametrage_niveau_supprimer(int $id): void
{
    login_required();
    $n = Niveau::findOr404($id);
    if ($n->nbInscriptions() > 0) { flash('Impossible : des inscriptions y sont liées.', 'danger'); _retour_onglet('niveaux'); }
    db_transaction(function () use ($n, $id) {
        q('DELETE FROM tarif WHERE niveau_id = ?', [$id]);
        Journal::log('Suppression', "Niveau {$n->libelle}", null, nom_utilisateur());
        q('DELETE FROM niveau WHERE id_niveau = ?', [$id]);
    });
    flash('Niveau supprimé.', 'info');
    _retour_onglet('niveaux');
}

/* ---- Tarifs (par niveau uniquement) ---- */
function parametrage_tarif_ajouter(): void
{
    login_required();
    $niveau_id = form_int('niveau_id');
    if (!$niveau_id || !Niveau::find($niveau_id)) { flash('Le niveau sélectionné est introuvable.', 'danger'); _retour_onglet('niveaux'); }
    [$montant, $err] = _parse_montant();
    if ($err) { flash($err, 'danger'); _retour_onglet('niveaux'); }
    $existant = Tarif::first('niveau_id = ?', [$niveau_id]);
    if ($existant) {
        q('UPDATE tarif SET montant_mensuel = ? WHERE id_tarif = ?', [$montant, $existant->id_tarif]);
        $msg = 'Tarif mis à jour.';
    } else {
        q_insert('tarif', ['niveau_id' => $niveau_id, 'montant_mensuel' => $montant]);
        $msg = 'Tarif ajouté.';
    }
    Journal::log('Tarif', "Niveau #$niveau_id", "$montant Ar/mois", nom_utilisateur());
    flash($msg, 'success');
    _retour_onglet('niveaux');
}

function parametrage_tarif_supprimer(int $id): void
{
    login_required();
    $t = Tarif::findOr404($id);
    if ($t->niveau && $t->niveau->nbInscriptions() > 0) {
        flash('Impossible : des inscriptions utilisent ce niveau/tarif.', 'danger');
        _retour_onglet('niveaux');
    }
    Journal::log('Suppression', "Tarif #$id", null, nom_utilisateur());
    q('DELETE FROM tarif WHERE id_tarif = ?', [$id]);
    flash('Tarif supprimé.', 'info');
    _retour_onglet('niveaux');
}
