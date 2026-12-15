<?php $title = 'Effectifs'; $crumb = 'Rapports / Effectifs'; ?>
<div class="head">
  <div>
    <h1>Effectifs étudiants</h1>
    <p><?= $annee ? 'Année ' . e($annee->libelle) : '' ?></p>
  </div>
  <a href="<?= url('rapports/') ?>" class="btn"><?= icon('arrow-left', 15) ?> Rapports</a>
</div>

<div class="card">
  <div class="toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px">
    <div class="muted">Affichage de <strong><?= $pagination['first_item'] ?>–<?= $pagination['last_item'] ?></strong> sur <strong><?= $pagination['total'] ?></strong> ligne(s) · Page <strong><?= $pagination['page'] ?></strong> / <?= $pagination['total_pages'] ?></div>
    <form method="GET" class="toolbar" style="gap:8px;margin:0">
      <label class="muted" for="report-per-page">Lignes par page</label>
      <select id="report-per-page" name="per_page" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50, 100] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-wrap">
  <table>
    <tr><th>Filière</th><th>Niveau</th><th>Statut</th><th>Effectif</th></tr>
    <?php foreach ($lignes as $l): ?>
    <tr>
      <td><?= e($l['filiere']) ?></td>
      <td><?= e($l['niveau']) ?></td>
      <td><?= $l['statut'] === 'en cours' ? '<span class="status">en cours</span>' : '<span class="status grey">abandonné</span>' ?></td>
      <td class="money"><?= $l['nb'] ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$lignes): ?><tr><td colspan="4" class="muted" style="text-align:center;padding:24px">Aucune donnée</td></tr><?php endif; ?>
  </table>
  </div>
  <?= pagination_nav($page, $pagination['total_pages'], fn($n) => url('rapports/effectifs', ['page' => $n, 'per_page' => $per_page]), 'Pagination du rapport') ?>
</div>
