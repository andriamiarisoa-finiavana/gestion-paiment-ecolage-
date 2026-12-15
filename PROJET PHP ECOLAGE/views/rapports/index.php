<?php $title = 'Rapports'; $crumb = 'Rapports'; ?>
<div class="head">
  <div>
    <h1>Rapports</h1>
    <p>Analysez la situation financière, filtrable par période et par filière</p>
  </div>
</div>

<div class="grid tilegrid">
  <div class="tile">
    <div class="symbol"><?= icon('money', 26) ?></div>
    <h3>État des paiements</h3>
    <p>Chiffre d'affaires détaillé par période, filière et niveau.</p>
    <a href="<?= url('rapports/paiements') ?>" class="btn"><?= icon('eye', 14) ?> Consulter</a>
  </div>
  <div class="tile">
    <div class="symbol"><?= icon('alert', 26) ?></div>
    <h3>Impayés et retards</h3>
    <p>Liste exhaustive des étudiants en retard, triée par ancienneté.</p>
    <a href="<?= url('rapports/impayes') ?>" class="btn"><?= icon('eye', 14) ?> Consulter</a>
  </div>
  <div class="tile">
    <div class="symbol"><?= icon('student', 26) ?></div>
    <h3>Effectifs étudiants</h3>
    <p>Répartition par filière, niveau et statut d'inscription.</p>
    <a href="<?= url('rapports/effectifs') ?>" class="btn"><?= icon('eye', 14) ?> Consulter</a>
  </div>
</div>
