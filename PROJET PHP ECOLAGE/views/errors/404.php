<?php $title = 'Page introuvable'; $crumb = 'Erreur'; ?>
<div class="empty-state card" style="text-align:center;padding:55px 25px">
  <div class="empty-code">404</div>
  <h1>Page introuvable</h1>
  <p class="muted">La page demandée n'existe pas ou n'est plus disponible.</p>
  <?php if ($current_user): ?><a href="<?= url('/') ?>" class="btn primary"><?= icon('dashboard', 15) ?> Retour au tableau de bord</a><?php else: ?><a href="<?= url('login') ?>" class="btn primary"><?= icon('arrow-right', 15) ?> Retour à la connexion</a><?php endif; ?>
</div>
