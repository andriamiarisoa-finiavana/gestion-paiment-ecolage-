<?php $title = 'Erreur interne'; $crumb = 'Erreur'; ?>
<div class="empty-state card" style="text-align:center;padding:55px 25px">
  <div class="empty-code">500</div>
  <h1>Une erreur est survenue</h1>
  <p class="muted">L'opération n'a pas pu être terminée. Aucun détail technique n'est affiché ici.</p>
  <?php if ($current_user): ?><a href="<?= url('/') ?>" class="btn primary"><?= icon('dashboard', 15) ?> Retour au tableau de bord</a><?php else: ?><a href="<?= url('login') ?>" class="btn primary"><?= icon('arrow-right', 15) ?> Retour à la connexion</a><?php endif; ?>
</div>
