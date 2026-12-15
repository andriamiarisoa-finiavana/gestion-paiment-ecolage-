<?php $title = 'Paramètres'; $crumb = 'Paramétrage / Paramètres'; ?>
<div class="head">
  <div>
    <h1>Paramètres généraux</h1>
    <p>Informations établissement et frais uniques</p>
  </div>
  <a href="<?= url('parametrage/') ?>" class="btn"><?= icon('arrow-left', 16) ?> Retour</a>
</div>

<form method="POST">
  <div class="grid split">
    <div class="card">
      <div class="cardhead"><h3>Établissement</h3></div>
      <div class="formgrid">
        <div class="field full">
          <label>Nom de l'établissement</label>
          <input name="nom_etablissement" value="<?= e($nom_etablissement) ?>" maxlength="200" required>
        </div>
        <div class="field full">
          <label>Nom de l'application</label>
          <input name="nom_application" value="<?= e($nom_application) ?>" maxlength="120">
        </div>
      </div>
    </div>

    <div class="card">
      <div class="cardhead"><h3>Frais uniques (1ʳᵉ inscription)</h3></div>
      <div class="note" style="margin-top:0;margin-bottom:12px">
        Ces 2 montants ne sont demandés <strong>qu'une seule fois dans toute la scolarité</strong>, lors de la première inscription. Ils ne sont plus proposés en 2ᵉ année ni en redoublement.
      </div>
      <div class="formgrid">
        <div class="field">
          <label>Droit d'inscription (Ar)</label>
          <input name="droit_inscription" id="droit" value="<?= e($droit_inscription) ?>" pattern="[0-9]+([.,][0-9]+)?" placeholder="150000" required>
          <div class="hint" id="droitHint"></div>
        </div>
        <div class="field">
          <label>Frais généraux (Ar)</label>
          <input name="frais_generaux" id="frais" value="<?= e($frais_generaux) ?>" pattern="[0-9]+([.,][0-9]+)?" placeholder="50000" required>
          <div class="hint" id="fraisHint"></div>
        </div>
        <div class="field full">
          <label>Jour de rappel mensuel</label>
          <input type="number" name="jour_rappel" value="<?= e($jour_rappel) ?>" min="1" max="28" required>
          <div class="hint">
            Jour du mois (1–28) utilisé pour le rappel des impayés sur le tableau de bord
            et pour les futures notifications. Actuellement le rappel est affiché sur l'accueil
            (section « Étudiants en retard »).
          </div>
        </div>
      </div>
    </div>
  </div>
  <div style="margin-top:16px">
    <button type="submit" class="btn primary"><?= icon('check', 16) ?> Enregistrer les paramètres</button>
  </div>
</form>

<?php section('scripts'); ?>
<script>
function fmtAr(v){
  const n = parseFloat(String(v).replace(/\s/g,'').replace(',','.'));
  if(isNaN(n)) return '';
  return Math.round(n).toLocaleString('fr-FR') + ' Ar';
}
function checkZero(input, hint){
  const n = parseFloat(String(input.value).replace(/\s/g,'').replace(',','.')) || 0;
  if(n === 0){
    hint.textContent = 'Attention : montant à 0 — vérifiez que c\'est intentionnel.';
    hint.style.color = 'var(--red,#c0392b)';
  } else {
    hint.textContent = fmtAr(input.value);
    hint.style.color = '';
  }
}
const d = document.getElementById('droit');
const f = document.getElementById('frais');
const dh = document.getElementById('droitHint');
const fh = document.getElementById('fraisHint');
d?.addEventListener('input', ()=> checkZero(d, dh));
f?.addEventListener('input', ()=> checkZero(f, fh));
checkZero(d, dh);
checkZero(f, fh);
</script>
<?php endsection(); ?>
