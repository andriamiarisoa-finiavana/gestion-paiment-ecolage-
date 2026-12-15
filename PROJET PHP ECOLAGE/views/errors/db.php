<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Base de données inaccessible — IS-INFO</title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>"></head>
<body><div class="login-page"><div class="login-card"><div class="hdr"><h3 style="margin:0">Base de données inaccessible</h3></div>
<div class="body"><p>L'application ne parvient pas à se connecter à MySQL / MariaDB.</p>
<ol style="font-size:13px;line-height:1.7;padding-left:18px">
<li>Démarrez <b>MySQL</b> dans le panneau XAMPP.</li>
<li>Vérifiez <code>DB_NAME</code>, <code>DB_USER</code> et <code>DB_PASSWORD</code> dans le fichier <code>.env</code>.</li>
<li>Diagnostic : <code>php outils/test_connexion.php</code></li>
</ol></div></div></div></body></html>
