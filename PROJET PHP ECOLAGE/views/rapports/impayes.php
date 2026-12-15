<?php $title = 'Impayés'; $crumb = 'Rapports / Impayés'; ?>
<div class="head">
  <div>
    <h1>Impayés et retards</h1>
    <p><?= $total_en_retard ?> étudiant(s) en retard<?= $annee ? ' — ' . e($annee->libelle) : '' ?></p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="<?= url('rapports/impayes.pdf') ?>" class="btn primary"><?= icon('download', 15) ?> Export PDF</a>
    <a href="<?= url('rapports/') ?>" class="btn"><?= icon('arrow-left', 15) ?> Rapports</a>
  </div>
</div>

<div class="card">
  <div class="toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px">
    <div class="muted">
      Affichage de <strong><?= $premier_resultat ?>–<?= $dernier_resultat ?></strong>
      sur <strong><?= $total_en_retard ?></strong> étudiant(s)
      <?php if ($total_pages > 1): ?> · Page <strong><?= $page ?></strong> / <?= $total_pages ?><?php endif; ?>
    </div>
    <form method="GET" class="toolbar" style="gap:8px;margin:0">
      <label for="impayes-per-page" class="muted">Lignes par page</label>
      <select id="impayes-per-page" name="per_page" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50, 100] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="table-wrap">
  <table>
    <tr><th>Étudiant</th><th>Matricule</th><th>Classe</th><th>Mois impayés</th><th>Montant dû</th><th>Retard</th><th></th></tr>
    <?php foreach ($en_retard as $item): $insc = $item['inscription']; ?>
    <tr>
      <td>
        <a href="<?= url('etudiants/' . $insc->etudiant_id) ?>" class="student">
          <span class="mini"><?= e($insc->etudiant->initiales) ?></span>
          <?= e($insc->etudiant->nom_complet) ?>
        </a>
      </td>
      <td><?= e($insc->etudiant->matricule) ?></td>
      <td><?= e($insc->libelle_classe) ?></td>
      <td class="muted"><?= e(implode(', ', $item['statut']['mois_impayes_libelle'])) ?></td>
      <td class="money"><?= ariary($item['statut']['montant_du']) ?></td>
      <td><span class="status bad"><?= e($item['statut']['libelle']) ?></span></td>
      <td><a href="<?= url('paiements/nouveau', ['etudiant_id' => $insc->etudiant_id]) ?>" class="btn sm success"><?= icon('money', 14) ?> Payer</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$en_retard): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:24px">Aucun impayé</td></tr><?php endif; ?>
  </table>
  </div>
  <?= pagination_nav($page, $total_pages, fn($n) => url('rapports/impayes', ['page' => $n, 'per_page' => $per_page]), 'Pagination des impayés') ?>
</div>
