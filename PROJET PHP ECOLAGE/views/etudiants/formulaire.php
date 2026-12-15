<?php
$title = ($etudiant ? 'Modifier' : 'Nouvel') . ' étudiant';
$crumb = 'Étudiants / ' . ($etudiant ? 'Modifier' : 'Nouveau');
$post = !empty($_POST);
$v = fn(string $cle, $defaut = '') => e(old($cle, $defaut));
?>
<div class="head">
  <div>
    <h1><?= $etudiant ? 'Modifier ' . e($etudiant->nom_complet) : 'Nouvel étudiant' ?></h1>
    <p><?= $etudiant ? "Mise à jour de la fiche et de l'inscription" : "Création d'une nouvelle fiche avec inscription" ?>. Les informations sont contrôlées automatiquement.</p>
  </div>
  <a href="<?= $etudiant ? url('etudiants/' . $etudiant->id_etudiant) : url('etudiants/') ?>" class="btn"><?= icon('arrow-left', 16) ?> Annuler</a>
</div>

<form method="POST" id="formEtudiant" enctype="multipart/form-data" novalidate>
  <div class="grid split">
    <div class="card">
      <div class="cardhead">
        <h3>Informations personnelles</h3>
        <span class="badge-req">* obligatoire</span>
      </div>
      <div class="formgrid">
        <div class="field full">
          <label for="matricule">Matricule <span class="req">*</span></label>
          <div style="display:flex;gap:8px;align-items:center">
            <input id="matricule" type="text" name="matricule" required minlength="3" maxlength="20"
                   pattern="[A-Za-z0-9][A-Za-z0-9._/-]{2,19}"
                   value="<?= $v('matricule', $etudiant ? $etudiant->matricule : ($matricule_auto ?: '')) ?>"
                   placeholder="IS-2026-0042" autocomplete="off"
                   <?= !$etudiant ? 'class="auto-gen"' : '' ?>>
            <?php if (!$etudiant): ?>
            <button type="button" class="btn sm" id="btnRegenMat" title="Régénérer"><?= icon('refresh', 14) ?></button>
            <?php endif; ?>
          </div>
        </div>

        <div class="field">
          <label for="nom">Nom <span class="req">*</span></label>
          <input id="nom" type="text" name="nom" required maxlength="100"
                 value="<?= $v('nom', $etudiant ? $etudiant->nom : '') ?>"
                 placeholder="RAKOTO" style="text-transform:uppercase" autocomplete="family-name">
        </div>

        <div class="field">
          <label for="prenom">Prénom <span class="req">*</span></label>
          <input id="prenom" type="text" name="prenom" required maxlength="100"
                 value="<?= $v('prenom', $etudiant ? $etudiant->prenom : '') ?>"
                 placeholder="Jean" autocomplete="given-name">
        </div>

        <div class="field">
          <label for="sexe">Sexe</label>
          <select id="sexe" name="sexe">
            <option value="">— Non renseigné —</option>
            <option value="masculin" <?= sel(($etudiant && $etudiant->sexe === 'masculin') || $sexe === 'masculin') ?>>Masculin</option>
            <option value="féminin" <?= sel(($etudiant && $etudiant->sexe === 'féminin') || $sexe === 'féminin') ?>>Féminin</option>
          </select>
        </div>

        <div class="field">
          <label for="date_naissance">Date de naissance</label>
          <input id="date_naissance" type="date" name="date_naissance" max="<?= e($max_birth_date) ?>"
                 value="<?= $v('date_naissance', $etudiant && $etudiant->date_naissance ? substr($etudiant->date_naissance, 0, 10) : '') ?>">
          <span id="ageLive" class="sr-only" aria-live="polite"></span>
        </div>

        <div class="field">
          <label for="telephone">Téléphone</label>
          <input id="telephone" type="tel" name="telephone" inputmode="numeric" maxlength="10" minlength="10"
                 pattern="0[3][2-4][0-9]{7}|0[0-9]{9}"
                 value="<?= $v('telephone', $etudiant ? $etudiant->telephone : '') ?>"
                 placeholder="0321234567" autocomplete="tel">
        </div>

        <div class="field">
          <label for="email">Email</label>
          <input id="email" type="email" name="email" maxlength="120"
                 value="<?= $v('email', $etudiant ? $etudiant->email : '') ?>"
                 placeholder="nom@domaine.mg" autocomplete="email">
        </div>

        <div class="field full">
          <label for="adresse">Adresse</label>
          <textarea id="adresse" name="adresse" maxlength="255" rows="2" placeholder="Lot, rue, quartier, commune…"><?= $v('adresse', $etudiant ? $etudiant->adresse : '') ?></textarea>
        </div>

        <div class="field full">
          <label for="photo">Photo (optionnelle)</label>
          <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          <div id="photoPreview" style="margin-top:10px;display:none">
            <img id="photoPreviewImg" alt="Aperçu" style="width:96px;height:96px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
          </div>
          <?php if ($etudiant && $etudiant->photo): ?>
          <div style="margin-top:8px;display:flex;align-items:center;gap:10px">
            <img src="<?= asset('uploads/photos/' . rawurlencode($etudiant->photo)) ?>" alt="Photo actuelle"
                 style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid var(--line)">
            <label style="display:flex;align-items:center;gap:6px;font-size:13px">
              <input type="checkbox" name="supprimer_photo" value="1"> Supprimer la photo actuelle
            </label>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="cardhead">
        <h3><?= $etudiant && $inscription ? 'Inscription en cours' : 'Inscription (année académique)' ?></h3>
        <span class="badge-req">* obligatoire</span>
      </div>
      <div class="formgrid">
        <div class="field full">
          <label>Année universitaire <span class="req">*</span></label>
          <select name="annee_id" id="annee_id" required <?= $etudiant && $inscription ? 'disabled' : '' ?>>
            <option value="">— Sélectionner —</option>
            <?php foreach ($annees as $a): ?>
            <option value="<?= $a->id_annee ?>" <?= sel(
                (string) old('annee_id', '') === (string) $a->id_annee
                || (!$post && $inscription && (int) $inscription->annee_universitaire_id === (int) $a->id_annee)
                || (!$post && !$inscription && $annee_courante && (int) $annee_courante->id_annee === (int) $a->id_annee)
            ) ?>>
              <?= e($a->libelle) ?><?= $a->est_en_cours ? ' (en cours)' : '' ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if ($etudiant && $inscription): ?><input type="hidden" name="annee_id" value="<?= $inscription->annee_universitaire_id ?>"><?php endif; ?>
        </div>

        <div class="field">
          <label>Filière <span class="req">*</span></label>
          <select name="filiere_id" id="filiere_id" required>
            <option value="">— Sélectionner —</option>
            <?php foreach ($filieres as $f): ?>
            <option value="<?= $f->id_filiere ?>" data-code="<?= e($f->code_filiere) ?>" <?= sel(
                (string) old('filiere_id', '') === (string) $f->id_filiere
                || (!$post && $inscription && (int) $inscription->filiere_id === (int) $f->id_filiere)
            ) ?>>
              <?= e($f->code_filiere) ?> — <?= e($f->nom_filiere) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label>Niveau <span class="req">*</span></label>
          <select name="niveau_id" id="niveau_id" required>
            <option value="">— Sélectionner —</option>
            <?php foreach ($niveaux as $n): ?>
            <option value="<?= $n->id_niveau ?>" data-ordre="<?= e($n->ordre) ?>" <?= sel(
                (string) old('niveau_id', '') === (string) $n->id_niveau
                || (!$post && $inscription && (int) $inscription->niveau_id === (int) $n->id_niveau)
            ) ?>>
              <?= e($n->libelle) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label>Code classe <span class="req">*</span></label>
          <input name="code_classe" id="code_classe" type="text" maxlength="20" required readonly
                 value="<?= e($inscription && $inscription->code_classe ? $inscription->code_classe : ($code_classe_suggestion ?: '')) ?>"
                 placeholder="Généré selon la promotion" style="text-transform:uppercase">
          <span class="sr-only" id="codeClasseHint" aria-live="polite"></span>
        </div>

        <div class="field full">
          <label>Tarif mensuel (automatique)</label>
          <input type="text" id="tarif_affiche" readonly value="<?= $inscription ? ariary($inscription->montant_mensuel) : '—' ?>">
        </div>

        <?php if ($inscription): ?>
        <div class="field full">
          <label>Statut</label>
          <select name="statut">
            <option value="en cours" <?= sel($inscription->statut === 'en cours') ?>>En cours</option>
            <option value="abandonné" <?= sel($inscription->statut === 'abandonné') ?>>Abandonné</option>
          </select>
        </div>
        <?php else: ?>
        <input type="hidden" name="statut" value="en cours">
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div style="margin-top:18px">
    <button type="submit" class="btn primary"><?= icon('check', 17) ?> <?= $etudiant ? 'Enregistrer les modifications' : "Créer l'étudiant" ?></button>
  </div>
</form>

<?php section('scripts'); ?>
<script>
(function(){
  const BASE = window.APP_BASE || '';
  const selNiveau = document.getElementById('niveau_id');
  const tarifEl = document.getElementById('tarif_affiche');
  const filiereSel = document.getElementById('filiere_id');
  const codeClasse = document.getElementById('code_classe');
  const dateN = document.getElementById('date_naissance');
  const ageLive = document.getElementById('ageLive');
  const photoIn = document.getElementById('photo');
  const previewBox = document.getElementById('photoPreview');
  const previewImg = document.getElementById('photoPreviewImg');
  const matriculeIn = document.getElementById('matricule');
  const anneeSel = document.getElementById('annee_id');
  const codeClasseHint = document.getElementById('codeClasseHint');
  const codeClasseUrl = <?= json_encode(url('etudiants/api/code-classe')) ?>;
  const etudiantId = <?= $etudiant ? (int) $etudiant->id_etudiant : 'null' ?>;

  async function majTarif(){
    if(!selNiveau.value){ tarifEl.value='—'; return; }
    try{
      const r = await fetch(`${BASE}/etudiants/api/tarif/${selNiveau.value}`);
      if(!r.ok) throw new Error();
      const d = await r.json();
      tarifEl.value = d.montant_fmt || '— (tarif non défini)';
    }catch(e){ tarifEl.value='—'; }
  }

  // Âge en direct
  function calcAge(){
    if(!dateN.value){ ageLive.textContent=''; return; }
    const d = new Date(dateN.value + 'T00:00:00');
    if(isNaN(d)){ ageLive.textContent=''; return; }
    const t = new Date();
    let age = t.getFullYear() - d.getFullYear();
    const m = t.getMonth() - d.getMonth();
    if(m < 0 || (m === 0 && t.getDate() < d.getDate())) age--;
    ageLive.textContent = 'Âge : ' + age + ' an' + (age > 1 ? 's' : '');
    ageLive.style.color = age < 15 ? 'var(--red)' : 'var(--green)';
  }
  dateN?.addEventListener('change', calcAge);
  dateN?.addEventListener('input', calcAge);
  calcAge();

  // Aperçu photo
  photoIn?.addEventListener('change', function(){
    const f = this.files && this.files[0];
    if(!f){ previewBox.style.display='none'; return; }
    if(f.size > 2*1024*1024){ alert('Photo trop volumineuse (max 2 Mo).'); this.value=''; previewBox.style.display='none'; return; }
    previewImg.src = URL.createObjectURL(f);
    previewBox.style.display = 'block';
  });

  // Téléphone : chiffres seulement
  const phone = document.getElementById('telephone');
  phone?.addEventListener('input', ()=>{ phone.value = phone.value.replace(/\D/g,'').slice(0,10); });

  // Normalisations
  const email = document.getElementById('email');
  email?.addEventListener('blur', ()=> email.value = email.value.trim().toLowerCase());
  const nom = document.getElementById('nom');
  nom?.addEventListener('blur', ()=> nom.value = nom.value.trim().replace(/\s+/g,' ').toUpperCase());
  const prenom = document.getElementById('prenom');
  prenom?.addEventListener('blur', ()=> prenom.value = prenom.value.trim().toLowerCase().replace(/(^|[\s\-'])[a-zà-ÿ]/g, m=>m.toUpperCase()).replace(/\s+/g,' '));

  // Code classe calculé par le serveur à partir de la promotion choisie.
  let codeRequest = null;
  async function majCodeClasse(){
    if(!filiereSel?.value || !anneeSel?.value || !selNiveau?.value){
      codeClasse.value = '';
      codeClasseHint.textContent = 'Sélectionnez la promotion, la filière et le niveau pour générer le code.';
      return;
    }
    const params = new URLSearchParams({ filiere_id: filiereSel.value, annee_id: anneeSel.value, niveau_id: selNiveau.value });
    if(etudiantId) params.set('etudiant_id', etudiantId);
    const requestId = Symbol('code-classe');
    codeRequest = requestId;
    codeClasseHint.textContent = 'Génération du code de classe…';
    try{
      const response = await fetch(`${codeClasseUrl}?${params.toString()}`, {headers:{'Accept':'application/json'}});
      if(!response.ok) throw new Error('Réponse serveur invalide');
      const data = await response.json();
      if(codeRequest !== requestId) return;
      codeClasse.value = data.code_classe || '';
      codeClasseHint.textContent = data.code_classe
        ? `Code ${data.code_classe} — promotion ${data.promotion}. ${data.message || ''}`
        : (data.message || 'Code de classe indisponible.');
    }catch(error){
      if(codeRequest !== requestId) return;
      codeClasse.value = '';
      codeClasseHint.textContent = 'Impossible de générer le code. Vérifiez votre connexion puis réessayez.';
    }
  }
  filiereSel?.addEventListener('change', majCodeClasse);
  anneeSel?.addEventListener('change', majCodeClasse);
  selNiveau?.addEventListener('change', ()=>{ majTarif(); majCodeClasse(); });
  if(filiereSel?.value && anneeSel?.value && selNiveau?.value && !codeClasse.value){
    majCodeClasse();
  }

  // Régénérer matricule
  document.getElementById('btnRegenMat')?.addEventListener('click', async ()=>{
    try{
      const r = await fetch(`${BASE}/etudiants/api/matricule-suivant`);
      if(r.ok){
        const d = await r.json();
        if(d.matricule) matriculeIn.value = d.matricule;
      }
    }catch(e){}
  });

  document.getElementById('formEtudiant')?.addEventListener('submit', function(e){
    if(!this.checkValidity()){ e.preventDefault(); this.reportValidity(); }
  });
})();
</script>
<style>
.req { color: var(--red, #c0392b); font-weight: 700; }
.badge-req { font-size: 12px; color: var(--muted); }
.auto-gen { background: #f8fafc !important; }
</style>
<?php endsection(); ?>
