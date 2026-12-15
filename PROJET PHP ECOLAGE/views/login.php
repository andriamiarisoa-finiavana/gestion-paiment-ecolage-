<?php $title = 'Connexion'; ?>
<div class="login-page">
  <div class="login-card">
    <div class="hdr">
      <img src="<?= asset('img/logo-isinfo.png') ?>" class="login-logo" alt="Institut Supérieur d'Informatique">
      <h3 style="margin:0">IS-INFO Écolage </h3>
      <small style="opacity:.75">Institut Supérieur d'Informatique</small>
    </div>
    <div class="body">
      <form method="POST" action="<?= e(url('login', ['next' => arg_str('next') ?: null])) ?>" autocomplete="on" id="formLogin">
        <div class="field" style="margin-bottom:14px">
          <label for="nom_utilisateur">Identifiant</label>
          <input type="text" id="nom_utilisateur" name="nom_utilisateur" value="<?= e(old('nom_utilisateur')) ?>"
                 required autofocus placeholder="responsable" autocomplete="username">
        </div>
        <div class="field" style="margin-bottom:18px">
          <label for="mot_de_passe">Mot de passe</label>
          <input type="password" id="mot_de_passe" name="mot_de_passe"
                 required autocomplete="current-password">
        </div>
        <button type="submit" class="btn primary" id="btnLogin" style="width:100%;justify-content:center;padding:12px">
          Se connecter
        </button>
        <p class="hint" id="loginHint" style="display:none;text-align:center;margin:10px 0 0">
          Vérification en cours… La première connexion après la migration peut prendre quelques secondes.
        </p>
      </form>
    </div>
  </div>
</div>
<?php section('scripts'); ?>
<script>
document.getElementById('formLogin').addEventListener('submit', function () {
  var b = document.getElementById('btnLogin');
  b.disabled = true; b.textContent = 'Connexion…';
  document.getElementById('loginHint').style.display = 'block';
});
</script>
<?php endsection(); ?>
