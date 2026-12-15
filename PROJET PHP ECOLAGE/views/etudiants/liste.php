<?php
$title = 'Étudiants';
$crumb = 'Étudiants';
$lien = fn(int $p) => url('etudiants/', ['q' => $q, 'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id, 'statut' => $statut_filtre, 'per_page' => $per_page, 'page' => $p]);
?>
<div class="head students-head">
  <div>
    <h1>Gestion des étudiants</h1>
    <p>
      <?= $total_resultats ?> étudiant(s) trouvé(s)
      <?php if ($annee): ?>— année universitaire <?= e($annee->libelle) ?><?php endif; ?>
    </p>
  </div>
  <a href="<?= url('etudiants/nouveau') ?>" class="btn primary"><?= icon('plus', 16) ?> Ajouter un étudiant</a>
</div>

<div class="card students-card">
  <!-- Recherche et filtres -->
  <form method="GET" class="toolbar students-toolbar">
    <input type="hidden" name="page" value="1">
    <input class="search" type="search" name="q" value="<?= e($q) ?>"
           placeholder="Rechercher par nom, prénom ou matricule…" aria-label="Rechercher un étudiant">
    <div class="filters students-filters">
      <select name="filiere_id" aria-label="Filtrer par filière">
        <option value="">Toutes les filières</option>
        <?php foreach ($filieres as $f): ?>
        <option value="<?= $f->id_filiere ?>" <?= sel($filiere_id === (int) $f->id_filiere) ?>><?= e($f->code_filiere) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="niveau_id" aria-label="Filtrer par niveau">
        <option value="">Tous les niveaux</option>
        <?php foreach ($niveaux as $n): ?>
        <option value="<?= $n->id_niveau ?>" <?= sel($niveau_id === (int) $n->id_niveau) ?>><?= e($n->libelle) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="statut" aria-label="Filtrer par statut">
        <option value="">Tous les statuts</option>
        <option value="a_jour" <?= sel($statut_filtre === 'a_jour') ?>>À jour</option>
        <option value="en_retard" <?= sel($statut_filtre === 'en_retard') ?>>En retard</option>
        <option value="abandonne" <?= sel($statut_filtre === 'abandonne') ?>>Abandonné</option>
      </select>
      <select name="per_page" aria-label="Nombre d'étudiants par page">
        <?php foreach ([10, 20, 50] as $n): ?><option value="<?= $n ?>" <?= sel($per_page === $n) ?>><?= $n ?> / page</option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn sm"><?= icon('filter', 14) ?> Filtrer</button>
    </div>
  </form>

  <!-- Tableau -->
  <div class="students-table-wrap">
    <table class="students-table">
      <thead>
        <tr>
          <th>Matricule</th>
          <th>Nom &amp; Prénom</th>
          <th>Filière</th>
          <th>Niveau</th>
          <th>Statut</th>
          <th class="actions-heading">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($resultats as $r): $etu = $r['etudiant']; $insc = $r['inscription']; $st = $r['statut']; ?>
        <tr>
          <td class="money student-matricule"><?= e($etu->matricule) ?></td>
          <td>
            <a href="<?= url('etudiants/' . $etu->id_etudiant) ?>" class="student">
              <?php if ($etu->photo): ?>
              <img class="student-photo" src="<?= asset('uploads/photos/' . rawurlencode($etu->photo)) ?>" alt="Photo de <?= e($etu->nom_complet) ?>">
              <?php else: ?>
              <span class="mini"><?= e($etu->initiales) ?></span>
              <?php endif; ?>
              <span class="student-name"><?= e($etu->nom_complet) ?></span>
            </a>
          </td>
          <td><?= $insc ? e($insc->filiere->code_filiere ?? '') : '—' ?></td>
          <td><?= $insc ? e($insc->niveau->libelle ?? '') : '—' ?></td>
          <td>
            <?php if ($st['statut'] === 'a_jour'): ?><span class="status">À jour</span>
            <?php elseif ($st['statut'] === 'en_retard'): ?><span class="status bad"><?= e($st['libelle']) ?></span>
            <?php elseif ($st['statut'] === 'abandonne'): ?><span class="status grey">Abandonné</span>
            <?php else: ?><span class="status grey"><?= e($st['libelle']) ?></span><?php endif; ?>
          </td>
          <td class="student-actions">
            <a href="<?= url('etudiants/' . $etu->id_etudiant) ?>" class="btn sm"><?= icon('eye', 14) ?> Fiche</a>
            <a href="<?= url('etudiants/' . $etu->id_etudiant . '/modifier') ?>" class="btn sm"><?= icon('edit', 14) ?> Modifier</a>
            <?php if ($insc && $insc->statut === 'en cours'): ?>
            <a href="<?= url('paiements/nouveau', ['etudiant_id' => $etu->id_etudiant]) ?>" class="btn sm success"><?= icon('money', 14) ?> Paiement</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$resultats): ?>
        <tr><td colspan="6" class="muted students-empty">Aucun étudiant trouvé avec ces critères.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="students-pagination">
    <div class="pagination-info">
      Affichage de <strong><?= $premier_resultat ?>–<?= $dernier_resultat ?></strong>
      sur <strong><?= $total_resultats ?></strong> étudiant(s)
      <?php if ($total_pages > 1): ?> · Page <strong><?= $page ?></strong> sur <strong><?= $total_pages ?></strong><?php endif; ?>
    </div>
    <?= pagination_nav($page, $total_pages, $lien, 'Pagination des étudiants') ?>
  </div>
</div>
