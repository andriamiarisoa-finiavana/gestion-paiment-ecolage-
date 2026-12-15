<?php
$title = 'Reçus';
$crumb = 'Reçus';
$p = $pagination;
?>
<div class="head">
  <div>
    <h1>Reçus de paiement</h1>
    <p>Consultez et imprimez les reçus des paiements enregistrés.</p>
  </div>
  <a href="<?= url('paiements/') ?>" class="btn"><?= icon('arrow-left', 16) ?> Retour aux paiements</a>
</div>

<div class="card">
  <div class="cardhead" style="flex-wrap:wrap;gap:10px">
    <h3>Paiements enregistrés <span class="status grey" style="margin-left:6px"><?= $p['total'] ?> reçu<?= $p['total'] != 1 ? 's' : '' ?></span></h3>
    <form method="GET" style="display:flex;align-items:center;gap:8px" class="toolbar">
      <label for="recus-per-page" class="muted">Par page</label>
      <select id="recus-per-page" name="per_page" onchange="this.form.submit()">
        <?php foreach ([10, 20, 50] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if ($p['items']): ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>N° reçu</th><th>Étudiant</th><th>Date</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($p['items'] as $paiement): $etu = $paiement->inscription ? $paiement->inscription->etudiant : null; ?>
        <tr>
          <td><strong><?= e($paiement->numero_recu ?: 'REC-' . $paiement->id_paiement) ?></strong></td>
          <td>
            <?php if ($etu): ?>
              <div style="font-weight:650"><?= e($etu->nom_complet) ?></div>
              <div class="muted"><?= e($etu->matricule) ?></div>
            <?php else: ?>
              <span class="muted">Étudiant non disponible</span>
            <?php endif; ?>
          </td>
          <td><?= $paiement->date_paiement ? fdate($paiement->date_paiement) : '—' ?></td>
          <td class="money"><?= ariary($paiement->montant_total) ?></td>
          <td><?= e(capitalize($paiement->mode_paiement ?: '—')) ?></td>
          <td><span class="status">Payé</span></td>
          <td>
            <a class="btn sm primary" href="<?= url('paiements/' . $paiement->id_paiement . '/recu') ?>"><?= icon('print', 14) ?> Voir le reçu</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="list-footer">
    <div class="muted">Page <?= $p['page'] ?> / <?= max($p['pages'], 1) ?> · <?= $p['total'] ?> reçu(s)</div>
    <?= pagination_nav($p['page'], $p['pages'], fn($n) => url('paiements/recus', ['page' => $n, 'per_page' => $per_page]), 'Pagination des reçus') ?>
  </div>
  <?php else: ?>
  <p class="muted" style="text-align:center;padding:30px 0">Aucun paiement enregistré.</p>
  <?php endif; ?>
</div>
