<?php
$title = 'État des paiements';
$crumb = 'Rapports / État des paiements';
$base = ['per_page' => $per_page, 'annee_id' => $annee ? $annee->id_annee : '', 'filiere_id' => $filiere_id ?: '', 'mois' => $mois ?: ''];
?>
<div class="head">
  <div>
    <h1>État des paiements</h1>
    <p><?= $annee ? 'Année ' . e($annee->libelle) : 'Aucune année' ?></p>
  </div>
  <a href="<?= url('rapports/') ?>" class="btn"><?= icon('arrow-left', 15) ?> Rapports</a>
</div>

<div class="card" style="margin-bottom:16px">
  <form method="GET" class="toolbar" style="margin-bottom:0">
    <div class="filters">
      <select name="annee_id" onchange="this.form.submit()">
        <?php foreach ($annees as $a): ?>
        <option value="<?= $a->id_annee ?>" <?= sel($annee && (int) $annee->id_annee === (int) $a->id_annee) ?>><?= e($a->libelle) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="mois" onchange="this.form.submit()">
        <option value="">Tous les mois</option>
        <?php foreach ($mois_liste as $m => $nom): ?><option value="<?= $m ?>" <?= sel($mois === $m) ?>><?= e($nom) ?></option><?php endforeach; ?>
      </select>
      <select name="filiere_id" onchange="this.form.submit()">
        <option value="">Toutes les filières</option>
        <?php foreach ($filieres as $f): ?>
        <option value="<?= $f->id_filiere ?>" <?= sel($filiere_id === (int) $f->id_filiere) ?>><?= e($f->code_filiere) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn sm"><?= icon('refresh', 14) ?> Actualiser</button>
  </form>
</div>

<div class="card">
  <div class="toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px">
    <div class="muted">Affichage de <strong><?= $pagination['first_item'] ?>–<?= $pagination['last_item'] ?></strong> sur <strong><?= $pagination['total'] ?></strong> ligne(s) · Page <strong><?= $pagination['page'] ?></strong> / <?= $pagination['total_pages'] ?></div>
    <form method="GET" class="toolbar" style="gap:8px;margin:0">
      <input type="hidden" name="annee_id" value="<?= $annee ? $annee->id_annee : '' ?>">
      <input type="hidden" name="filiere_id" value="<?= e($filiere_id ?: '') ?>">
      <input type="hidden" name="mois" value="<?= e($mois ?: '') ?>">
      <label class="muted" for="report-per-page">Lignes par page</label>
      <select id="report-per-page" name="per_page" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50, 100] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="cardhead"><h3>Aperçu — État des paiements</h3></div>
  <div class="table-wrap">
  <table>
    <tr><th>Filière</th><th>Niveau</th><th>Étudiants</th><th>Encaissé</th><th>Taux à jour</th></tr>
    <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e($l['filiere']) ?></td>
      <td><?= e($l['niveau']) ?></td>
      <td><?= $l['nb'] ?></td>
      <td class="money"><?= ariary($l['ca']) ?></td>
      <td><span class="status<?= $l['taux'] >= 85 ? '' : ' bad' ?>"><?= $l['taux'] ?>%</span></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$lignes): ?><tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Aucune donnée</td></tr><?php endif; ?>
  </table>
  </div>
  <?= pagination_nav($page, $pagination['total_pages'], fn($n) => url('rapports/paiements', ['page' => $n] + $base), 'Pagination du rapport') ?>
</div>
