<?php
/** Étudiants (routes/etudiants.py). */

function etudiants_liste(): void
{
    login_required();
    $q = trim(arg_str('q'));
    $filiere_id = arg_int('filiere_id');
    $niveau_id = arg_int('niveau_id');
    $statut_f = arg_str('statut');

    // Pagination : seules les valeurs proposées sont acceptées.
    $page = max(arg_int('page') ?? 1, 1);
    $per_page = arg_int('per_page') ?? 10;
    if (!in_array($per_page, [10, 20, 50], true)) {
        $per_page = 10;
    }

    $annee = Annee::enCours();
    if ($q !== '') {
        $like = "%$q%";
        $etudiants = Etudiant::where('matricule LIKE ? OR nom LIKE ? OR prenom LIKE ?', [$like, $like, $like], 'nom, prenom');
    } else {
        $etudiants = Etudiant::where('1=1', [], 'nom, prenom');
    }

    $complets = [];
    foreach ($etudiants as $etu) {
        $insc = $annee ? $etu->inscription_annee($annee->id_annee) : null;
        if ($filiere_id && (!$insc || (int) $insc->filiere_id !== $filiere_id)) continue;
        if ($niveau_id && (!$insc || (int) $insc->niveau_id !== $niveau_id)) continue;
        $st = statut_inscription($insc);
        if (in_array($statut_f, ['a_jour', 'en_retard', 'abandonne'], true) && $st['statut'] !== $statut_f) continue;
        $complets[] = ['etudiant' => $etu, 'inscription' => $insc, 'statut' => $st];
    }

    $total_resultats = count($complets);
    $total_pages = max(intdiv($total_resultats + $per_page - 1, $per_page), 1);
    $page = min($page, $total_pages);
    $debut = ($page - 1) * $per_page;

    render('etudiants/liste', [
        'resultats' => array_slice($complets, $debut, $per_page),
        'q' => $q,
        'filiere_id' => $filiere_id,
        'niveau_id' => $niveau_id,
        'statut_filtre' => $statut_f,
        'filieres' => Filiere::toutes(),
        'niveaux' => Niveau::tous(),
        'annee' => $annee,
        'page' => $page,
        'per_page' => $per_page,
        'total_pages' => $total_pages,
        'total_resultats' => $total_resultats,
        'premier_resultat' => $total_resultats ? $debut + 1 : 0,
        'dernier_resultat' => min($debut + $per_page, $total_resultats),
    ]);
}

function etudiants_fiche(int $id): void
{
    login_required();
    $etudiant = Etudiant::findOr404($id);
    $details = [];
    foreach ($etudiant->inscriptionsParAnnee() as $insc) {
        $details[] = [
            'inscription' => $insc,
            'statut' => statut_inscription($insc),
            'paiements' => $insc->paiements,
        ];
    }
    render('etudiants/fiche', ['etudiant' => $etudiant, 'inscriptions_detail' => $details]);
}

function etudiants_nouveau(): void
{
    login_required();
    _etudiant_formulaire(null);
}

function etudiants_modifier(int $id): void
{
    login_required();
    _etudiant_formulaire(Etudiant::findOr404($id));
}

/** Code de cohorte suivant (ex. IG44 -> IG45). */
function _next_code_classe(?string $code): ?string
{
    if (!preg_match('/^([A-Z]+)(\d+)$/', strtoupper((string) $code), $m)) {
        return null;
    }
    return $m[1] . ((int) $m[2] + 1);
}

/**
 * Code classe à partir de la promotion choisie.
 * Nouvelle cohorte : CODE_FILIERE + 2 derniers chiffres de l'année de début.
 * Progression : conserve le code précédent. Redoublement : code suivant.
 * Une inscription déjà existante conserve son code.
 */
function _code_classe_pour_inscription(?Filiere $filiere, ?Annee $annee, ?Niveau $niveau, ?Etudiant $etudiant = null): string
{
    if (!$filiere || !$annee || !$niveau) {
        return '';
    }
    if ($etudiant) {
        $existante = $etudiant->inscription_annee($annee->id_annee);
        if ($existante && $existante->code_classe) {
            return $existante->code_classe;
        }
        $prec = Inscription::fromRow(q_one(
            'SELECT i.* FROM inscription i JOIN annee_universitaire a ON a.id_annee = i.annee_universitaire_id
             WHERE i.etudiant_id = ? AND a.date_debut < ? ORDER BY a.date_debut DESC LIMIT 1',
            [$etudiant->id_etudiant, $annee->date_debut]
        ));
        if ($prec && $prec->code_classe) {
            if ($prec->niveau && (int) $niveau->ordre > (int) $prec->niveau->ordre) {
                return $prec->code_classe;
            }
            return _next_code_classe($prec->code_classe) ?: $prec->code_classe;
        }
    }
    $prefixe = substr(preg_replace('/[^A-Z]/', '', strtoupper((string) $filiere->code_filiere)), 0, 6);
    if ($prefixe === '') {
        return '';
    }
    return $prefixe . sprintf('%02d', ((int) substr($annee->date_debut, 0, 4)) % 100);
}

/** Matricule unique du type IS-YYYY-NNNN. */
function _generer_matricule(): string
{
    $prefix = 'IS-' . date('Y') . '-';
    $rows = q_all('SELECT matricule FROM etudiant WHERE matricule LIKE ? ORDER BY matricule DESC LIMIT 50', [$prefix . '%']);
    $max = 0;
    foreach ($rows as $r) {
        if (preg_match('/(\d+)$/', (string) $r['matricule'], $m)) {
            $max = max($max, (int) $m[1]);
        }
    }
    for ($i = 0; $i < 20; $i++) {
        $max++;
        $cand = $prefix . sprintf('%04d', $max);
        if (!q_val('SELECT COUNT(*) FROM etudiant WHERE matricule = ?', [$cand])) {
            return $cand;
        }
    }
    return $prefix . sprintf('%04d', $max + 1);
}

function _dossier_photos(): string
{
    return APP_ROOT . '/static/uploads/photos';
}

function _etudiant_formulaire(?Etudiant $etudiant): void
{
    $annees = Annee::toutes();
    $filieres = Filiere::toutes();
    $niveaux = Niveau::tous();
    $annee_courante = Annee::enCours();
    $inscription = null;
    $code_classe_suggestion = '';
    if ($etudiant && $annee_courante) {
        $inscription = $etudiant->inscription_annee($annee_courante->id_annee);
        if (!$inscription) {
            $prec = $etudiant->inscriptionsParAnnee();
            if ($prec && $prec[0]->code_classe) {
                $code_classe_suggestion = $prec[0]->code_classe;
            }
        }
    }
    $matricule_auto = $etudiant ? '' : _generer_matricule();
    $max_birth_date = date('Y-m-d', strtotime('-15 years'));

    $vue = function (array $extra = [], int $code = 200) use (&$etudiant, &$inscription, $annees, $filieres, $niveaux, $annee_courante, &$code_classe_suggestion, $matricule_auto, $max_birth_date) {
        render('etudiants/formulaire', $extra + [
            'etudiant' => $etudiant,
            'inscription' => $inscription,
            'annees' => $annees,
            'filieres' => $filieres,
            'niveaux' => $niveaux,
            'annee_courante' => $annee_courante,
            'code_classe_suggestion' => $code_classe_suggestion,
            'sexe' => $etudiant ? $etudiant->sexe : '',
            'matricule_auto' => $matricule_auto,
            'max_birth_date' => $max_birth_date,
        ], $code);
    };

    if (!is_post()) {
        $vue();
        return;
    }

    $matricule = strtoupper(clean_spaces(form_str('matricule')));
    $nom = normalize_nom(form_str('nom'));
    $prenom = normalize_prenom(form_str('prenom'));
    $sexe = mb_strtolower(clean_spaces(form_str('sexe'))) ?: null;
    $tel = preg_replace('/[ .-]/', '', trim(form_str('telephone'))) ?: null;
    $email = normalize_email(form_str('email'));
    $adresse = clean_spaces(form_str('adresse')) ?: null;
    $dn_str = trim(form_str('date_naissance'));
    $annee_id = form_int('annee_id');
    $filiere_id = form_int('filiere_id');
    $niveau_id = form_int('niveau_id');
    $statut_insc = form_str('statut', 'en cours');
    $code_classe_saisi = strtoupper(clean_spaces(form_str('code_classe')));

    $erreurs = [];
    [$ok, $msg] = validate_matricule($matricule);
    if (!$ok) $erreurs[] = $msg;
    if ($nom === '') {
        $erreurs[] = 'Le nom est obligatoire.';
    } elseif (!preg_match("/^[A-ZÀ-ÖØ-Þ][A-ZÀ-ÖØ-Þ .'-]*$/u", $nom)) {
        $erreurs[] = 'Le nom doit être saisi en majuscules.';
    }
    if ($prenom === '') $erreurs[] = 'Le prénom est obligatoire.';
    if ($sexe && !in_array($sexe, ['masculin', 'féminin'], true)) $erreurs[] = 'Le sexe doit être Masculin ou Féminin.';
    [$ok, $msg] = validate_phone($tel);
    if (!$ok) $erreurs[] = $msg;
    [$ok, $msg] = validate_email($email);
    if (!$ok) $erreurs[] = $msg;
    [$ok, $msg] = validate_address($adresse);
    if (!$ok) $erreurs[] = $msg;
    $existant = Etudiant::first('matricule = ?', [$matricule]);
    if ($existant && (!$etudiant || (int) $existant->id_etudiant !== (int) $etudiant->id_etudiant)) {
        $erreurs[] = "Le matricule « $matricule » est déjà utilisé.";
    }
    $date_naissance = null;
    if ($dn_str !== '') {
        if (date_valide($dn_str)) {
            $date_naissance = $dn_str;
            [$ok, $msg] = validate_birth_date($date_naissance, 15);
            if (!$ok) $erreurs[] = $msg;
        } else {
            $erreurs[] = 'Date de naissance invalide.';
        }
    }
    // L'inscription est obligatoire : filière + niveau + année.
    $annee_obj = $annee_id ? Annee::find($annee_id) : null;
    $filiere_obj = $filiere_id ? Filiere::find($filiere_id) : null;
    $niveau_obj = $niveau_id ? Niveau::find($niveau_id) : null;
    if (!$annee_id) $erreurs[] = "L'année universitaire est obligatoire.";
    elseif (!$annee_obj) $erreurs[] = "L'année universitaire sélectionnée n'existe pas.";
    if (!$filiere_id) $erreurs[] = 'La filière est obligatoire.';
    elseif (!$filiere_obj) $erreurs[] = "La filière sélectionnée n'existe pas.";
    if (!$niveau_id) $erreurs[] = 'Le niveau est obligatoire.';
    elseif (!$niveau_obj) $erreurs[] = "Le niveau sélectionné n'existe pas.";
    elseif (!$niveau_obj->tarif) $erreurs[] = "Aucun tarif défini pour le niveau « {$niveau_obj->libelle} ». Configurez-le dans Paramétrage.";

    // Le code classe est toujours déterminé côté serveur.
    if ($annee_obj && $filiere_obj && $niveau_obj) {
        $code_classe_saisi = _code_classe_pour_inscription($filiere_obj, $annee_obj, $niveau_obj, $etudiant);
    }
    if ($code_classe_saisi === '') {
        $erreurs[] = 'Impossible de générer le code classe. Vérifiez la filière, le niveau et la promotion sélectionnés.';
    } elseif (!preg_match('/^[A-Z]{1,6}\d{2,4}$/', $code_classe_saisi)) {
        $erreurs[] = 'Le code classe généré est invalide. Vérifiez le code de la filière dans Paramétrage.';
    }
    $code_classe_suggestion = $code_classe_saisi ?: $code_classe_suggestion;

    if ($erreurs) {
        foreach ($erreurs as $er) flash($er, 'danger');
        $vue(['sexe' => $sexe]);
        return;
    }

    $is_new = $etudiant === null;
    try {
        $id = db_transaction(function () use ($etudiant, $matricule, $nom, $prenom, $sexe, $date_naissance, $tel, $email, $adresse, $annee_id, $filiere_id, $niveau_id, $statut_insc, $code_classe_saisi, $is_new) {
            $data = [
                'matricule' => $matricule, 'nom' => $nom, 'prenom' => $prenom, 'sexe' => $sexe,
                'date_naissance' => $date_naissance, 'telephone' => $tel, 'email' => $email, 'adresse' => $adresse,
            ];
            $photo = $etudiant ? $etudiant->photo : null;

            // --- Photo ---
            if (form_str('supprimer_photo') === '1' && $photo) {
                $old = _dossier_photos() . '/' . basename($photo);
                if (is_file($old)) @unlink($old);
                $photo = null;
            }
            $f = $_FILES['photo'] ?? null;
            if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && $f['name'] !== '') {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $mime = function_exists('mime_content_type') ? (string) @mime_content_type($f['tmp_name']) : '';
                $mimeOk = $mime === '' || in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $mimeOk && $f['size'] <= 2 * 1024 * 1024) {
                    if ($photo) {
                        $old = _dossier_photos() . '/' . basename($photo);
                        if (is_file($old)) @unlink($old);
                    }
                    $safeMat = preg_replace('/[^A-Za-z0-9_.-]/', '_', $matricule ?: 'etu');
                    $nouveau = bin2hex(random_bytes(6)) . '_' . $safeMat . '.' . $ext;
                    if (!is_dir(_dossier_photos())) @mkdir(_dossier_photos(), 0775, true);
                    if (move_uploaded_file($f['tmp_name'], _dossier_photos() . '/' . $nouveau)) {
                        $photo = $nouveau;
                    }
                }
            }
            $data['photo'] = $photo;

            if ($is_new) {
                $id = q_insert('etudiant', $data);
            } else {
                $id = (int) $etudiant->id_etudiant;
                q_update('etudiant', $data, 'id_etudiant = ?', [$id]);
            }

            $insc = q_one('SELECT * FROM inscription WHERE etudiant_id = ? AND annee_universitaire_id = ?', [$id, $annee_id]);
            $statut = in_array($statut_insc, ['en cours', 'abandonné'], true) ? $statut_insc : 'en cours';
            if (!$insc) {
                q_insert('inscription', [
                    'etudiant_id' => $id, 'annee_universitaire_id' => $annee_id,
                    'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id,
                    'code_classe' => $code_classe_saisi, 'statut' => $statut,
                ]);
            } else {
                q_update('inscription', [
                    'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id,
                    'code_classe' => $insc['code_classe'] ?: $code_classe_saisi, 'statut' => $statut,
                ], 'id_inscription = ?', [$insc['id_inscription']]);
            }
            $nomComplet = trim("$nom $prenom");
            Journal::log(
                $is_new ? 'Création' : 'Modification', $nomComplet,
                ($is_new ? 'Nouvel étudiant' : 'Fiche mise à jour') . " — $matricule",
                nom_utilisateur()
            );
            return $id;
        });
    } catch (PDOException $ex) {
        flash("Impossible d'enregistrer l'étudiant : une inscription existe peut-être déjà pour cette année ou une donnée respecte une contrainte de la base. Vérifiez les champs puis réessayez.", 'danger');
        $code_classe_suggestion = $code_classe_saisi;
        $vue(['sexe' => $sexe], 409);
        return;
    }

    flash('Étudiant « ' . trim("$nom $prenom") . ' » enregistré.', 'success');
    redirect(url("etudiants/$id"));
}

function etudiants_api_matricule_suivant(): void
{
    login_required();
    json_response(['matricule' => _generer_matricule()]);
}

function etudiants_abandonner(int $id): void
{
    login_required();
    $etudiant = Etudiant::findOr404($id);
    $annee = Annee::enCours();
    if (!$annee) {
        flash('Aucune année en cours.', 'warning');
        redirect(url("etudiants/$id"));
    }
    $insc = $etudiant->inscription_annee($annee->id_annee);
    if (!$insc) {
        flash("Pas d'inscription pour l'année en cours.", 'warning');
        redirect(url("etudiants/$id"));
    }
    q("UPDATE inscription SET statut = 'abandonné' WHERE id_inscription = ?", [$insc->id_inscription]);
    Journal::log('Abandon', $etudiant->nom_complet, "Année {$annee->libelle}", nom_utilisateur());
    flash("{$etudiant->nom_complet} marqué abandonné.", 'info');
    redirect(url("etudiants/$id"));
}

function etudiants_api_code_classe(): void
{
    login_required();
    $filiere = Filiere::find(arg_int('filiere_id'));
    $annee = Annee::find(arg_int('annee_id'));
    $niveau = Niveau::find(arg_int('niveau_id'));
    $eid = arg_int('etudiant_id');
    $etudiant = $eid ? Etudiant::find($eid) : null;
    if (!($filiere && $annee && $niveau)) {
        json_response(['code_classe' => '', 'message' => 'Sélectionnez une promotion, une filière et un niveau.']);
    }
    json_response([
        'code_classe' => _code_classe_pour_inscription($filiere, $annee, $niveau, $etudiant),
        'promotion' => $annee->libelle,
        'filiere' => $filiere->code_filiere,
        'message' => 'Code généré automatiquement selon la promotion.',
    ]);
}

/** AJAX : tarif mensuel d'un niveau. */
function etudiants_api_tarif(int $niveau_id): void
{
    login_required();
    $niv = Niveau::find($niveau_id);
    if (!$niv) {
        json_response(['error' => 'Niveau introuvable'], 404);
    }
    $montant = $niv->montant_mensuel !== null ? (float) $niv->montant_mensuel : null;
    json_response([
        'niveau' => $niv->libelle,
        'montant' => $montant,
        'montant_fmt' => $montant !== null ? ariary($montant) : null,
    ]);
}
