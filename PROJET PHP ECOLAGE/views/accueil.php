<?php $title = 'Tableau de bord'; $crumb = 'Tableau de bord'; ?>
<div class="welcome">
  <div>
    <h2>Bonjour, <?= e($current_user->nom_utilisateur) ?></h2>
    <p>
      Voici la situation des paiements
      <?= $annee ? '— année ' . e($annee->libelle) : '— aucune année en cours' ?>.
    </p>
  </div>
  <a href="<?= url('paiements/nouveau') ?>" class="btn" style="background:#fff;color:var(--navy);border:0">
    <?= icon('money', 15) ?> Nouveau paiement
  </a>
</div>

<?php if (!$annee): ?>
<div class="alert red">
  <b>Aucune année universitaire en cours</b>
  <p>Créez une année (ex. 2025–2026, début 01/11/2025, fin 31/08/2026) dans
    <a href="<?= url('parametrage/') ?>">Niveaux &amp; tarifs</a>.</p>
</div>
<?php endif; ?>

<div class="grid kpis">
  <div class="kpi">
    <div class="ki"><?= icon('money', 22) ?></div>
    <div><small>Chiffre d'affaires</small><strong><?= ariary($chiffre_affaires) ?></strong></div>
  </div>
  <div class="kpi">
    <div class="ki"><?= icon('student', 22) ?></div>
    <div><small>Étudiants</small><strong><?= $nb_total ?></strong></div>
  </div>
  <div class="kpi">
    <div class="ki"><?= icon('check', 22) ?></div>
    <div><small>À jour</small><strong><?= $nb_a_jour ?> (<?= $pct_a_jour ?>%)</strong></div>
  </div>
  <div class="kpi">
    <div class="ki"><?= icon('alert', 22) ?></div>
    <div><small>En retard</small><strong><?= $nb_en_retard ?></strong></div>
  </div>
</div>

<div class="grid cols">
  <div class="card">
    <div class="cardhead">
      <h3>Chiffre d'affaires par mois</h3>
      <span>Année académique · Ar</span>
    </div>
    <?php if ($bars): ?>
    <div class="bars" role="img" aria-label="Chiffre d'affaires encaissé par mois">
      <?php foreach ($bars as $b): ?>
      <div class="barcol<?= $b['courant'] ? ' current' : '' ?>" title="<?= e($b['mois_complet']) ?> : <?= ariary($b['montant']) ?>">
        <div class="bar-track">
          <div class="bar<?= $b['courant'] ? ' alt' : '' ?><?= !$b['montant'] ? ' empty' : '' ?>" style="height:<?= $b['pct'] ?>%">
            <?php if ($b['montant']): ?><em class="bar-value"><?= sprintf('%.0f', $b['montant'] / 1000) ?>k</em><?php endif; ?>
          </div>
        </div>
        <span><?= e($b['mois']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="bars-legend">
      <span><i class="dot"></i> Encaissé</span>
      <span><i class="dot alt"></i> Mois en cours</span>
      <span class="muted">Survolez une barre pour le montant exact</span>
    </div>
    <?php else: ?>
    <p class="muted" style="text-align:center;padding:40px 0">Aucune année universitaire en cours : pas de données à afficher.</p>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="cardhead"><h3>Points d'attention</h3></div>
    <?php if ($nb_en_retard > 0): ?>
    <div class="alert red">
      <b><?= icon('alert', 15) ?> Retards de paiement</b>
      <p><?= $nb_en_retard ?> étudiant<?= $nb_en_retard > 1 ? 's' : '' ?> ont au moins 1 mois impayé.</p>
    </div>
    <?php else: ?>
    <div class="alert green">
      <b><?= icon('check', 15) ?> Aucun retard</b>
      <p>Tous les étudiants actifs sont à jour.</p>
    </div>
    <?php endif; ?>
    <?php if ($annee && !$prochaine): ?>
    <div class="alert">
      <b><?= icon('calendar', 15) ?> Réinscriptions à venir</b>
      <p>L'année suivante n'est pas encore créée.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="cardhead">
    <h3>Étudiants en retard de paiement</h3>
    <a href="<?= url('etudiants/', ['statut' => 'en_retard']) ?>" class="btn sm"><?= icon('eye', 14) ?> Voir tout</a>
  </div>
  <?php if ($en_retard): ?>
  <div class="table-wrap">
  <table>
    <tr>
      <th>Étudiant</th>
      <th>Filière / Niveau</th>
      <th>Mois impayés</th>
      <th>Montant dû</th>
      <th>Statut</th>
    </tr>
    <?php foreach ($en_retard as $item): $insc = $item['inscription']; ?>
    <tr>
      <td>
        <a href="<?= url('etudiants/' . $insc->etudiant_id) ?>" class="student">
          <span class="mini"><?= e($insc->etudiant->initiales) ?></span>
          <?= e($insc->etudiant->nom_complet) ?>
        </a>
      </td>
      <td><?= e($insc->libelle_classe) ?></td>
      <td class="muted"><?= e(implode(', ', $item['statut']['mois_impayes_libelle'])) ?></td>
      <td class="money"><?= ariary($item['statut']['montant_du']) ?></td>
      <td><span class="status bad"><?= e($item['statut']['libelle']) ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php else: ?>
  <p class="muted" style="text-align:center;padding:20px 0">Aucun étudiant en retard</p>
  <?php endif; ?>
</div>
