<?php
$title = 'Nouveau paiement';
$crumb = 'Paiements / Nouveau';
$droit_du = $droit_deja_paye ? 0 : $droit_config;
$generaux_du = $generaux_deja_payes ? 0 : $generaux_config;
?>
<div class="head">
  <div>
    <h1>Nouveau paiement</h1>
    <p>Enregistrer un règlement en espèces</p>
  </div>
  <a href="<?= url('paiements/') ?>" class="btn"><?= icon('arrow-left', 16) ?> Retour</a>
</div>

<?php if (!$annee): ?>
<div class="alert red"><b>Aucune année en cours</b><p>Configurez une année universitaire d'abord.</p></div>
<?php endif; ?>

<?php if (!$etudiant): ?>
<div class="card">
  <div class="cardhead"><h3>1. Sélectionner l'étudiant</h3></div>
  <div class="field">
    <label for="liveSearch">Recherche (nom, prénom ou matricule)</label>
    <input type="search" id="liveSearch" value="<?= e($recherche) ?>"
           placeholder="Saisir au moins 2 caractères…" autofocus minlength="2" autocomplete="off">
    <div class="hint">Suggestions en direct pendant la saisie.</div>
  </div>
  <div id="liveSuggestions" class="suggestions" style="margin-top:10px">
    <?php if ($suggestions): ?>
      <?php foreach ($suggestions as $s): ?>
      <a class="suggestion" href="<?= url('paiements/nouveau', ['etudiant_id' => $s->id_etudiant]) ?>">
        <strong><?= e($s->nom_complet) ?></strong>
        <span class="muted" style="margin-left:8px"><?= e($s->matricule) ?></span>
      </a>
      <?php endforeach; ?>
    <?php elseif ($recherche): ?>
      <p class="muted" style="padding:10px 14px">Aucun étudiant trouvé pour « <?= e($recherche) ?> ».</p>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>

<div class="grid split payment-layout">
  <div class="card payment-student-card">
    <div class="cardhead"><h3>1. Informations de l’étudiant</h3></div>
    <div class="student payment-student" style="margin-bottom:16px">
      <span class="mini"><?= e($etudiant->initiales) ?></span>
      <div>
        <strong><?= e($etudiant->nom_complet) ?></strong>
        <div class="muted"><?= e($etudiant->matricule) ?></div>
      </div>
    </div>
    <?php if ($inscription): ?>
    <p><strong><?= e($inscription->libelle_classe) ?></strong></p>
    <p>Tarif mensuel : <span class="money" id="tarifLabel"><?= ariary($inscription->montant_mensuel) ?></span></p>
    <?php if ($statut): ?>
    <div class="note" style="margin-top:10px">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <span>Statut</span>
        <?php if ($statut['statut'] === 'a_jour'): ?><span class="status ok">À jour</span>
        <?php elseif ($statut['statut'] === 'en_retard'): ?><span class="status danger">En retard</span>
        <?php else: ?><span class="status"><?= e($statut['statut']) ?></span><?php endif; ?>
      </div>
      <?php if ($statut['mois_impayes']): $nbi = count($statut['mois_impayes']); ?>
      <div style="margin-top:6px;font-size:13px">
        <strong><?= $nbi ?> mois impayé<?= $nbi > 1 ? 's' : '' ?></strong>
        · Montant dû approx. : <span class="money"><?= ariary((int) ($nbi * (float) $inscription->montant_mensuel)) ?></span>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <div class="alert red"><b>Pas d'inscription active</b><p>Étudiant non inscrit ou abandonné pour l'année en cours.</p></div>
    <?php endif; ?>
    <a href="<?= url('paiements/nouveau') ?>" class="btn sm" style="margin-top:10px"><?= icon('arrow-left', 14) ?> Changer d’étudiant</a>
  </div>

  <?php if ($inscription): ?>
  <div class="card payment-form-card">
    <div class="cardhead payment-cardhead">
      <h3>2. Détails du règlement</h3>
      <span>Espèces uniquement</span>
    </div>
    <form method="POST" id="formPaiement" action="<?= url('paiements/nouveau', ['etudiant_id' => $etudiant->id_etudiant]) ?>">
      <input type="hidden" name="etudiant_id" value="<?= $etudiant->id_etudiant ?>">
      <div class="formgrid">
        <div class="field">
          <label>Date de paiement <span class="req">*</span></label>
          <input type="date" name="date_paiement" required value="<?= e($date_paiement) ?>" max="<?= aujourdhui() ?>">
          <div class="hint">Date du jour par défaut. Les dates futures ne sont pas autorisées.</div>
        </div>
        <div class="field">
          <label>Montant total (Ar) <span class="req">*</span></label>
          <input type="number" name="montant_total" id="montant_total" required min="1" step="1" value="<?= e($montant_total) ?>" readonly>
          <div class="hint">Calculé automatiquement (mois × tarif + frais 1ʳᵉ inscription le cas échéant).</div>
        </div>
        <div class="field full">
          <label><?= icon('receipt', 15) ?> Frais uniques de première inscription</label>
          <div class="fee-status-panel">
            <div class="fee-status-row">
              <div><strong>Droit d'inscription</strong><small>Payable une seule fois pendant toute la scolarité</small></div>
              <?php if ($droit_deja_paye): ?><span class="fee-pill paid">Déjà payé</span><?php else: ?><span class="fee-pill due">À payer · <?= ariary($droit_config) ?></span><?php endif; ?>
            </div>
            <div class="fee-status-row">
              <div><strong>Frais généraux</strong><small>Payables une seule fois pendant toute la scolarité</small></div>
              <?php if ($generaux_deja_payes): ?><span class="fee-pill paid">Déjà payés</span><?php else: ?><span class="fee-pill due">À payer · <?= ariary($generaux_config) ?></span><?php endif; ?>
            </div>
          </div>
          <div class="hint">Ces frais ne sont jamais refacturés lors d'une réinscription, d'un redoublement ou d'un changement de filière.</div>
        </div>
        <div class="field full">
          <label><?= icon('money', 15) ?> Récapitulatif du paiement</label>
          <div class="payment-summary" id="recapPaiement">
            <div class="summary-row"><span>Écolage sélectionné</span><strong id="totalEcolage">0 Ar</strong></div>
            <div class="summary-row"><span>Droit d'inscription</span><strong><?= ariary($droit_du) ?></strong></div>
            <div class="summary-row"><span>Frais généraux</span><strong><?= ariary($generaux_du) ?></strong></div>
            <div class="summary-total"><span>Total à régler</span><strong id="totalAttendu">0 Ar</strong></div>
          </div>
        </div>
        <div class="field full">
          <label style="display:flex;justify-content:space-between;align-items:center">
            <span>Mois à régler</span>
            <?php if ($mois_dispo): ?><button type="button" class="btn sm" id="btnToutSelect">Tout sélectionner</button><?php endif; ?>
          </label>
          <?php if ($mois_dispo): ?>
          <div class="moischeck" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;margin-top:8px">
            <?php foreach ($mois_dispo as [$m, $an]): ?>
            <label class="mois-label" style="display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid var(--line);border-radius:8px;cursor:pointer;background:#fff">
              <input type="checkbox" name="mois[]" value="<?= $m ?>-<?= $an ?>" class="mois-cb" data-tarif="<?= e($inscription->montant_mensuel) ?>">
              <span><?= mois_nom($m) ?> <?= $an ?></span>
            </label>
            <?php endforeach; ?>
          </div>
          <div class="hint" id="nbMois" style="margin-top:6px"></div>
          <?php else: ?>
          <div class="alert green"><b>Tout est payé</b><p>Tous les mois de l'année sont déjà réglés.</p></div>
          <?php endif; ?>
        </div>
        <div class="field full">
          <label>Mode de paiement</label>
          <input type="text" value="Espèces" disabled>
        </div>
      </div>
      <div class="note">Le système empêche d'enregistrer un paiement sur un mois déjà marqué payé.</div>
      <?php if ($mois_dispo || $premiere_inscription): ?>
      <button type="submit" class="btn primary" style="margin-top:14px;padding:11px 18px"><?= icon('check', 16) ?> Valider le paiement</button>
      <?php else: ?>
      <div class="alert red" style="margin-top:12px"><b>Rien à payer</b><p>Sélectionnez au moins un mois ou des frais de première inscription.</p></div>
      <?php endif; ?>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php section('scripts'); ?>
<script>
(function(){
  const BASE = window.APP_BASE || '';
  // Recherche live
  const live = document.getElementById('liveSearch');
  const box = document.getElementById('liveSuggestions');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  let t = null;
  live?.addEventListener('input', function(){
    clearTimeout(t);
    const q = this.value.trim();
    if(q.length < 2){ if(box) box.innerHTML = ''; return; }
    t = setTimeout(async ()=>{
      try{
        const r = await fetch(BASE + '/paiements/api/recherche?q=' + encodeURIComponent(q));
        if(!r.ok) return;
        const data = await r.json();
        if(!box) return;
        if(!data.length){ box.innerHTML = '<p class="muted" style="padding:10px 14px">Aucun étudiant trouvé.</p>'; return; }
        box.innerHTML = data.map(e =>
          `<a class="suggestion" href="${BASE}/paiements/nouveau?etudiant_id=${encodeURIComponent(e.id)}">
            <strong>${esc(e.nom)}</strong>
            <span class="muted" style="margin-left:8px">${esc(e.matricule)}</span>
          </a>`
        ).join('');
      }catch(err){}
    }, 250);
  });

  const tarif = <?= json_encode((float) ($inscription ? $inscription->montant_mensuel : 0)) ?>;
  const cbs = document.querySelectorAll('.mois-cb');
  const montantInput = document.getElementById('montant_total');
  const nbMois = document.getElementById('nbMois');
  const totalEcolageEl = document.getElementById('totalEcolage');
  const totalAttenduEl = document.getElementById('totalAttendu');
  const frais = <?= json_encode((float) ($droit_du + $generaux_du)) ?>;

  function majMontant() {
    const n = document.querySelectorAll('.mois-cb:checked').length;
    if (nbMois) nbMois.textContent = n ? n + ' mois sélectionné' + (n > 1 ? 's' : '') : 'Aucun mois sélectionné';
    const totalEcolage = n * tarif;
    const total = totalEcolage + frais;
    if (totalEcolageEl) totalEcolageEl.textContent = Math.round(totalEcolage).toLocaleString('fr-FR') + ' Ar';
    if (totalAttenduEl) totalAttenduEl.textContent = Math.round(total).toLocaleString('fr-FR') + ' Ar';
    if (montantInput) montantInput.value = total > 0 ? Math.round(total) : '';
    document.querySelectorAll('.mois-label').forEach(lab=>{
      const cb = lab.querySelector('.mois-cb');
      lab.style.borderColor = cb && cb.checked ? 'var(--blue)' : 'var(--line)';
      lab.style.background = cb && cb.checked ? '#eef5f8' : '#fff';
    });
  }
  cbs.forEach(cb => cb.addEventListener('change', majMontant));
  majMontant();

  document.getElementById('btnToutSelect')?.addEventListener('click', function(){
    const allChecked = [...cbs].every(c => c.checked);
    cbs.forEach(c => { c.checked = !allChecked; });
    this.textContent = allChecked ? 'Tout sélectionner' : 'Tout désélectionner';
    majMontant();
  });

  document.getElementById('formPaiement')?.addEventListener('submit', function(e) {
    const n = document.querySelectorAll('.mois-cb:checked').length;
    if (n === 0 && frais <= 0) {
      e.preventDefault();
      alert('Sélectionnez au moins un mois à couvrir, ou réglez les frais de première inscription.');
    }
  });
})();
</script>
<style>
.req { color: var(--red,#c0392b); font-weight:700; }
.status.ok { background:#dcfce7; color:#166534; }
.status.danger { background:#fee2e2; color:#991b1b; }
.mois-label:hover { border-color: var(--blue) !important; }
.payment-layout{align-items:start;gap:20px}
.payment-student-card{position:sticky;top:82px}
.payment-student{padding:14px;border:1px solid var(--line);border-radius:12px;background:#fff}
.payment-form-card .cardhead{margin-bottom:18px}
.payment-cardhead>span{font-size:12px !important;font-weight:700;color:#166534 !important;background:#dcfce7;padding:6px 10px;border-radius:999px}
.fee-status-panel,.payment-summary{border:1px solid var(--line);border-radius:12px;background:#fff;padding:4px 14px}
.fee-status-row,.summary-row,.summary-total{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0}
.fee-status-row + .fee-status-row,.summary-row + .summary-row{border-top:1px solid var(--line)}
.fee-status-row strong{display:block;font-size:13.5px}
.fee-status-row small{display:block;color:var(--muted);font-size:11.5px;margin-top:3px}
.fee-pill{white-space:nowrap;border-radius:999px;padding:6px 10px;font-size:12px;font-weight:700}
.fee-pill.paid{background:#dcfce7;color:#166534}
.fee-pill.due{background:#fff7ed;color:#9a3412}
.payment-summary{background:#f8fafc}
.summary-row{font-size:13.5px}
.summary-total{border-top:1px solid var(--line);margin-top:6px;padding-top:14px;font-size:15px;font-weight:800}
.summary-total strong{font-size:20px;color:var(--navy)}
.mois-label{min-height:44px;transition:border-color .15s,background .15s,box-shadow .15s}
.mois-label:has(input:checked){box-shadow:0 0 0 2px rgba(36,95,123,.10)}
#montant_total{font-weight:800;font-size:18px;background:#f8fafc}
@media(max-width:1100px){.payment-layout{grid-template-columns:1fr!important}.payment-student-card{position:static}}
.mois-label input{width:auto;flex:none;margin:0;accent-color:var(--navy)}
.mois-label span{white-space:nowrap}
@media(max-width:520px){.fee-status-row{align-items:flex-start;flex-direction:column}.fee-pill{align-self:flex-start}.summary-total strong{font-size:18px}}
</style>
<?php endsection(); ?>
