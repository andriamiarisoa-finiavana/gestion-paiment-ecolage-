<?php $title = 'Journal des activités'; $crumb = 'Journal des activités'; ?>
<div class="head">
  <div>
    <h1>Journal des activités</h1>
    <p>Historique des actions effectuées (traçabilité)</p>
  </div>
</div>

<div class="card" style="margin-bottom:14px">
  <form method="GET" class="formgrid journal-filters" style="align-items:end">
    <div class="field">
      <label>Recherche</label>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Objet, détail, action…">
    </div>
    <div class="field">
      <label>Action</label>
      <select name="action">
        <option value="">— Toutes —</option>
        <?php foreach ($actions as $a): ?>
        <option value="<?= e($a) ?>" <?= sel($action === $a) ?>><?= e($a) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label>Utilisateur</label>
      <input name="utilisateur" value="<?= e($utilisateur) ?>" placeholder="Nom">
    </div>
    <div class="field">
      <label>Du</label>
      <input type="date" name="date_du" value="<?= e($date_du) ?>">
    </div>
    <div class="field">
      <label>Au</label>
      <input type="date" name="date_au" value="<?= e($date_au) ?>">
    </div>
    <div class="field" style="display:flex;gap:8px">
      <button class="btn primary sm"><?= icon('search', 14) ?> Filtrer</button>
      <a href="<?= url('journal') ?>" class="btn sm">Réinitialiser</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <tr>
      <th>Date &amp; heure</th>
      <th>Action</th>
      <th>Objet concerné</th>
      <th>Détail</th>
      <th>Utilisateur</th>
    </tr>
    <?php foreach ($pagination['items'] as $j): ?>
    <tr>
      <td style="white-space:nowrap"><?= fdate_utc($j['date_heure']) ?></td>
      <td>
        <?php if (in_array($j['action'], ['Annulation', 'Suppression'], true)): ?>
          <span class="badge-action suppr"><?= e($j['action']) ?></span>
        <?php elseif (in_array($j['action'], ['Création', 'Paiement'], true)): ?>
          <span class="badge-action ok"><?= e($j['action']) ?></span>
        <?php else: ?>
          <span class="badge-action"><?= e($j['action']) ?></span>
        <?php endif; ?>
      </td>
      <td><?= e($j['objet']) ?></td>
      <td class="muted"><?= e($j['detail'] ?: '—') ?></td>
      <td class="muted"><?= e($j['utilisateur'] ?: '—') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$pagination['items']): ?>
    <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">Aucune activité enregistrée</td></tr>
    <?php endif; ?>
  </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <ul class="pagination">
    <?php foreach (iter_pages($pagination['page'], $pagination['pages']) as $p): if ($p === null) continue; ?>
    <li class="<?= $p === $pagination['page'] ? 'active' : '' ?>">
      <?php if ($p === $pagination['page']): ?><span><?= $p ?></span>
      <?php else: ?><a href="<?= e(url('journal', ['page' => $p, 'q' => $q, 'action' => $action, 'utilisateur' => $utilisateur, 'date_du' => $date_du, 'date_au' => $date_au])) ?>"><?= $p ?></a><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
