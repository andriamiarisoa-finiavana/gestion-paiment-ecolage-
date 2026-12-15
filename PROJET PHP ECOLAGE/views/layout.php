<?php
/** Gabarit principal (base.html). */
$ep = $GLOBALS['_route_actuelle'] ?? '';
$cheminActuel = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$rel = '/' . ltrim(substr($cheminActuel, strlen(base_path())), '/');
$actif = function (string $prefixe, bool $exact = false) use ($rel): string {
    if ($exact) return $rel === $prefixe ? 'active' : '';
    return str_starts_with($rel, $prefixe) ? 'active' : '';
};
$estRecu = (bool) preg_match('#^/paiements/(recus|\d+/recu)#', $rel);
$estPaiement = !$estRecu && (bool) preg_match('#^/paiements/?(nouveau)?$#', $rel);
$messages = get_flashed_messages();
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#173f56">
  <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
  <title><?= e($title) ?> — IS-INFO </title>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=2">
  <?= yield_section('head') ?>
</head>
<body>
<?php if ($current_user): ?>
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <img src="<?= asset('img/logo-isinfo.png') ?>" class="brand-logo" alt="Logo IS-INFO">
    <div><b>Gestion Paiement Écolage ISINFO</b><small>IS-INFO </small></div>
  </div>
  <div class="group">Suivi</div>
  <nav class="nav">
    <a href="<?= url('/') ?>" class="<?= $actif('/', true) ?>"><?= icon('dashboard') ?> Tableau de bord</a>
    <a href="<?= url('etudiants/') ?>" class="<?= $actif('/etudiants') ?>"><?= icon('student') ?> Étudiants</a>
    <a href="<?= url('paiements/') ?>" class="<?= $estPaiement ? 'active' : '' ?>"><?= icon('card') ?> Paiements</a>
    <a href="<?= url('paiements/recus') ?>" class="<?= $estRecu ? 'active' : '' ?>"><?= icon('receipt') ?> Reçus</a>
  </nav>
  <div class="group">Analyse</div>
  <nav class="nav">
    <a href="<?= url('rapports/') ?>" class="<?= $actif('/rapports') ?>"><?= icon('chart') ?> Rapports</a>
  </nav>
  <div class="group">Administration</div>
  <nav class="nav">
    <a href="<?= url('journal') ?>" class="<?= $actif('/journal', true) ?>"><?= icon('list') ?> Journal des activités</a>
    <a href="<?= url('parametrage/') ?>" class="<?= in_array($rel, ['/parametrage', '/parametrage/'], true) ? 'active' : '' ?>"><?= icon('settings') ?> Niveaux &amp; tarifs</a>
    <a href="<?= url('parametrage/settings') ?>" class="<?= $actif('/parametrage/settings', true) ?>"><?= icon('settings') ?> Paramètres</a>
  </nav>
  <div class="sidebar-footer">
    <?php if ($annee_en_cours): ?><div style="margin-bottom:8px;display:flex;gap:7px;align-items:center"><?= icon('calendar', 15) ?> <?= e($annee_en_cours->libelle) ?></div><?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:center">
      <span><?= e($current_user->nom_utilisateur) ?></span>
      <a href="<?= url('logout') ?>" title="Déconnexion" aria-label="Déconnexion"><?= icon('logout', 17) ?></a>
    </div>
  </div>
</aside>
<main class="main">
  <header class="topbar">
    <div class="topbar-left">
      <button type="button" class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false"><?= icon('list', 18) ?></button>
      <div class="crumb">Gestion Paiement Écolage ISINFO / <b><?= e($crumb) ?></b></div>
    </div>
    <div class="profile"><div class="avatar"><?= e(mb_strtoupper(mb_substr($current_user->nom_utilisateur, 0, 1))) ?></div><div><b><?= e($current_user->nom_utilisateur) ?></b></div></div>
  </header>
  <div class="content">
    <?php if ($messages): ?>
    <div class="flash-wrap">
      <?php foreach ($messages as [$cat, $msg]): ?>
      <div class="alert <?= $cat === 'danger' ? 'red' : ($cat === 'success' ? 'green' : ($cat === 'info' ? 'blue' : '')) ?>">
        <span><?= e($msg) ?></span><button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Fermer"><?= icon('close', 15) ?></button>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= $content ?>
  </div>
</main>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script>
(function () {
  var sb = document.getElementById('sidebar'), bd = document.getElementById('sidebarBackdrop'),
      bt = document.getElementById('menuToggle');
  if (!sb || !bd || !bt) return;
  function setOpen(open) {
    sb.classList.toggle('open', open); bd.classList.toggle('show', open);
    bt.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  bt.addEventListener('click', function () { setOpen(!sb.classList.contains('open')); });
  bd.addEventListener('click', function () { setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
})();
</script>
<?php else: ?>
  <?php if ($messages): ?><div style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:200;width:90%;max-width:420px"><?php foreach ($messages as [$cat, $msg]): ?><div class="alert <?= $cat === 'danger' ? 'red' : ($cat === 'success' ? 'green' : '') ?>"><?= e($msg) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?= $content ?>
<?php endif; ?>
<script>window.APP_BASE = <?= json_encode(base_path()) ?>;</script>
<?= yield_section('scripts') ?>
</body>
</html>
