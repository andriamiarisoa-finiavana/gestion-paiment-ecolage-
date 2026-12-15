<?php
/** Reçu imprimable (page autonome, format A5). */
$layout = null;
$inscription = $paiement->inscription;
$etudiant = $inscription ? $inscription->etudiant : null;
$annee = $inscription ? $inscription->annee_universitaire : null;
$numero = $paiement->numero_recu ?: $paiement->id_paiement;
$messages = get_flashed_messages();
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
  <title>Reçu <?= e($numero) ?> — IS-INFO</title>
  <style>
    :root { --navy:#173f56; --blue:#245f7b; --green:#4d9872; --ink:#243542; --muted:#788894; --line:#d9e1e6; --bg:#eef2f5; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; background: var(--bg); font-family: "Segoe UI", system-ui, Arial, Helvetica, sans-serif; color: var(--ink); }
    body { padding: 28px; }
    .actions { max-width: 760px; margin: 0 auto 16px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    .btn { border: 0; border-radius: 9px; padding: 11px 16px; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-family: inherit; transition: background .15s, transform .05s; }
    .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--navy); color: #fff; }
    .btn-primary:hover { background: var(--blue); }
    .btn-light { background: #fff; color: var(--navy); border: 1px solid var(--line); }
    .btn-light:hover { background: #f5f8fa; }
    .btn-green { background: var(--green); color: #fff; }
    .btn-green:hover { background: #428563; }
    .btn svg { width: 17px; height: 17px; stroke: currentColor; fill: none; stroke-width: 1.8; }
    .flash { max-width: 148mm; margin: 0 auto 14px; padding: 11px 14px; border-radius: 9px; font-size: 13px; background: #eaf5ee; border: 1px solid #c5e0cf; color: #2f6b4a; }
    .flash.red { background: #fff0ef; border-color: #f3d9d7; color: #8a3c37; }
    .receipt { width: 148mm; min-height: 210mm; margin: 0 auto; background: #fff; padding: 15mm 13mm; box-shadow: 0 8px 30px rgba(23,63,86,.12); position: relative; border-radius: 4px; }
    .head { text-align: center; }
    .logo { width: 58px; height: 58px; object-fit: contain; margin-bottom: 7px; }
    .school { font-size: 18px; font-weight: 800; letter-spacing: .2px; color: var(--navy); }
    .sub { font-size: 11px; color: var(--muted); margin-top: 3px; }
    .title { font-size: 15px; font-weight: 800; color: var(--navy); margin-top: 13px; letter-spacing: .4px; }
    .rule { height: 3px; background: var(--navy); border-radius: 3px; margin: 12px 0 16px; }
    .meta { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 14px; gap: 20px; }
    .meta b { color: var(--navy); }
    table { width: 100%; border-collapse: collapse; font-size: 11px; }
    td { border: 1px solid var(--line); padding: 8px 9px; vertical-align: top; }
    td:first-child { width: 37%; font-weight: 700; color: var(--navy); background: #f4f7f8; }
    td.total { font-size: 14px; font-weight: 800; color: var(--navy); }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 34px; text-align: center; font-size: 10px; color: var(--muted); }
    .line { height: 42px; border-bottom: 1px solid #9aa7ae; margin-bottom: 7px; }
    .foot { text-align: center; font-size: 9px; color: var(--muted); margin-top: 22px; }
    @page { size: A5 portrait; margin: 0; }
    @media print {
      html, body { margin: 0; padding: 0; background: #fff; }
      .screen-only { display: none !important; }
      .receipt { width: 148mm; min-height: 210mm; margin: 0; padding: 12mm 11mm; box-shadow: none; border-radius: 0; }
    }
    @media (max-width: 650px) {
      body { padding: 12px; }
      .receipt { width: 100%; min-height: auto; padding: 25px 20px; }
      .meta { gap: 10px; }
      .school { font-size: 16px; }
    }
  </style>
</head>
<body>
  <!-- Boutons à l'écran -->
  <div class="actions screen-only">
    <a class="btn btn-light" href="<?= url('paiements/recus') ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
      Retour aux reçus
    </a>
    <?php if ($etudiant): ?>
    <a class="btn btn-light" href="<?= url('etudiants/' . $etudiant->id_etudiant) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21c.7-3.5 3-5.5 7-5.5s6.3 2 7 5.5"/></svg>
      Fiche étudiant
    </a>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= url('paiements/' . $paiement->id_paiement . '/recu.pdf') ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
      Télécharger PDF
    </a>
    <button class="btn btn-green" type="button" onclick="imprimerRecu()">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/></svg>
      Imprimer
    </button>
  </div>

  <?php foreach ($messages as [$cat, $msg]): ?>
  <div class="flash screen-only <?= $cat === 'danger' ? 'red' : '' ?>"><?= e($msg) ?></div>
  <?php endforeach; ?>

  <!-- Reçu -->
  <main class="receipt" id="receipt">
    <header class="head">
      <img class="logo" src="<?= asset('img/logo-isinfo.png') ?>" alt="IS-INFO" onerror="this.style.display='none'">
      <div class="school">INSTITUT SUPÉRIEUR D'INFORMATIQUE</div>
      <div class="sub">IS-INFO — Madagascar</div>
      <div class="title">REÇU DE PAIEMENT D'ÉCOLAGE</div>
    </header>
    <div class="rule"></div>

    <div class="meta">
      <span><b>N° reçu :</b> <?= e($numero) ?></span>
      <span><b>Date :</b> <?= $paiement->date_paiement ? fdate($paiement->date_paiement) : '—' ?></span>
    </div>

    <table>
      <tr><td>Étudiant</td><td><?= $etudiant ? e($etudiant->nom_complet) : '—' ?></td></tr>
      <tr><td>Matricule</td><td><?= $etudiant ? e($etudiant->matricule) : '—' ?></td></tr>
      <tr><td>Adresse</td><td><?= $etudiant && $etudiant->adresse ? e($etudiant->adresse) : '—' ?></td></tr>
      <tr><td>Classe</td><td><?= $inscription ? e($inscription->libelle_classe ?: ($inscription->code_classe ?: '—')) : '—' ?></td></tr>
      <tr><td>Année universitaire</td><td><?= $annee ? e($annee->libelle) : '—' ?></td></tr>
      <tr><td>Droit d'inscription</td><td><?= ariary($paiement->droit_inscription ?: 0) ?></td></tr>
      <tr><td>Frais généraux</td><td><?= ariary($paiement->frais_generaux ?: 0) ?></td></tr>
      <tr><td>Mois d'écolage</td><td><?= e($paiement->mois_couverts_libelle) ?></td></tr>
      <tr><td>Montant reçu</td><td class="total"><?= ariary($paiement->montant_total) ?></td></tr>
      <tr><td>Mode de paiement</td><td><?= e(capitalize($paiement->mode_paiement ?: '—')) ?></td></tr>
    </table>

    <section class="sign">
      <div><div class="line"></div>Responsable du suivi</div>
      <div><div class="line"></div>Signature / Cachet</div>
    </section>

    <footer class="foot">IS-INFO Écolage · Reçu <?= e($numero) ?></footer>
  </main>

  <?php if ($imprimer): ?>
  <script>
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });
  </script>
  <?php endif; ?>
  <script>
    function imprimerRecu() { window.print(); }
  </script>
</body>
</html>
