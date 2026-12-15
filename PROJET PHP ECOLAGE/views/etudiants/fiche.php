<?php
$title = $etudiant->nom_complet;
$crumb = 'Étudiants / ' . $etudiant->nom_complet;
?>
<div class="head">
  <div style="display:flex;align-items:center;gap:16px">
    <?php if ($etudiant->photo): ?>
    <img src="<?= asset('uploads/photos/' . rawurlencode($etudiant->photo)) ?>" alt="Photo"
         style="width:72px;height:72px;object-fit:cover;border-radius:12px;border:2px solid var(--line);flex-shrink:0">
    <?php else: ?>
    <span class="mini" style="width:72px;height:72px;font-size:22px;border-radius:12px;flex-shrink:0"><?= e($etudiant->initiales) ?></span>
    <?php endif; ?>
    <div>
      <h1 style="margin:0"><?= e($etudiant->nom_complet) ?></h1>
      <p style="margin:4px 0 0">Matricule <strong><?= e($etudiant->matricule) ?></strong></p>
    </div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="<?= url('etudiants/' . $etudiant->id_etudiant . '/modifier') ?>" class="btn"><?= icon('edit', 15) ?> Modifier</a>
    <a href="<?= url('paiements/nouveau', ['etudiant_id' => $etudiant->id_etudiant]) ?>" class="btn success"><?= icon('money', 15) ?> Nouveau paiement</a>
    <a href="<?= url('etudiants/') ?>" class="btn"><?= icon('arrow-left', 15) ?> Retour</a>
  </div>
</div>

<div class="grid split">
  <div class="card">
    <div class="cardhead"><h3>Informations personnelles</h3></div>
    <table>
      <tr><th style="width:40%">Matricule</th><td><?= e($etudiant->matricule) ?></td></tr>
      <tr><th>Nom</th><td><?= e($etudiant->nom) ?></td></tr>
      <tr><th>Prénom</th><td><?= e($etudiant->prenom) ?></td></tr>
      <tr><th>Sexe</th><td><?= $etudiant->sexe ? e(title_case($etudiant->sexe)) : '—' ?></td></tr>
      <tr><th>Né(e) le</th><td><?= $etudiant->date_naissance ? fdate($etudiant->date_naissance) : '—' ?></td></tr>
      <tr><th>Téléphone</th><td><?= e($etudiant->telephone ?: '—') ?></td></tr>
      <tr><th>Email</th><td><?= e($etudiant->email ?: '—') ?></td></tr>
      <tr><th>Adresse</th><td><?= e($etudiant->adresse ?: '—') ?></td></tr>
    </table>
  </div>

  <div class="card">
    <div class="cardhead"><h3>Inscriptions &amp; paiements</h3></div>
    <?php foreach ($inscriptions_detail as $item): $insc = $item['inscription']; $st = $item['statut']; ?>
    <div style="border-bottom:1px solid var(--line);padding:12px 0;margin-bottom:8px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:8px">
        <div>
          <strong><?= e($insc->annee_universitaire->libelle ?? '') ?></strong>
          — <?= e($insc->libelle_classe) ?>
          <div class="muted">Code classe : <strong><?= e($insc->code_classe ?: '—') ?></strong></div>
          <div class="muted">Tarif : <?= ariary($insc->montant_mensuel) ?>/mois</div>
        </div>
        <div style="text-align:right">
          <?php if ($st['statut'] === 'a_jour'): ?><span class="status">à jour</span>
          <?php elseif ($st['statut'] === 'en_retard'): ?><span class="status bad"><?= e($st['libelle']) ?></span>
          <?php else: ?><span class="status grey"><?= e($st['libelle']) ?></span><?php endif; ?>
          <?php if ($insc->statut === 'en cours'): ?>
          <form method="POST" action="<?= url('etudiants/' . $etudiant->id_etudiant . '/abandonner') ?>"
                style="display:inline;margin-left:6px"
                onsubmit="return confirm('Marquer comme abandonné pour cette année ?');">
            <button type="submit" class="btn sm"><?= icon('ban', 14) ?> Abandonner</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($st['mois_impayes_libelle']): ?>
      <div class="alert" style="margin-bottom:8px">
        <b>Mois impayés</b>
        <p><?= e(implode(', ', $st['mois_impayes_libelle'])) ?> — dû : <?= ariary($st['montant_du']) ?></p>
      </div>
      <?php endif; ?>
      <?php if ($item['paiements']): ?>
      <div class="table-wrap">
      <table>
        <tr><th>Date</th><th>Reçu</th><th>Type</th><th>Montant</th><th>Mois</th><th></th></tr>
        <?php foreach ($item['paiements'] as $p): ?>
        <tr>
          <td><?= fdate($p->date_paiement) ?></td>
          <td><a href="<?= url('paiements/' . $p->id_paiement . '/recu') ?>"><?= e($p->numero_recu ?: '#' . $p->id_paiement) ?></a></td>
          <td><?= e($p->libelle_type) ?></td>
          <td class="money"><?= ariary($p->montant_total) ?></td>
          <td class="muted"><?= e($p->mois_couverts_libelle) ?></td>
          <td style="white-space:nowrap">
            <a href="<?= url('paiements/' . $p->id_paiement . '/recu') ?>" class="btn sm"><?= icon('receipt', 14) ?> Reçu</a>
            <form method="POST" action="<?= url('paiements/' . $p->id_paiement . '/annuler') ?>"
                  style="display:inline" class="form-annuler" onsubmit="return confirmerAnnulation(this);">
              <input type="hidden" name="motif" value="">
              <button type="submit" class="btn sm" style="color:#b91c1c"><?= icon('ban', 14) ?> Annuler</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
      </div>
      <?php else: ?>
      <p class="muted">Aucun paiement pour cette inscription.</p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$inscriptions_detail): ?><p class="muted">Aucune inscription enregistrée.</p><?php endif; ?>
  </div>
</div>

<?php section('scripts'); ?>
<script>
function confirmerAnnulation(form) {
  const motif = prompt("Motif de l'annulation (obligatoire, min. 5 caractères) :");
  if (!motif || motif.trim().length < 5) {
    alert("Annulation annulée : motif trop court ou vide.");
    return false;
  }
  form.querySelector('input[name="motif"]').value = motif.trim();
  return confirm("Confirmer l'annulation de ce paiement ?\nLes mois seront à nouveau considérés comme impayés.");
}
</script>
<?php endsection(); ?>
