<?php $title = 'Paramétrage'; $crumb = 'Paramétrage'; ?>
<div class="head">
  <div>
    <h1>Paramétrage</h1>
    <p>Années, filières, niveaux et tarifs · Le tarif dépend uniquement du niveau</p>
  </div>
  <a href="<?= url('parametrage/settings') ?>" class="btn"><?= icon('settings', 16) ?> Paramètres généraux</a>
</div>

<div class="note" style="margin-bottom:16px">
  <strong>Code classe / cohorte :</strong> le code classe (ex. IG44) se saisit à l'inscription. Il représente la cohorte et reste stable en cas de passage ; il change en cas de redoublement.
</div>

<!-- Onglets : liens réels (fonctionnent même sans JavaScript), améliorés par le script ci-dessous -->
<nav class="param-tabs" role="tablist" aria-label="Sections du paramétrage">
  <a href="<?= url('parametrage/', ['tab' => 'annees']) ?>#tab-annees"
     class="tab-btn<?= $onglet === 'annees' ? ' active' : '' ?>" id="tab-btn-annees"
     data-tab="annees" role="tab" aria-controls="tab-annees"
     aria-selected="<?= $onglet === 'annees' ? 'true' : 'false' ?>"<?= $onglet !== 'annees' ? ' tabindex="-1"' : '' ?>>
    <?= icon('calendar', 15) ?><span>Années</span><b class="tab-count"><?= count($annees) ?></b>
  </a>
  <a href="<?= url('parametrage/', ['tab' => 'filieres']) ?>#tab-filieres"
     class="tab-btn<?= $onglet === 'filieres' ? ' active' : '' ?>" id="tab-btn-filieres"
     data-tab="filieres" role="tab" aria-controls="tab-filieres"
     aria-selected="<?= $onglet === 'filieres' ? 'true' : 'false' ?>"<?= $onglet !== 'filieres' ? ' tabindex="-1"' : '' ?>>
    <?= icon('list', 15) ?><span>Filières</span><b class="tab-count"><?= count($filieres) ?></b>
  </a>
  <a href="<?= url('parametrage/', ['tab' => 'niveaux']) ?>#tab-niveaux"
     class="tab-btn<?= $onglet === 'niveaux' ? ' active' : '' ?>" id="tab-btn-niveaux"
     data-tab="niveaux" role="tab" aria-controls="tab-niveaux"
     aria-selected="<?= $onglet === 'niveaux' ? 'true' : 'false' ?>"<?= $onglet !== 'niveaux' ? ' tabindex="-1"' : '' ?>>
    <?= icon('money', 15) ?><span>Niveaux &amp; tarifs</span><b class="tab-count"><?= count($niveaux) ?></b>
  </a>
</nav>

<!-- Années -->
<div class="tab-panel" id="tab-annees" role="tabpanel" aria-labelledby="tab-btn-annees"<?= $onglet !== 'annees' ? ' hidden' : '' ?>>
  <div class="card">
    <div class="cardhead"><h3>Années universitaires</h3></div>
    <div class="table-wrap"><table>
      <tr><th>Libellé</th><th>Début</th><th>Fin</th><th></th></tr>
      <?php foreach ($annees as $a): ?>
      <tr>
        <td><?= e($a->libelle) ?><?php if ($a->est_en_cours): ?> <span class="status">en cours</span><?php endif; ?></td>
        <td><?= fdate($a->date_debut) ?></td>
        <td><?= fdate($a->date_fin) ?></td>
        <td style="white-space:nowrap">
          <button type="button" class="btn sm" data-edit-annee
                  data-id="<?= $a->id_annee ?>" data-libelle="<?= e($a->libelle) ?>"
                  data-debut="<?= e(substr($a->date_debut, 0, 10)) ?>" data-fin="<?= e(substr($a->date_fin, 0, 10)) ?>"
                  title="Modifier cette année"><?= icon('edit', 14) ?></button>
          <form method="POST" action="<?= url('parametrage/annees/' . $a->id_annee . '/supprimer') ?>"
                onsubmit="return confirm('Supprimer cette année ?');" style="display:inline">
            <button class="btn sm danger" title="Supprimer"><?= icon('trash', 14) ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$annees): ?><tr><td colspan="4" class="muted">Aucune année</td></tr><?php endif; ?>
    </table></div>
    <form method="POST" action="<?= url('parametrage/annees/ajouter') ?>" class="formgrid" style="margin-top:12px" id="formAnnee">
      <input type="hidden" name="id_annee" id="annee_id_edit" value="">
      <div class="field"><label>Libellé</label><input name="libelle" id="annee_libelle" placeholder="2025-2026" required></div>
      <div class="field"><label>Début</label><input type="date" name="date_debut" id="annee_debut" required></div>
      <div class="field"><label>Fin</label><input type="date" name="date_fin" id="annee_fin" required></div>
      <div class="field" style="display:flex;align-items:flex-end;gap:8px">
        <button class="btn primary sm" id="btnAnnee"><?= icon('plus', 14) ?> Ajouter</button>
        <button type="button" class="btn sm" id="btnAnneeCancel" style="display:none" onclick="resetAnnee()">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Filières -->
<div class="tab-panel" id="tab-filieres" role="tabpanel" aria-labelledby="tab-btn-filieres"<?= $onglet !== 'filieres' ? ' hidden' : '' ?>>
  <div class="card">
    <div class="cardhead"><h3>Filières</h3><span>Sans incidence sur le tarif</span></div>
    <div class="table-wrap"><table>
      <tr><th>Code</th><th>Nom</th><th></th></tr>
      <?php foreach ($filieres as $f): ?>
      <tr>
        <td class="money"><?= e($f->code_filiere) ?></td>
        <td><?= e($f->nom_filiere) ?></td>
        <td style="white-space:nowrap">
          <button type="button" class="btn sm" data-edit-filiere
                  data-id="<?= $f->id_filiere ?>" data-code="<?= e($f->code_filiere) ?>"
                  data-nom="<?= e($f->nom_filiere) ?>"
                  title="Modifier cette filière"><?= icon('edit', 14) ?></button>
          <form method="POST" action="<?= url('parametrage/filieres/' . $f->id_filiere . '/supprimer') ?>"
                onsubmit="return confirm('Supprimer ?');" style="display:inline">
            <button class="btn sm danger" title="Supprimer"><?= icon('trash', 14) ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$filieres): ?><tr><td colspan="3" class="muted">Aucune filière</td></tr><?php endif; ?>
    </table></div>
    <form method="POST" action="<?= url('parametrage/filieres/ajouter') ?>" class="formgrid" style="margin-top:12px" id="formFiliere">
      <input type="hidden" name="id_filiere" id="filiere_id_edit" value="">
      <div class="field"><label>Code</label><input name="code_filiere" id="filiere_code" placeholder="IG" required maxlength="6" pattern="[A-Za-z0-9]{2,6}" style="text-transform:uppercase" title="2 à 6 caractères majuscules"></div>
      <div class="field"><label>Nom</label><input name="nom_filiere" id="filiere_nom" placeholder="Informatique de Gestion…" required maxlength="120"></div>
      <div class="field full" style="display:flex;gap:8px">
        <button class="btn primary sm" id="btnFiliere"><?= icon('plus', 14) ?> Ajouter filière</button>
        <button type="button" class="btn sm" id="btnFiliereCancel" style="display:none" onclick="resetFiliere()">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Niveaux & tarifs -->
<div class="tab-panel" id="tab-niveaux" role="tabpanel" aria-labelledby="tab-btn-niveaux"<?= $onglet !== 'niveaux' ? ' hidden' : '' ?>>
  <div class="card">
    <div class="cardhead"><h3>Niveaux & tarifs mensuels</h3><span>Création niveau + tarif en une étape</span></div>
    <div class="table-wrap"><table>
      <tr><th>Libellé</th><th>Ordre</th><th>Tarif mensuel</th><th></th></tr>
      <?php foreach ($niveaux as $n): ?>
      <tr>
        <td><?= e($n->libelle) ?></td>
        <td><?= e($n->ordre) ?></td>
        <td class="money">
          <?php if ($n->montant_mensuel !== null): ?>
            <?= ariary($n->montant_mensuel) ?>
          <?php else: ?>
            <span style="color:var(--red);font-weight:600">non défini</span>
          <?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <button type="button" class="btn sm" data-edit-niveau
                  data-id="<?= $n->id_niveau ?>" data-libelle="<?= e($n->libelle) ?>"
                  data-ordre="<?= e($n->ordre) ?>"
                  data-montant="<?= e($n->montant_mensuel ?? '') ?>"
                  title="Modifier ce niveau"><?= icon('edit', 14) ?></button>
          <form method="POST" action="<?= url('parametrage/niveaux/' . $n->id_niveau . '/supprimer') ?>"
                onsubmit="return confirm('Supprimer ce niveau et son tarif ?');" style="display:inline">
            <button class="btn sm danger" title="Supprimer"><?= icon('trash', 14) ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$niveaux): ?><tr><td colspan="4" class="muted">Aucun niveau</td></tr><?php endif; ?>
    </table></div>
    <form method="POST" action="<?= url('parametrage/niveaux/ajouter') ?>" class="formgrid" style="margin-top:12px" id="formNiveau">
      <input type="hidden" name="id_niveau" id="niveau_id_edit" value="">
      <div class="field"><label>Libellé</label><input name="libelle" id="niveau_libelle" placeholder="1ère Année" required></div>
      <div class="field"><label>Ordre</label><input type="number" name="ordre" id="niveau_ordre" value="1" min="1" max="20" required></div>
      <div class="field"><label>Montant mensuel (Ar)</label><input name="montant_mensuel" id="niveau_montant" placeholder="150000" required pattern="[0-9]+([.,][0-9]+)?"></div>
      <div class="field full" style="display:flex;gap:8px">
        <button class="btn primary sm" id="btnNiveau"><?= icon('plus', 14) ?> Ajouter niveau + tarif</button>
        <button type="button" class="btn sm" id="btnNiveauCancel" style="display:none" onclick="resetNiveau()">Annuler</button>
      </div>
      <div class="field full hint">Le tarif est enregistré en même temps que le niveau. Les anciens paiements conservent leur montant historique.</div>
    </form>
  </div>
</div>

<div class="note" style="margin-top:14px">
  L'année universitaire en cours est déduite automatiquement des dates (pas de sélection manuelle « active »).
</div>
<?php section('scripts'); ?>
<script>
(function(){
  // Onglets du paramétrage : les onglets sont de vrais liens (?tab=...), donc ils marchent
  // même si ce script ne s'exécute pas. Le script évite seulement le rechargement de la page.
  const tabList = document.querySelector('.param-tabs');
  const tabButtons = Array.prototype.slice.call(document.querySelectorAll('.param-tabs [data-tab]'));
  const tabNames = ['annees', 'filieres', 'niveaux'];

  function activateTab(name, updateUrl) {
    if (tabNames.indexOf(name) === -1) name = 'annees';

    tabButtons.forEach(function (button) {
      const selected = button.getAttribute('data-tab') === name;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-selected', selected ? 'true' : 'false');
      button.tabIndex = selected ? 0 : -1;
    });

    tabNames.forEach(function (tabName) {
      const panel = document.getElementById('tab-' + tabName);
      if (panel) panel.hidden = tabName !== name;
    });

    if (updateUrl && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', window.location.pathname + '?tab=' + name + '#tab-' + name);
    }
  }

  if (tabList) {
    tabList.addEventListener('click', function (event) {
      const button = event.target.closest('[data-tab]');
      if (!button) return;
      event.preventDefault();
      activateTab(button.getAttribute('data-tab'), true);
    });
    tabList.addEventListener('keydown', function (event) {
      const button = event.target.closest('[data-tab]');
      if (!button || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) === -1) return;
      event.preventDefault();
      const current = tabButtons.indexOf(button);
      const next = event.key === 'Home' ? 0
        : event.key === 'End' ? tabButtons.length - 1
        : (current + (event.key === 'ArrowRight' ? 1 : -1) + tabButtons.length) % tabButtons.length;
      tabButtons[next].focus();
      activateTab(tabButtons[next].getAttribute('data-tab'), true);
    });
  }

  // Compatibilité avec les anciens liens du type /parametrage/#tab-filieres
  const hashTab = (window.location.hash || '').replace('#tab-', '');
  if (tabNames.indexOf(hashTab) !== -1) activateTab(hashTab, false);
  window.addEventListener('hashchange', function () {
    const t = (window.location.hash || '').replace('#tab-', '');
    if (tabNames.indexOf(t) !== -1) activateTab(t, false);
  });

  // Amène le formulaire à l'écran et place le curseur dans le premier champ lors d'une modification.
  function focusForm(formId, fieldId) {
    const form = document.getElementById(formId);
    const field = document.getElementById(fieldId);
    if (form && form.scrollIntoView) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (form) form.classList.add('editing');
    if (field) setTimeout(function () { field.focus(); field.select && field.select(); }, 250);
  }

  // Année
  window.editAnnee = function(id, lib, d1, d2){
    document.getElementById('annee_id_edit').value = id;
    document.getElementById('annee_libelle').value = lib;
    document.getElementById('annee_debut').value = d1;
    document.getElementById('annee_fin').value = d2;
    document.getElementById('formAnnee').action = <?= json_encode(url('parametrage/annees/modifier')) ?>;
    document.getElementById('btnAnnee').textContent = 'Enregistrer';
    document.getElementById('btnAnneeCancel').style.display = '';
    focusForm('formAnnee', 'annee_libelle');
  };
  window.resetAnnee = function(){
    document.getElementById('annee_id_edit').value = '';
    document.getElementById('formAnnee').reset();
    document.getElementById('formAnnee').action = <?= json_encode(url('parametrage/annees/ajouter')) ?>;
    document.getElementById('btnAnnee').textContent = 'Ajouter';
    document.getElementById('btnAnneeCancel').style.display = 'none';
    document.getElementById('formAnnee').classList.remove('editing');
  };

  // Filière
  window.editFiliere = function(id, code, nom){
    document.getElementById('filiere_id_edit').value = id;
    document.getElementById('filiere_code').value = code;
    document.getElementById('filiere_nom').value = nom;
    document.getElementById('formFiliere').action = <?= json_encode(url('parametrage/filieres/modifier')) ?>;
    document.getElementById('btnFiliere').textContent = 'Enregistrer';
    document.getElementById('btnFiliereCancel').style.display = '';
    focusForm('formFiliere', 'filiere_code');
  };
  window.resetFiliere = function(){
    document.getElementById('filiere_id_edit').value = '';
    document.getElementById('formFiliere').reset();
    document.getElementById('formFiliere').action = <?= json_encode(url('parametrage/filieres/ajouter')) ?>;
    document.getElementById('btnFiliere').textContent = 'Ajouter filière';
    document.getElementById('btnFiliereCancel').style.display = 'none';
    document.getElementById('formFiliere').classList.remove('editing');
  };

  // Lier les boutons de modification sans injecter les valeurs de la base dans du JavaScript inline.
  document.querySelectorAll('[data-edit-annee]').forEach((button) => {
    button.addEventListener('click', () => editAnnee(
      button.dataset.id, button.dataset.libelle, button.dataset.debut, button.dataset.fin
    ));
  });
  document.querySelectorAll('[data-edit-filiere]').forEach((button) => {
    button.addEventListener('click', () => editFiliere(
      button.dataset.id, button.dataset.code, button.dataset.nom
    ));
  });

  // Niveau
  window.editNiveau = function(id, lib, ordre, montant){
    document.getElementById('niveau_id_edit').value = id;
    document.getElementById('niveau_libelle').value = lib;
    document.getElementById('niveau_ordre').value = ordre;
    document.getElementById('niveau_montant').value = montant || '';
    document.getElementById('formNiveau').action = <?= json_encode(url('parametrage/niveaux/modifier')) ?>;
    document.getElementById('btnNiveau').textContent = 'Enregistrer';
    document.getElementById('btnNiveauCancel').style.display = '';
    focusForm('formNiveau', 'niveau_libelle');
  };
  document.querySelectorAll('[data-edit-niveau]').forEach((button) => {
    button.addEventListener('click', () => editNiveau(
      button.dataset.id, button.dataset.libelle, button.dataset.ordre, button.dataset.montant
    ));
  });
  window.resetNiveau = function(){
    document.getElementById('niveau_id_edit').value = '';
    document.getElementById('formNiveau').reset();
    document.getElementById('niveau_ordre').value = 1;
    document.getElementById('formNiveau').action = <?= json_encode(url('parametrage/niveaux/ajouter')) ?>;
    document.getElementById('btnNiveau').textContent = 'Ajouter niveau + tarif';
    document.getElementById('btnNiveauCancel').style.display = 'none';
    document.getElementById('formNiveau').classList.remove('editing');
  };
})();
</script>
<style>
.param-tabs {
  display:inline-flex; gap:4px; margin-bottom:18px; flex-wrap:wrap;
  background:#fff; border:1px solid var(--line); border-radius:12px; padding:4px;
  box-shadow:var(--shadow);
}
.param-tabs .tab-btn {
  display:inline-flex; align-items:center; gap:8px;
  padding:8px 14px; border-radius:9px; font-size:12.5px; font-weight:650;
  color:#5b6b75; text-decoration:none; transition:background .15s, color .15s;
}
.param-tabs .tab-btn:hover { background:#f1f5f8; color:var(--navy); text-decoration:none; }
.param-tabs .tab-btn:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
.param-tabs .tab-btn.active { background:var(--navy); color:#fff; }
.param-tabs .tab-count {
  min-width:20px; padding:1px 7px; border-radius:20px; font-size:10.5px; text-align:center;
  background:#eaf1f5; color:var(--blue);
}
.param-tabs .tab-btn.active .tab-count { background:#ffffff26; color:#fff; }
.tab-panel[hidden] { display:none !important; }
.tab-panel:not([hidden]) { display:block; animation:tabIn .18s ease; }
@keyframes tabIn { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
.tab-panel form.formgrid {
  margin-top:16px !important; padding:16px; border:1px dashed #d5e0e7; border-radius:11px; background:#fafcfd;
}
.tab-panel form.formgrid.editing { border-style:solid; border-color:var(--orange); background:#fffaf2; }
.table-wrap { width:100%; overflow-x:auto; }
@media (max-width:600px) {
  .param-tabs { display:flex; }
  .param-tabs .tab-btn { flex:1 1 auto; justify-content:center; }
}
</style>
<?php endsection(); ?>
