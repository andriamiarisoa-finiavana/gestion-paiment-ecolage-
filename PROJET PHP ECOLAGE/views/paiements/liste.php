<?php
$title = 'Paiements';
$crumb = 'Paiements';
$p = $pagination;
$filtres = ['per_page' => $per_page, 'q' => $q, 'date_debut' => $date_debut, 'date_fin' => $date_fin, 'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id];
?>
<div class="head">
  <div>
    <h1>Paiements</h1>
    <p>Historique des règlements en espèces</p>
  </div>
  <a href="<?= url('paiements/nouveau') ?>" class="btn primary"><?= icon('plus', 16) ?> Nouveau paiement</a>
</div>

<div class="card">
  <form method="GET" class="toolbar" style="flex-wrap:wrap;gap:8px;justify-content:flex-start">
    <input class="search" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, matricule, n° reçu…">
    <input type="date" name="date_debut" value="<?= e($date_debut) ?>" title="Du">
    <input type="date" name="date_fin" value="<?= e($date_fin) ?>" title="Au">
    <select name="filiere_id">
      <option value="">Toutes filières</option>
      <?php foreach ($filieres as $f): ?>
      <option value="<?= $f->id_filiere ?>" <?= sel($filiere_id === (int) $f->id_filiere) ?>><?= e($f->code_filiere) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="niveau_id">
      <option value="">Tous niveaux</option>
      <?php foreach ($niveaux as $n): ?>
      <option value="<?= $n->id_niveau ?>" <?= sel($niveau_id === (int) $n->id_niveau) ?>><?= e($n->libelle) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="per_page" aria-label="Nombre de paiements par page">
      <?php foreach ([10, 25, 50] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?> / page</option><?php endforeach; ?>
    </select>
    <button type="submit" class="btn sm"><?= icon('search', 14) ?> Filtrer</button>
    <?php if ($q || $date_debut || $date_fin || $filiere_id || $niveau_id): ?>
    <a href="<?= url('paiements/') ?>" class="btn sm">Réinitialiser</a>
    <?php endif; ?>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>N° reçu</th><th>Étudiant</th><th>Classe</th><th>Montant</th><th>Mois</th><th></th></tr>
    <?php foreach ($p['items'] as $pa): $insc = $pa->inscription; ?>
    <tr>
      <td style="white-space:nowrap"><?= fdate($pa->date_paiement) ?></td>
      <td><a href="<?= url('paiements/' . $pa->id_paiement . '/recu') ?>"><?= e($pa->numero_recu ?: '#' . $pa->id_paiement) ?></a></td>
      <td>
        <a href="<?= url('etudiants/' . $insc->etudiant_id) ?>"><?= e($insc->etudiant->nom_complet) ?></a>
        <div class="muted"><?= e($insc->etudiant->matricule) ?></div>
      </td>
      <td><?= e($insc->libelle_classe) ?></td>
      <td class="money"><?= ariary($pa->montant_total) ?></td>
      <td class="muted"><?= e($pa->mois_couverts_libelle) ?></td>
      <td><a href="<?= url('paiements/' . $pa->id_paiement . '/recu') ?>" class="btn sm"><?= icon('receipt', 14) ?> Reçu</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$p['items']): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">Aucun paiement</td></tr>
    <?php endif; ?>
  </table>
  </div>
  <div class="list-footer">
    <div class="muted">
      <?php if ($p['total']): ?>Affichage de <?= ($p['page'] - 1) * $p['per_page'] + 1 ?> à <?= min($p['page'] * $p['per_page'], $p['total']) ?> sur <?= $p['total'] ?> paiement(s).<?php else: ?>Aucun résultat.<?php endif; ?>
    </div>
    <?= pagination_nav($p['page'], $p['pages'], fn($n) => url('paiements/', ['page' => $n] + $filtres), 'Pagination des paiements') ?>
  </div>
</div>
